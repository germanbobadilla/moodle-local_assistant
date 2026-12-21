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
 * English strings for the Assistant plugin.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'AI Assistant';
$string['assistant:use'] = 'Use the assistant in a course';
$string['assistant:manage'] = 'Use the assistant\'s site-wide tools (all courses and users)';
$string['settings'] = 'AI Assistant settings';
$string['settings_apikey'] = 'Claude API key';
$string['settings_apikey_desc'] = 'An Anthropic API key used only by this plugin (create one at console.anthropic.com). Every request is billed to it.';
$string['settings_model'] = 'Model';
$string['settings_model_desc'] = 'Opus is the most capable, Sonnet costs about half, Haiku is the cheapest but weakest at multi-step tasks.';
$string['settings_effort'] = 'Effort';
$string['settings_effort_desc'] = 'How hard the model thinks. Medium suits most admin tasks; low is faster and cheaper.';
$string['settings_dailylimit'] = 'Daily limit per user';
$string['settings_dailylimit_desc'] = 'Claude API calls each user may make per day (one message can take several). 0 for no limit.';
$string['settings_retentiondays'] = 'Keep chats for (days)';
$string['settings_retentiondays_desc'] = 'Chats and usage records older than this are deleted every night. 0 keeps them.';

$string['settings_toolsheading'] = 'What the assistant can do';
$string['settings_toolsheading_desc'] = 'Every tool runs with the permissions of the person chatting, so nobody can do through the assistant what Moodle would not let them do anyway. Tools that change data always wait for a Confirm click.';
$string['settings_tools'] = 'Built-in tools';
$string['settings_tools_desc'] = 'Teachers only get the course tools (marked "course"), and only for the course they open the assistant from. The rest are for admins and managers.';
$string['settings_extrafunctions'] = 'Extra Moodle functions';
$string['settings_extrafunctions_desc'] = 'Any Moodle web service function, one name per line (for example core_course_create_categories or core_group_create_groups); lines starting with # are ignored. Each becomes a tool for admins and managers, described and checked from Moodle\'s own definition. Functions that change data wait for Confirm. Function names are listed in the <a href="{$a}">API documentation</a>.';
$string['settings_limitsheading'] = 'Limits';
$string['tool_course_overview'] = 'Course overview: sections and activities (course)';
$string['tool_course_participants'] = 'List participants (course)';
$string['tool_find_enrollable_users'] = 'Find users to enrol (course)';
$string['tool_user_grades'] = 'View a user\'s grades (course)';
$string['tool_course_completion'] = 'View course completion (course)';
$string['tool_enrol_user'] = 'Enrol users, with confirmation (course)';
$string['tool_unenrol_user'] = 'Unenrol users, with confirmation (course)';
$string['tool_search_courses'] = 'Search courses';
$string['tool_get_course'] = 'Find a course by short name';
$string['tool_find_users'] = 'Find users by username, email or ID number';
$string['tool_search_users'] = 'Search users by name or email';
$string['tool_user_courses'] = 'List a user\'s courses';
$string['tool_create_user'] = 'Create users, with confirmation';
$string['tool_course_categories'] = 'List course categories';
$string['tool_create_course'] = 'Create courses, with confirmation';
$string['tool_course_copy_jobs'] = 'Course copy jobs (Schedule Course Copy plugin)';
$string['confirm_create_course'] = 'Create the course {$a->fullname} ({$a->shortname}) in {$a->category}, starting {$a->start}, ending {$a->end}, visibility: {$a->visible}.';
$string['confirm_function'] = 'Run the Moodle function {$a->function} with: {$a->args}';
$string['error_shortnameexists'] = 'The course short name {$a} is already taken.';
$string['error_functionname'] = '"{$a}" can\'t be added: names may only use letters, numbers, _ and -, up to 64 characters, and must not repeat a built-in tool.';
$string['error_functionunknown'] = '"{$a}" is not a Moodle web service function on this site.';

$string['intro_course'] = 'Ask about this course\'s participants, grades and completion, or ask to enrol or unenrol someone. Nothing changes until you click Confirm.';
$string['intro_site'] = 'Ask about any course or user, course copy jobs, grades and completion, or ask to enrol, unenrol or create users. Nothing changes until you click Confirm.';
$string['placeholder'] = 'Ask the assistant…';
$string['hint'] = 'Enter to send, Shift+Enter for a new line. Changes always wait for your Confirm.';
$string['scope_site'] = 'All courses and users';
$string['suggest_site_1'] = 'Find courses with English in the name';
$string['suggest_site_2'] = 'Show failed or scheduled course copy jobs';
$string['suggest_site_3'] = 'Which courses is a user enrolled in?';
$string['suggest_course_1'] = 'Who is enrolled in this course?';
$string['suggest_course_2'] = 'Who has never opened this course?';
$string['suggest_course_3'] = 'What activities does this course have?';
$string['send'] = 'Send';
$string['newchat'] = 'New chat';
$string['you'] = 'You';
$string['working'] = 'Working…';
$string['confirm'] = 'Confirm';
$string['confirmtitle'] = 'The assistant wants to make these changes:';
$string['confirmed'] = 'You confirmed the changes.';
$string['cancelled'] = 'You cancelled the changes. Nothing was changed.';
$string['tool_used'] = 'Looked up: {$a}';
$string['tool_failed'] = 'Could not look up: {$a}';
$string['confirm_enrol_user'] = 'Enrol {$a->user} in {$a->course} as {$a->role}.';
$string['confirm_dates'] = 'Access from {$a->start} until {$a->end}.';
$string['confirm_noend'] = 'no end date';
$string['confirm_unenrol_user'] = 'Remove the manual enrolment of {$a->user} from {$a->course}.';
$string['confirm_create_user'] = 'Create the user {$a->username}: {$a->name}, {$a->email}. Moodle will email them a password.';
$string['cleanuptask'] = 'Delete old assistant chats';

$string['error_noapikey'] = 'The assistant has no Claude API key yet. An administrator can add one in Site administration > Plugins > Local plugins > AI Assistant settings.';
$string['error_apikey'] = 'The Claude API key was rejected. An administrator should check it in the AI Assistant settings.';
$string['error_busy'] = 'The assistant is busy right now. Try again in a minute.';
$string['error_unreachable'] = 'Moodle could not reach the Claude API. Check the server\'s internet access or proxy settings.';
$string['error_api'] = 'The assistant could not answer that. Try rephrasing, or start a new chat.';
$string['error_policy'] = 'Please accept the AI usage policy first.';
$string['error_refusal'] = 'The assistant declined to help with that request.';
$string['error_maxtokens'] = 'The answer was too long and got cut off. Ask for less at once.';
$string['error_toomanysteps'] = 'The assistant took too many steps and stopped. Try a narrower request.';
$string['error_toolong'] = 'This chat is very long. Click New chat to start a fresh one.';
$string['error_dailylimit'] = 'You reached today\'s limit of {$a} assistant requests.';
$string['error_nopending'] = 'There are no changes waiting for confirmation.';
$string['error_wrongcourse'] = 'That chat belongs to a different course.';
$string['error_unknowntool'] = 'Unknown tool: {$a}';
$string['error_needcourse'] = 'A course id is required.';
$string['error_missingarg'] = 'Missing required value: {$a}';
$string['error_moodle'] = 'Moodle said: {$a}';
$string['error_nocourse'] = 'No course found: {$a}';
$string['error_nouser'] = 'No user with id {$a}';
$string['error_nomanual'] = 'This course has no enabled manual enrolment method, so the assistant cannot enrol or unenrol here.';
$string['error_norole'] = 'No role with short name {$a}';
$string['error_baddate'] = 'Not a valid date: {$a}. Use for example 2026-11-14T08:00.';
$string['error_enddate'] = 'The end must be after the start.';
$string['error_usernameexists'] = 'The username {$a} is already taken.';

$string['privacy:metadata:convs'] = 'Chats with the assistant.';
$string['privacy:metadata:convs:userid'] = 'The user who chatted.';
$string['privacy:metadata:convs:courseid'] = 'The course the chat was about.';
$string['privacy:metadata:convs:messages'] = 'What the user wrote, the assistant\'s replies, and the Moodle data it looked up.';
$string['privacy:metadata:convs:timecreated'] = 'When the chat started.';
$string['privacy:metadata:usage'] = 'A record of each request to the Claude API, for limits and cost.';
$string['privacy:metadata:usage:userid'] = 'The user who made the request.';
$string['privacy:metadata:usage:timecreated'] = 'When the request was made.';
$string['privacy:metadata:anthropic'] = 'Messages are sent to Anthropic\'s Claude API to generate replies.';
$string['privacy:metadata:anthropic:messages'] = 'The chat, including Moodle data the assistant looked up (names, emails, grades).';
