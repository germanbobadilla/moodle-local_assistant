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

namespace local_assistant\admin;

use core_external\external_api;
use local_assistant\local\tools;

/**
 * The "extra Moodle functions" setting: one web service function per line. Saving fails if a name isn't
 * an installed function or can't be a tool name.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_functions extends \admin_setting_configtextarea {
    /**
     * Check every function name.
     *
     * @param string $data The submitted text.
     * @return true|string True, or an error message.
     */
    public function validate($data) {
        $builtin = array_keys(tools::builtin_defaults());
        foreach (tools::parse_function_list((string) $data) as $name) {
            if (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $name) || in_array($name, $builtin, true)) {
                return get_string('error_functionname', 'local_assistant', s($name));
            }
            try {
                external_api::external_function_info($name);
            } catch (\Exception $e) {
                return get_string('error_functionunknown', 'local_assistant', s($name));
            }
        }
        return true;
    }
}
