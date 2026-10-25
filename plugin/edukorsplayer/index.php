<?php
require_once __DIR__ . '/../../config.php';
$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);
$PAGE->set_url('/mod/edukorsplayer/index.php', ['id' => $id]);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('modulenameplural', 'mod_edukorsplayer'));
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_edukorsplayer'));
foreach (get_fast_modinfo($course)->get_instances_of('edukorsplayer') as $cm) {
    if ($cm->uservisible) { echo html_writer::div(html_writer::link($cm->url, format_string($cm->name))); }
}
echo $OUTPUT->footer();
