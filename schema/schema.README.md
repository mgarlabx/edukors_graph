# Schema — the Edukors Graph standard

*Part of [Edukors Graph](../README.md).*

A course is a single JSON file, saved with the `.egf` extension, that describes the **steps** a student goes through (**nodes**) and **in which order** they come (**edges**). Because edges can carry conditions, the order is not fixed: the course adapts to each student.

The contract is [schema.json](schema.json), a JSON Schema (draft 2020-12). This file explains it; the field descriptions inside the schema are the authority. A course names the version it was written against, which is also what makes an editor validate it as it is typed:

```json
{
  "$schema": "https://edukors.org/graph/schema/v1/",
  "info":  { "...": "..." },
  "nodes": [ ],
  "edges": [ ]
}
```

Every course file has three required parts and one optional resource library.

- `info` — everything about the course as a whole.
- `nodes` — the content and activities of the course.
- `edges` — directed links between nodes that define the sequence.
- `resources` (optional) — [shared definitions and localized messages](#shared-resources) for `static-html-advanced` nodes.

Apart from the optional `$schema` URI, no other top-level key is allowed, and the same holds almost everywhere else in the format: an invented field is an error, not an extra. The one place for data the format does not define is [`extras`](#extras).

The course begins at the `start` node. Every other node is reached by following edges from there.

## The .egf file

A course is saved with the extension **`.egf`** — *Edukors Graph Format*. The extension names the format; the content is still JSON, UTF-8, exactly the object described here. Nothing is wrapped, compressed or encoded: renaming a `.egf` to `.json` gives a valid JSON file, and any JSON parser reads it as it is.

The tools in this repository name a course `<slug>-course.egf` — `fractions-course.egf`, for instance. The extension is what matters; the name is only a convention.

**For applications** that read or write Edukors Graph courses:

- **Write** a course as `.egf`: when saving, exporting or offering a download. Served over HTTP, it goes as `Content-Type: application/json` — the format has no media type of its own — with the `.egf` name in `Content-Disposition`.
- **Open** `.egf` first, and keep accepting `.json`: courses written before the extension existed carry it. A file picker for courses takes `accept=".egf,.json,application/json"`.
- **Trust the content, not the name.** The extension says what a file claims to be; the schema says whether it is. Parse it as JSON and validate it like any other course.
- **Only a whole course is `.egf`.** Other JSON a tool keeps around a course — the pieces of a course split into files, a map layout, an exported request — stays `.json`, because none of them is a course on its own.

**For editors**, `.egf` is an unknown extension until it is associated with JSON, and without that the `$schema` line above validates nothing. Do it once:

- **VS Code** — in `settings.json`: `"files.associations": { "*.egf": "json" }`.
- **JetBrains IDEs** — *Settings → Editor → File Types → JSON*, add the pattern `*.egf`.
- **Other editors** — whatever they call a file-type or language mapping, pointing `*.egf` at JSON.

## info

| Field               |        Required        | What it is                                                                                                                                                                                                                                                   |
| ------------------- | :--------------------: | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `course-id`       |          yes          | A UUID. It identifies the course across versions, platforms and providers.                                                                                                                                                                                   |
| `source-language` |          yes          | The language the course was written in: ISO 639-1, with an optional region (`pt`, `en`, `pt-BR`).                                                                                                                                                      |
| `other-languages` |          yes          | The languages it has been translated into. May be`[]`, and must not repeat the source language.                                                                                                                                                            |
| `title`           |          yes          | The title, in each language.                                                                                                                                                                                                                                 |
| `description`     |           no           | A short summary in each language, for catalogues and listings.                                                                                                                                                                                               |
| `disclaimer`      |           no           | A notice the student should read before starting, in each language of the course. Plain text; line breaks are kept. Available for the player to show.                                                                                                        |
| `author`          |          yes          | The person or institution responsible for the content.                                                                                                                                                                                                       |
| `version`         |          yes          | `MAJOR.MINOR.PATCH`.                                                                                                                                                                                                                                       |
| `date`            |          yes          | The date of this version, as`YYYY-MM-DD`.                                                                                                                                                                                                                  |
| `start`           |          yes          | The id of the first node, and the only way into the course.                                                                                                                                                                                                  |
| `sections`        |           no           | Names for the groups the nodes are displayed in. Purely visual: they do not affect the order.                                                                                                                                                                |
| `system-prompt`   |           no           | Course-wide instructions sent as the system prompt of every call that generates content. Audience, tone and global rules live here, so each node only carries what is specific to it. It does not reach the judgement nodes, which take no system prompt. |
| `extras`          |           no           | Data that a particular tool keeps with the course and that the format does not define. See [Extras](#extras).                                                                                                                                                |

## Text in several languages

Every string a student or an author reads is a list with one entry per language:

```json
"title": [
  { "lang": "en", "text": "Fractions without tears" },
  { "lang": "pt", "text": "Frações sem sofrimento" }
]
```

The source language must always be present, and a course that declares `other-languages` should carry every one of them for each visible text. Prompts are the exception: they are instructions for the AI, not content for the student, so a single English entry is normal and the AI is told to answer in the student's language.

Where markdown is accepted, inline HTML and LaTeX are accepted too. LaTeX goes between `$…$` or `\(…\)` inside a line, and between `$$…$$` or `\[…\]` as a block. A lone `$` only opens a formula when it is not preceded by a letter or digit and not followed by a space, so amounts like `R$ 10` and `US$5` stay as written.

A link in markdown can carry attributes in braces right after it: `[text](https://example.org){.name key=value}` (a class starts with a dot; a key and its value are joined by `=`). The braces are never shown as text. Attributes are presentation hints: a player applies the ones it knows, ignores the others, and the link works as a link either way.

Text shown to the student can also show stored data with `{{STORAGE: key}}`: every field in markdown or inline markdown, and the HTML of a `static-html` or `static-html-advanced` node. `Hello, {{STORAGE: f1.name}}!` is shown as `Hello, Pedro!`. The rules are those of the prompts (see [Stored data](#stored-data)), plus a few that keep the page safe and old courses unchanged:

- The value is shown exactly as saved. In markdown it is never read as markdown, HTML or LaTeX; in HTML it is escaped. Nothing a student typed can change the page around it, and a value that contains `{{STORAGE: …}}` is not resolved again.
- Inside `code`, inline or in a block, the tag is never resolved, so a course can still teach the syntax by writing `` `{{STORAGE: f1.goal}}` ``. In HTML the same holds inside `<code>`, `<pre>`, `<script>` and `<style>`.
- Plain-text fields (titles, descriptions, the disclaimer, the bool `yes-label`/`no-label`) are never resolved, and neither is content an AI generated in a `dynamic-md` or `dynamic-html` node.
- It is resolved each time the text is shown, so a key the student has not produced yet shows as empty and fills in when the student comes back.
- A text should not show a key of **its own node**. A node saves its keys only when the student moves on, so the text would show nothing, or the value of an earlier visit. That includes the `feedback` of a quiz question, which appears as soon as the question is answered. To show a result, use a later node, such as a `static-md` after the quiz. Validators warn about it.

## Shared resources

Shared resources belong to one node type, [`static-html-advanced`](#static-html-advanced) (`sha`). Use it when nodes reuse artwork, layout or behavior, or when a translation would duplicate a document. No other node type reads `resources`. The [complete bilingual course](resources.egf) shows two counters sharing code, an image and labels. It is a schema example. Check support in the target player and validator before publishing.

### Authoring and translation

1. Choose the node type. Use `static-html` for a self-contained document written separately in each language. Use `static-html-advanced` for one layout common to all languages: write one `content.html` fragment or name one `content.template`, never both. A course can have nodes of both types.
2. Move repeated CSS, scripts, media and fragments into the matching dictionary under `resources`. Give each a stable name such as `timeline.base`. Names are case-sensitive, start with an ASCII letter and continue with ASCII letters, digits, dots, underscores or hyphens. Dots are literal. Each category has its own namespace. No name, including `global`, activates a resource automatically.
3. Put shared labels in `resources.messages` and node-specific prose in `content.messages`. Keep text visible to students, including alternative text, captions, tooltips and script feedback, out of code and artwork. A script can read a translated label from a hidden element or a quoted `data-*` attribute and display it with `textContent`.
4. For translation, send only the relevant source message texts with their IDs, context and protected markers. Translate ordinary localized fields such as titles separately as before. Preserve keys, URLs, code, tags, filenames and references. Reuse an existing shared translation across all callers. Never send the assembled document or the asset dictionary just to translate labels.
5. Check every language, including text direction, accessibility labels and links. A node-local message replaces the entire shared entry of the same name, including in nested templates. For that entry, select the requested language, then the course source language. Require the source and at most one entry per declared language. An empty translated string is a value.

For example, two nodes can choose different messages for the same template. Here is a root `resources` value followed by a node's `content` value.

```json
{
  "styles": { "base": "p { line-height: 1.5 }" },
  "templates": {
    "event": "<p>{{RICH: body}}</p>",
    "person": "<a href=\"https://example.org/people/turing\">{{SLOT}}</a>"
  }
}
```

```json
{
  "template": "event",
  "styles": ["base"],
  "messages": {
    "body": [
      { "lang": "en", "text": "[[person]]Alan Turing[[/person]] described a machine." },
      { "lang": "ar", "text": "وصف [[person]]آلان تورينغ[[/person]] آلة." }
    ]
  }
}
```

In Arabic the verb precedes the link. Translate the entire sentence as a unit. The author controls the URL and the translator controls where the link appears.

### Resource syntax

Use `{{KIND: id}}` with an uppercase kind and optional spaces or tabs around the ID. Resolve only explicit references, and only in `static-html-advanced` nodes and the templates they include. In any other node type these tokens are literal text. Existing [stored data](#stored-data) rules still apply.

| Token | Source and placement |
|---|---|
| `{{STYLE: base}}` | Insert one stylesheet as a style element at an HTML element position. Store raw CSS without tags. |
| `{{SCRIPT: count}}` | Insert one classic script as a script element at an HTML element position. Store raw JavaScript without tags. |
| `{{TEMPLATE: event}}` | Include an HTML or inline SVG fragment at an element position. Nested includes use the consuming node's messages. |
| `{{ASSET: dot}}` | Use a base64 data URI as the whole quoted `src` of an image, audio, video or media source. Use a template for inline SVG with translated labels. |
| `{{MSG: label}}` | Literal text in HTML text positions, quoted `alt`, `title`, `aria-label` or `data-*` values. |
| `{{RICH: body}}` | HTML text position only. Escape the text and wrap marked spans using the templates named by paired markers. |
| `{{SLOT}}` | Exactly once in a rich wrapper's text position. Insert the rendered contents of the marked span here. |

For `RICH`, use balanced, properly nested `[[id]]…[[/id]]` pairs. Each ID names an author-defined inline wrapper, such as `<strong>{{SLOT}}</strong>`. Preserve the same marker IDs and counts in every language. Wrappers contain only fixed inline markup and the slot. They cannot include executable content, event handlers or other substitutions. Ordinary `MSG` values treat markers literally.

### Resolution and validation

- **Assembly.** Start with the fragment in `html` or the template named by `template`. Include `styles` in list order before it and `scripts` in list order after it. Inline tokens instead place a resource exactly where written. Include each style or script ID at most once per document across both mechanisms. Expand template references recursively before resolving message and asset sites. Treat all references as course-local. Render the result in the same sandbox as a `static-html` node. No host API is required.
- **Insertion.** Parse authored sites before inserting any values. In HTML skip comments and the contents of `code`, `pre`, `script` and `style`. Escape text and quoted attribute values for their destination. Never insert messages as raw HTML, URLs, CSS or JavaScript. Never rescan inserted values, including stored data, for tokens. Reject closing style or script tags in raw code resources. Check asset bytes and media types against the destination. Never load assets as scripts or frame documents.
- **Semantic checks.** JSON Schema validates the shapes, allowed fields, ID syntax, mutually exclusive forms and unique entries in dependency lists. A separate course check must reject unresolved references, cycles, duplicate inclusions, invalid insertion sites, missing source messages, duplicate or undeclared languages and invalid rich markers. Report the node, field and reference involved. Do this before rendering, without executing course code. For example, `{"template":"missing"}` has the right shape but requires a matching definition. A body containing both `html` and `template` fails JSON Schema itself.

## Node types

| Type             | Id prefix | What it is                                                                                 | Produces stored data? |
| ---------------- | --------- | ------------------------------------------------------------------------------------------ | --------------------- |
| `static-md`    | `sm`    | Markdown written in advance, shown as written.                                             | No                    |
| `static-html`  | `sh`    | HTML built in advance, shown as built (rendered sandboxed).                                | No                    |
| `static-html-advanced` | `sha` | HTML built in advance from shared resources and translated messages (rendered sandboxed).   | No                    |
| `dynamic-md`   | `dm`    | A prompt the AI runs during the course; the markdown it returns is shown.                  | Yes                   |
| `dynamic-html` | `dh`    | A prompt the AI runs during the course; the HTML it returns is shown (rendered sandboxed). | Yes                   |
| `quiz`         | `q`     | A set of multiple-choice questions.                                                        | Yes                   |
| `form`         | `f`     | A form the student fills in — including a writing task.                                   | Yes                   |
| `bool`         | `b`     | A yes/no question, usually asked to choose between two paths.                              | Yes                   |
| `action`       | `a`     | A request for the host to run a named service.                                            | Yes                   |
| `choice`       | `c`     | The AI picks one of the options the author listed, and never anything else.                | Yes                   |
| `score`        | `s`     | The AI places the student on a scale of levels the author wrote.                           | Yes                   |
| `noul`         | `n`     | The AI answers a yes/no question with the probability that the answer is yes.              | Yes                   |

### The node types, one by one

Every node carries the same fields; only `content` changes shape with the type:

- `id` — unique in the course, and starts with the prefix of its type (`sm1`, `q2`).
- `type` — one of the types below.
- `title` — the name of the node in each language, as plain text. It appears on the course map.
- `content` — what the node shows or does.
- `section` — optional, 1 by default. It sets the group the node is displayed in (see `info.sections`).
- `position` — optional, such as `{ "x": 34, "y": -12 }`. It records where the node sits on the canvas of a builder that lets the author arrange the nodes by hand, in that builder's own units. Purely visual: players ignore it, and it does not affect the order. A course map may use it to draw the nodes where the author placed them.
- `extras` — optional, such as `{ "acme-lms": { "competency": "fractions-1" } }`. Data that a particular tool keeps with the node and that the format does not define. See [Extras](#extras).

#### static-md

**What it is for:** anything written in advance that every student reads the same way, such as explanations, instructions, worked examples and summaries. It is the most common node, and the cheapest one: nothing runs and nothing is stored.

`content.item` holds the markdown, in each language of the course:

```json
{
  "id": "sm1",
  "type": "static-md",
  "title": [{ "lang": "en", "text": "What a fraction is" }],
  "content": {
    "item": [
      { "lang": "en", "text": "## What a fraction is\n\nA fraction $\\frac{a}{b}$ names **a** parts of a whole cut into **b** equal parts." },
      { "lang": "pt", "text": "## O que é uma fração\n\nUma fração $\\frac{a}{b}$ indica **a** partes de um todo dividido em **b** partes iguais." }
    ]
  }
}
```

#### static-html

**What it is for:** content written in advance that markdown cannot hold, such as an interactive simulation, a diagram that responds to the student, or a custom layout. The HTML runs in a sandboxed iframe, so it must be self-contained, with CSS, SVG and scripts written inline and nothing loaded from outside.

`content.item` holds the markup, in each language. To share markup between nodes or languages, use [`static-html-advanced`](#static-html-advanced).

```json
{
  "id": "sh1",
  "type": "static-html",
  "title": [{ "lang": "en", "text": "Cut the pizza" }],
  "content": {
    "item": [
      { "lang": "en", "text": "<style>button{font-size:1.2rem}</style><p>Slices: <b id=\"n\">2</b></p><button onclick=\"n.textContent=+n.textContent+1\">Cut once more</button>" }
    ]
  }
}
```

#### static-html-advanced

**What it is for:** the same kind of content as `static-html`, when several nodes share styles, scripts, images or layout, or when one layout serves every language and only its messages are translated. It is shown in the same sandbox.

`content` holds either `html`, a fragment, or `template`, the name of one in `resources.templates`. `styles`, `scripts` and `messages` are optional. See [Shared resources](#shared-resources) for the tokens and rules.

```json
{
  "id": "sha1",
  "type": "static-html-advanced",
  "title": [{ "lang": "en", "text": "Welcome" }, { "lang": "pt", "text": "Boas-vindas" }],
  "content": {
    "html": "<h1>{{MSG: greeting}}</h1>",
    "messages": {
      "greeting": [{ "lang": "en", "text": "Hello!" }, { "lang": "pt", "text": "Olá!" }]
    }
  }
}
```

#### dynamic-md

**What it is for:** content that depends on the student, which the AI writes during the course. Examples are a study plan built from the goal the student gave in a form, an exercise that matches their level, or the feedback on a judgement. The text is generated once and kept, so the student sees the same content when they come back, and it is stored in `dm1.text`.

`content.prompt` is the instruction to the AI. It is usually in English only, and it can embed stored data with `{{STORAGE: key}}`. `content.from` is optional and names a judgement node (`c`, `s` or `n`) to write feedback from. See [Feedback from a judgement](#feedback-from-a-judgement).

```json
{
  "id": "dm1",
  "type": "dynamic-md",
  "title": [{ "lang": "en", "text": "Your study plan" }],
  "content": {
    "prompt": [{ "lang": "en", "text": "Write a one-week study plan on fractions for a student whose goal is: {{STORAGE: f1.goal}}. Answer in the student's language, in at most 200 words." }]
  }
}
```

#### dynamic-html

**What it is for:** the same as `dynamic-md`, but the AI returns HTML instead of markdown. Use it for a personalised interactive exercise, or for a visual that is built from the student's own answers. Nobody reviews this markup before it is shown, so it is always rendered sandboxed. It is stored in `dh1.text`.

`content.prompt` describes the page to build, and it accepts `{{STORAGE: key}}` and the optional `content.from` exactly as `dynamic-md` does:

```json
{
  "id": "dh1",
  "type": "dynamic-html",
  "title": [{ "lang": "en", "text": "Practice with your numbers" }],
  "content": {
    "prompt": [{ "lang": "en", "text": "Build a self-contained HTML page with inline CSS and JavaScript and no external files. It asks the student to shade {{STORAGE: f1.numerator}} of {{STORAGE: f1.denominator}} squares and checks the answer. Write all text in the student's language." }]
  }
}
```

#### quiz

**What it is for:** checking what the student knows with objective questions that each have a single right answer. The score it produces is what usually sends a student forward or back to a review.

`content.items` lists the questions. Each question has a `question`, and a list of `options` in which exactly one is marked `correct: true`. The options are never shuffled, so vary the position of the right one. Each question can also have a `feedback`, shown after the student answers, and a `key`, which stores the value of the option the student picked (`q1.half` below). The node stores `q1.score`, `q1.total` and `q1.percent`.

```json
{
  "id": "q1",
  "type": "quiz",
  "title": [{ "lang": "en", "text": "Check yourself" }],
  "content": {
    "items": [
      {
        "key": "half",
        "question": [{ "lang": "en", "text": "Which fraction is equal to $\\frac{1}{2}$?" }],
        "options": [
          { "value": "a", "label": [{ "lang": "en", "text": "$\\frac{2}{3}$" }], "correct": false },
          { "value": "b", "label": [{ "lang": "en", "text": "$\\frac{3}{6}$" }], "correct": true },
          { "value": "c", "label": [{ "lang": "en", "text": "$\\frac{1}{3}$" }], "correct": false }
        ],
        "feedback": [{ "lang": "en", "text": "Multiply the top and the bottom of $\\frac{1}{2}$ by 3." }]
      }
    ]
  }
}
```

#### form

**What it is for:** collecting what the student says, such as their goal, their prior experience, a preference that picks a track, or a text they write. Nothing is right or wrong here. The answers become data that later prompts, judgements and edges can use.

`content.instructions` is optional markdown shown above the fields. `content.items` lists the fields, and each field has a `key`, a `type`, a `label` and, optionally, `required`. The field types are:

- `text-line` and `text-area`, for free text. These accept `min-words` and `max-words`.
- `radio` and `select`, where the student picks one option.
- `check`, where the student picks several options.

The three types with options need an `options` list, and each option has a fixed `value` and a translated `label`. Each field stores one key, such as `f1.goal`.

Any field can start filled in with `initial`: a literal or a template with `{{STORAGE: key}}`, such as `"{{STORAGE: ctx.name}}"` or `"{{STORAGE: f1.goal}}"`, resolved when the form is shown. On a text field it is the starting text; on a field with options it picks the options whose `value` it names — for `check`, several values separated by commas — and picks nothing when no option matches. It is only a starting point: the student can change it, `required` and the word limits apply to what the field holds when they move on, and a student coming back to the form sees their saved answer instead. A reference must name a node that can come before the form, never the form itself.

A writing task is a form with a single `text-area`; see [Writing tasks](#writing-tasks).

```json
{
  "id": "f1",
  "type": "form",
  "title": [{ "lang": "en", "text": "About you" }],
  "content": {
    "instructions": [{ "lang": "en", "text": "Two quick questions, so the course can fit you." }],
    "items": [
      {
        "key": "goal",
        "type": "text-line",
        "required": true,
        "label": [{ "lang": "en", "text": "What do you want fractions for?" }]
      },
      {
        "key": "level",
        "type": "radio",
        "label": [{ "lang": "en", "text": "How comfortable are you with fractions?" }],
        "options": [
          { "value": "new",  "label": [{ "lang": "en", "text": "I am new to them" }] },
          { "value": "some", "label": [{ "lang": "en", "text": "I know the basics" }] }
        ]
      }
    ]
  }
}
```

#### bool

**What it is for:** a single yes/no question that the student answers about themselves, usually to choose between two paths. Examples are "go deeper?" and "have you seen this before?".

Its `content` carries the `question` and, when the default wording of the frontend is not specific enough, a `yes-label` and a `no-label`:

```json
{
  "id": "b1",
  "type": "bool",
  "title": [{ "lang": "en", "text": "Go deeper?" }],
  "content": {
    "question": [{ "lang": "en", "text": "Do you want to know more about this topic?" }],
    "yes-label": [{ "lang": "en", "text": "Yes, take me through the detailed track" }],
    "no-label":  [{ "lang": "en", "text": "No, keep it short" }]
  }
}
```

An optional `default` (`true` or `false`) preselects one of the answers; without it the student must choose before moving on.

The answer is stored in `b1.answer` as `true` or `false`, and the two edges leaving the node turn it into a fork — the detailed track on yes, the short one on no:

```json
"edges": [
  { "from": "b1", "to": "sm5", "when": { "key": "b1.answer", "operator": "eq", "value": true } },
  { "from": "b1", "to": "sm9" }
]
```

#### action

An action asks the host to run a named service when the active course reaches the node. It can start the course, for example with fixed parameters or context values. The player can indicate that the action is in progress while it waits for the response.

```json
{
  "id": "a1",
  "type": "action",
  "title": [{ "lang": "en", "text": "Share your reflection" }],
  "content": {
    "service": "discussion.post",
    "parameters": {
      "target": "{{STORAGE: ctx.discussion.target}}",
      "body": "{{STORAGE: f1.texto}}"
    }
  }
}
```

- **Service.** `content.service` is a logical identifier such as `discussion.post`. Each segment starts with a lowercase ASCII letter and continues with lowercase letters, digits or hyphens. Dots separate segments. The host chooses the implementation, resolves the destination and manages credentials.
- **Parameters.** `content.parameters` is an object. Names follow the same rule as a single service segment. Values are JSON strings, and `{}` is valid for a service without parameters. The EGF sets no maximum length or count for these fields. Service contracts can set their own limits and specify which parameters they require.
- **Templates.** A string can be literal, a single `{{STORAGE: key}}`, or text with multiple references. Spaces and tabs are allowed after the opening braces and around the key. A sequence starting with `{{STORAGE` (allowing those spaces or tabs after the braces) must be a complete, valid reference. Every reference is resolved once. Text, including line breaks, passes through verbatim. Numbers and booleans become text, and lists of texts are joined with `, `. The resolved value is sent as text, with no further interpolation or markup interpretation by the player.
- **Missing inputs.** If any referenced key is absent at runtime, the player reports the missing input, skips the call and finishes without a response. A present empty string, zero or `false` is supplied normally.

To request publication in a student's name, precede the action with a `bool` showing the exact message, the destination, who can see it and who will be named as the author. Use a positive answer to branch to the action, and omit the `bool` default. The host must verify authorization for those exact details before publishing. The host also controls which services, destinations and users a course may use. See [the bilingual example](../samples/02_10_action.egf).

##### Action responses

A service response is a JSON object. The player stores its leaves under the action's ID using the context's naming and value rules. It normalizes each property name to lowercase, replaces underscores and whitespace with hyphens and joins nested segments with dots. Each normalized segment must match `[a-z0-9][a-z0-9-]*`. The player keeps strings, finite numbers, booleans and non-empty arrays of strings. It reports discarded names or values, including nulls and unsupported arrays. If two or more sibling names normalize to the same name, it discards all of those fields and their descendants and reports the collision.

```json
{
  "success": true,
  "id": 12345,
  "moderation": { "required": true, "status": "pending" }
}
```

For `a1`, this produces `a1.success` as a boolean, `a1.id` as a number, `a1.moderation.required` as a boolean and `a1.moderation.status` as text. The service contract defines the fields. If a service uses `success` to acknowledge submission, test moderation before showing a publication notice.

When a new execution finishes, the player replaces all the previous keys under that action ID. An empty object or the absence of a usable response clears those keys. If a host or service is unavailable and supplies no result, the player reports that and follows the same rule. Returning to review a completed step or reloading it does not create another execution. A host that persists progress supplies the authoritative action results for that session.

After processing the result, the player tests the edges in order. Every action must have one unconditional outgoing edge, listed last. A missing key never satisfies a comparison. In an authoring preview, the player displays the request and uses a manually supplied JSON response, or `{}` when left empty. Test responses belong to the editor's workspace and are excluded from the course and portable player exports.

##### Graph validation for actions

JSON Schema checks the node shape, ID prefix, service, parameters, reference syntax in parameter templates and result-key syntax in comparisons. Consumers must check the following rules against the complete course.

- Every edge endpoint and `info.start` must identify an existing node.
- A reference to an action result must identify an existing `action` node. The validator accepts syntactically valid result fields without requiring a service catalog or a test response.
- A node referenced by a parameter template must be able to precede the action on a route from the course start. The action's own results are unavailable as inputs. For a producer with statically declared keys, the key must exist. If other routes can skip the producer, the runtime missing-input rule still applies.
- Each action must have exactly one unconditional outgoing edge, last among its own outgoing edges. An edge condition can read the result of the action it leaves.

#### choice

**What it is for:** having the AI sort the student into one of several named cases, based on what they have produced. Examples are picking the remedial, standard or advanced track, or naming the misconception an answer shows. The student never sees this node.

`content.state` holds what the AI judges. Each entry in `content.items` has a `key`, `instructions` and `criteria`, which maps each option name to what it covers. The node stores `c1.<key>` together with its `-confidence` key.

```json
{
  "id": "c1",
  "type": "choice",
  "title": [{ "lang": "en", "text": "Pick the track" }],
  "content": {
    "state": { "answer": "{{STORAGE: f1.text}}" },
    "items": [
      {
        "key": "track",
        "instructions": "Which track does this student need next, judging the field answer?",
        "criteria": {
          "remedial": "Confuses the basic concepts",
          "standard": "Has the essentials",
          "unclear":  "Too short or off-topic to tell"
        }
      }
    ]
  }
}
```

See [choice](#choice-1) under Judgements by the AI for the full rules.

#### score

**What it is for:** having the AI place what the student produced on a scale the author wrote, such as grading a writing task against a rubric or measuring how far an explanation goes. With `points`, it also gives a grade. The student never sees this node.

It has the same `state` and `items` as `choice`, but here `criteria` is a list of levels ordered from low to high. The optional `points` gives one value per level. The node stores `s1.<key>` (a level that need not be a whole number) and its `-confidence` key. With `points`, it also stores `-points`, `s1.total` and `s1.percent`.

```json
{
  "id": "s1",
  "type": "score",
  "title": [{ "lang": "en", "text": "Judge the text" }],
  "content": {
    "state": {
      "task": "Argue for one cat species you would adopt, in 150 to 250 words.",
      "answer": "{{STORAGE: f1.text}}"
    },
    "items": [
      {
        "key": "evidence",
        "instructions": "Judge how well the field answer backs its claims. Do not judge grammar.",
        "criteria": ["No evidence", "One example", "Several examples, weighed"],
        "points": [0, 50, 100]
      }
    ]
  }
}
```

See [score](#score-1) under Judgements by the AI for the full rules.

#### noul

**What it is for:** having the AI answer a single yes/no question about what the student produced, with a measure of how likely the answer is yes. Examples are "is this student ready to move on?" and "did they name the mechanism?". The student never sees this node.

It has the same `state` and `items` as the other judgement nodes. The `criteria` of each question is optional, and it says what `true` and `false` cover. The node stores `n1.<key>`, the probability of yes, from 0 to 1, and no `-confidence` key.

```json
{
  "id": "n1",
  "type": "noul",
  "title": [{ "lang": "en", "text": "Ready to move on?" }],
  "content": {
    "state": { "answer": "{{STORAGE: f1.text}}" },
    "items": [
      { "key": "ready", "instructions": "Is this student ready for the next part, judging the field answer?" }
    ]
  }
}
```

See [noul](#noul-1) under Judgements by the AI for the full rules.

### Stored data

Nodes that save data use their own ID as a prefix:

- A **dynamic-md** `dm1` or **dynamic-html** `dh1` produces `dm1.text`: the content the AI generated. It is kept, so a later judgement can read the challenge this student was actually given.
- A **quiz** `q1` produces `q1.score`, `q1.total` and `q1.percent` (0–100). A question with a `key` also stores the value of the chosen option, e.g. `q1.fractions`.
- A **form** `f1` produces one key per field, e.g. `f1.goal` or `f1.text`.
- A **bool** `b1` produces `b1.answer`, which is `true` when the student answered yes and `false` when the student answered no.
- An **action** `a1` stores the service response as keys such as `a1.id` and `a1.moderation.status`. See [Action responses](#action-responses).

The other three are answered by the AI, one set of keys per question named in the node:

- A **choice** `c1` produces `c1.track` (the name of the option picked) and `c1.track-confidence` (0–1).
- A **score** `s1` produces `s1.evidence` (the level reached) and `s1.evidence-confidence` (0–1). With `points` it also produces `s1.evidence-points`, and the node produces `s1.total` and `s1.percent`.
- A **noul** `n1` produces `n1.ready` (the probability that the answer is yes, 0–1). There is no separate confidence key: the probability is already it.

Watch the scales, which are not the same. `q1.percent` and `s1.percent` run from 0 to 100. A score node's level runs over the levels of its own question — 0 to 2 on a scale of three — and is **not a whole number**, because it weights each level by its probability. A noul and any `-confidence` key run from 0 to 1.

The course can read these keys in several places:

1. **In prompts** — `dynamic-md` and `dynamic-html` nodes, and the `state` and `instructions` of the three judgement nodes, can embed stored values with `{{STORAGE: key}}`, e.g. `Write a study plan for a student whose goal is: {{STORAGE: f1.goal}}`. A key the student has not produced yet becomes an empty text, and the list of a `check` field becomes its values separated by `, `. The course-wide `system-prompt` is sent as written, without this replacement.
2. **In text shown to the student** — `static-md`, `static-html`, `static-html-advanced` and the markdown fields of `quiz`, `form` and `bool` can show stored values the same way, e.g. `Hello, {{STORAGE: f1.name}}!`. The value is shown as saved, never read as markup; see [Text in several languages](#text-in-several-languages) for the details.
3. **In edge conditions** — they are what makes the course adaptive.
4. **In action parameters** — the player resolves references before requesting the service. See [action](#action) for how missing inputs are handled.
5. **In the starting value of a form field** — `initial` can bring in a stored value, e.g. `{{STORAGE: ctx.name}}` or `{{STORAGE: f1.goal}}`, which the student then confirms or corrects. See [form](#form).

### Context (`ctx.*`)

Besides what the course produces, a course can read what the **player** already knows about the student before the course begins: their name, their city, results from an earlier course. That is the **context**. The player hands it to the course when it opens, and the course reads it with keys that start with `ctx.`:

```
Hello, {{STORAGE: ctx.name}}! Let us plan a project for {{STORAGE: ctx.city}}.
```

```json
{ "key": "ctx.prev.level", "operator": "gte", "value": 2 }
```

- **The player decides what to provide.** The schema lists no fields: one player may provide `ctx.name` and `ctx.city`, another only `ctx.name`, and an anonymous session nothing at all.
- **Names.** `ctx.` followed by one or more parts separated by dots, each in lowercase letters, digits and hyphens: `ctx.name`, `ctx.school-year`, `ctx.prev.f1.goal`. The player converts what it receives into this form — nested objects become dotted names, letters become lowercase, `_` and spaces become `-` — and drops a name that still does not fit.
- **Values.** A text, a number, `true` / `false`, or a list of texts — the same types the nodes produce. Anything else is dropped. The player delivers each value in the type it means: a number as a number, or `gt` / `gte` / `lt` / `lte` will not work on it.
- **Missing context.** A context key the player did not provide behaves like a key not produced yet: empty in `{{STORAGE}}`, and no comparison on it holds. So the course must work without it, and a node with an edge that tests a `ctx.` key **must also have an unconditional edge** — the validator reports an error otherwise.
- **The player is the only source.** No node produces a `ctx.` key. Each time the course opens, the `ctx.` keys are replaced by what the player hands over; a server that keeps the student's progress ignores any `ctx.` key that comes back from the browser, and what the server resolves itself (prompts, judgements) uses its own copy. A student who edits the progress in their browser cannot change the path of the course this way.

Where the player gets the context — the platform's login, the Moodle profile, an earlier course — is up to each player. The format only says that it exists and how it is read.

### Writing tasks

A writing task is a `form` with `instructions` and one `text-area` field. The instructions are the assignment — a block of markdown, unlike a field `label`, which is a single line — and `min-words` / `max-words` make the length a rule rather than a request:

```json
{
  "id": "f1",
  "type": "form",
  "title": [{ "lang": "en", "text": "The cat you would adopt" }],
  "content": {
    "instructions": [{ "lang": "en", "text": "## The cat you would adopt\n\nPick one cat species and argue for adopting it, in **150 to 250 words**. Cover its habitat, what it eats, and one trait that justifies your choice.\n\nYou will get a comment on what you wrote before moving on." }],
    "items": [
      {
        "key": "text",
        "type": "text-area",
        "required": true,
        "label": [{ "lang": "en", "text": "Your text" }],
        "min-words": 150,
        "max-words": 250
      }
    ]
  }
}
```

The student's text lands in `f1.text`. Nothing has been judged yet: the form only collects. A `score` node judges it next, and a `dynamic-md` node writes the feedback from that judgement — the chain described under [Feedback from a judgement](#feedback-from-a-judgement).

## Edges

An edge is a directed link from one node to the next. The whole order of a course lives in `edges`; a node knows nothing about what comes after it.

| Field    | Required | What it is                                                                   |
| -------- | :------: | ---------------------------------------------------------------------------- |
| `from` |   yes   | The id of the node the student is leaving.                                   |
| `to`   |   yes   | The id of the node the student goes to.                                      |
| `when` |    no    | The condition under which this edge is the one taken. Without it, it always is. |
| `extras` |    no    | Data that a particular tool keeps with the edge. See [Extras](#extras).      |

```json
"edges": [
  { "from": "sm1", "to": "q1" },
  { "from": "q1",  "to": "sm2", "when": { "key": "q1.percent", "operator": "gte", "value": 70 } },
  { "from": "q1",  "to": "sm3" }
]
```

### How the next node is chosen

When the student finishes a node, the player looks at the edges whose `from` is that node, **in the order they appear in the file**, and takes the **first one whose `when` holds**. The others are not looked at, even if their conditions also hold. The order of the edges is therefore part of their meaning:

- Put the most specific conditions first and the broadest last.
- An edge without `when` always holds, so it is the **fallback** and must be the last edge of its node: anything written after it could never be taken, and the course is refused. A node has at most one.
- A node with no edge leaving it ends the course. When a node has edges and none of them holds, the player also ends the course there. Always provide an unconditional edge after conditional edges. It is required for actions, [judgements](#fallback-is-not-optional) and nodes with edges that test a context key.

### Conditions

A `when` is either a single **comparison** or a group of them.

A comparison has three fields, all required:

- `key` — the stored value to test, such as `q1.percent`, `f1.goal`, `a1.moderation.status` or `ctx.city`. These are the same keys used in `{{STORAGE: key}}`. See [Stored data](#stored-data) and [Context](#context-ctx).
- `operator` — how to compare it (see below).
- `value` — what to compare it with: a number, a text, or `true` / `false`.

```json
{ "key": "q1.percent", "operator": "gte", "value": 70 }
```

Comparisons are combined with `and` (every one must hold) and `or` (at least one must hold). Each takes a list of two or more conditions, and those can themselves be `and` / `or` groups, nested as deep as needed:

```json
"when": { "and": [
  { "key": "q1.percent", "operator": "gte", "value": 50 },
  { "or": [
    { "key": "b1.answer", "operator": "eq", "value": true },
    { "key": "s1.evidence", "operator": "gte", "value": 1.5 }
  ] }
] }
```

There is no `not`. To negate a comparison, use its opposite operator: `ne` for `eq`, `lt` for `gte`, `not-contains` for `contains`.

### Operators

| Operator         | Holds when the stored value…         | Use it for                                                    | Example                                                                  |
| ---------------- | ------------------------------------ | ------------------------------------------------------------- | ------------------------------------------------------------------------ |
| `eq`           | is equal to `value`                | a bool answer, a choice option, a quiz or form option value   | `{ "key": "c1.track", "operator": "eq", "value": "remedial" }`         |
| `ne`           | is different from `value`          | the same, negated                                             | `{ "key": "f1.level", "operator": "ne", "value": "beginner" }`         |
| `gt`           | is greater than `value`            | numbers                                                       | `{ "key": "q1.score", "operator": "gt", "value": 3 }`                  |
| `gte`          | is greater than or equal to `value` | numbers — the usual "at least" threshold                     | `{ "key": "q1.percent", "operator": "gte", "value": 70 }`              |
| `lt`           | is less than `value`               | numbers                                                       | `{ "key": "s1.evidence", "operator": "lt", "value": 1 }`               |
| `lte`          | is less than or equal to `value`   | numbers — the usual "at most" threshold                      | `{ "key": "n1.ready", "operator": "lte", "value": 0.3 }`               |
| `contains`     | contains `value`                   | a `check` field (a list of answers), or a text               | `{ "key": "f1.topics", "operator": "contains", "value": "decimals" }`  |
| `not-contains` | does not contain `value`           | the same, negated                                             | `{ "key": "f1.topics", "operator": "not-contains", "value": "decimals" }` |

How each one compares:

- **`eq` and `ne`** compare booleans as booleans, numbers as numbers (so `70` and `70.0` are equal), and anything else as text, exactly and case-sensitively. Compare a `bool` answer with the JSON `true` or `false`, **never with the text `"true"` or `"false"`**: a non-empty text counts as true, so `"false"` would match a yes.
- **`gt`, `gte`, `lt` and `lte`** are for numbers only. A value that is not a number makes the comparison fail. Prefer them over `eq` for anything the AI produces: a score level (`1.43`), a noul probability or a confidence is rarely a round number, so `eq` would almost never hold.
- **`contains` and `not-contains`** work on two kinds of stored value. On a list, such as the answers of a `check` field, they test whether one of its items equals `value`, with the same rules as `eq`. On a text, they test whether `value` appears anywhere in it, **ignoring case** — `"sum"` is found in `"Summary of…"` too, so choose the text with care.

### Keys that do not exist yet

A comparison on a key the student has not produced — a node they have not gone through, a judgement that did not happen, or a context key the player did not provide — **never holds, whatever the operator**. That includes `ne` and `not-contains`: "the answer is not *remedial*" does not hold when there is no answer at all. Inside an `and`, one such comparison is enough to make the group fail; inside an `or`, the other comparisons can still make it hold.

This is what makes it safe to test a node that may have been skipped: the edge is simply not taken, and the student goes on to the next one.

## Judgements by the AI

A `bool` node branches on what the student *says* about themselves. A `choice`, `score` or `noul` node branches on what the AI *reads* in what the student has already produced. They are the same three shapes, with the AI answering instead of the student:

| Answered by the AI | Answered by the student  | The answer is                                |
| ------------------ | ------------------------ | -------------------------------------------- |
| `choice`         | a`form` with `radio` | the name of one of the options listed        |
| `score`          | `quiz.percent`         | a position on a scale of levels              |
| `noul`           | `bool`                 | the probability that the answer is yes, 0–1 |

The student never stops at one of these nodes. They are passed through: the AI is asked, the answer is stored, and the course carries on along the first edge whose condition that answer satisfies.

The answer is always **inside the list the author wrote**. A choice node can only return one of its own options, and a score node only a position on its own scale — never something else, and never free text that has to be parsed back into shape. That is the whole point of this class of node, and it is why grading lives here rather than in a prompt that asks for a number and hopes to find one.

The course does not name the model that answers them. The player does, pinned to an exact version, and it also decides how sure that model has to be for a judgement to count.

### How one is written

All three carry the same fields:

- **`state`** — what the AI is given to judge: an object of named fields, each a text written as it stands or saved data embedded with `{{STORAGE: key}}`. Only what is named here is sent.
- **`items`** — the questions. Each has a `key` (which becomes the storage key), an `instructions` (the question itself) and a `criteria` (the answers allowed).

`state`, `instructions` and `criteria` are instructions for the AI, not content for the student, so they carry no version per language. Only the node's `title` is translated, because it appears on the course map.

Give the `state` **the task as well as the answer**. A judgement that sees only what the student wrote cannot tell whether they wrote what was asked, and a criterion like "does not merely copy the source texts" is unjudgeable unless the source texts are there:

```json
"state": {
  "task": "Argue for one cat species you would adopt, in 150 to 250 words, covering habitat, diet and one trait.",
  "answer": "{{STORAGE: f1.text}}"
}
```

The `instructions` then point at a field by name, and say what to leave aside — a question that excludes nothing tends to weigh everything:

```
Judge how well the field answer backs its claims with evidence. Do not judge grammar, length or tone.
```

All the questions of a node are judged **together, in one call**, against the same `state`, and none of them sees the answer of another. Asking three narrow questions costs almost nothing over asking one, and gives a course that is easier to adjust afterwards: change the threshold in an edge rather than rewrite a prompt.

A node holds one kind of question only. To ask a `choice` and a `score` at the same point, chain two nodes.

### choice

```json
{
  "id": "c1",
  "type": "choice",
  "title": [{ "lang": "en", "text": "Pick the track" }],
  "content": {
    "state": {
      "task": "Explain in your own words why equivalent fractions name the same number.",
      "answer": "{{STORAGE: f1.text}}"
    },
    "items": [
      {
        "key": "track",
        "instructions": "Which track does this student need next, judging the field answer?",
        "criteria": {
          "remedial": "Confuses the basic concepts and needs them again",
          "standard": "Has the essentials and can carry on",
          "advanced": "Goes beyond what was taught",
          "unclear":  "The text is too short or too off-topic to tell"
        }
      }
    ]
  }
}
```

The names of the options (`remedial`, `standard`…) are what get stored and what the edges compare against, so they must not change with the language of the course — the same rule as the `value` of a quiz or form option. Include an option like `unclear` when the state may fit none of the others: the AI has to answer with one of them, and has nowhere else to put a case the list forgot.

### score

`criteria` is the scale, in order, from the low end to the high end. The position is the number of the level, so the first one listed is level 0:

```json
{
  "id": "s1",
  "type": "score",
  "title": [{ "lang": "en", "text": "Judge the text" }],
  "content": {
    "state": {
      "task": "Argue for one cat species you would adopt, in 150 to 250 words.",
      "answer": "{{STORAGE: f1.text}}"
    },
    "items": [
      {
        "key": "evidence",
        "instructions": "Judge how well the field answer backs its claims. Do not judge grammar.",
        "criteria": [
          "No evidence given for the claims",
          "Claims backed by one example",
          "Claims backed by several examples, weighed against each other"
        ],
        "points": [0, 100, 200]
      }
    ]
  }
}
```

The stored `s1.evidence` is **not a whole number**: it weights each level number by its probability, so `1.43` on this scale is an ordinary answer meaning "between the second and the third, nearer the second". Compare it with `gte` and `lt`, not with `eq`.

Alongside it the node stores `s1.evidence-confidence`. How the weight fell across the levels — `0.57` on level 1 and `0.43` on level 2, say — is not a key: the player keeps it for the node that writes the feedback, which receives it level by level with the text of each, so the rubric never has to be typed twice.

To judge several things at once, give each its own question and join them in an edge with `and`. That is better than one question trying to weigh everything: when the priorities change, the numbers in the edge change, not the wording of a prompt.

#### Points and grades

A question with `points` is also worth a number. The points line up with `criteria`, one per level, and the stored `-points` is the expected value — each level's points weighted by its probability:

```
0 × 0.00  +  100 × 0.57  +  200 × 0.43  =  143
```

The node then stores `s1.total` (the sum over every question that carries points) and `s1.percent` (that sum over the highest it could have been, 0–100). A rubric of five questions worth 200 points each gives a grade out of 1000, exactly as a human rubric would.

This is what a grade is in this format: **a number worked out from the judgement, never a second opinion asked of the AI.** The number the student is shown and the number that routes them are the same number, so they cannot disagree. Leave `points` out on a question that only decides where the student goes next.

#### Confidence

Each question of a `choice` or a `score` also stores `-confidence`: how sure the AI is, from 0 to 1.

How sure it has to be for the judgement to count at all is not written in the course. The player decides it, next to the model it runs, because the number means nothing apart from that model. When any question of a node comes back under the player's floor, **the whole node counts as not judged**: nothing is stored, no edge testing its keys holds, and the student takes the unconditional edge.

A branch that is expensive to get wrong can ask for more than that, in its own edge — see [Fallback is not optional](#fallback-is-not-optional).

### noul

A yes/no question, answered with the probability that the answer is yes. `criteria` is optional and only says what a yes and a no cover:

```json
{
  "id": "n1",
  "type": "noul",
  "title": [{ "lang": "en", "text": "Ready to move on?" }],
  "content": {
    "state": {
      "answer": "{{STORAGE: f1.text}}"
    },
    "items": [
      {
        "key": "ready",
        "instructions": "Is this student ready for the next part, judging the field answer?",
        "criteria": {
          "true":  "The student names the mechanism, even loosely",
          "false": "The student only restates the result"
        }
      }
    ]
  }
}
```

The edges compare `n1.ready` against a threshold you pick: `0.5` when both answers are equally easy to act on, higher when acting on a wrong yes costs more, lower when missing a true yes costs more. A noul stores no `-confidence`: the probability is already the measure of how sure the AI is.

### Feedback from a judgement

A judgement is a number. Turning it into something a student can read is the job of a `dynamic-md` (or `dynamic-html`) node with a `from`:

```json
{
  "id": "dm1",
  "type": "dynamic-md",
  "title": [{ "lang": "en", "text": "Your feedback" }],
  "content": {
    "from": "s1",
    "prompt": [{ "lang": "en", "text": "Write 3 to 5 sentences to the student, in their language: one thing that works, up to two concrete improvements. Explain the level they reached in plain words. Do not judge again and do not give a number." }]
  }
}
```

With `from`, the AI receives — after the prompt — the `state` that node judged and the judgement itself, rendered in full: each question's instructions and its answer — on a score, the level reached, with the text of every level and the weight the judgement put on each; on a choice, the option picked; on a noul, the probability of a yes — then its points if any and its confidence. So the writer knows that `1.43` means *"between 'one example' and 'several examples, weighed', nearer the first"*, and says so, **without the rubric being written a second time**.

The prompt only says *how to write* — audience, length, tone, what to praise, what to correct. It must not judge again: the level is settled, and a feedback that argues with the number is the one thing this arrangement exists to prevent.

The chain, end to end:

```json
"nodes": [ "f1 (form, text-area)", "s1 (score, from f1.text)", "dm1 (dynamic-md, from s1)" ],
"edges": [
  { "from": "f1", "to": "s1" },
  { "from": "s1", "to": "dm1", "when": { "key": "s1.evidence", "operator": "gte", "value": 1 } },
  { "from": "s1", "to": "sm9" },
  { "from": "dm1", "to": "sm9" }
]
```

One judgement, one source of truth. The number that routes the student and the number the feedback explains are the same number.

Note that the unconditional edge of `s1` goes to `sm9`, **not** to `dm1`. A node written `from` a judgement is only reachable when that judgement exists; sending the fallback there would ask it to write from nothing, and a course that does is refused.

### Fallback is not optional

A judgement node decides nothing on its own — the edges leaving it do. **One of them must be unconditional**, because a judgement can land anywhere in its range, and because it may not happen at all.

A judgement does not happen when the call fails, or when the player does not accept the answer — one under its confidence floor, say. In either case **nothing is stored** — no level, no option, no confidence, no default, no middle value. No condition holds (see [Keys that do not exist yet](#keys-that-do-not-exist-yet)) and the student takes the unconditional edge.

That silence is deliberate. A grade and the feedback written from it both come out of the same answer, so a made-up number would not just send a student down the wrong path: it would become a confident, false account of their own work, addressed to them.

Use the confidence in an edge when one particular branch is expensive to get wrong — a stricter floor than the player's, for that path only:

```json
"edges": [
  { "from": "c1", "to": "sm5",
    "when": { "key": "c1.track", "operator": "eq", "value": "remedial" } },
  { "from": "c1", "to": "sm7",
    "when": { "and": [
      { "key": "c1.track",            "operator": "eq",  "value": "advanced" },
      { "key": "c1.track-confidence", "operator": "gte", "value": 0.8 }
    ] } },
  { "from": "c1", "to": "sm6" }
]
```

## Adaptive learning

Edges with conditions are what make the course adapt: two students who answer differently at the same node go on to different nodes. The branches can rejoin later, or never.

An edge may also lead **back** to a node already visited — "study again, then retake". Coming back is a new visit: quiz, form and bool nodes are answered again, and choice, score and noul nodes are judged again, so either way the new answers overwrite the old keys, while dynamic nodes keep the content already generated. Every cycle needs a way out that the student can reach.

This is how a rewrite loop is built: `f1 → s1`, and from `s1` an edge back to a tips node and on to `f1` when the level is too low. The student rewrites, the judgement runs again, and `f1.text` and the keys of `s1` are replaced.

### Example

After quiz `q1`, strong students move on to `sm2` while the others get a review node first:

```json
"edges": [
  { "from": "q1",  "to": "sm2", "when": { "key": "q1.percent", "operator": "gte", "value": 70 } },
  { "from": "q1",  "to": "sm3" },
  { "from": "sm3", "to": "sm2" }
]
```

## Extras

The format refuses any field it does not know, so that a typo is an error rather than a field quietly ignored. `extras` is the one exception. It can appear on `info`, on any node and on any edge, and it holds data that a particular tool or use case keeps with the course and that the format does not define: the competency a learning platform maps a node to, a tag for analytics, a note left by an authoring tool.

```json
{
  "id": "q1",
  "type": "quiz",
  "title": [{ "lang": "en", "text": "Check yourself" }],
  "content": { "...": "..." },
  "extras": {
    "acme-lms": { "competency": "fractions-1" }
  }
}
```

It is an object with at least one entry, and nothing inside it is checked. Give each tool its own key, as `acme-lms` above, so that several tools can share the field without overwriting each other.

Five rules keep it an extra rather than a second format:

- **A course works without its extras.** Whatever reads a course ignores the keys it does not know, and a player that ignores all of them still runs the whole course: the same nodes, in the same order, judged the same way.
- **Nothing in them reaches the AI or is content for the student.** What the AI is given is what the format names, and nothing else. Text a student reads belongs in the fields of the format, which carry a version per language and are checked for every language the course declares.
- **They are kept.** A tool that rewrites a course keeps the extras it does not understand, exactly as they were.
- **They are public.** They travel with the file wherever it is copied or downloaded, so they must never hold a secret, such as a key or a password.
- **What every player needs is not an extra.** When something kept here turns out to be needed by every player, it belongs in the format as a field of its own.

`extras` is allowed on `info`, on a node and on an edge, and nowhere else: not inside `content`, and not on a question or an option. Data about a part of a node goes in the extras of the node.

## Revisions

The schema stays at `v1` while its changes are additive: every course that was valid stays valid and behaves the same. Players must be updated before courses that use a new feature are published, since an older player shows a new `{{STORAGE}}` as written and refuses a `ctx.` key in an edge.

- **2026-12** — The `static-html-advanced` node (`sha`) and the optional [shared resources](#shared-resources) it uses. It replaces an earlier draft that put these fields in `static-html`, `static-md`, `dynamic-md` and `dynamic-html`; those types have only their original fields. Courses using it require a player that supports the new type.
- **2026-12** — `info` accepts `disclaimer`, a notice in each language that the player can show. Courses using it require a player that supports it: an older one refuses the field.
- **2026-12** — Links in markdown accept attributes in braces, `{.name key=value}`, as presentation hints. An older player shows the braces as written.
- **2026-12** — Form fields accept `initial`, a starting value written as a literal or with `{{STORAGE: key}}`. Courses using it require a player that supports it: an older one refuses the field.
- **2026-12** — The `action` node adds named services, parameter templates and responses stored under the node's ID. Courses using it require a player that supports the new type.
- **2026-12** — `{{STORAGE: key}}` in student-facing markdown, inline markdown and `static-html`, excluding code. The player provides context under `ctx.` keys.

## Known limitations

- **The task is written twice.** A writing task appears in the `instructions` of the form, translated for the student, and again in the `state` of the judgement, in the language the AI is addressed in. There is no way for a judgement to reference a node's instructions, so the two are kept in step by hand. Change one and change the other.
- **A judgement gives no reasons.** The model returns a level, a distribution and a confidence — never prose. The node that writes the feedback therefore re-reads the student's answer to say *why*, anchored on a level it may not contradict. The verdict cannot drift; the wording of the justification still can.
