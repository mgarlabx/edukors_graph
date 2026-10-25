<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/locallib.php';
require_once __DIR__ . '/lib.php';
use mod_edukorsplayer\local\library;
use mod_edukorsplayer\local\runtime;
use mod_edukorsplayer\local\state;
$id = required_param('id', PARAM_INT);
$cm = get_coursemodule_from_id('edukorsplayer', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/edukorsplayer:view', $context);
if (isguestuser()) { throw new require_login_exception(); }
$instance = $DB->get_record('edukorsplayer', ['id' => $cm->instance], '*', MUST_EXIST);
$egf = library::course($instance->id);
$lock = runtime::lock($instance->id, $USER->id);
try {
    $attempt = runtime::attempt($instance, $USER->id, $egf);
    if ($attempt->completed) { edukorsplayer_update_grades($instance, $USER->id); }
} finally { $lock->release(); }
$completion = new completion_info($course);
$completion->set_module_viewed($cm);
$state = json_decode($attempt->state, true, 128, JSON_THROW_ON_ERROR);
$scope = 'moodle.' . $instance->id . '.' . $USER->id;
$config = ['scope' => $scope, 'state' => state::for_player($state), 'revision' => (int)$attempt->revision,
    'url' => (new moodle_url('/mod/edukorsplayer/api.php', ['id' => $cm->id]))->out(false),
    'grade' => $attempt->grade === null ? null : (float)$attempt->grade,
    'sesskey' => sesskey(), 'gradeNode' => $instance->gradenode,
    'courseUrl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
    'strings' => []];
foreach (['saving', 'saved', 'savefailed', 'conflict', 'retry', 'backtocourse', 'aifailed'] as $key) {
    $config['strings'][$key] = get_string($key, 'mod_edukorsplayer');
}
$html = file_get_contents(__DIR__ . '/assets/course_player.html');
$open = '<script type="application/json" id="edukors-player-boot">';
$start = strpos($html, $open) + strlen($open);
$end = strpos($html, '</script>', $start);
$html = substr($html, 0, $start) . edukorsplayer_json(['course' => $egf->withoutPrompts(),
    'scope' => $scope, 'lang' => $state['lang']]) . substr($html, $end);
$end = strpos($html, '</script>', $start) + strlen('</script>');
$bridge = '<script type="application/json" id="edukors-server">' . edukorsplayer_json($config) . '</script>' .
    '<script src="' . s((new moodle_url('/mod/edukorsplayer/assets/moodle-bridge.js'))->out(false)) . '"></script>';
$html = substr($html, 0, $end) . $bridge . substr($html, $end);
$html = preg_replace_callback('/<title>.*?<\/title>/s', fn() => '<title>' . s($egf->title($state['lang'])) . '</title>', $html, 1);
$html = str_replace('</head>', '<link rel="stylesheet" href="' .
    s((new moodle_url('/mod/edukorsplayer/assets/moodle.css'))->out(false)) . '"></head>', $html);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-store');
header('Referrer-Policy: same-origin');
header('X-Content-Type-Options: nosniff');
echo $html;
