<?php
define('AJAX_SCRIPT', true);
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/locallib.php';
use mod_edukorsplayer\local\library;
use mod_edukorsplayer\local\runtime;
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$lock = null;
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { throw new invalid_parameter_exception('POST required.'); }
    $cm = get_coursemodule_from_id('edukorsplayer', required_param('id', PARAM_INT), 0, false, MUST_EXIST);
    require_login($cm->course, false, $cm);
    require_capability('mod/edukorsplayer:view', context_module::instance($cm->id));
    if (isguestuser()) { throw new require_login_exception(); }
    $raw = file_get_contents('php://input', false, null, 0, 2097153);
    if (strlen($raw) > 2097152) { throw new invalid_parameter_exception('State exceeds 2 MB.'); }
    $body = json_decode($raw, true, 128, JSON_THROW_ON_ERROR);
    if (!is_array($body) || !confirm_sesskey($body['sesskey'] ?? '')) { throw new moodle_exception('invalidsesskey'); }
    $instance = $DB->get_record('edukorsplayer', ['id' => $cm->instance], '*', MUST_EXIST);
    $egf = library::course($instance->id);
    \core\session\manager::write_close();
    $lock = runtime::lock($instance->id, $USER->id);
    $attempt = runtime::attempt($instance, $USER->id, $egf);
    if (($body['action'] ?? '') === 'save') {
        if (!is_array($body['state'] ?? null) || !is_int($body['revision'] ?? null)) {
            throw new invalid_parameter_exception('Invalid save.');
        }
        $result = runtime::save($instance, $attempt, $egf, $body['state'], $body['revision']);
    } else if (($body['action'] ?? '') === 'ai') {
        if (($body['revision'] ?? null) !== (int)$attempt->revision) { throw new moodle_exception('conflict', 'mod_edukorsplayer'); }
        $result = runtime::ai($instance, $attempt, $egf, clean_param($body['node'] ?? '', PARAM_ALPHANUM));
    } else { throw new invalid_parameter_exception('Unknown action.'); }
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    $conflict = $e instanceof moodle_exception && $e->errorcode === 'conflict';
    http_response_code($conflict ? 409 : 400);
    // Do not send exception traces, prompts, configuration or provider errors to students.
    $message = get_string($conflict ? 'conflict' : 'savefailed', 'mod_edukorsplayer');
    if (($body['action'] ?? '') === 'ai') { $message = get_string('aifailed', 'mod_edukorsplayer'); }
    echo json_encode(['error' => ['message' => $message]]);
} finally {
    if ($lock) { $lock->release(); }
}
