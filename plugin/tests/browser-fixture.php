<?php
// CLI-only test transport. This file is never included in the installable ZIP.
if (PHP_SAPI !== 'cli') { exit(1); }
require __DIR__ . '/bootstrap.php';
use mod_edukorsplayer\local\state;
use mod_edukorsplayer\local\library;
use mod_edukorsplayer\vendor\Course;
$input = json_decode(stream_get_contents(STDIN), true);
[$doc] = library::validate(file_get_contents(__DIR__ . '/../samples/' . ($input['sample'] ?? 'moodle-quiz-ai.egf')));
$course = new Course($doc);
if ($input['action'] === 'initial') {
    echo json_encode(['course' => $course->withoutPrompts(), 'state' => state::for_player(state::initial($course, 'pt'))]);
} else {
    try {
        $next = state::transition($course, $input['old'], $input['state'], $input['owned'] ?? []);
        $grade = $next['currentId'] === null ? state::grade($course, 'q1', $next, null) : null;
        echo json_encode(['state' => state::for_player($next), 'grade' => $grade]);
    } catch (Throwable $e) { echo json_encode(['error' => $e->getMessage()]); }
}
