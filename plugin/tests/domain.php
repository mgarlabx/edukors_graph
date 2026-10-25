<?php
require __DIR__ . '/bootstrap.php';
use mod_edukorsplayer\local\state;
use mod_edukorsplayer\local\library;
use mod_edukorsplayer\vendor\Course;
use function mod_edukorsplayer\vendor\ai_judge_read;
use function mod_edukorsplayer\vendor\ai_judge_vars;
$n = 0;
function check($value, string $label) { global $n; if (!$value) { throw new RuntimeException($label); } $n++; }
function rejects(callable $call, string $label) { try { $call(); } catch (Throwable $e) { check(true, $label); return; } throw new RuntimeException($label); }
foreach (glob(__DIR__ . '/../samples/*.egf') as $path) {
    [$doc] = library::validate(file_get_contents($path));
    check(!empty($doc['nodes']), 'Valid ' . basename($path));
}
[$doc] = library::validate(file_get_contents(__DIR__ . '/../samples/moodle-quiz-ai.egf'));
$course = new Course($doc);
library::validate_grade($course, 'q1');
check(true, 'Quiz source dominates terminal');
$public = json_encode($course->withoutPrompts());
check(!str_contains($public, 'Considere o objetivo'), 'Prompt not exposed');
check(str_contains($public, '#edukors:dm1'), 'AI marker present');
$old = state::initial($course, 'pt');
$advance = function(array $old, array $answers = [], array $owned = []) use ($course) {
    $vars = $old['vars'];
    if ($course->nodeType($old['currentId']) === 'quiz') {
        $vars = array_replace($vars, state::quiz($course->node($old['currentId']), $answers[$old['currentId']], true));
    }
    return state::transition($course, $old, array_replace($old, ['history' => [...$old['history'], $old['currentId']],
        'currentId' => $course->nextNodeId($old['currentId'], $vars), 'answers' => array_replace($old['answers'], $answers),
        'vars' => ['q1.percent' => 100, 's1.percent' => 100]]), $owned);
};
rejects(fn() => state::transition($course, $old, [...$old, 'history' => ['sm1','f1','dm1','q1'], 'currentId' => null], []), 'Cannot skip nodes');
$s = $advance($old);
check($s['currentId'] === 'f1', 'First transition');
rejects(fn() => $advance($s), 'Required form enforced');
$s = $advance($s, ['f1' => ['objetivo' => 'Aprender a testar um curso.']]);
check($s['vars']['f1.objetivo'] === 'Aprender a testar um curso.', 'Form variables derived');
rejects(fn() => $advance($s, ['dm1' => 'forged']), 'Cannot forge AI content');
$s = $advance($s, [], ['text' => 'Conteúdo do servidor']);
check($s['answers']['dm1'] === 'Conteúdo do servidor', 'Server AI content wins');
$draft = array_replace($s, ['answers' => array_replace($s['answers'], ['q1' => [1, null]])]);
$s = state::transition($course, $s, $draft, []);
check($s['answers']['q1'] === [1, null], 'Partial quiz saved');
rejects(fn() => $advance($s, ['q1' => [0,1]]), 'Cannot change answered quiz option');
rejects(fn() => $advance($s, ['q1' => [1,null]]), 'Incomplete quiz rejected');
$s = $advance($s, ['q1' => [1,1]]);
check($s['vars']['q1.percent'] === 50 && !isset($s['vars']['s1.percent']), 'Client marks ignored');
$s = $advance($s);
check(state::grade($course, 'q1', $s, null) === 50.0, 'Quiz grade is 50');
check(state::transition($course, $s, $old, []) === $s, 'Completed state immutable');
check(json_decode(json_encode(state::for_player($s)), true) === $s, 'State round trip');
$bad = $doc; $bad['edges'][] = ['from' => 'sm1', 'to' => 'sm2'];
rejects(fn() => library::validate_grade(new Course($bad), 'q1'), 'Reject bypass around grade source');
rejects(fn() => library::validate('{bad'), 'Malformed JSON rejected');
rejects(fn() => library::validate_grade($course, 'sm1'), 'Reading is not grade source');
[$scoredoc] = library::validate(file_get_contents(__DIR__ . '/../samples/moodle-score-ai.egf'));
$scorecourse = new Course($scoredoc); library::validate_grade($scorecourse, 's1');
$content = $scorecourse->node('s1')['content'];
$answer = ['clareza' => ['type' => 'score', 'score' => 1.5, 'confidence' => 0.9,
    'probabilities' => ['0' => 0, '1' => 0.5, '2' => 0.5]]];
$read = ai_judge_read($answer, 'score', $content['items']);
$vars = ai_judge_vars('s1', 'score', $content, $read);
check($vars['s1.percent'] === 75, 'Score probability points yield 75');
$final = ['currentId' => null, 'history' => ['sm1','f1','s1','sm2'], 'answers' => [], 'vars' => ['s1.percent' => 100]];
check(state::grade($scorecourse, 's1', $final, ['judged' => true, 'vars' => $vars]) === 75.0, 'Score uses server verdict');
rejects(fn() => state::grade($scorecourse, 's1', $final, ['judged' => false]), 'No fabricated grade after judge failure');
$answer['clareza']['probabilities']['2'] = 0.7;
rejects(fn() => ai_judge_read($answer, 'score', $content['items']), 'Malformed probabilities rejected');
$read['clareza']['confidence'] = 0.2;
rejects(fn() => ai_judge_vars('s1', 'score', $content, $read), 'Low confidence rejected');
echo "$n domain checks passed.\n";
