# Edukors Graph: instructions for AI agents

An open standard for courses described as graphs, with a reference player and a Moodle plugin. The course editor lives in
another repository, [edukors_graph_editor](https://github.com/mgarlabx/edukors_graph_editor).

| Path | What |
| --- | --- |
| `schema/` | The standard: `schema.json` is the source of truth, `schema.README.md` explains it |
| `player/` | Reference server: plain PHP 8.1+ and MySQL, no framework, no Composer, no build step |
| `plugin/` | Moodle activity; `edukorsplayer/` is the module, `dist/` the installable ZIP |
| `samples/` | Sample courses |

## Rules

- **The schema is a contract.** A change to it also touches `schema/schema.README.md`, `player/src/validate.php`, the
  plugin's copies and the editor's validator. Discuss it before writing code.
- **Existing courses must keep working.** New fields are optional.
- **Each player is code of its own.** The player here, the plugin's and the editor's have different adaptations: never
  copy one file over another. Read the target and port the change by hand. The editor copies only the schema.
- The plugin's adapted copies are in `plugin/edukorsplayer/vendor/edukors/` and `plugin/edukorsplayer/assets/`.
  `plugin/docs/upstream.json` is a historical record of the original files, not a sync.
- Prompts, rubrics and points never reach the browser: the server runs the AI.
- `player/private/config.php` holds passwords and keys and is not versioned. Never show or commit it; new settings go in
  `config.sample.php`, with sample values.
- `player/tools/deploy.sh` changes a server: do not run it to test.

## Checking

```sh
php -l player/src/validate.php       # the syntax of each PHP file changed

cd plugin                            # PHP CLI, Node.js and Python 3
php tests/domain.php
php tests/runtime.php
node tests/javascript.mjs
```

These tests use stand-ins for Moodle and do not replace installing the plugin in a real one. The player has no automated
tests here; the editor's repository compares its own validation with `player/src/validate.php`.

`python3 scripts/package.py`, also in `plugin/`, rebuilds the ZIP in `dist/`: run it only when preparing a new version.

## Read before changing

| Subject | Document |
| --- | --- |
| Fields, conditions, `{{STORAGE: …}}`, shared resources | `schema/schema.README.md` |
| Installation, LTI, judgements, database, design decisions | `player/player.README.md` |
| Moodle plugin: behavior, limits, maintenance (in Portuguese) | `plugin/plugin.README.md` |
| What was validated in Moodle, and what was not (in Portuguese) | `plugin/docs/VALIDACAO.md` |
| Sample courses | `samples/samples.README.md` |
