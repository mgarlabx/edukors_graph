<?php
namespace mod_edukorsplayer\vendor;
defined('MOODLE_INTERNAL') || die();

/** Adapter for the upstream pure prompt, rubric and result-validation functions. */
function edukors_config(): array {
    $config = get_config('mod_edukorsplayer');
    return [
        'ai' => ['model' => trim($config->generationmodel ?? ''),
            'max_tokens' => max(1, min(32768, (int)($config->maxtokens ?? 4096))),
            'temperature' => 0.4, 'timeout' => 60],
        'judge' => ['model' => trim($config->judgemodel ?? ''), 'strict_model' => true,
            'min_confidence' => max(0, min(1, (float)($config->minconfidence ?? 0.7))), 'timeout' => 60],
    ];
}

function ai_send(array $body, ?int $attemptid, string $node, string $kind, int $timeout, ?string $visitor = null): array {
    $data = moodle_openrouter('https://openrouter.ai/api/v1/chat/completions', $body, $attemptid, $node, $kind);
    $text = $data['choices'][0]['message']['content'] ?? '';
    if (!is_string($text) || trim($text) === '') { throw new AiError('Empty model response.'); }
    return ['text' => trim($text), 'model' => $data['model'] ?? '', 'finish' => $data['choices'][0]['finish_reason'] ?? ''];
}

function ai_decide(array $body, ?int $attemptid, string $node, int $timeout, ?string $visitor = null): array {
    $data = moodle_openrouter('https://openrouter.ai/api/alpha/decisions', $body, $attemptid, $node, 'judge');
    if (!is_string($data['model'] ?? null) || $data['model'] === '') {
        throw new AiError('The decisions response did not identify its model.');
    }
    return ['answers' => is_array($data['answers'] ?? null) ? $data['answers'] : [], 'model' => $data['model']];
}

function moodle_openrouter(string $url, array $body, int $attemptid, string $node, string $kind): array {
    global $CFG, $DB, $USER;
    require_once $CFG->libdir . '/filelib.php';
    $config = get_config('mod_edukorsplayer');
    if (empty($config->apikey) || empty($body['model'])) { throw new AiError('AI is not configured.', 503); }
    $factory = \core\lock\lock_config::get_lock_factory('mod_edukorsplayer');
    $lock = $factory->get_lock('ai-budget', 10);
    if (!$lock) { throw new AiError('AI budget lock timeout.', 503); }
    try {
        $hour = $DB->count_records_select('edukorsplayer_call', 'userid = ? AND timecreated >= ?', [$USER->id, time() - 3600]);
        $day = $DB->count_records_select('edukorsplayer_call', 'timecreated >= ?', [time() - 86400]);
        if ($hour >= max(1, (int)($config->hourlylimit ?? 30)) || $day >= max(1, (int)($config->dailylimit ?? 1000))) {
            throw new AiError('AI request limit reached.', 429);
        }
        // Count failed calls too, reserving budget before leaving the lock.
        $log = (object)['userid' => $USER->id, 'attemptid' => $attemptid, 'nodeid' => $node,
            'kind' => $kind, 'model' => $body['model'], 'success' => 0, 'timecreated' => time()];
        $log->id = $DB->insert_record('edukorsplayer_call', $log);
    } finally { $lock->release(); }
    $curl = new \curl();
    $curl->setHeader(['Authorization: Bearer ' . $config->apikey, 'Content-Type: application/json']);
    $raw = $curl->post($url, json_encode($body, JSON_THROW_ON_ERROR), [
        'CURLOPT_TIMEOUT' => 60, 'CURLOPT_CONNECTTIMEOUT' => 10, 'CURLOPT_FOLLOWLOCATION' => false,
    ]);
    $info = $curl->get_info();
    if ($curl->get_errno() || ($info['http_code'] ?? 0) !== 200) {
        throw new AiError('OpenRouter request failed. HTTP ' . (int)($info['http_code'] ?? 0));
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) { throw new AiError('Invalid OpenRouter response.'); }
    $DB->set_field('edukorsplayer_call', 'success', 1, ['id' => $log->id]);
    return $data;
}
