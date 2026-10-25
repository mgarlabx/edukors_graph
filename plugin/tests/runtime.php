<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/../edukorsplayer/classes/local/runtime.php';
use mod_edukorsplayer\local\runtime;
use mod_edukorsplayer\vendor\Course;
function current_language() { return 'pt'; }
class test_dml {
    public array $tables = [];
    public function get_record($table, $key) {
        foreach ($this->tables[$table] ?? [] as $r) {
            if (count(array_diff_assoc($key, (array)$r)) === 0) { return clone $r; }
        }
        return false;
    }
    public function insert_record($table, $r) {
        $r = clone $r;
        $r->id = count($this->tables[$table] ?? []) + 1;
        $this->tables[$table][$r->id] = $r;
        return $r->id;
    }
    public function update_record($table, $r) { $this->tables[$table][$r->id] = clone $r; }
    public function get_field($table, $field, $key) { $r = $this->get_record($table, $key); return $r ? $r->$field : false; }
    public function get_records($table, $key) {
        return array_filter($this->tables[$table] ?? [], fn($r) => count(array_diff_assoc($key, (array)$r)) === 0);
    }
    public function start_delegated_transaction() { return new class { public function allow_commit() {} }; }
}
$DB = new test_dml();
$CFG = (object)['libdir' => __DIR__ . '/moodle-stubs'];
$testgrades = [];
$course = Course::fromJson(file_get_contents(__DIR__ . '/../samples/moodle-quiz-offline.egf'));
$instance = (object)['id' => 10, 'course' => 42, 'name' => 'Test', 'gradenode' => 'q1'];
$a = runtime::attempt($instance, 101, $course);
$b = runtime::attempt($instance, 102, $course);
$instance2 = clone $instance; $instance2->id = 11;
$c = runtime::attempt($instance2, 101, $course);
if (count(array_unique([$a->id, $b->id, $c->id])) !== 3) { throw new Exception('Isolation failed'); }
if (runtime::attempt($instance, 101, $course)->id !== $a->id) { throw new Exception('Duplicate attempt'); }
foreach ([['sm1','f1',null], ['f1','q1',['objetivo' => 'Aprender']], ['q1','sm2',[1,1]], ['sm2',null,null]] as [$id, $next, $answer]) {
    $s = json_decode($a->state, true);
    $s['history'][] = $id; $s['currentId'] = $next;
    if ($answer !== null) { $s['answers'][$id] = $answer; }
    $s['vars'] = ['q1.percent' => 100];
    $out = runtime::save($instance, $a, $course, $s, (int)$a->revision);
    $a = runtime::attempt($instance, 101, $course);
}
if (!$a->completed || $testgrades['10:101'] !== 50.0) { throw new Exception('Grade persistence'); }
$oldgrade = $testgrades;
runtime::save($instance, $a, $course, json_decode($a->state, true), (int)$a->revision);
if ($testgrades !== $oldgrade || count($testgrades) !== 1) { throw new Exception('Non-idempotent grade'); }
if (runtime::attempt($instance, 102, $course)->revision !== 0 || runtime::attempt($instance2, 101, $course)->revision !== 0) {
    throw new Exception('Cross-user/activity state leak');
}
try { runtime::save($instance, $a, $course, [], 0); throw new Exception('Revision conflict not detected'); }
catch (moodle_exception $e) { if ($e->errorcode !== 'conflict') { throw $e; } }
$gradefailure = true;
try { runtime::save($instance, $a, $course, [], (int)$a->revision); throw new Exception('Grade failure swallowed'); }
catch (moodle_exception $e) { if ($e->errorcode !== 'gradefailed') { throw $e; } }
$gradefailure = false;
runtime::save($instance, $a, $course, [], (int)$a->revision);
if ($testgrades !== $oldgrade) { throw new Exception('Grade retry changed result'); }
// Cached content survives a new session; calling AI must not hit a provider.
$dynamic = Course::fromJson(file_get_contents(__DIR__ . '/../samples/moodle-quiz-ai.egf'));
$s = json_decode($b->state, true); $s['currentId'] = 'dm1'; $b->state = json_encode($s);
$DB->insert_record('edukorsplayer_node', (object)['attemptid' => $b->id, 'nodeid' => 'dm1', 'visit' => 0,
    'payload' => json_encode(['text' => 'Frozen AI result'])]);
if (runtime::ai($instance, $b, $dynamic, 'dm1')['content'][0]['text'] !== 'Frozen AI result') { throw new Exception('AI cache'); }
echo "Runtime checks passed: separate users/activities, resume, server grade, idempotency, stale revisions, grade retry, cached AI.\n";
