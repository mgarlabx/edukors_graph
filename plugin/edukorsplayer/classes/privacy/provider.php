<?php
namespace mod_edukorsplayer\privacy;
defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\writer;

final class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider, \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('edukorsplayer_attempt', [
            'userid' => 'privacy:userid', 'state' => 'privacy:state', 'grade' => 'privacy:grade',
            'completed' => 'privacy:state', 'timecreated' => 'privacy:time', 'timemodified' => 'privacy:time'], 'privacy:attempt');
        $collection->add_database_table('edukorsplayer_node', ['payload' => 'privacy:payload'], 'privacy:node');
        $collection->add_database_table('edukorsplayer_call', ['userid' => 'privacy:userid',
            'nodeid' => 'privacy:state', 'model' => 'privacy:model', 'success' => 'privacy:state',
            'timecreated' => 'privacy:time'], 'privacy:call');
        $collection->add_external_location_link('openrouter', ['state' => 'privacy:externalstate'], 'privacy:openrouter');
        $collection->add_subsystem_link('core_files', [], 'privacy:files');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx
            JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :level
            JOIN {modules} m ON m.id = cm.module AND m.name = :module
            JOIN {edukorsplayer_attempt} a ON a.edukorsplayerid = cm.instance
            WHERE a.userid = :userid", ['level' => CONTEXT_MODULE, 'module' => 'edukorsplayer', 'userid' => $userid]);
        return $list;
    }

    private static function instance(\context $context): ?int {
        global $DB;
        if ($context->contextlevel !== CONTEXT_MODULE) { return null; }
        $cm = get_coursemodule_from_id('edukorsplayer', $context->instanceid);
        return $cm ? (int)$cm->instance : null;
    }

    public static function get_users_in_context(userlist $userlist) {
        if ($id = self::instance($userlist->get_context())) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {edukorsplayer_attempt} WHERE edukorsplayerid = ?', [$id]);
        }
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            $id = self::instance($context);
            if (!$id) { continue; }
            $attempt = $DB->get_record('edukorsplayer_attempt', ['edukorsplayerid' => $id,
                'userid' => $contextlist->get_user()->id]);
            if ($attempt) {
                writer::with_context($context)->export_data([], (object)[
                    'state' => json_decode($attempt->state), 'grade' => $attempt->grade,
                    'completed' => (bool)$attempt->completed,
                    'nodes' => array_values($DB->get_records('edukorsplayer_node', ['attemptid' => $attempt->id])),
                    'calls' => array_values($DB->get_records('edukorsplayer_call', ['attemptid' => $attempt->id]))]);
            }
        }
    }

    private static function erase(int $id, ?array $userids = null): void {
        global $DB;
        foreach ($DB->get_records('edukorsplayer_attempt', ['edukorsplayerid' => $id]) as $attempt) {
            if ($userids !== null && !in_array((int)$attempt->userid, $userids, true)) { continue; }
            $DB->delete_records('edukorsplayer_node', ['attemptid' => $attempt->id]);
            $DB->delete_records('edukorsplayer_call', ['attemptid' => $attempt->id]);
            $DB->delete_records('edukorsplayer_attempt', ['id' => $attempt->id]);
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($id = self::instance($context)) { self::erase($id); }
    }
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($id = self::instance($context)) { self::erase($id, [(int)$contextlist->get_user()->id]); }
        }
    }
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($id = self::instance($userlist->get_context())) { self::erase($id, array_map('intval', $userlist->get_userids())); }
    }
}
