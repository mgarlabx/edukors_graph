<?php
// Test double only. Never packaged in the plugin.
define('GRADE_TYPE_VALUE', 1);
define('GRADE_UPDATE_OK', 0);
function grade_update($source, $course, $type, $module, $instance, $item, $grades, $params) {
    global $testgrades, $gradefailure;
    if ($gradefailure ?? false) { return 1; }
    foreach ($grades ?? [] as $grade) { $testgrades["$instance:$grade->userid"] = $grade->rawgrade; }
    return 0;
}
