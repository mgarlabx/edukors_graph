<?php
 defined('MOODLE_INTERNAL') || die();
require_once __DIR__ . '/vendor/edukors/course.php';
require_once __DIR__ . '/vendor/edukors/validate.php';
require_once __DIR__ . '/vendor/edukors/ai.php';
require_once __DIR__ . '/classes/local/ai_adapter.php';

/** JSON embedded in HTML must not be able to close a script element. */
function edukorsplayer_json($value): string {
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
}
