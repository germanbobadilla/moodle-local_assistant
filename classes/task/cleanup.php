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

namespace local_assistant\task;

/**
 * Deletes chats and usage records older than the retention setting.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cleanup extends \core\task\scheduled_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('cleanuptask', 'local_assistant');
    }

    /**
     * Delete old records.
     */
    public function execute(): void {
        global $DB;
        $days = (int) get_config('local_assistant', 'retentiondays');
        if ($days <= 0) {
            return;
        }
        $before = time() - $days * DAYSECS;
        $DB->delete_records_select('local_assistant_convs', 'timemodified < ?', [$before]);
        $DB->delete_records_select('local_assistant_usage', 'timecreated < ?', [$before]);
    }
}
