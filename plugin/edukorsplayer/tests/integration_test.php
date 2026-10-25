<?php
namespace mod_edukorsplayer;
defined('MOODLE_INTERNAL') || die();
require_once __DIR__ . '/../locallib.php';
require_once __DIR__ . '/../lib.php';
use mod_edukorsplayer\local\library;
use mod_edukorsplayer\local\runtime;

/** Integration tests to run inside the target Moodle installation. */
final class integration_test extends \advanced_testcase {
    public function test_snapshot_and_grade_lifecycle(): void {
        global $DB, $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_user();
        $other = $generator->create_user();
        $generator->enrol_user($student->id, $course->id, 'student');
        $generator->enrol_user($other->id, $course->id, 'student');
        $instance = $generator->create_module('edukorsplayer', ['course' => $course->id]);
        $second = $generator->create_module('edukorsplayer', ['course' => $course->id, 'libraryid' => $instance->libraryid]);
        $original = library::file('snapshot', $instance->id)->get_content();
        $replacement = json_decode($original, true);
        $replacement['info']['title'][0]['text'] = 'Replacement';
        library::write('library', $instance->libraryid, json_encode($replacement));
        $this->assertSame($original, library::file('snapshot', $instance->id)->get_content());
        library::delete($instance->libraryid);
        $this->assertSame($original, library::file('snapshot', $instance->id)->get_content());
        $egf = library::course($instance->id);
        $attempt = runtime::attempt($instance, $student->id, $egf);
        $otherattempt = runtime::attempt($instance, $other->id, $egf);
        $secondattempt = runtime::attempt($second, $student->id, $egf);
        $this->assertNotEquals($attempt->id, $otherattempt->id);
        $this->assertNotEquals($attempt->id, $secondattempt->id);
        foreach ([['sm1','f1',null], ['f1','q1',['objetivo' => 'Aprender']], ['q1','sm2',[1,1]], ['sm2',null,null]] as [$id, $next, $answer]) {
            $state = json_decode($attempt->state, true);
            $state['history'][] = $id;
            $state['currentId'] = $next;
            if ($answer !== null) { $state['answers'][$id] = $answer; }
            $state['vars'] = ['q1.percent' => 100];
            runtime::save($instance, $attempt, $egf, $state, (int)$attempt->revision);
            $attempt = runtime::attempt($instance, $student->id, $egf);
        }
        $this->assertEquals(50, $attempt->grade);
        require_once $CFG->libdir . '/gradelib.php';
        $grades = grade_get_grades($course->id, 'mod', 'edukorsplayer', $instance->id, $student->id);
        $this->assertEquals(50, $grades->items[0]->grades[$student->id]->grade);
        runtime::save($instance, $attempt, $egf, [], (int)$attempt->revision);
        $this->assertEquals(1, $DB->count_records('grade_items', ['itemmodule' => 'edukorsplayer', 'iteminstance' => $instance->id]));
        $this->assertEquals(0, runtime::attempt($instance, $other->id, $egf)->revision);
        edukorsplayer_delete_instance($instance->id);
        $this->assertFalse($DB->record_exists('edukorsplayer_attempt', ['edukorsplayerid' => $instance->id]));
        $this->assertSame($original, library::file('snapshot', $second->id)->get_content());
    }
}
