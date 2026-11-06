<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_assistant\local;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/filelib.php');

/**
 * Calls the Claude Messages API (POST /v1/messages) through Moodle's curl class, so the site's
 * proxy and blocked-hosts settings apply. Raw HTTP rather than the PHP SDK because a Moodle plugin
 * can't ship Composer dependencies cleanly.
 *
 * Messages are kept as decoded JSON objects (stdClass), never associative arrays, so content
 * blocks go back to the API unchanged: an empty tool input stays {} and thinking blocks keep
 * their exact shape.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class claude_client {
    /** @var string The Messages API endpoint. */
    const URL = 'https://api.anthropic.com/v1/messages';

    /** @var string API version header. */
    const VERSION = '2026-10-21';

    /** @var string Beta that lets a declined request be retried on Anthropic's recommended fallback model. */
    const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * One Messages API call.
     *
     * @param string $system The system prompt.
     * @param array $tools Tool definitions (arrays).
     * @param array $messages The conversation (stdClass messages).
     * @return \stdClass The decoded response.
     * @throws \moodle_exception With a message safe to show the user.
     */
    public static function create(string $system, array $tools, array $messages): \stdClass {
        global $USER, $DB;

        $apikey = get_config('local_assistant', 'apikey');
        if (empty($apikey)) {
            throw new \moodle_exception('error_noapikey', 'local_assistant');
        }
        $model = get_config('local_assistant', 'model') ?: 'claude-opus-5-5';

        $body = [
            'model' => $model,
            'max_tokens' => 16000,
            'system' => $system,
            'tools' => $tools,
            'messages' => $messages,
            'output_config' => ['effort' => get_config('local_assistant', 'effort') ?: 'medium'],
            // Caches the growing conversation prefix between turns.
            'cache_control' => ['type' => 'ephemeral'],
        ];
        // On a refusal, retry on Anthropic's recommended fallback model; only these models take the "default" form.
        $fallback = in_array($model, ['claude-opus-5-5', 'claude-opus-5', 'claude-fable-5-1', 'claude-sonnet-5-5'], true);
        if ($fallback) {
            $body['fallbacks'] = 'default';
        }

        $curl = new \curl(['ignoresecurity' => false]);
        $curl->setHeader([
            'Content-Type: application/json',
            'x-api-key: ' . $apikey,
            'anthropic-version: ' . self::VERSION,
        ]);
        if ($fallback) {
            $curl->setHeader('anthropic-beta: ' . self::FALLBACK_BETA);
        }
        $raw = $curl->post(self::URL, json_encode($body), ['CURLOPT_TIMEOUT' => 300, 'CURLOPT_CONNECTTIMEOUT' => 15]);
        $status = (int) ($curl->get_info()['http_code'] ?? 0);

        if ($curl->get_errno() || $status === 0) {
            debugging('local_assistant: Claude API unreachable: ' . $curl->error, DEBUG_DEVELOPER);
            throw new \moodle_exception('error_unreachable', 'local_assistant');
        }
        $response = json_decode($raw);
        if ($status !== 200 || !$response instanceof \stdClass) {
            // The error body never contains the key; log it for admins, show a short message.
            $type = $response->error->type ?? 'unknown';
            debugging("local_assistant: Claude API returned HTTP {$status} ({$type}): " .
                ($response->error->message ?? substr((string) $raw, 0, 500)), DEBUG_DEVELOPER);
            $key = match (true) {
                $status === 401, $status === 403 => 'error_apikey',
                $status === 429, $status === 529, $status >= 500 => 'error_busy',
                default => 'error_api',
            };
            throw new \moodle_exception($key, 'local_assistant');
        }

        $DB->insert_record('local_assistant_usage', (object) [
            'userid' => $USER->id,
            'model' => substr((string) ($response->model ?? $model), 0, 100),
            'inputtokens' => (int) ($response->usage->input_tokens ?? 0),
            'outputtokens' => (int) ($response->usage->output_tokens ?? 0),
            'cachereadtokens' => (int) ($response->usage->cache_read_input_tokens ?? 0),
            'timecreated' => time(),
        ]);
        return $response;
    }

    /**
     * How many API calls this user made today, for the daily limit.
     *
     * @param int $userid The user.
     * @return int Calls since midnight in the user's time zone.
     */
    public static function calls_today(int $userid): int {
        global $DB;
        return $DB->count_records_select('local_assistant_usage', 'userid = ? AND timecreated >= ?',
            [$userid, usergetmidnight(time())]);
    }
}
