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
 * The chat page: site-wide under Site administration, or for one course from its More menu.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_assistant\local\conversation;

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$courseid = optional_param('courseid', 0, PARAM_INT);
$new = optional_param('new', 0, PARAM_BOOL);

if ($courseid && $courseid != SITEID) {
    $course = get_course($courseid);
    require_login($course);
    $context = context_course::instance($course->id);
    require_capability('local/assistant:use', $context);
    $PAGE->set_url(new moodle_url('/local/assistant/index.php', ['courseid' => $course->id]));
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_heading(format_string($course->fullname));
} else {
    $courseid = 0;
    admin_externalpage_setup('local_assistant_chat');
    $context = context_system::instance();
    $PAGE->set_heading($SITE->fullname);
}
$PAGE->set_title(get_string('pluginname', 'local_assistant'));
// The chat panel fills the window; only the conversation scrolls (see styles.css and chat.js fit()).
$PAGE->add_body_class('local-assistant-page');

// Reopen the last chat from today, unless the user asked for a new one.
$conversationid = $new ? 0 : conversation::latest($courseid);
$history = $conversationid ? (new conversation($conversationid, $courseid))->history() : [];

$PAGE->requires->js_call_amd('local_assistant/chat', 'init');

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_assistant/chat', [
    'conversationid' => $conversationid,
    'courseid' => $courseid,
    'intro' => get_string($courseid ? 'intro_course' : 'intro_site', 'local_assistant'),
    'scope' => $courseid ? format_string($course->fullname) : get_string('scope_site', 'local_assistant'),
    'suggestions' => array_map(fn($n) => ['text' => get_string('suggest_' . ($courseid ? 'course' : 'site') . '_' . $n,
        'local_assistant')], [1, 2, 3]),
    'newchaturl' => (new moodle_url($PAGE->url, ['new' => 1]))->out(false),
    'history' => array_map(fn($item) => $item + ['is' . $item['type'] => true], $history),
    'noapikey' => !get_config('local_assistant', 'apikey'),
]);
echo $OUTPUT->footer();
