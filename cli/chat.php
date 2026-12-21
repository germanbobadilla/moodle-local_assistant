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

/**
 * Talk to the assistant from the command line, as a given user (for testing). Each call costs
 * Claude API usage, like a message on the chat page.
 *
 *   php local/assistant/cli/chat.php --user=admin --message="Who is enrolled in b2?"
 *   php local/assistant/cli/chat.php --user=admin --chat=12 --decide=approve
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['user' => 'admin', 'course' => 0, 'chat' => 0, 'message' => '', 'decide' => '', 'help' => false]);
if ($options['help'] || ($options['message'] === '' && $options['decide'] === '')) {
    cli_writeln("Options: --user=USERNAME --course=ID (0 = site-wide) --chat=ID (continue a chat) " .
        "--message=TEXT | --decide=approve|cancel");
    exit(0);
}

$user = $DB->get_record('user', ['username' => $options['user'], 'deleted' => 0], '*', MUST_EXIST);
\core\session\manager::set_user($user);
// Web service functions check the session key, as they would in a browser request.
$_POST['sesskey'] = sesskey();

$courseid = (int) $options['course'] == SITEID ? 0 : (int) $options['course'];
require_capability('local/assistant:use', $courseid ? context_course::instance($courseid) : context_system::instance());

$chat = new \local_assistant\local\conversation((int) $options['chat'], $courseid);
$items = $options['decide'] !== '' ? $chat->decide($options['decide'] === 'approve') : $chat->send($options['message']);

cli_writeln("chat {$chat->id()}");
foreach ($items as $item) {
    cli_writeln(str_pad($item['type'], 10) . trim(html_to_text($item['html'], 0, false)));
}
