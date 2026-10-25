<?php
namespace mod_edukorsplayer\local;
defined('MOODLE_INTERNAL') || die();
require_once __DIR__ . '/../../locallib.php';
use mod_edukorsplayer\vendor\Course;

/** Pure transition/grade rules shared by production and standalone tests. */
final class state {
    public static function initial(Course $course, string $lang): array {
        return ['lang' => $course->language($lang), 'isLanguageChosen' => false,
            'currentId' => $course->firstNodeId(), 'history' => [], 'vars' => [], 'answers' => []];
    }

    public static function quiz(array $node, $answer, bool $complete): array {
        $items = $node['content']['items'];
        if (!is_array($answer) || !array_is_list($answer) || count($answer) !== count($items)) {
            throw new \invalid_parameter_exception('Invalid quiz answers.');
        }
        $vars = [];
        $score = 0;
        foreach ($items as $i => $item) {
            $option = $answer[$i];
            if ($option === null && !$complete) {
                continue;
            }
            if (!is_int($option) || !isset($item['options'][$option])) {
                throw new \invalid_parameter_exception('Select an option for every quiz question.');
            }
            $chosen = $item['options'][$option];
            $score += !empty($chosen['correct']) ? 1 : 0;
            if (!empty($item['key'])) {
                $vars[$node['id'] . '.' . $item['key']] = $chosen['value'] ?? '';
            }
        }
        $id = $node['id'];
        return $vars + ["$id.score" => $score, "$id.total" => count($items),
            "$id.percent" => (int)round(100 * $score / count($items))];
    }

    private static function answer_vars(array $node, $answer, bool $complete): array {
        $id = $node['id'];
        if ($node['type'] === 'quiz') {
            return self::quiz($node, $answer, $complete);
        }
        if ($node['type'] === 'bool') {
            if (!is_bool($answer)) {
                if (!$complete && $answer === null) { return []; }
                throw new \invalid_parameter_exception('Invalid yes/no answer.');
            }
            return ["$id.answer" => $answer];
        }
        if ($node['type'] !== 'form') { return []; }
        if (!is_array($answer)) {
            throw new \invalid_parameter_exception('Invalid form answer.');
        }
        $vars = [];
        foreach ($node['content']['items'] as $item) {
            $value = $answer[$item['key']] ?? ($item['type'] === 'check' ? [] : '');
            $check = $item['type'] === 'check';
            if (($check && (!is_array($value) || !array_is_list($value))) || (!$check && !is_string($value))) {
                throw new \invalid_parameter_exception('Invalid field value.');
            }
            if ($check && count(array_filter($value, 'is_string')) !== count($value)) {
                throw new \invalid_parameter_exception('Invalid options.');
            }
            $empty = $check ? !$value : trim($value) === '';
            if ($complete && !empty($item['required']) && $empty) {
                throw new \invalid_parameter_exception('Required field: ' . $item['key']);
            }
            if (!$empty && isset($item['options'])) {
                $allowed = array_column($item['options'], 'value');
                foreach ($check ? $value : [$value] as $choice) {
                    if (!in_array($choice, $allowed, true)) {
                        throw new \invalid_parameter_exception('Unknown option.');
                    }
                }
            }
            if ($complete && !$check && !$empty) {
                $words = count(preg_split('/\s+/u', trim($value)));
                if ($words < ($item['min-words'] ?? 0) || $words > ($item['max-words'] ?? PHP_INT_MAX)) {
                    throw new \invalid_parameter_exception('Word limit: ' . $item['key']);
                }
            }
            $vars["$id.{$item['key']}"] = $value;
        }
        return $vars;
    }

    /** The client may answer only its current node; it cannot choose a route or grade. */
    public static function transition(Course $course, array $old, array $incoming, array $owned): array {
        if (!array_key_exists('currentId', $incoming) || !is_array($incoming['history'] ?? null)
            || !is_array($incoming['answers'] ?? null)) {
            throw new \invalid_parameter_exception('Invalid state.');
        }
        $id = $old['currentId'];
        if ($id === null) { return $old; }
        $history = $old['history'];
        $advancing = $incoming['history'] === [...$history, $id];
        if (!$advancing && ($incoming['history'] !== $history || $incoming['currentId'] !== $id)) {
            throw new \invalid_parameter_exception('Invalid transition. Reload this activity.');
        }
        $node = $course->node($id);
        $type = $node['type'];
        $vars = $old['vars'];
        foreach (array_keys($vars) as $key) {
            if (str_starts_with($key, "$id.")) { unset($vars[$key]); }
        }
        $answers = $old['answers'];
        if (in_array($type, Course::JUDGE_TYPES, true)) {
            if ($advancing && !isset($owned['judged'])) {
                throw new \invalid_parameter_exception('Judgement is not available.');
            }
            $vars = array_replace($vars, $owned['vars'] ?? []);
        } else if (in_array($type, ['dynamic-md', 'dynamic-html'], true)) {
            if (isset($owned['text'])) {
                $answers[$id] = $owned['text'];
                $vars["$id.text"] = $owned['text'];
            } else if ($advancing) {
                throw new \invalid_parameter_exception('Generate this step before continuing.');
            }
        } else if (in_array($type, ['quiz', 'form', 'bool'], true)) {
            $answer = $incoming['answers'][$id] ?? null;
            if ($answer !== null || $advancing) {
                // Once a quiz option was answered, it cannot be changed in this visit.
                if ($type === 'quiz' && isset($answers[$id])) {
                    foreach ($answers[$id] as $i => $previous) {
                        if ($previous !== null && ($answer[$i] ?? null) !== $previous) {
                            throw new \invalid_parameter_exception('Quiz answer already recorded.');
                        }
                    }
                }
                $vars = array_replace($vars, self::answer_vars($node, $answer, $advancing));
                $answers[$id] = $answer;
            }
        }
        $next = $advancing ? $course->nextNodeId($id, $vars) : $id;
        if ($advancing && $incoming['currentId'] !== $next) {
            throw new \invalid_parameter_exception('The route differs from the server. Reload this activity.');
        }
        if ($advancing && $next !== null) {
            $nexttype = $course->nodeType($next);
            if (in_array($nexttype, ['quiz', 'form', 'bool', 'choice', 'score', 'noul'], true)) {
                unset($answers[$next]);
            }
        }
        return ['lang' => $course->language($incoming['lang'] ?? $old['lang']),
            'isLanguageChosen' => !empty($incoming['isLanguageChosen']), 'currentId' => $next,
            'history' => $advancing ? [...$history, $id] : $history, 'vars' => $vars, 'answers' => $answers];
    }

    public static function grade(Course $course, string $source, array $state, ?array $verdict): float {
        if ($state['currentId'] !== null || !in_array($source, $state['history'], true)) {
            throw new \invalid_parameter_exception('The grade node must be completed before finishing.');
        }
        if ($course->nodeType($source) === 'quiz') {
            $vars = self::quiz($course->node($source), $state['answers'][$source] ?? null, true);
        } else {
            if (empty($verdict['judged']) || !isset($verdict['vars']["$source.percent"])) {
                throw new \invalid_parameter_exception('The selected score has no valid judgement.');
            }
            $vars = $verdict['vars'];
        }
        return max(0, min(100, (float)$vars["$source.percent"]));
    }

    public static function for_player(array $state): array {
        $state['vars'] = (object)\mod_edukorsplayer\vendor\ai_judge_maps($state['vars']);
        $state['answers'] = (object)$state['answers'];
        return $state;
    }
}
