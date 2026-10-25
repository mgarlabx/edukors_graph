<?php
declare(strict_types=1);
namespace mod_edukorsplayer\vendor;
defined('MOODLE_INTERNAL') || die();
use \RuntimeException;
class AiError extends RuntimeException
{
    public function __construct(string $message, private int $status = 502)
    {
        parent::__construct($message);
    }

    public function status(): int { return $this->status; }
}

/**
 * Runs the prompt of a dynamic node and returns the text.
 *
 * The result is written to node_state before it is returned, which is what
 * freezes it: a student who comes back to the node, on this or on any other
 * device, is shown the same content, and a reload never pays for a second call.
 */
function ai_write_step(
    Course $course, string $nodeId, string $lang, array $vars, ?int $progressId, ?string $visitor = null
): string {
    $node = $course->node($nodeId);
    $type = $node === null ? '' : (string) ($node['type'] ?? '');
    if ($type !== 'dynamic-md' && $type !== 'dynamic-html') {
        throw new AiError("node $nodeId is not a node the AI writes", 400);
    }

    // A language whose prompt was left blank runs the prompt of another one.
    $written = array_values(array_filter(
        (array) ($node['content']['prompt'] ?? []),
        fn($e) => is_array($e) && trim((string) ($e['text'] ?? '')) !== ''
    ));
    $prompt = Course::localize($written, $lang);
    if (trim($prompt) === '') {
        throw new AiError("node $nodeId has no prompt", 400);
    }
    $prompt = Course::resolveStorage($prompt, $vars);

    // `from` names the judgement this step explains. The judgement is handed
    // over whole -- what was judged, the level reached, the scale it was
    // reached on and how the weight fell across it -- because the prompt only
    // says how to write it up. It must not judge again, and a second opinion
    // that disagreed with the number routing the student would be worse than
    // no comment at all.
    $judge = $course->node((string) ($node['content']['from'] ?? ''));
    if ($judge !== null) {
        $prompt .= "\n\n" . ai_judgement_block($judge, $vars);
    }

    return ai_call($course->systemPrompt(), $prompt, $lang, $progressId, $nodeId, 'generate', $visitor);
}

/**
 * A judgement as the node that writes from it receives it.
 *
 * A literal port of `Ai.judgement` in assets/course_player.html: the preview
 * player builds this in the browser, this server builds it here, and a course
 * must read the same either way. Anything changed here must be changed there.
 */
function ai_judgement_block(array $judge, array $vars): string
{
    $id      = (string) ($judge['id'] ?? '');
    $content = $judge['content'] ?? [];
    $lines   = [
        '--- THE JUDGEMENT ALREADY MADE ---',
        '',
        'This was decided by a separate model against the scale written below. '
            . 'It is settled: explain it, do not revisit it.',
        '',
        'What was judged:',
    ];

    foreach (($content['state'] ?? []) as $field => $value) {
        $text = is_array($value) ? implode(', ', $value) : (string) $value;
        $lines[] = "  $field: " . Course::resolveStorage($text, $vars);
    }

    foreach (($content['items'] ?? []) as $item) {
        $key   = (string) ($item['key'] ?? '');
        $value = $vars["$id.$key"] ?? null;
        if ($value === null) {
            continue;
        }
        $lines[] = '';
        $lines[] = "Question \"$key\": " . (string) ($item['instructions'] ?? '');

        // A score is shown on its own scale, in the words the author wrote for
        // each level -- read from the node, which has them -- with the weight
        // the judgement put on each, kept under a key of the player's own.
        $criteria = $item['criteria'] ?? null;
        $scale    = ($judge['type'] ?? '') === 'score' && is_array($criteria) && array_is_list($criteria)
            ? $criteria
            : null;
        $spread   = $vars["$id.$key" . AI_JUDGE_SPREAD] ?? null;
        if ($scale !== null) {
            $lines[] = "  Level reached: " . ai_judge_number($value)
                     . ' on a scale of 0 to ' . (count($scale) - 1);
            foreach ($scale as $level => $text) {
                $weight  = is_array($spread) ? ($spread[(string) $level] ?? null) : null;
                $share   = $weight === null ? '' : '  (' . round(100 * (float) $weight) . '% of the weight)';
                $nearest = round((float) $value) == (float) $level ? '  <- nearest level' : '';
                $lines[] = "    $level - $text$share$nearest";
            }
        } else {
            $lines[] = '  Answer: ' . ai_judge_number($value);
        }

        $points = $vars["$id.$key-points"] ?? null;
        if ($points !== null) {
            $lines[] = '  Points: ' . ai_judge_number($points);
        }
        $confidence = $vars["$id.$key-confidence"] ?? null;
        if ($confidence !== null) {
            $lines[] = '  How sure the model is: ' . ai_judge_number($confidence);
        }
    }

    $total = $vars["$id.total"] ?? null;
    if ($total !== null) {
        $lines[] = '';
        $lines[] = 'Total: ' . ai_judge_number($total) . ' points ('
                 . ai_judge_number($vars["$id.percent"] ?? 0) . '% of the highest possible)';
    }

    return implode("\n", $lines);
}

/**
 * A number as JavaScript prints it, because the other half of this pair is
 * JavaScript: 1.43 stays 1.43, and 143.0 is "143", not "143.00".
 */
function ai_judge_number($value): string
{
    if (is_bool($value))  { return $value ? 'true' : 'false'; }
    if (!is_numeric($value)) { return (string) $value; }
    $number = (float) $value;
    return (string) ($number == (int) $number ? (int) $number : $number);
}

// ---------------------------------------------------------------------------
// Judgements -- the choice, score and noul nodes
// ---------------------------------------------------------------------------

/**
 * A judgement that did not happen.
 *
 * Not an error, and never shown to anybody: every judge node is required to
 * carry an unconditional edge precisely so that this has somewhere to go. The
 * message says why, and is kept with the node so an author can read it.
 */
final class AiNotJudged extends RuntimeException {}

/**
 * Where a score keeps the weight its judgement put on each level.
 *
 * Not a key of the schema, and it cannot be taken for one: a question's key is
 * lowercase letters, digits and hyphens, so no course can name, compare or
 * collide with "s1.evidence~spread". It is kept for the node that writes from
 * the judgement, which shows every level with its share of the weight (see
 * ai_judgement_block()). It still begins with the node's id and a dot, and that
 * is what makes it travel with the node's other keys: the player drops them all
 * when the node is visited again, and progress_own_vars() writes them all back
 * from node_state, whatever a browser sent.
 */
const AI_JUDGE_SPREAD = '~spread';

/**
 * Judges a node and returns the storage keys it produced.
 *
 * @return array{judged:bool,vars:array,reason:?string}
 */
function ai_judge_node(
    Course $course, string $nodeId, array $vars, ?int $progressId, ?string $visitor = null
): array {
    $node = $course->node($nodeId);
    $type = $node === null ? '' : (string) ($node['type'] ?? '');
    if (!in_array($type, Course::JUDGE_TYPES, true)) {
        throw new AiError("node $nodeId is not a node the AI judges", 400);
    }

    $content = $node['content'] ?? [];
    $items   = is_array($content['items'] ?? null) ? $content['items'] : [];
    $verdict = ['node' => $nodeId, 'type' => $type, 'at' => gmdate('Y-m-d H:i:s')];

    try {
        $model = ai_judge_model();
        $state = ai_judge_state($content, $vars);

        $verdict['model'] = $model;
        $verdict['state'] = $state;

        // Once, and never asked twice. A decisions model answers in types
        // rather than in prose, so an answer that cannot be read is not a
        // wording to be repaired by saying it differently -- it is a model
        // that did not answer the question the author wrote.
        $answers = ai_judge_ask(
            ai_judge_body($type, $items, $state, $model),
            $progressId,
            $nodeId,
            $visitor
        );
        $verdict['answers'] = $answers;

        $verdict['judged'] = true;
        $verdict['vars']   = ai_judge_vars(
            $nodeId, $type, $content, ai_judge_read($answers, $type, $items)
        );

        return ['judged' => true, 'vars' => $verdict['vars'], 'reason' => null, 'verdict' => $verdict];
    } catch (AiNotJudged | AiError $stopped) {
        // Both end the same way, and on purpose: a model that refused, a model
        // that could not be reached and a rate limit all mean there is no
        // judgement, and the course has one path for that.
        $verdict['judged'] = false;
        $verdict['reason'] = $stopped->getMessage();
        return ['judged' => false, 'vars' => [], 'reason' => $verdict['reason'], 'verdict' => $verdict];
    }
}

/**
 * The slug that answers every judgement on this server.
 *
 * Named in `judge.model` and not in the course, and named exactly: the
 * thresholds on the edges, the points on the levels and the confidence floor
 * were tuned against one version of one model, and an alias moves under them
 * without notice. A server that names none does not judge -- it is never
 * answered by the generation model instead, because a judgement from a model
 * nobody chose is the thing the exact version exists to prevent.
 */
function ai_judge_model(): string
{
    $slug = trim((string) (edukors_config()['judge']['model'] ?? ''));
    if ($slug === '') {
        throw new AiNotJudged('this server has no judge.model configured.');
    }
    if (preg_match('/(latest|preview|newest)$/i', $slug) === 1 || preg_match('/[0-9]/', $slug) !== 1) {
        throw new AiNotJudged("judge.model \"$slug\" is an alias, not a version.");
    }
    return $slug;
}

/**
 * The node's state, as the decisions endpoint receives it.
 *
 * A literal port of `JudgeView.request` in assets/course_player.html: every
 * {{STORAGE: key}} filled in from the student's work, and a field the author
 * wrote as a list stays a list, because `state` takes a text, an object or a
 * list and the author's own copy sends it that way.
 *
 * @return array<string,string|string[]>
 */
function ai_judge_state(array $content, array $vars): array
{
    $state = [];
    foreach (($content['state'] ?? []) as $field => $value) {
        $state[(string) $field] = is_array($value)
            ? array_map(
                static fn($part) => Course::resolveStorage((string) $part, $vars),
                array_values($value)
              )
            : Course::resolveStorage((string) $value, $vars);
    }
    return $state;
}

/**
 * The request a judgement makes, without sending it.
 *
 * The twin of `JudgeView.request` in assets/course_player.html, which is what
 * the author's copy saves to paste into the playground: the same {model, state,
 * questions}. A question is the author's own item with its node's type on it.
 * There is no prompt here and no instruction this server wrote -- a decisions
 * model is asked in the shape it answers in, which is the whole reason the
 * schema was written against these three types.
 *
 * Separate from ai_judge_ask() so that tools/judge-probe.php can try a model
 * against a real course without a database behind it, and try the same body
 * this would have sent rather than one written twice.
 */
function ai_judge_body(string $type, array $items, array $state, string $model): array
{
    $questions = [];
    foreach ($items as $item) {
        $question = [
            'type'         => $type,
            'instructions' => (string) ($item['instructions'] ?? ''),
        ];
        // `criteria` is the options of a choice, the levels of a score, and on
        // a noul the words for a yes and a no, which the author may leave out.
        // Absent stays absent: an empty one would be a list nobody wrote.
        if (isset($item['criteria']) && $item['criteria'] !== []) {
            $question['criteria'] = $item['criteria'];
        }
        $questions[(string) ($item['key'] ?? '')] = $question;
    }

    return [
        'model'     => $model,
        'state'     => $state,
        'questions' => $questions,
        // A pinned route. `judge.model` names an exact version because the
        // thresholds on the edges, the points on the levels and the confidence
        // floor were tuned against it, and a fallback to another provider
        // moves under them without saying so.
        'provider'  => ['allow_fallbacks' => false],
    ];
}

/**
 * One call, with the judge's own settings.
 *
 * @return array<string,array> the answers, keyed as the questions were
 */
function ai_judge_ask(array $body, ?int $progressId, string $nodeId, ?string $visitor = null): array
{
    $judge  = edukors_config()['judge'];
    $asked  = (string) ($body['model'] ?? '');
    $answer = ai_decide($body, $progressId, $nodeId, (int) ($judge['timeout'] ?? 45), $visitor);

    if (($judge['strict_model'] ?? true) && $answer['model'] !== ''
        && !ai_judge_same_model($answer['model'], $asked)) {
        throw new AiNotJudged(
            "the answer came back from \"{$answer['model']}\", which is not the \"$asked\" named in judge.model."
        );
    }
    if ($answer['answers'] === []) {
        throw new AiNotJudged('the model answered nothing.');
    }

    return $answer['answers'];
}

/**
 * Whether what answered is what was asked for.
 *
 * Exact, with one allowance: a versioned slug comes back as the dated build
 * behind it, so "typesafe/jev-1.13" answers as "typesafe/jev-1.13-20260917".
 * That is the same version of the same model, and a date is the only thing it
 * may add. Anything else is another model, which is what naming an exact
 * version exists to refuse.
 */
function ai_judge_same_model(string $answered, string $asked): bool
{
    return $answered === $asked
        || preg_match('/^' . preg_quote($asked, '/') . '-\d{8}$/', $answered) === 1;
}

/**
 * Reads the answers, each one checked against the question it was asked of.
 *
 * Strict throughout, and never repaired: a number this server invented is not a
 * judgement, and the level it moves is what chooses the student's path.
 * Everything that does not read cleanly ends as a node that was not judged,
 * which every course carries an unconditional edge for.
 *
 * @return array<string,array> question key => its answer, checked
 */
function ai_judge_read(array $answers, string $type, array $items): array
{
    $read = [];
    foreach ($items as $item) {
        $key   = (string) ($item['key'] ?? '');
        $given = $answers[$key] ?? null;
        if (!is_array($given)) {
            // Never re-asked on its own: that would be a second judgement, made
            // against a different context, and the schema says the questions of
            // a node are judged together, in one call.
            throw new AiNotJudged("question \"$key\" was not answered.");
        }
        $read[$key] = match ($type) {
            'noul'   => ai_judge_read_noul($key, $given),
            'choice' => ai_judge_read_choice($key, $given, $item),
            default  => ai_judge_read_score($key, $given, $item),
        };
    }
    return $read;
}

/** A noul: one number from 0 to 1, and nothing else to read. */
function ai_judge_read_noul(string $key, array $given): array
{
    if (!is_numeric($given['noul'] ?? null)) {
        throw new AiNotJudged("question \"$key\" came back without a number.");
    }
    return ['noul' => ai_judge_unit($key, (float) $given['noul'])];
}

/** A choice: the option it picked, how sure it is, and where the rest of its belief sat. */
function ai_judge_read_choice(string $key, array $given, array $item): array
{
    $options = is_array($item['criteria'] ?? null)
        ? array_map('strval', array_keys($item['criteria']))
        : [];
    if ($options === []) {
        throw new AiNotJudged("question \"$key\" has no options to be answered with.");
    }

    $choice = is_string($given['choice'] ?? null) ? trim($given['choice']) : '';
    if ($choice === '') {
        throw new AiNotJudged("question \"$key\" chose nothing.");
    }
    if (!in_array($choice, $options, true)) {
        // An answer from outside the list the author wrote is the one thing
        // these nodes exist to rule out.
        throw new AiNotJudged("question \"$key\" answered \"$choice\", which is not one of its options.");
    }

    return [
        'choice'        => $choice,
        'confidence'    => ai_judge_confidence($key, $given),
        'probabilities' => ai_judge_spread($key, $given, $options),
    ];
}

/** A score: where on the scale it landed, how sure it is, and its belief over the levels. */
function ai_judge_read_score(string $key, array $given, array $item): array
{
    $levels = is_array($item['criteria'] ?? null) ? count($item['criteria']) : 0;
    if ($levels < 2) {
        throw new AiNotJudged("question \"$key\" has no scale to be answered on.");
    }
    if (!is_numeric($given['score'] ?? null)) {
        throw new AiNotJudged("question \"$key\" came back without a level.");
    }

    // The level the model answered with, which is its own number and not one
    // worked out here: it runs from 0, the first level listed, to one less than
    // the number of levels, and it is not a whole number.
    $score = (float) $given['score'];
    if ($score < 0 || $score > $levels - 1) {
        throw new AiNotJudged(
            "question \"$key\" came back at $score, which is off a scale of $levels levels."
        );
    }

    return [
        'score'         => $score,
        'confidence'    => ai_judge_confidence($key, $given),
        'probabilities' => ai_judge_spread($key, $given, array_map('strval', range(0, $levels - 1))),
    ];
}

/**
 * One question's belief, checked against the labels it was allowed.
 *
 * A choice answers with a map of its options; a score with one number per
 * level, in order. Both arrive here as the labels the author wrote, in the
 * author's own order, so that what is stored does not depend on which of the
 * two shapes came over the wire.
 *
 * @return array<string,float> label => 0 to 1
 */
function ai_judge_spread(string $key, array $given, array $labels): array
{
    $spread = $given['probabilities'] ?? null;
    if (!is_array($spread) || $spread === []) {
        throw new AiNotJudged("question \"$key\" came back with no probabilities.");
    }

    // A score's list arrives with the numbers 0, 1, 2 as its keys, and PHP has
    // already turned those into integers; the labels they are matched against
    // are text.
    $found = [];
    foreach ($spread as $label => $weight) {
        $found[(string) $label] = $weight;
    }

    $read = [];
    $sum  = 0.0;
    foreach ($labels as $label) {
        if (!array_key_exists($label, $found)) {
            throw new AiNotJudged("question \"$key\" left \"$label\" out of its probabilities.");
        }
        if (!is_numeric($found[$label])) {
            throw new AiNotJudged("question \"$key\" gave \"$label\" something that is not a number.");
        }
        $read[$label] = ai_judge_unit($key, (float) $found[$label]);
        $sum         += $read[$label];
        unset($found[$label]);
    }

    foreach ($found as $label => $weight) {
        // A label nobody asked for, carrying nothing, is a stray zero and costs
        // the judgement nothing. Carrying weight, it is belief placed outside
        // the list the author wrote.
        if (is_numeric($weight) && (float) $weight > 0) {
            throw new AiNotJudged("question \"$key\" put weight on \"$label\", which is not one of its labels.");
        }
    }

    // The numbers come back rounded, so a whole that misses 1 by a rounding
    // step is the format and not a defect. Anything wider is a distribution
    // that does not mean what it says, and nothing here renormalises it into
    // one that does: the level a renormalised spread moves is a path chosen by
    // arithmetic this server invented.
    $slack = max(0.02, 0.005 * count($labels));
    if (abs($sum - 1.0) > $slack) {
        throw new AiNotJudged(
            "question \"$key\" added up to " . round($sum, 3) . ", not to 1."
        );
    }

    return $read;
}

/** How sure the model says it is, which the server's floor is measured against. */
function ai_judge_confidence(string $key, array $given): float
{
    if (!is_numeric($given['confidence'] ?? null)) {
        throw new AiNotJudged("question \"$key\" came back without a confidence.");
    }
    return ai_judge_unit($key, (float) $given['confidence']);
}

/** Every number these answers carry is a probability, and none of them may leave 0..1. */
function ai_judge_unit(string $key, float $value): float
{
    if ($value < 0 || $value > 1) {
        throw new AiNotJudged("question \"$key\" came back with $value, which is not a number from 0 to 1.");
    }
    return $value;
}

/**
 * The storage keys a judgement produces.
 *
 * The twin of `JudgeView.collect` in assets/course_player.html, which mints the
 * same keys from what an author picked in the preview. The two have to agree
 * down to the rounding, or a course would branch one way on a laptop and
 * another way here. Anything changed here must be changed there.
 */
function ai_judge_vars(string $nodeId, string $type, array $content, array $read): array
{
    $items = is_array($content['items'] ?? null) ? $content['items'] : [];
    $floor = (float) (edukors_config()['judge']['min_confidence'] ?? 0);

    $vars     = [];
    $total    = 0.0;
    $possible = 0.0;
    $scored   = false;

    foreach ($items as $item) {
        $key    = (string) ($item['key'] ?? '');
        $answer = $read[$key] ?? [];

        if ($type === 'noul') {
            // The probability it returns is already the measure of how sure it
            // is, so a noul carries no confidence key and takes no floor.
            $vars["$nodeId.$key"] = round((float) $answer['noul'], 2);
            continue;
        }

        // How sure the model says it is, as it says it. It is not read back out
        // of the spread: the model answers this question itself, and the floor
        // in judge.min_confidence means this number.
        $sure = round((float) $answer['confidence'], 3);
        if ($sure < $floor) {
            throw new AiNotJudged("question \"$key\" came back at $sure, under this server's floor of $floor.");
        }

        if ($type === 'choice') {
            $vars["$nodeId.$key"]            = (string) $answer['choice'];
            $vars["$nodeId.$key-confidence"] = $sure;
            continue;
        }

        // A score. The level is not a whole number, and 1.43 on a scale of
        // three is an ordinary answer meaning "between the second and the
        // third, nearer the second".
        $criteria = is_array($item['criteria'] ?? null) ? array_values($item['criteria']) : [];
        $chance   = is_array($answer['probabilities'] ?? null) ? $answer['probabilities'] : [];

        $vars["$nodeId.$key"]                   = round((float) $answer['score'], 2);
        $vars["$nodeId.$key-confidence"]        = $sure;
        $vars["$nodeId.$key" . AI_JUDGE_SPREAD] = ai_judge_shares($chance, 2);

        $points = $item['points'] ?? null;
        if (is_array($points) && $criteria !== [] && count($points) === count($criteria)) {
            $earned = 0.0;
            foreach (array_values($points) as $i => $worth) {
                $earned += (float) $worth * (float) ($chance[(string) $i] ?? 0);
            }
            $vars["$nodeId.$key-points"] = round($earned, 2);
            // The total sums what each question earned before rounding and
            // rounds once at the end, as the player does -- not the sum of the
            // rounded keys above.
            $total   += $earned;
            $possible = $possible + max(array_map('floatval', array_values($points)));
            $scored   = true;
        }
    }

    if ($scored) {
        $vars["$nodeId.total"]   = round($total, 2);
        $vars["$nodeId.percent"] = $possible > 0 ? (int) round($total / $possible * 100) : 0;
    }

    return $vars;
}

/** A spread as it is kept: every label in it, rounded once. */
function ai_judge_shares(array $chance, int $places): array
{
    $shares = [];
    foreach ($chance as $label => $weight) {
        $shares[(string) $label] = round((float) $weight, $places);
    }
    return $shares;
}

/**
 * A score's spread is keyed by level number, and PHP turns "0", "1", "2" back
 * into a list the moment it encodes one. It is a map, and the player reads it as
 * one, so it is cast back on the way out.
 */
function ai_judge_maps(array $vars): array
{
    foreach ($vars as $key => $value) {
        if (is_array($value) && str_ends_with((string) $key, AI_JUDGE_SPREAD)) {
            $vars[$key] = (object) $value;
        }
    }
    return $vars;
}

/**
 * One call to write a step, through OpenRouter.
 *
 * Everything that shapes the request comes from the course and from config.php.
 * Nothing here can be influenced by what the browser sent beyond the node it
 * named.
 */
function ai_call(
    string $systemPrompt,
    string $userPrompt,
    string $lang,
    ?int $progressId,
    string $nodeId,
    string $kind,
    ?string $visitor = null
): string {
    $ai = edukors_config()['ai'];
    if (($ai['model'] ?? '') === '') {
        throw new AiError('no model is configured on this server', 503);
    }

    // The course-wide instructions go as written: {{STORAGE: key}} is resolved
    // in a node's prompt, never in the system prompt.
    $system = trim($systemPrompt . "\n\nThe student's language is \"$lang\". Answer in that language.");

    $answer = ai_send([
        'model'       => $ai['model'],
        'max_tokens'  => (int) $ai['max_tokens'],
        'temperature' => (float) $ai['temperature'],
        // Asks OpenRouter to put what the call cost, in dollars, in `usage`.
        'usage'       => ['include' => true],
        'messages'    => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user',   'content' => $userPrompt],
        ],
    ], $progressId, $nodeId, $kind, (int) $ai['timeout'], $visitor);

    if ($answer['text'] === '') {
        throw new AiError('the model returned an empty answer', 502);
    }

    return $answer['text'];
}

