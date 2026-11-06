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
use core_external\external_single_structure;
use core_external\external_value;
use local_assistant\local\conversation;

/**
 * Confirm or cancel the changes the assistant proposed.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class decide extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'conversationid' => new external_value(PARAM_INT, 'Chat id'),
            'courseid' => new external_value(PARAM_INT, 'Course the chat belongs to, 0 for site-wide', VALUE_DEFAULT, 0),
            'approve' => new external_value(PARAM_BOOL, 'True to make the changes, false to cancel them'),
        ]);
    }

    /**
     * Confirm or cancel.
     *
     * @param int $conversationid Chat id.
     * @param int $courseid Course id.
     * @param bool $approve Whether to make the changes.
     * @return array
     */
    public static function execute(int $conversationid, int $courseid, bool $approve): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('conversationid', 'courseid', 'approve'));
        $context = send_message::context_for($params['courseid']);
        self::validate_context($context);
        require_capability('local/assistant:use', $context);

        $chat = new conversation($params['conversationid'], send_message::course_key($params['courseid']));
        return ['conversationid' => $chat->id(), 'items' => send_message::run(fn() => $chat->decide($params['approve']))];
    }

    /**
     * Return description.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return send_message::execute_returns();
    }
}
