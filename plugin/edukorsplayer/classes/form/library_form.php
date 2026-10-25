<?php
namespace mod_edukorsplayer\form;
defined('MOODLE_INTERNAL') || die();
require_once $CFG->libdir . '/formslib.php';

final class library_form extends \moodleform {
    public function definition() {
        $form = $this->_form;
        $form->addElement('hidden', 'id', $this->_customdata['id'] ?? 0);
        $form->setType('id', PARAM_INT);
        $form->addElement('text', 'name', get_string('name'), ['size' => 60]);
        $form->setType('name', PARAM_TEXT);
        $form->addRule('name', null, 'required');
        $form->addRule('name', null, 'maxlength', 255);
        $form->addElement('filepicker', 'egffile', get_string('egf', 'mod_edukorsplayer'), null,
            ['accepted_types' => ['.egf', '.json'], 'maxbytes' => \mod_edukorsplayer\local\library::MAX_BYTES]);
        if (empty($this->_customdata['id'])) { $form->addRule('egffile', null, 'required'); }
        $this->add_action_buttons();
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // moodleform::get_file_content() calls is_validated(). Calling it from
        // validation() re-enters this method indefinitely. Read the filepicker
        // draft directly here; after validation, callers may use get_file_content().
        $content = self::draft_content((int)($data['egffile'] ?? 0));
        if ($content !== false) {
            try { \mod_edukorsplayer\local\library::validate($content); }
            catch (\Exception $e) { $errors['egffile'] = $e->getMessage(); }
        } else if (empty($this->_customdata['id'])) {
            $errors['egffile'] = get_string('required');
        }
        return $errors;
    }

    /** Read a filepicker draft without re-entering moodleform validation. */
    private static function draft_content(int $draftid) {
        global $USER;
        if ($draftid <= 0) {
            return false;
        }
        $files = get_file_storage()->get_area_files(\context_user::instance($USER->id)->id,
            'user', 'draft', $draftid, 'id DESC', false);
        if (!$files) {
            return false;
        }
        $file = reset($files);
        return $file->get_content();
    }
}
