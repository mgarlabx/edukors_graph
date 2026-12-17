<?php
/**
 * Where a student is in a course, and what they have produced.
 *
 * Two records, with different jobs:
 *
 *   progress.state -- the literal mirror of the object the player keeps in
 *       localStorage. It is what lets a student open the course on another
 *       device and carry on from the same step. Written by api/progress.php.
 *
 *   node_state -- this server's own record, one row per node. api/ai.php writes
 *       the generated text here before the student ever sees it, which is what
 *       freezes a dynamic node and what stops a page reload from paying for a
 *       second call. The answers, scores and feedback are derived from the
 *       mirror so the admin can read them without parsing JSON.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/course.php';

/** The state a course starts from, shaped as the player expects it. */
function progress_initial_state(Course $course, string $lang): array
{
    return [
        'lang'             => $lang,
        'isLanguageChosen' => false,
        'currentId'        => $course->firstNodeId(),
        'history'          => [],
        'vars'             => (object) [],
        'answers'          => (object) [],
    ];
}

/** The row for this student and course, created on the first launch. */
function progress_open(int $studentId, array $courseRow, string $lang): array
{
    $row = db_row(
        'SELECT * FROM progress WHERE student_id = ? AND course_uuid = ?',
        [$studentId, $courseRow['course_uuid']]
    );
    if ($row !== null) {
        // A student who was playing an older version keeps their answers, but
        // is moved onto the version now published.
        if ((int) $row['course_id'] !== (int) $courseRow['id']) {
            db_run('UPDATE progress SET course_id = ?, updated_at = ? WHERE id = ?',
                [$courseRow['id'], db_now(), $row['id']]);
            $row['course_id'] = $courseRow['id'];
        }
        return $row;
    }

    $course = Course::fromJson($courseRow['doc']);
    $state  = progress_initial_state($course, $lang);
    $now    = db_now();

    db_run(
        'INSERT INTO progress (student_id, course_uuid, course_id, lang, current_node, percent,
                               state, started_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)',
        [
            $studentId, $courseRow['course_uuid'], $courseRow['id'], $lang,
            $state['currentId'], json_encode($state, JSON_UNESCAPED_UNICODE), $now, $now,
        ]
    );

    return db_row('SELECT * FROM progress WHERE id = ?', [(int) edukors_db()->lastInsertId()]);
}

/** The saved state, as an array the player can read back. */
function progress_state(array $progressRow): array
{
    $state = json_decode((string) $progressRow['state'], true);
    return is_array($state) ? $state : [];
}

/** The saved state, shaped for the player: see progress_for_player(). */
function progress_state_for_player(array $progressRow): array
{
    return progress_for_player(progress_state($progressRow));
}

/**
 * A state shaped for the player: `vars` and `answers` are maps, and an empty
 * PHP array would otherwise be written as [] rather than {}.
 */
function progress_for_player(array $state): array
{
    foreach (['vars', 'answers'] as $key) {
        if (($state[$key] ?? []) === []) {
            $state[$key] = (object) [];
        }
    }
    return $state;
}

/**
 * A state with no student behind it -- the admin's run of a course, or a
 * catalogue visitor's -- checked for shape as a student's is. Only its language
 * and its storage keys are ever read back, but the whole of it is what the page
 * is reseeded from when it is opened again.
 */
function progress_shape(Course $course, array $state): array
{
    $currentId = $state['currentId'] ?? null;
    $lang      = $state['lang'] ?? null;

    return [
        'lang'             => in_array($lang, $course->languages(), true) ? $lang : $course->sourceLanguage(),
        'isLanguageChosen' => (bool) ($state['isLanguageChosen'] ?? false),
        'currentId'        => is_string($currentId) && $course->hasNode($currentId) ? $currentId : null,
        'history'          => array_values(array_filter(
            is_array($state['history'] ?? null) ? $state['history'] : [],
            static fn($id) => is_string($id) && $course->hasNode($id)
        )),
        'vars'             => progress_without_context(is_array($state['vars'] ?? null) ? $state['vars'] : []),
        'answers'          => is_array($state['answers'] ?? null) ? $state['answers'] : [],
    ];
}

/**
 * The storage keys a student has produced, for conditions and prompts.
 *
 * Never a 'ctx.' key: the context is the player's to hand over, and what this
 * server resolves uses its own copy of it. Until this server has a source for
 * the context, that copy is empty, so a prompt or a state that reads a 'ctx.'
 * key gets an empty text, as the schema says of a context not provided.
 */
function progress_vars(array $progressRow): array
{
    $vars = progress_state($progressRow)['vars'] ?? [];
    return progress_without_context(is_array($vars) ? $vars : []);
}

/**
 * The vars without any 'ctx.' key. No node produces one, so a 'ctx.' key that
 * comes back from the browser was written there by the player from the context
 * it was handed, or by someone else; either way this server does not take it.
 */
function progress_without_context(array $vars): array
{
    return array_filter(
        $vars,
        static fn($key) => !is_string($key) || !str_starts_with($key, 'ctx.'),
        ARRAY_FILTER_USE_KEY
    );
}

/**
 * Saves the state the player sent, and keeps node_state in step with it.
 *
 * The state is checked for shape but trusted for content: it is the student's
 * own answers, and the only thing it can spoil is their own progress. What it
 * may never do is decide anything the server decides -- which is why
 * api/ai.php reads the node it may generate from the course, never from here.
 */
function progress_save(array $progressRow, Course $course, array $state): array
{
    $history   = array_values(array_filter(
        is_array($state['history'] ?? null) ? $state['history'] : [],
        static fn($id) => is_string($id) && $course->hasNode($id)
    ));
    $currentId = $state['currentId'] ?? null;
    if (!is_string($currentId) || !$course->hasNode($currentId)) {
        $currentId = null;                       // null is how the player says "finished"
    }
    $lang = is_string($state['lang'] ?? null) ? $state['lang'] : $progressRow['lang'];
    if (!in_array($lang, $course->languages(), true)) {
        $lang = $course->sourceLanguage();
    }

    $clean = [
        'lang'             => $lang,
        'isLanguageChosen' => (bool) ($state['isLanguageChosen'] ?? false),
        'currentId'        => $currentId,
        'history'          => $history,
        'vars'             => progress_own_vars(
            is_array($state['vars'] ?? null) ? $state['vars'] : [],
            $course,
            (int) $progressRow['id']
        ),
        'answers'          => is_array($state['answers'] ?? null) ? $state['answers'] : [],
    ];
    $stored = $clean;
    foreach (['vars', 'answers'] as $key) {
        if ($stored[$key] === []) {
            $stored[$key] = (object) [];
        }
    }

    $percent    = $course->percent($history, $currentId);
    $finished   = $currentId === null && $history !== [];
    $finishedAt = $progressRow['finished_at'];
    if ($finished && $finishedAt === null) {
        $finishedAt = db_now();
    }

    db_run(
        'UPDATE progress SET lang = ?, current_node = ?, percent = ?, state = ?,
                             updated_at = ?, finished_at = ? WHERE id = ?',
        [
            $lang, $currentId, $percent,
            json_encode($stored, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
            db_now(), $finishedAt, $progressRow['id'],
        ]
    );

    progress_sync_nodes((int) $progressRow['id'], $course, $clean);

    return $clean;
}

/**
 * The vars a student is allowed to write down, with the ones they are not
 * replaced by what this server decided.
 *
 * The rest of the mirror is the student's own work, trusted for content because
 * the only thing spoiling it spoils is their own progress. A judgement is not
 * like that: it is a mark, and it is the route through the course. Both were
 * decided here, by ai_judge(), so every key belonging to a judge node is
 * dropped and written back from node_state. A browser that sends itself a
 * better grade is simply not listened to. The same goes for every 'ctx.' key:
 * the context comes from the host, never from the browser.
 */
function progress_own_vars(array $vars, Course $course, int $progressId): array
{
    $vars   = progress_without_context($vars);
    $judges = $course->judgeIds();
    if ($judges === []) {
        return $vars;
    }
    $judges = array_fill_keys($judges, true);

    $mine = [];
    foreach ($vars as $key => $value) {
        $node = is_string($key) ? explode('.', $key, 2)[0] : '';
        if (!isset($judges[$node])) {
            $mine[$key] = $value;
        }
    }

    foreach (progress_verdict_vars($progressId, array_keys($judges)) as $key => $value) {
        $mine[$key] = $value;
    }

    return $mine;
}

/**
 * The keys every judgement of a course produced, as this server wrote them
 * down. One query, because a save happens on every step.
 */
function progress_verdict_vars(int $progressId, array $nodeIds): array
{
    if ($nodeIds === []) {
        return [];
    }
    // Read on every save of a course with a judge, which is before any judgement
    // has had the chance to add the column: without this, a database built
    // before judgements fails every save, the student never reaches the judge,
    // and so the column is never added.
    node_state_ensure_verdict_column();
    $holes = implode(', ', array_fill(0, count($nodeIds), '?'));
    $rows  = db_all(
        "SELECT verdict FROM node_state
         WHERE progress_id = ? AND node_id IN ($holes) AND verdict IS NOT NULL",
        array_merge([$progressId], array_values($nodeIds))
    );

    $vars = [];
    foreach ($rows as $row) {
        $decoded = json_decode((string) $row['verdict'], true);
        if (is_array($decoded) && is_array($decoded['vars'] ?? null)) {
            foreach ($decoded['vars'] as $key => $value) {
                $vars[$key] = $value;
            }
        }
    }
    return $vars;
}

/**
 * Writes the answers of the mirror into node_state, one row per node, so the
 * admin can read a student's writing or quiz without unpacking a JSON blob.
 */
function progress_sync_nodes(int $progressId, Course $course, array $state): void
{
    $answers = $state['answers'] ?? [];
    $vars    = $state['vars'] ?? [];
    if (!is_array($answers)) {
        return;
    }

    // How many times the student has been through each node. It is already in
    // the history, which lists every visit in order, so counting it there is
    // both simpler and right -- a save that changes nothing must not look like
    // another visit.
    $visits = array_count_values(array_filter(
        $state['history'] ?? [],
        static fn($id) => is_string($id)
    ));

    foreach ($answers as $nodeId => $answer) {
        if (!is_string($nodeId) || !$course->hasNode($nodeId)) {
            continue;
        }
        $type = (string) $course->nodeType($nodeId);

        // A dynamic node's answer is the generated text, and a judge node's is
        // the verdict, both of which api/ai.php has already stored. Leave those
        // rows alone except for the count of visits: the server owns them, and
        // what the browser holds is a copy.
        if ($type === 'dynamic-md' || $type === 'dynamic-html' || in_array($type, Course::JUDGE_TYPES, true)) {
            node_state_write($progressId, $nodeId, $type, [
                'visits' => max(1, (int) ($visits[$nodeId] ?? 1)),
            ]);
            continue;
        }

        $score = $vars["$nodeId.score"] ?? null;
        if ($type === 'quiz') {
            $score = $vars["$nodeId.percent"] ?? null;   // the comparable number
        }

        node_state_write($progressId, $nodeId, $type, [
            'answer'   => json_encode($answer, JSON_UNESCAPED_UNICODE),
            'score'    => is_numeric($score) ? (int) round((float) $score) : null,
            'feedback' => isset($vars["$nodeId.feedback"]) ? (string) $vars["$nodeId.feedback"] : null,
            'visits'   => max(1, (int) ($visits[$nodeId] ?? 1)),
        ]);
    }
}

/** Creates or updates one node_state row, leaving columns not named alone. */
function node_state_write(int $progressId, string $nodeId, string $type, array $fields): void
{
    $columns = array_merge(
        ['progress_id' => $progressId, 'node_id' => $nodeId, 'node_type' => $type],
        $fields,
        ['updated_at' => db_now()]
    );

    $names  = implode(', ', array_map('db_column', array_keys($columns)));
    $holes  = implode(', ', array_fill(0, count($columns), '?'));
    $update = [];
    foreach (array_keys($fields) as $name) {
        $column = db_column($name);
        $update[] = "$column = VALUES($column)";
    }
    $update[] = '`updated_at` = VALUES(`updated_at`)';

    db_run(
        "INSERT INTO node_state ($names) VALUES ($holes)
         ON DUPLICATE KEY UPDATE " . implode(', ', $update),
        array_values($columns)
    );
}

/**
 * `node_state.verdict` came with judgements, after the first installations. It
 * is added the first time it is missed, as ai_call's late columns are (see
 * ai.php), so an installation updates itself instead of failing until somebody
 * runs an ALTER by hand. Once per request.
 */
function node_state_ensure_verdict_column(): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $has = (int) db_value(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'node_state' AND COLUMN_NAME = 'verdict'"
    );
    if ($has === 0) {
        db_run('ALTER TABLE node_state ADD COLUMN verdict MEDIUMTEXT NULL AFTER answer');
    }
}

/** One node_state row, or null. */
function node_state_read(int $progressId, string $nodeId): ?array
{
    return db_row(
        'SELECT * FROM node_state WHERE progress_id = ? AND node_id = ?',
        [$progressId, $nodeId]
    );
}
