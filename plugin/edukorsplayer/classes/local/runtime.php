<?php
namespace mod_edukorsplayer\local;
defined('MOODLE_INTERNAL') || die();
require_once __DIR__ . '/../../locallib.php';
require_once __DIR__ . '/../../lib.php';
use mod_edukorsplayer\vendor\Course;

final class runtime {
    public static function lock(int $instance, int $user): \core\lock\lock {
        $factory = \core\lock\lock_config::get_lock_factory('mod_edukorsplayer');
        $lock = $factory->get_lock("$instance:$user", 60);
        if (!$lock) { throw new \moodle_exception('locktimeout'); }
        return $lock;
    }

    /** Caller holds the per-activity/user lock, including across AI calls. */
    public static function attempt(\stdClass $instance, int $userid, Course $course): \stdClass {
        global $DB;
        $key = ['edukorsplayerid' => $instance->id, 'userid' => $userid];
        if (!$record = $DB->get_record('edukorsplayer_attempt', $key)) {
            $record = (object)($key + ['state' => json_encode(state::initial($course, current_language())),
                'revision' => 0, 'completed' => 0, 'grade' => null, 'timecreated' => time(), 'timemodified' => time()]);
            $record->id = $DB->insert_record('edukorsplayer_attempt', $record);
        }
        return $record;
    }

    public static function payload(int $attemptid, string $id, int $visit): ?array {
        global $DB;
        $payload = $DB->get_field('edukorsplayer_node', 'payload', ['attemptid' => $attemptid,
            'nodeid' => $id, 'visit' => $visit]);
        return $payload === false ? null : json_decode($payload, true, 128, JSON_THROW_ON_ERROR);
    }

    public static function visit(Course $course, array $state, string $id): int {
        if (!$course->isJudge($id)) { return 0; }
        return count(array_keys($state['history'], $id, true)) + ($state['currentId'] === $id ? 1 : 0);
    }

    public static function save(\stdClass $instance, \stdClass $attempt, Course $course, array $incoming, int $revision): array {
        global $DB;
        if ($revision !== (int)$attempt->revision) {
            throw new \moodle_exception('conflict', 'mod_edukorsplayer');
        }
        $old = json_decode($attempt->state, true, 128, JSON_THROW_ON_ERROR);
        if (!$attempt->completed) {
            $current = $old['currentId'];
            $owned = self::payload($attempt->id, $current, self::visit($course, $old, $current)) ?? [];
            $new = state::transition($course, $old, $incoming, $owned);
            $grade = null;
            if ($new['currentId'] === null) {
                $verdict = self::payload($attempt->id, $instance->gradenode, self::visit($course, $new, $instance->gradenode));
                $grade = state::grade($course, $instance->gradenode, $new, $verdict);
            }
            $transaction = $DB->start_delegated_transaction();
            $attempt->state = json_encode($new, JSON_THROW_ON_ERROR);
            $attempt->revision++;
            $attempt->timemodified = time();
            $attempt->completed = $new['currentId'] === null ? 1 : 0;
            $attempt->grade = $grade;
            $DB->update_record('edukorsplayer_attempt', $attempt);
            $transaction->allow_commit();
        } else {
            $new = $old;
        }
        // Retry grade delivery even after a previous delivery failed; the attempt is already durable.
        if ($attempt->completed && edukorsplayer_update_grades($instance, $attempt->userid) !== GRADE_UPDATE_OK) {
            throw new \moodle_exception('gradefailed', 'mod_edukorsplayer');
        }
        return ['state' => state::for_player($new), 'revision' => (int)$attempt->revision,
            'completed' => (bool)$attempt->completed, 'grade' => $attempt->grade];
    }

    public static function ai(\stdClass $instance, \stdClass $attempt, Course $course, string $id): array {
        global $DB;
        $state = json_decode($attempt->state, true, 128, JSON_THROW_ON_ERROR);
        if ($attempt->completed || $state['currentId'] !== $id) {
            throw new \invalid_parameter_exception('Only the current step can request AI.');
        }
        $judge = $course->isJudge($id);
        if (!$judge && !in_array($course->nodeType($id), ['dynamic-md', 'dynamic-html'], true)) {
            throw new \invalid_parameter_exception('Invalid AI node.');
        }
        $visit = self::visit($course, $state, $id);
        $payload = self::payload($attempt->id, $id, $visit);
        if ($payload === null) {
            if ($judge) {
                $result = \mod_edukorsplayer\vendor\ai_judge_node($course, $id, $state['vars'], $attempt->id);
                // A source of a grade must be retried on failure rather than quietly producing no grade.
                if (!$result['judged'] && $instance->gradenode === $id) {
                    throw new \moodle_exception('aifailed', 'mod_edukorsplayer');
                }
                $payload = ['judged' => $result['judged'], 'vars' => $result['vars']];
            } else {
                $payload = ['text' => \mod_edukorsplayer\vendor\ai_write_step($course, $id,
                    $state['lang'], $state['vars'], $attempt->id)];
            }
            $DB->insert_record('edukorsplayer_node', (object)['attemptid' => $attempt->id,
                'nodeid' => $id, 'visit' => $visit, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                'timecreated' => time()]);
        }
        $text = $judge ? json_encode(['judged' => $payload['judged'],
            'vars' => (object)\mod_edukorsplayer\vendor\ai_judge_maps($payload['vars'])], JSON_THROW_ON_ERROR) : $payload['text'];
        return ['content' => [['type' => 'text', 'text' => $text]]];
    }
}
