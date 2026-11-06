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
 * The two calls the chat page makes.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_assistant_send_message' => [
        'classname' => 'local_assistant\external\send_message',
        'description' => 'Send a chat message to the assistant and get its reply.',
        'type' => 'write',
        'capabilities' => 'local/assistant:use',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_assistant_decide' => [
        'classname' => 'local_assistant\external\decide',
        'description' => 'Confirm or cancel the changes the assistant proposed.',
        'type' => 'write',
        'capabilities' => 'local/assistant:use',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
