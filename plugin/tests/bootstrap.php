<?php
define('MOODLE_INTERNAL', true);
class invalid_parameter_exception extends RuntimeException {}
class moodle_exception extends RuntimeException {
    public string $errorcode;
    public function __construct($code, $component = '') { $this->errorcode = $code; parent::__construct($code); }
}
function get_config($component) { return (object)['minconfidence' => 0.7, 'judgemodel' => 'typesafe/jev-1.13']; }
require_once __DIR__ . '/../edukorsplayer/locallib.php';
require_once __DIR__ . '/../edukorsplayer/classes/local/state.php';
require_once __DIR__ . '/../edukorsplayer/classes/local/library.php';
