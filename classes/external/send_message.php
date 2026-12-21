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

namespace local_assistant\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_assistant\local\conversation;

/**
 * Send a chat message and get the assistant's reply.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_message extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'conversationid' => new external_value(PARAM_INT, 'Chat id, 0 for a new chat', VALUE_DEFAULT, 0),
            'courseid' => new external_value(PARAM_INT, 'Course the chat belongs to, 0 for site-wide', VALUE_DEFAULT, 0),
            'message' => new external_value(PARAM_RAW, 'What the user typed'),
        ]);
    }

    /**
     * Send the message.
     *
     * @param int $conversationid Chat id.
     * @param int $courseid Course id.
     * @param string $message The message.
     * @return array
     */
    public static function execute(int $conversationid, int $courseid, string $message): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('conversationid', 'courseid', 'message'));
        $context = self::context_for($params['courseid']);
        self::validate_context($context);
        require_capability('local/assistant:use', $context);

        $text = trim(clean_param($params['message'], PARAM_TEXT));
        if ($text === '' || \core_text::strlen($text) > 4000) {
            throw new \invalid_parameter_exception('Message must be 1-4000 characters');
        }
        $chat = new conversation($params['conversationid'], self::course_key($params['courseid']));
        return ['conversationid' => $chat->id(), 'items' => self::run(fn() => $chat->send($text))];
    }

    /**
     * Run the chat, turning failures into an error item so the page can show them.
     *
     * @param callable $fn The chat call.
     * @return array Items.
     */
    public static function run(callable $fn): array {
        global $USER;
        try {
            // Nothing goes to the AI service until the user has accepted Moodle's AI usage policy.
            if (!\core_ai\manager::get_user_policy_status($USER->id)) {
                throw new \moodle_exception('error_policy', 'local_assistant');
            }
            return $fn();
        } catch (\moodle_exception $e) {
            if ($e->module !== 'local_assistant') {
                throw $e;
            }
            return [['type' => 'error', 'html' => s($e->getMessage())]];
        }
    }

    /**
     * The context the chat runs in.
     *
     * @param int $courseid Course id, or 0.
     * @return \context
     */
    public static function context_for(int $courseid): \context {
        return self::course_key($courseid) ? \context_course::instance($courseid) : \context_system::instance();
    }

    /**
     * The course id stored on the chat: 0 for the site page.
     *
     * @param int $courseid Course id.
     * @return int
     */
    public static function course_key(int $courseid): int {
        return $courseid == SITEID ? 0 : $courseid;
    }

    /**
     * Return description.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'conversationid' => new external_value(PARAM_INT, 'Chat id'),
            'items' => self::items_structure(),
        ]);
    }

    /**
     * What gets added to the chat.
     *
     * @return external_multiple_structure
     */
    public static function items_structure(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'type' => new external_value(PARAM_ALPHA, 'user, assistant, tool, confirm or error'),
            'html' => new external_value(PARAM_RAW, 'Cleaned HTML'),
        ]));
    }
}
