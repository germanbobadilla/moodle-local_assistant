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
 * Admin settings: the Claude API key, model, effort, daily limit and how long chats are kept.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_assistant_chat',
        get_string('pluginname', 'local_assistant'),
        new moodle_url('/local/assistant/index.php'),
        'local/assistant:manage'
    ));

    $settings = new admin_settingpage('local_assistant_settings', get_string('settings', 'local_assistant'));
    $ADMIN->add('localplugins', $settings);

    // Masked, and never sent to the browser in plain text again after saving.
    $settings->add(new admin_setting_configpasswordunmask('local_assistant/apikey',
        get_string('settings_apikey', 'local_assistant'), get_string('settings_apikey_desc', 'local_assistant'), ''));

    $settings->add(new admin_setting_configselect('local_assistant/model',
        get_string('settings_model', 'local_assistant'), get_string('settings_model_desc', 'local_assistant'),
        'claude-opus-5-5', [
            'claude-opus-5-5' => 'Claude Opus 5.5',
            'claude-sonnet-5-5' => 'Claude Sonnet 5.5',
            'claude-haiku-5-5' => 'Claude Haiku 5.5',
        ]));

    $settings->add(new admin_setting_configselect('local_assistant/effort',
        get_string('settings_effort', 'local_assistant'), get_string('settings_effort_desc', 'local_assistant'),
        'medium', ['low' => 'low', 'medium' => 'medium', 'high' => 'high']));

    // What the assistant may do. Teachers only ever get the course tools, limited to their course.
    $settings->add(new admin_setting_heading('local_assistant/toolsheading',
        get_string('settings_toolsheading', 'local_assistant'), get_string('settings_toolsheading_desc', 'local_assistant')));
    $tooloptions = [];
    foreach (array_keys(\local_assistant\local\tools::builtin_defaults()) as $tool) {
        $tooloptions[$tool] = get_string('tool_' . $tool, 'local_assistant');
    }
    $settings->add(new admin_setting_configmulticheckbox('local_assistant/tools',
        get_string('settings_tools', 'local_assistant'), get_string('settings_tools_desc', 'local_assistant'),
        \local_assistant\local\tools::builtin_defaults(), $tooloptions));
    $settings->add(new \local_assistant\admin\setting_functions('local_assistant/extrafunctions',
        get_string('settings_extrafunctions', 'local_assistant'), get_string('settings_extrafunctions_desc', 'local_assistant',
            (new moodle_url('/admin/webservice/documentation.php'))->out()), '', PARAM_RAW, 60, 6));

    $settings->add(new admin_setting_heading('local_assistant/limitsheading',
        get_string('settings_limitsheading', 'local_assistant'), ''));
    $settings->add(new admin_setting_configtext('local_assistant/dailylimit',
        get_string('settings_dailylimit', 'local_assistant'), get_string('settings_dailylimit_desc', 'local_assistant'),
        100, PARAM_INT));

    $settings->add(new admin_setting_configtext('local_assistant/retentiondays',
        get_string('settings_retentiondays', 'local_assistant'), get_string('settings_retentiondays_desc', 'local_assistant'),
        30, PARAM_INT));
}
