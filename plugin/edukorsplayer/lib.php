<?php
 defined('MOODLE_INTERNAL') || die();

function edukorsplayer_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO: return true;
        case FEATURE_GRADE_HAS_GRADE: return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS: return true;
        case FEATURE_BACKUP_MOODLE2: return false;
        case FEATURE_MOD_PURPOSE: return MOD_PURPOSE_CONTENT;
        default: return null;
    }
}

function edukorsplayer_add_instance($data, $mform = null) {
    global $DB;
    require_once __DIR__ . '/locallib.php';
    $json = \mod_edukorsplayer\local\library::file('library', (int)$data->libraryid)->get_content();
    [$doc] = \mod_edukorsplayer\local\library::validate($json);
    \mod_edukorsplayer\local\library::validate_grade(new \mod_edukorsplayer\vendor\Course($doc), $data->gradenode);
    $data->timecreated = $data->timemodified = time();
    $data->grade = 100;
    $transaction = $DB->start_delegated_transaction();
    $data->id = $DB->insert_record('edukorsplayer', $data);
    \mod_edukorsplayer\local\library::write('snapshot', $data->id, $json);
    edukorsplayer_grade_item_update($data);
    $transaction->allow_commit();
    return $data->id;
}

function edukorsplayer_update_instance($data, $mform = null) {
    global $DB;
    $old = $DB->get_record('edukorsplayer', ['id' => $data->instance], '*', MUST_EXIST);
    // A course edit must never silently replace the frozen document or grade source.
    $data->id = $old->id;
    $data->libraryid = $old->libraryid;
    $data->gradenode = $old->gradenode;
    $data->grade = 100;
    $data->timemodified = time();
    $DB->update_record('edukorsplayer', $data);
    edukorsplayer_grade_item_update($data);
    return true;
}

function edukorsplayer_delete_instance($id) {
    global $DB;
    if (!$instance = $DB->get_record('edukorsplayer', ['id' => $id])) {
        return false;
    }
    $transaction = $DB->start_delegated_transaction();
    $attemptids = $DB->get_fieldset_select('edukorsplayer_attempt', 'id', 'edukorsplayerid = ?', [$id]);
    if ($attemptids) {
        $DB->delete_records_list('edukorsplayer_node', 'attemptid', $attemptids);
        $DB->delete_records_list('edukorsplayer_call', 'attemptid', $attemptids);
    }
    $DB->delete_records('edukorsplayer_attempt', ['edukorsplayerid' => $id]);
    get_file_storage()->delete_area_files(\context_system::instance()->id, 'mod_edukorsplayer', 'snapshot', $id);
    $DB->delete_records('edukorsplayer', ['id' => $id]);
    edukorsplayer_grade_item_update($instance, 'delete');
    $transaction->allow_commit();
    return true;
}

function edukorsplayer_grade_item_update($instance, $grades = null) {
    global $CFG;
    require_once $CFG->libdir . '/gradelib.php';
    $params = ['itemname' => $instance->name, 'gradetype' => GRADE_TYPE_VALUE, 'grademin' => 0, 'grademax' => 100];
    if ($grades === 'delete') {
        $params['deleted'] = 1;
        $grades = null;
    }
    return grade_update('mod/edukorsplayer', $instance->course, 'mod', 'edukorsplayer', $instance->id, 0, $grades, $params);
}

function edukorsplayer_update_grades($instance, $userid = 0, $nullifnone = true) {
    global $DB;
    $params = ['edukorsplayerid' => $instance->id, 'completed' => 1];
    if ($userid) {
        $params['userid'] = $userid;
    }
    $grades = [];
    foreach ($DB->get_records('edukorsplayer_attempt', $params) as $attempt) {
        $grades[$attempt->userid] = (object)['userid' => $attempt->userid, 'rawgrade' => $attempt->grade,
            'datesubmitted' => $attempt->timemodified];
    }
    if (!$grades && $userid && $nullifnone) {
        $grades[$userid] = (object)['userid' => $userid, 'rawgrade' => null];
    }
    return edukorsplayer_grade_item_update($instance, $grades ?: null);
}
