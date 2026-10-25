<?php
 defined('MOODLE_INTERNAL') || die();
if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configpasswordunmask('mod_edukorsplayer/apikey',
        get_string('apikey', 'mod_edukorsplayer'), get_string('apikey_desc', 'mod_edukorsplayer'), ''));
    foreach (['generationmodel', 'judgemodel'] as $key) {
        $settings->add(new admin_setting_configtext('mod_edukorsplayer/' . $key,
            get_string($key, 'mod_edukorsplayer'), get_string($key . '_desc', 'mod_edukorsplayer'), '', PARAM_TEXT));
    }
    foreach (['maxtokens' => 4096, 'hourlylimit' => 30, 'dailylimit' => 1000] as $key => $value) {
        $settings->add(new admin_setting_configtext('mod_edukorsplayer/' . $key,
            get_string($key, 'mod_edukorsplayer'), '', $value, PARAM_INT));
    }
    $settings->add(new admin_setting_configtext('mod_edukorsplayer/minconfidence',
        get_string('minconfidence', 'mod_edukorsplayer'), '', '0.7', PARAM_FLOAT));
    $settings->add(new admin_setting_heading('mod_edukorsplayer/libraryheading',
        get_string('library', 'mod_edukorsplayer'), html_writer::link(
            new moodle_url('/mod/edukorsplayer/library.php'), get_string('library', 'mod_edukorsplayer'))));
}
