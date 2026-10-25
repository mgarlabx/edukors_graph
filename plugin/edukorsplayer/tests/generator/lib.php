<?php
 defined('MOODLE_INTERNAL') || die();

class mod_edukorsplayer_generator extends testing_module_generator {
    public function create_instance($record = null, ?array $options = null) {
        global $DB;
        require_once __DIR__ . '/../../locallib.php';
        $record = (object)(array)$record;
        if (empty($record->libraryid)) {
            $record->libraryid = $DB->insert_record('edukorsplayer_library', (object)[
                'name' => 'Test EGF', 'warnings' => '[]', 'timecreated' => time(), 'timemodified' => time()]);
            \mod_edukorsplayer\local\library::write('library', $record->libraryid,
                file_get_contents(__DIR__ . '/../fixtures/quiz.egf'));
        }
        $record->gradenode = $record->gradenode ?? 'q1';
        return parent::create_instance($record, $options);
    }
}
