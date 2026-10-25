<?php
require_once __DIR__ . '/../../config.php';
require_once $CFG->libdir . '/adminlib.php';
require_once __DIR__ . '/locallib.php';
use mod_edukorsplayer\local\library;
require_login();
require_capability('moodle/site:config', context_system::instance());
admin_externalpage_setup('managemodules');
$PAGE->set_url('/mod/edukorsplayer/library.php');
$PAGE->set_title(get_string('library', 'mod_edukorsplayer'));
$id = optional_param('id', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$url = new moodle_url('/mod/edukorsplayer/library.php');
if ($action === 'delete') {
    $record = $DB->get_record('edukorsplayer_library', ['id' => $id], '*', MUST_EXIST);
    if (optional_param('confirm', 0, PARAM_BOOL) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        require_sesskey();
        library::delete($id);
        redirect($url);
    }
    echo $OUTPUT->header();
    $deleteurl = new moodle_url($url, ['id' => $id, 'action' => 'delete', 'confirm' => 1]);
    echo $OUTPUT->confirm(get_string('deleteegf', 'mod_edukorsplayer', format_string($record->name)),
        new single_button($deleteurl, get_string('delete'), 'post'), $url);
    echo $OUTPUT->footer();
    exit;
}
$form = new \mod_edukorsplayer\form\library_form(new moodle_url($url, ['id' => $id]), ['id' => $id]);
if ($id) {
    $form->set_data($DB->get_record('edukorsplayer_library', ['id' => $id], '*', MUST_EXIST));
}
if ($form->is_cancelled()) { redirect($url); }
if ($data = $form->get_data()) {
    require_sesskey();
    $json = $form->get_file_content('egffile');
    $transaction = $DB->start_delegated_transaction();
    $record = (object)['name' => $data->name, 'timemodified' => time()];
    if ($json !== false) {
        [, $warnings] = library::validate($json);
        $record->warnings = json_encode($warnings);
    }
    if ($id) {
        $record->id = $id;
        $DB->update_record('edukorsplayer_library', $record);
    } else {
        if ($json === false) { throw new invalid_parameter_exception('Select an EGF.'); }
        $record->timecreated = time();
        $id = $DB->insert_record('edukorsplayer_library', $record);
    }
    if ($json !== false) { library::write('library', $id, $json); }
    $transaction->allow_commit();
    redirect($url);
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('library', 'mod_edukorsplayer'));
echo $OUTPUT->notification(get_string('libraryhelp', 'mod_edukorsplayer'), 'info');
$table = new html_table();
$table->head = [get_string('name'), get_string('gradenode', 'mod_edukorsplayer'), get_string('warnings', 'mod_edukorsplayer'), get_string('actions')];
foreach ($DB->get_records('edukorsplayer_library', null, 'name') as $record) {
    $course = \mod_edukorsplayer\vendor\Course::fromJson(library::file('library', $record->id)->get_content());
    $nodes = [];
    foreach ($course->nodes() as $node) {
        if (in_array($node['type'], ['quiz', 'score'], true)) { $nodes[] = $node['id'] . ' (' . $node['type'] . ')'; }
    }
    $table->data[] = [format_string($record->name), s(implode(', ', $nodes)),
        s(implode('; ', json_decode($record->warnings, true))),
        html_writer::link(new moodle_url($url, ['id' => $record->id]), get_string('edit')) . ' · ' .
        html_writer::link(new moodle_url($url, ['id' => $record->id, 'action' => 'delete']), get_string('delete'))];
}
echo html_writer::table($table);
echo $OUTPUT->heading($id ? get_string('edit') : get_string('add'), 3);
$form->display();
echo $OUTPUT->footer();
