<?php
 defined('MOODLE_INTERNAL') || die();
require_once $CFG->dirroot . '/course/moodleform_mod.php';
require_once __DIR__ . '/locallib.php';

class mod_edukorsplayer_mod_form extends moodleform_mod {
    public function definition() {
        global $DB;
        $mform = $this->_form;
        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $this->standard_intro_elements();
        if (empty($this->_instance)) {
            $choices = $DB->get_records_menu('edukorsplayer_library', null, 'name', 'id,name');
            $mform->addElement('select', 'libraryid', get_string('egf', 'mod_edukorsplayer'), [0 => get_string('choose')] + $choices);
            $mform->addRule('libraryid', null, 'required');
            $mform->addElement('text', 'gradenode', get_string('gradenode', 'mod_edukorsplayer'));
            $mform->setType('gradenode', PARAM_ALPHANUM);
            $mform->addRule('gradenode', null, 'required');
            $mform->addHelpButton('gradenode', 'gradenode', 'mod_edukorsplayer');
        } else {
            $mform->addElement('static', 'snapshotnote', '', get_string('snapshotfixed', 'mod_edukorsplayer'));
            $mform->addElement('static', 'gradenode', get_string('gradenode', 'mod_edukorsplayer'));
        }
        $mform->addElement('static', 'graderange', get_string('grade'), '0–100');
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($this->_instance)) {
            try {
                $json = \mod_edukorsplayer\local\library::file('library', (int)($data['libraryid'] ?? 0))->get_content();
                [$doc] = \mod_edukorsplayer\local\library::validate($json);
                \mod_edukorsplayer\local\library::validate_grade(new \mod_edukorsplayer\vendor\Course($doc), $data['gradenode']);
            } catch (\Exception $e) {
                $errors['gradenode'] = $e->getMessage();
            }
        }
        return $errors;
    }
}
