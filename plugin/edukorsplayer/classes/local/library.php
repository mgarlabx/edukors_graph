<?php
namespace mod_edukorsplayer\local;
defined('MOODLE_INTERNAL') || die();
require_once __DIR__ . '/../../locallib.php';
use mod_edukorsplayer\vendor\Course;
use mod_edukorsplayer\vendor\CourseValidator;

/** File API is the only store of EGF documents. Snapshots are immutable. */
final class library {
    public const MAX_BYTES = 5242880;

    public static function validate(string $json): array {
        if (strlen($json) > self::MAX_BYTES) {
            throw new \invalid_parameter_exception('EGF exceeds 5 MB.');
        }
        try {
            $doc = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \invalid_parameter_exception('Invalid JSON: ' . $e->getMessage());
        }
        $validator = new CourseValidator();
        if (!$validator->validate($doc)) {
            throw new \invalid_parameter_exception(implode("\n", $validator->errors()));
        }
        return [$doc, $validator->warnings()];
    }

    public static function file(string $area, int $id): \stored_file {
        $file = get_file_storage()->get_file(\context_system::instance()->id,
            'mod_edukorsplayer', $area, $id, '/', 'course.egf');
        if (!$file) {
            throw new \moodle_exception('missingegf', 'mod_edukorsplayer');
        }
        return $file;
    }

    public static function course(int $instanceid): Course {
        return Course::fromJson(self::file('snapshot', $instanceid)->get_content());
    }

    public static function write(string $area, int $id, string $json): void {
        $fs = get_file_storage();
        $contextid = \context_system::instance()->id;
        $fs->delete_area_files($contextid, 'mod_edukorsplayer', $area, $id);
        $fs->create_file_from_string(['contextid' => $contextid, 'component' => 'mod_edukorsplayer',
            'filearea' => $area, 'itemid' => $id, 'filepath' => '/', 'filename' => 'course.egf'], $json);
    }

    public static function delete(int $id): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        get_file_storage()->delete_area_files(\context_system::instance()->id, 'mod_edukorsplayer', 'library', $id);
        $DB->delete_records('edukorsplayer_library', ['id' => $id]);
        $transaction->allow_commit();
    }

    /** Grade source must exist, have points and dominate every reachable terminal. */
    public static function validate_grade(Course $course, string $source): void {
        $node = $course->node($source);
        if (!$node || !in_array($node['type'], ['quiz', 'score'], true)) {
            throw new \invalid_parameter_exception('Select a quiz or score node.');
        }
        if ($node['type'] === 'score') {
            $maximum = 0;
            foreach ($node['content']['items'] as $item) {
                if (empty($item['points'])) {
                    throw new \invalid_parameter_exception('Every item in the selected score must define points.');
                }
                $maximum += max($item['points']);
            }
            if ($maximum <= 0) {
                throw new \invalid_parameter_exception('The selected score needs a positive maximum.');
            }
        }
        $queue = [$course->firstNodeId()];
        $seen = [];
        while ($queue) {
            $id = array_pop($queue);
            if ($id === $source || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $edges = $course->edgesFrom($id);
            $fallback = false;
            foreach ($edges as $edge) {
                if (empty($edge['when'])) {
                    $fallback = true;
                }
                $queue[] = $edge['to'];
            }
            if (!$edges || !$fallback) {
                throw new \invalid_parameter_exception('A route can end before the selected grade node: ' . $id);
            }
        }
    }
}
