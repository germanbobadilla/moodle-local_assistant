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

namespace local_assistant\local;

use core_external\external_api;

/**
 * The tools Claude can call, and how each one runs.
 *
 * Every tool runs a Moodle web service function through external_api::call_external_function as
 * the signed-in user, so Moodle's own capability checks decide what each person may see or change.
 * On a course page, a user without local/assistant:manage only gets course tools, with the course
 * fixed to that page (course_id isn't even in the schema Claude sees).
 *
 * Tools that change data never run straight away: they're described from Moodle's own records
 * and wait for the user to click Confirm.
 *
 * @package    local_assistant
 * @copyright  2026 German Bobadilla, MA
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tools {
    /** @var int Tool results longer than this are cut, and Claude is told so. */
    const MAX_RESULT_CHARS = 30000;

    /** @var int The page's course id, or 0 for the site-wide page. */
    private int $courseid;

    /** @var bool Whether this user gets the site-wide tools. */
    private bool $site;

    /**
     * Constructor.
     *
     * @param int $courseid The course the chat is scoped to (0 or SITEID for site-wide).
     */
    public function __construct(int $courseid) {
        $this->courseid = $courseid == SITEID ? 0 : $courseid;
        $this->site = has_capability('local/assistant:manage', \context_system::instance());
    }

    /**
     * Whether course tools ask Claude for a course id (site mode) or use the page's course.
     *
     * @return bool True when the course is fixed to the page.
     */
    public function course_locked(): bool {
        return !$this->site;
    }

    /**
     * The built-in tools, each switched on or off in the plugin settings, and whether each is on by default.
     *
     * @return array name => default on
     */
    public static function builtin_defaults(): array {
        $defaults = array_fill_keys(array_keys(self::builtins()), 1);
        // Off until an admin turns it on.
        $defaults['create_course'] = 0;
        return $defaults;
    }

    /**
     * Every tool this user may use: name => [description, properties, required, write, scope, function, schema].
     * Built-ins switched off in the settings are left out. Extra functions from the settings are added
     * for users with the site-wide tools; for those, "function" is the Moodle function and "schema" its
     * input schema.
     *
     * @return array
     */
    private function catalog(): array {
        $enabled = get_config('local_assistant', 'tools');
        $enabled = $enabled === false ? array_keys(array_filter(self::builtin_defaults())) : explode(',', $enabled);
        $tools = array_intersect_key(self::builtins(), array_flip($enabled));
        if (!$this->site) {
            $tools = array_filter($tools, fn($t) => $t[4] === 'course');
        } else {
            $tools += self::extra_functions();
        }
        if (!\core_component::get_component_directory('local_schedulecoursecopy')) {
            unset($tools['course_copy_jobs']);
        }
        return $tools;
    }

    /**
     * Tools made from the Moodle web service functions listed in the "extra functions" setting.
     *
     * @return array Same shape as catalog().
     */
    private static function extra_functions(): array {
        $tools = [];
        foreach (self::parse_function_list((string) get_config('local_assistant', 'extrafunctions')) as $name) {
            try {
                $info = external_api::external_function_info($name);
            } catch (\Exception $e) {
                continue; // Uninstalled since it was added.
            }
            $schema = self::json_schema($info->parameters_desc);
            $write = ($info->type ?? 'write') !== 'read';
            $description = rtrim(trim(strip_tags($info->description ?? '')) ?: $name, '.') . '.';
            $tools[$name] = [
                $description . ($write ? ' Changes data: the user must confirm before it runs.' : ''),
                [], $schema['required'] ?? [], $write, 'site', $name, $schema,
            ];
        }
        return $tools;
    }

    /**
     * Function names from the setting: one per line, blank lines and # comments ignored.
     *
     * @param string $text The setting value.
     * @return string[]
     */
    public static function parse_function_list(string $text): array {
        $names = [];
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));
            if ($line !== '') {
                $names[] = $line;
            }
        }
        return array_values(array_unique($names));
    }

    /**
     * A Moodle external parameter description as JSON Schema.
     *
     * @param \core_external\external_description $desc The description.
     * @return array
     */
    private static function json_schema(\core_external\external_description $desc): array {
        $schema = [];
        if ($desc instanceof \core_external\external_value) {
            $schema['type'] = match ($desc->type) {
                PARAM_INT => 'integer',
                PARAM_FLOAT, PARAM_LOCALISEDFLOAT => 'number',
                PARAM_BOOL => 'boolean',
                default => 'string',
            };
        } else if ($desc instanceof \core_external\external_multiple_structure) {
            $schema = ['type' => 'array', 'items' => self::json_schema($desc->content)];
        } else if ($desc instanceof \core_external\external_single_structure) {
            $properties = [];
            $required = [];
            foreach ($desc->keys as $key => $child) {
                $properties[$key] = self::json_schema($child);
                if ($child->required == VALUE_REQUIRED) {
                    $required[] = $key;
                }
            }
            $schema = ['type' => 'object', 'properties' => (object) $properties];
            if ($required) {
                $schema['required'] = $required;
            }
        }
        if (!empty($desc->desc)) {
            $schema['description'] = $desc->desc;
        }
        return $schema;
    }

    /**
     * The built-in tools: name => [description, properties, required, write, scope].
     *
     * @return array
     */
    private static function builtins(): array {
        $course = ['course_id' => ['type' => 'integer', 'description' => 'Moodle course id']];
        $user = ['user_id' => ['type' => 'integer', 'description' => 'Moodle user id']];
        return [
            'course_overview' => ['A course: name, short name, dates, and its sections with their activities.',
                $course, ['course_id'], false, 'course'],
            'course_participants' => ['People enrolled in the course, with roles and last access.',
                $course + ['limit' => ['type' => 'integer', 'description' => 'At most this many (default 100)']],
                ['course_id'], false, 'course'],
            'find_enrollable_users' => ['Search users who are not yet enrolled in the course, by name or email, ' .
                'to get their id before enrolling them.',
                $course + ['search' => ['type' => 'string', 'description' => 'Part of a name or email']],
                ['course_id', 'search'], false, 'course'],
            'user_grades' => ["A user's grade items in the course (course total and each graded activity).",
                $course + $user, ['course_id', 'user_id'], false, 'course'],
            'course_completion' => ["Whether a user has completed the course, and each criterion's status.",
                $course + $user, ['course_id', 'user_id'], false, 'course'],
            'enrol_user' => ['Enrol a user in the course with manual enrolment, optionally only between start and end. ' .
                'Dates are ISO 8601 (2026-11-14T08:00) in the user\'s time zone. The user must confirm before it runs.',
                $course + $user + [
                    'role' => ['type' => 'string', 'enum' => ['student', 'teacher', 'editingteacher']],
                    'start' => ['type' => 'string', 'description' => 'ISO date and time, or empty for now'],
                    'end' => ['type' => 'string', 'description' => 'ISO date and time, or empty for no end'],
                ], ['course_id', 'user_id', 'role'], true, 'course'],
            'unenrol_user' => ["Remove a user's manual enrolment from the course. The user must confirm before it runs.",
                $course + $user, ['course_id', 'user_id'], true, 'course'],
            'search_courses' => ['Search courses by words in their full or short name.',
                ['query' => ['type' => 'string']], ['query'], false, 'site'],
            'get_course' => ['One course by its short name (for example b2).',
                ['shortname' => ['type' => 'string']], ['shortname'], false, 'site'],
            'find_users' => ['Exact lookup of users by username, email or idnumber.',
                ['field' => ['type' => 'string', 'enum' => ['username', 'email', 'idnumber']],
                    'values' => ['type' => 'array', 'items' => ['type' => 'string']]],
                ['field', 'values'], false, 'site'],
            'search_users' => ['Search all users by part of their name or email.',
                ['query' => ['type' => 'string']], ['query'], false, 'site'],
            'user_courses' => ['The courses a user is enrolled in, with progress.',
                $user, ['user_id'], false, 'site'],
            'create_user' => ['Create a manual-account user; Moodle generates the password and emails it. ' .
                'Check with find_users first. The user must confirm before it runs.',
                ['username' => ['type' => 'string'], 'firstname' => ['type' => 'string'],
                    'lastname' => ['type' => 'string'], 'email' => ['type' => 'string']],
                ['username', 'firstname', 'lastname', 'email'], true, 'site'],
            'course_categories' => ['All course categories with their ids, to choose where a course goes.',
                [], [], false, 'site'],
            'create_course' => ['Create an empty course. Check get_course first: short names must be unique. ' .
                'The user must confirm before it runs.',
                ['fullname' => ['type' => 'string'], 'shortname' => ['type' => 'string'],
                    'category_id' => ['type' => 'integer', 'description' => 'From course_categories; default category if empty'],
                    'start' => ['type' => 'string', 'description' => 'ISO date, or empty for today'],
                    'end' => ['type' => 'string', 'description' => 'ISO date, or empty for no end date'],
                    'visible' => ['type' => 'boolean', 'description' => 'Shown to students (default false)'],
                    'summary' => ['type' => 'string']],
                ['fullname', 'shortname'], true, 'site'],
            'course_copy_jobs' => ['Scheduled bulk course copies (local_schedulecoursecopy). ' .
                'Empty status means every status except cancelled.',
                ['status' => ['type' => 'string',
                    'enum' => ['', 'scheduled', 'copying', 'ready_to_reveal', 'revealed', 'failed', 'cancelled']],
                    'search' => ['type' => 'string', 'description' => 'Part of the course name']],
                [], false, 'site'],
        ];
    }

    /**
     * Tool definitions for the Messages API.
     *
     * @return array
     */
    public function definitions(): array {
        $defs = [];
        foreach ($this->catalog() as $name => $tool) {
            [$description, $properties, $required, , $scope] = $tool;
            if (isset($tool[6])) {
                $defs[] = ['name' => $name, 'description' => $description, 'input_schema' => $tool[6]];
                continue;
            }
            if ($scope === 'course' && $this->course_locked()) {
                unset($properties['course_id']);
                $required = array_values(array_diff($required, ['course_id']));
            }
            $schema = ['type' => 'object', 'properties' => (object) $properties];
            if ($required) {
                $schema['required'] = $required;
            }
            $defs[] = ['name' => $name, 'description' => $description, 'input_schema' => $schema];
        }
        return $defs;
    }

    /**
     * Whether a tool changes data and needs confirmation.
     *
     * @param string $name Tool name.
     * @return bool
     */
    public function is_write(string $name): bool {
        return !empty($this->catalog()[$name][3]);
    }

    /**
     * Run a read tool, or describe a write tool for the confirm card.
     *
     * @param \stdClass $block The tool_use block.
     * @return array tool_result content as an array, plus 'summary' for write tools that can run.
     */
    public function prepare(\stdClass $block): array {
        try {
            $input = $this->input($block);
            if ($this->is_write($block->name)) {
                return ['summary' => $this->describe($block->name, $input)];
            }
            return $this->result($block->id, $this->run($block->name, $input));
        } catch (\moodle_exception $e) {
            return $this->error($block->id, $e->getMessage());
        }
    }

    /**
     * Run a write tool after the user confirmed it.
     *
     * @param \stdClass $block The tool_use block.
     * @return array tool_result block.
     */
    public function execute_confirmed(\stdClass $block): array {
        try {
            return $this->result($block->id, $this->run($block->name, $this->input($block)));
        } catch (\moodle_exception $e) {
            return $this->error($block->id, $e->getMessage());
        }
    }

    /**
     * A tool_result block for a change the user cancelled.
     *
     * @param \stdClass $block The tool_use block.
     * @return array tool_result block.
     */
    public function declined(\stdClass $block): array {
        return $this->error($block->id, 'The user cancelled this change. It was not made.');
    }

    /**
     * The tool's input as an array, with the page's course filled in and checked.
     *
     * @param \stdClass $block The tool_use block.
     * @return array
     */
    private function input(\stdClass $block): array {
        $catalog = $this->catalog();
        if (!isset($catalog[$block->name])) {
            throw new \moodle_exception('error_unknowntool', 'local_assistant', '', s($block->name));
        }
        $input = json_decode(json_encode($block->input ?? new \stdClass()), true) ?: [];
        if ($catalog[$block->name][4] === 'course') {
            if ($this->course_locked()) {
                $input['course_id'] = $this->courseid;
            }
            $input['course_id'] = (int) ($input['course_id'] ?? 0);
            if ($input['course_id'] <= SITEID) {
                throw new \moodle_exception('error_needcourse', 'local_assistant');
            }
            require_capability('local/assistant:use', \context_course::instance($input['course_id']));
        }
        foreach ($catalog[$block->name][2] as $required) {
            if (!isset($input[$required]) || $input[$required] === '') {
                throw new \moodle_exception('error_missingarg', 'local_assistant', '', $required);
            }
        }
        return $input;
    }

    /**
     * Call a Moodle web service function as the current user.
     *
     * @param string $function Function name.
     * @param array $args Arguments.
     * @return mixed The function's return value.
     */
    private function ws(string $function, array $args) {
        global $PAGE, $COURSE, $SITE;
        // Like external_api::call_external_function, minus its session-key and cookie checks: the
        // chat's own web service request already passed them (and the CLI test has no cookies).
        // Each function still runs validate_context and its capability checks as the current user.
        $info = external_api::external_function_info($function);
        [$page, $course] = [$PAGE, $COURSE];
        $PAGE = new \moodle_page();
        $COURSE = clone($SITE);
        try {
            $params = call_user_func([$info->classname, 'validate_parameters'], $info->parameters_desc, $args);
            $result = call_user_func_array([$info->classname, $info->methodname], array_values($params));
            return $info->returns_desc ? external_api::clean_returnvalue($info->returns_desc, $result) : $result;
        } catch (\moodle_exception $e) {
            throw new \moodle_exception('error_moodle', 'local_assistant', '', $e->getMessage() . " ({$e->errorcode})");
        } catch (\Exception $e) {
            throw new \moodle_exception('error_moodle', 'local_assistant', '', $e->getMessage());
        } finally {
            [$PAGE, $COURSE] = [$page, $course];
        }
    }

    /**
     * Run a tool.
     *
     * @param string $name Tool name.
     * @param array $in Validated input.
     * @return mixed Data for Claude.
     */
    private function run(string $name, array $in) {
        $cid = $in['course_id'] ?? 0;
        $uid = (int) ($in['user_id'] ?? 0);
        switch ($name) {
            case 'course_overview':
                $c = $this->ws('core_course_get_courses_by_field', ['field' => 'id', 'value' => $cid])['courses'][0] ?? null;
                if (!$c) {
                    throw new \moodle_exception('error_nocourse', 'local_assistant', '', $cid);
                }
                $sections = $this->ws('core_course_get_contents', ['courseid' => $cid]);
                return $this->course_row($c) + ['sections' => array_map(fn($s) => [
                    'name' => $s['name'],
                    'visible' => (bool) ($s['visible'] ?? 1),
                    'activities' => array_map(fn($m) => ['cmid' => $m['id'], 'type' => $m['modname'], 'name' => $m['name']],
                        $s['modules'] ?? []),
                ], $sections)];

            case 'course_participants':
                $users = $this->ws('core_enrol_get_enrolled_users', ['courseid' => $cid, 'options' => [
                    ['name' => 'limitnumber', 'value' => min((int) ($in['limit'] ?? 100), 500)],
                    ['name' => 'userfields', 'value' => 'id,username,fullname,email,roles,lastcourseaccess'],
                ]]);
                return array_map(fn($u) => [
                    'id' => $u['id'], 'username' => $u['username'] ?? null, 'fullname' => $u['fullname'],
                    'email' => $u['email'] ?? null, 'roles' => array_column($u['roles'] ?? [], 'shortname'),
                    'last_course_access' => $this->when($u['lastcourseaccess'] ?? 0),
                ], $users);

            case 'find_enrollable_users':
                $users = $this->ws('core_enrol_get_potential_users', ['courseid' => $cid,
                    'enrolid' => $this->manual_instance($cid)->id, 'search' => $in['search'],
                    'searchanywhere' => true, 'page' => 0, 'perpage' => 20]);
                return array_map(
                    fn($u) => ['id' => $u['id'], 'fullname' => $u['fullname'], 'email' => $u['email'] ?? null],
                    $users
                );

            case 'user_grades':
                $result = $this->ws('gradereport_user_get_grade_items', ['courseid' => $cid, 'userid' => $uid]);
                return array_map(fn($i) => [
                    'item' => $i['itemname'] ?: ($i['itemtype'] === 'course' ? 'Course total' : $i['itemtype']),
                    'grade' => $i['gradeformatted'] ?? null, 'max' => $i['grademax'] ?? null,
                    'percentage' => $i['percentageformatted'] ?? null, 'graded' => $this->when($i['gradedategraded'] ?? 0),
                ], $result['usergrades'][0]['gradeitems'] ?? []);

            case 'course_completion':
                $status = $this->ws('core_completion_get_course_completion_status',
                    ['courseid' => $cid, 'userid' => $uid])['completionstatus'];
                return ['completed' => $status['completed'], 'criteria' => array_map(fn($c) => [
                    'type' => $c['title'], 'status' => $c['status'], 'complete' => $c['complete'],
                ], $status['completions'] ?? [])];

            case 'enrol_user':
                [$start, $end] = [$this->unix($in['start'] ?? ''), $this->unix($in['end'] ?? '')];
                $this->ws('enrol_manual_enrol_users', ['enrolments' => [[
                    'roleid' => $this->role_id($in['role']), 'userid' => $uid, 'courseid' => $cid,
                    'timestart' => $start, 'timeend' => $end,
                ]]]);
                return ['enrolled' => true, 'start' => $this->when($start), 'end' => $this->when($end)];

            case 'unenrol_user':
                $this->ws('enrol_manual_unenrol_users', ['enrolments' => [['userid' => $uid, 'courseid' => $cid]]]);
                return ['unenrolled' => true];

            case 'search_courses':
                $result = $this->ws('core_course_search_courses', ['criterianame' => 'search',
                    'criteriavalue' => $in['query'], 'perpage' => 20]);
                return array_map(fn($c) => $this->course_row($c), $result['courses']);

            case 'get_course':
                $c = $this->ws('core_course_get_courses_by_field', ['field' => 'shortname', 'value' => $in['shortname']]);
                if (empty($c['courses'])) {
                    throw new \moodle_exception('error_nocourse', 'local_assistant', '', s($in['shortname']));
                }
                return $this->course_row($c['courses'][0]);

            case 'find_users':
                $users = $this->ws('core_user_get_users_by_field', ['field' => $in['field'], 'values' => (array) $in['values']]);
                return array_map(fn($u) => $this->user_row($u), $users);

            case 'search_users':
                $result = $this->ws('core_user_search_identity', ['query' => $in['query']]);
                return array_map(fn($u) => ['id' => $u['id'], 'fullname' => $u['fullname'],
                    'details' => array_column($u['extrafields'] ?? [], 'value')], $result['list'] ?? []);

            case 'user_courses':
                $courses = $this->ws('core_enrol_get_users_courses', ['userid' => $uid, 'returnusercount' => false]);
                return array_map(fn($c) => $this->course_row($c) + ['progress' => $c['progress'] ?? null,
                    'completed' => $c['completed'] ?? null], $courses);

            case 'create_user':
                $created = $this->ws('core_user_create_users', ['users' => [[
                    'username' => \core_text::strtolower($in['username']), 'firstname' => $in['firstname'],
                    'lastname' => $in['lastname'], 'email' => $in['email'], 'createpassword' => 1, 'auth' => 'manual',
                ]]]);
                return ['created' => true, 'id' => $created[0]['id'], 'username' => $created[0]['username']];

            case 'course_copy_jobs':
                $result = $this->ws('local_schedulecoursecopy_get_jobs',
                    ['status' => $in['status'] ?? '', 'search' => $in['search'] ?? '']);
                return ['total' => $result['total'],
                    'counts' => array_column($result['counts'], 'count', 'status'),
                    'jobs' => array_map(fn($j) => [
                        'id' => $j['id'], 'shortname' => $j['shortname'], 'fullname' => $j['fullname'],
                        'status' => $j['status'], 'category' => $j['categorypath'], 'courseid' => $j['courseid'],
                        'copy_date' => $this->when($j['scheduledate']), 'start' => $this->when($j['startdate']),
                        'failure' => $j['failurereason'] ?: null,
                    ], $result['jobs'])];

            case 'course_categories':
                return array_map(fn($c) => ['id' => $c['id'], 'name' => $c['name'], 'parent' => $c['parent'],
                    'courses' => $c['coursecount']], $this->ws('core_course_get_categories', ['addsubcategories' => true]));

            case 'create_course':
                $created = $this->ws('core_course_create_courses', ['courses' => [$this->new_course($in)]]);
                $id = $created[0]['id'];
                return ['created' => true, 'id' => $id, 'shortname' => $created[0]['shortname'],
                    'url' => (new \moodle_url('/course/view.php', ['id' => $id]))->out(false)];
        }
        $function = $this->catalog()[$name][5] ?? null;
        if ($function) {
            return $this->ws($function, $in);
        }
        throw new \moodle_exception('error_unknowntool', 'local_assistant', '', s($name));
    }

    /**
     * Describe a change for the confirm card, from Moodle's own records (never from Claude's wording).
     *
     * @param string $name Tool name.
     * @param array $in Validated input.
     * @return string Plain text.
     */
    private function describe(string $name, array $in): string {
        global $DB;
        if ($function = $this->catalog()[$name][5] ?? null) {
            // A function added in the settings: show exactly what will be sent.
            return get_string('confirm_function', 'local_assistant', (object) ['function' => $function,
                'args' => json_encode($in, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        if ($name === 'create_course') {
            $course = $this->new_course($in);
            if ($DB->record_exists('course', ['shortname' => $course['shortname']])) {
                throw new \moodle_exception('error_shortnameexists', 'local_assistant', '', s($course['shortname']));
            }
            return get_string('confirm_create_course', 'local_assistant', (object) [
                'fullname' => $course['fullname'], 'shortname' => $course['shortname'],
                'category' => \core_course_category::get($course['categoryid'])->get_formatted_name(),
                'start' => userdate($course['startdate'], get_string('strftimedate', 'langconfig')),
                'end' => $course['enddate'] ? userdate($course['enddate'], get_string('strftimedate', 'langconfig'))
                    : get_string('confirm_noend', 'local_assistant'),
                'visible' => get_string($course['visible'] ? 'show' : 'hide'),
            ]);
        }
        if ($name === 'create_user') {
            if ($DB->record_exists('user', ['username' => \core_text::strtolower($in['username']), 'deleted' => 0])) {
                throw new \moodle_exception('error_usernameexists', 'local_assistant', '', s($in['username']));
            }
            return get_string('confirm_create_user', 'local_assistant', (object) [
                'username' => \core_text::strtolower($in['username']),
                'name' => $in['firstname'] . ' ' . $in['lastname'], 'email' => $in['email']]);
        }
        $course = $DB->get_record('course', ['id' => $in['course_id']], 'id, fullname, shortname', MUST_EXIST);
        $user = $DB->get_record('user', ['id' => (int) $in['user_id'], 'deleted' => 0]);
        if (!$user) {
            throw new \moodle_exception('error_nouser', 'local_assistant', '', (int) $in['user_id']);
        }
        $this->manual_instance($course->id);
        $a = (object) ['user' => fullname($user) . " ({$user->username})",
            'course' => format_string($course->fullname) . " ({$course->shortname})"];
        if ($name === 'unenrol_user') {
            return get_string('confirm_unenrol_user', 'local_assistant', $a);
        }
        [$start, $end] = [$this->unix($in['start'] ?? ''), $this->unix($in['end'] ?? '')];
        if ($start && $end && $end <= $start) {
            throw new \moodle_exception('error_enddate', 'local_assistant');
        }
        $a->role = role_get_name($DB->get_record('role', ['id' => $this->role_id($in['role'])]));
        $text = get_string('confirm_enrol_user', 'local_assistant', $a);
        if ($start || $end) {
            $text .= ' ' . get_string('confirm_dates', 'local_assistant', (object) [
                'start' => $start ? userdate($start) : get_string('now'),
                'end' => $end ? userdate($end) : get_string('confirm_noend', 'local_assistant')]);
        }
        return $text;
    }

    /**
     * The create_course input as core_course_create_courses expects it.
     *
     * @param array $in Validated input.
     * @return array
     */
    private function new_course(array $in): array {
        $categoryid = (int) ($in['category_id'] ?? 0) ?: \core_course_category::get_default()->id;
        \core_course_category::get($categoryid); // Throws if it doesn't exist.
        $start = $this->unix($in['start'] ?? '') ?: usergetmidnight(time());
        $end = $this->unix($in['end'] ?? '');
        if ($end && $end <= $start) {
            throw new \moodle_exception('error_enddate', 'local_assistant');
        }
        return ['fullname' => trim($in['fullname']), 'shortname' => trim($in['shortname']), 'categoryid' => $categoryid,
            'startdate' => $start, 'enddate' => $end, 'visible' => (int) !empty($in['visible']),
            'summary' => $in['summary'] ?? '', 'summaryformat' => FORMAT_HTML];
    }

    /**
     * The course's manual enrolment instance.
     *
     * @param int $courseid Course id.
     * @return \stdClass
     */
    private function manual_instance(int $courseid): \stdClass {
        global $DB;
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual', 'status' => ENROL_INSTANCE_ENABLED]);
        if (!$instance) {
            throw new \moodle_exception('error_nomanual', 'local_assistant');
        }
        return $instance;
    }

    /**
     * Role id from its short name.
     *
     * @param string $shortname student, teacher or editingteacher.
     * @return int
     */
    private function role_id(string $shortname): int {
        global $DB;
        $id = $DB->get_field('role', 'id', ['shortname' => $shortname]);
        if (!$id) {
            throw new \moodle_exception('error_norole', 'local_assistant', '', s($shortname));
        }
        return (int) $id;
    }

    /**
     * ISO date to Unix time in the user's time zone; empty is 0 (not set).
     *
     * @param string $value For example 2026-11-14T08:00.
     * @return int
     */
    private function unix(string $value): int {
        if (trim($value) === '') {
            return 0;
        }
        try {
            return (new \DateTimeImmutable($value, \core_date::get_user_timezone_object()))->getTimestamp();
        } catch (\Exception $e) {
            throw new \moodle_exception('error_baddate', 'local_assistant', '', s($value));
        }
    }

    /**
     * Unix time to ISO 8601 in the user's time zone; 0 means not set.
     *
     * @param int|null $time Unix time.
     * @return string|null
     */
    private function when(?int $time): ?string {
        return $time ? (new \DateTimeImmutable('@' . $time))->setTimezone(\core_date::get_user_timezone_object())
            ->format('Y-m-d\TH:i P') : null;
    }

    /**
     * The fields of a course worth showing.
     *
     * @param array $c Course from a web service.
     * @return array
     */
    private function course_row(array $c): array {
        return ['id' => $c['id'], 'shortname' => $c['shortname'] ?? null,
            'fullname' => $c['fullname'] ?? ($c['displayname'] ?? null), 'visible' => (bool) ($c['visible'] ?? 1),
            'start' => $this->when($c['startdate'] ?? 0), 'end' => $this->when($c['enddate'] ?? 0),
            'url' => (new \moodle_url('/course/view.php', ['id' => $c['id']]))->out(false)];
    }

    /**
     * The fields of a user worth showing.
     *
     * @param array $u User from a web service.
     * @return array
     */
    private function user_row(array $u): array {
        return ['id' => $u['id'], 'username' => $u['username'] ?? null, 'fullname' => $u['fullname'] ?? null,
            'email' => $u['email'] ?? null, 'suspended' => (bool) ($u['suspended'] ?? 0),
            'lastaccess' => $this->when($u['lastaccess'] ?? 0),
            'url' => (new \moodle_url('/user/profile.php', ['id' => $u['id']]))->out(false)];
    }

    /**
     * A successful tool_result block.
     *
     * @param string $id tool_use id.
     * @param mixed $data Result data.
     * @return array
     */
    private function result(string $id, $data): array {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (\core_text::strlen($json) > self::MAX_RESULT_CHARS) {
            $json = \core_text::substr($json, 0, self::MAX_RESULT_CHARS) .
                '... [truncated: the result was too long. Ask for fewer items or a narrower search.]';
        }
        return ['type' => 'tool_result', 'tool_use_id' => $id, 'content' => $json];
    }

    /**
     * A failed tool_result block.
     *
     * @param string $id tool_use id.
     * @param string $message What went wrong.
     * @return array
     */
    private function error(string $id, string $message): array {
        return ['type' => 'tool_result', 'tool_use_id' => $id, 'content' => $message, 'is_error' => true];
    }
}
