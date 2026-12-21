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

namespace local_assistant\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: chats and usage records are stored per user (in the user context), and chats are
 * sent to Anthropic's Claude API.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * What the plugin stores and sends.
     *
     * @param collection $collection The collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_assistant_convs', [
            'userid' => 'privacy:metadata:convs:userid',
            'courseid' => 'privacy:metadata:convs:courseid',
            'messages' => 'privacy:metadata:convs:messages',
            'timecreated' => 'privacy:metadata:convs:timecreated',
        ], 'privacy:metadata:convs');
        $collection->add_database_table('local_assistant_usage', [
            'userid' => 'privacy:metadata:usage:userid',
            'timecreated' => 'privacy:metadata:usage:timecreated',
        ], 'privacy:metadata:usage');
        $collection->add_external_location_link('anthropic', [
            'messages' => 'privacy:metadata:anthropic:messages',
        ], 'privacy:metadata:anthropic');
        return $collection;
    }

    /**
     * The user context, if the user has chats or usage.
     *
     * @param int $userid The user.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if ($DB->record_exists('local_assistant_convs', ['userid' => $userid]) ||
                $DB->record_exists('local_assistant_usage', ['userid' => $userid])) {
            $contextlist->add_user_context($userid);
        }
        return $contextlist;
    }

    /**
     * Users with data in a user context.
     *
     * @param userlist $userlist The list to fill.
     */
    public static function get_users_in_context(userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if ($context instanceof \context_user && ($DB->record_exists('local_assistant_convs', ['userid' => $context->instanceid]) ||
                $DB->record_exists('local_assistant_usage', ['userid' => $context->instanceid]))) {
            $userlist->add_user($context->instanceid);
        }
    }

    /**
     * Export the user's chats (their text and the assistant's replies) and usage.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_user || $context->instanceid != $userid) {
                continue;
            }
            $chats = [];
            foreach ($DB->get_records('local_assistant_convs', ['userid' => $userid], 'timecreated') as $chat) {
                $texts = [];
                foreach (json_decode($chat->messages) ?: [] as $message) {
                    foreach (is_array($message->content) ? $message->content : [] as $block) {
                        if ($block->type === 'text') {
                            $texts[] = ['role' => $message->role, 'text' => $block->text];
                        }
                    }
                }
                $chats[] = [
                    'courseid' => $chat->courseid,
                    'started' => \core_privacy\local\request\transform::datetime($chat->timecreated),
                    'messages' => $texts,
                ];
            }
            $usage = $DB->count_records('local_assistant_usage', ['userid' => $userid]);
            writer::with_context($context)->export_data([get_string('pluginname', 'local_assistant')],
                (object) ['chats' => $chats, 'api_requests' => $usage]);
        }
    }

    /**
     * Delete everything in a context (only user contexts hold data).
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context instanceof \context_user) {
            self::delete_user($context->instanceid);
        }
    }

    /**
     * Delete one user's data.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && $context->instanceid == $contextlist->get_user()->id) {
                self::delete_user($context->instanceid);
            }
        }
    }

    /**
     * Delete several users' data.
     *
     * @param approved_userlist $userlist Approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if ($userlist->get_context() instanceof \context_user) {
            foreach ($userlist->get_userids() as $userid) {
                if ($userid == $userlist->get_context()->instanceid) {
                    self::delete_user($userid);
                }
            }
        }
    }

    /**
     * Remove a user's chats and usage.
     *
     * @param int $userid The user.
     */
    private static function delete_user(int $userid): void {
        global $DB;
        $DB->delete_records('local_assistant_convs', ['userid' => $userid]);
        $DB->delete_records('local_assistant_usage', ['userid' => $userid]);
    }
}
