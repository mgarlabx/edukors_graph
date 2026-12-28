<div align="center">

# Edukors Graph

### Courses that branch, adapt and meet every student where they are, empowered by Large Language Models (LLM) and Decision Models.

An open standard and the tools around it for building **learning graphs**: courses described as **nodes** (what the student sees) and **edges** (where they go next).

![License](https://img.shields.io/badge/License-MIT%20%2B%20GPL--3.0--or--later-teal)
![Format](https://img.shields.io/badge/Format-JSON%20Schema-blue)
![Cost](https://img.shields.io/badge/Cost-Free%20forever-green)
![Languages](https://img.shields.io/badge/Languages-Any-blueviolet)

```mermaid
flowchart LR
    S([👋 Start]) --> D{{🎯 Diagnose<br/>gaps & goals}}
    D -->|already knows| A[⚡ Advanced track]
    D -->|needs basics| B[🧱 Foundations]
    B --> C[📚 Core lesson]
    A --> C
    C --> Q{{✅ Check<br/>understanding}}
    Q -->|struggled| R[🔁 Reinforce]
    R --> C
    Q -->|mastered| F([🏁 Finish])
```

<sub>One JSON file. Infinite paths. <b>The course adapts to the student — not the other way around.</b></sub>
</div>

---

# ****Notices****

1. **Edukors Graph is part of a larger project, [Edukors.org](https://edukors.org), a global and free teacher-training school for the use of artificial intelligence in education.**
2. **Courses are built in [Edukors Graph Editor](https://github.com/mgarlabx/edukors_graph_editor), a free desktop app for Windows, macOS and Linux. Its [README](https://github.com/mgarlabx/edukors_graph_editor#readme) is the place to start: download, installation and a tour of the app.**
3. **Example courses are in the [samples](samples/samples.README.md) folder, and more information is available at [edukors.org/graph](https://edukors.org/graph/).**

> **📥 Download Edukors Graph Editor** — [Windows (10 or 11, x64, Microsoft Store)](https://apps.microsoft.com/detail/9N0N0P3GVRCK) · [macOS (Apple Silicon and Intel, macOS 11+)](https://github.com/mgarlabx/edukors_graph_editor/releases/latest/download/Edukors-Graph-Editor-mac.dmg) · [Linux (x64, AppImage)](https://github.com/mgarlabx/edukors_graph_editor/releases/latest/download/Edukors-Graph-Editor-linux.AppImage) · [README](https://github.com/mgarlabx/edukors_graph_editor#readme)

# ****About****

## ****What problem does Edukors Graph solve?****

**It makes adaptive, personalized learning accessible to every educator.**

![Learning Graph Ecosystem](Fig_1.png)   

## ****Why does adaptive, personalized learning matter?****

**Adaptive learning is an old promise in education: give each student what they need, taking into account what they already know, letting them advance at their own pace and correcting mistakes the moment they happen. Apart from isolated initiatives, that promise has never been fulfilled at scale, mainly because the subject has been treated as a technological challenge rather than as a pedagogical approach.**

![Adptive and Personalization Flow](Fig_2.png)   

## ****What other benefits does Edukors Graph add?****

**Edukors Graph makes it possible to create courses that incorporate methodologies such as project-based learning, which increases student engagement with the course. Edukors Graph also makes it possible to generate self-contained files, so that a course can be taken with no internet connection ("unplugged"). Prewritten content, quizzes, forms and branching work fully offline.**

## ****Is Edukors Graph an app?****

**No. Edukors Graph is a standard, as SCORM and LTI are. It is a set of specifications to be read by computer systems, both to generate adaptive courses and to present them to students.**

## ****How does Edukors Graph deliver these benefits?****

**Systems built on Edukors Graph can create learning paths in the form of a graph, with many branches that adapt to each student's context, instead of the same linear path for everyone. With AI, teachers with no technical background can build complex courses that deliver personalized learning. Another benefit is portability: because there is a standard, a course can easily be moved from one platform to another.**

## ****What is a graph, and why does it matter?****

**A graph is a way of representing data, made of nodes and edges arranged in a mesh. Many applications use graphs. Car navigation systems use graphs in which intersections are the nodes and streets are the edges. In social networks, people are the nodes and their relationships are the edges. In streaming platforms, films and people are the nodes and preferences are the edges. Edukors Graph is a standard for building "learning graphs", in which the nodes are activities (texts, videos, exercises, assignments and so on) and the edges are the relations between them, determining their sequence and their branches.**

## ****How is Edukors Graph different from a "knowledge graph"?****

**Edukors Graph is not a knowledge graph; it is a learning graph. The main difference is that a knowledge graph only organizes the hierarchy of knowledge: it is not "playable", it cannot be executed by a learning system. A learning graph organizes the hierarchy of activities the students will carry out, so it is playable. A learning graph may even use a knowledge graph as the initial input for its design, but its focus is what the student will do throughout the course.**

## ****What is the difference between "adaptive" and "personalized"?****

**The original concept of an adaptive course is to determine the flow, or sequence, for each student. The content itself, however, is static, produced in advance. Today many authoring systems already use AI to produce courses, adaptive ones included. But the market standard is AI at authoring time and static content at runtime. Edukors Graph introduces the concept of **dynamic nodes**: at the teacher's discretion, some nodes generate their content in real time, from information collected from the student during their interaction with the course.**

## ****How does Edukors Graph relate to artificial intelligence?****

**Courses are built in the [builder](#builder), a desktop app with an AI agent beside the course map. The teacher asks the agent to plan, write, review, translate or fix parts of the course, and each change waits, by default, for the teacher's approval. AI also works inside the course, while the student takes it: dynamic nodes generate content with a language model (LLM), and the judgement nodes are answered by a Decision Model.**

## ****What is the human role in generating courses with Edukors Graph?****

**Generating courses with AI under the premises of Edukors Graph is an iterative process, with the teacher reviewing what is produced, requesting changes and steering the flow of the graph. Moreover, the final product of a course generated with the Edukors Graph specifications is a single JSON file, which allows direct editing, with no AI at all.**

## ****Are there other initiatives with the same goal?****

**There are initiatives that cover parts of the problem, but none solves it completely. Among educational standards, [IMS Simple Sequencing](https://www.imsglobal.org/simplesequencing/index.html), incorporated into [SCORM 2004](https://scorm.com/scorm-explained/), defines conditional sequencing rules, but in complex XML and with no relation to AI. [IMS Learning Design](https://www.imsglobal.org/learningdesign/index.html) was an ambitious proposal to describe pedagogical paths, but its complexity limited adoption in practice. [GIFT](https://gifttutoring.org) (Generalized Intelligent Framework for Tutoring) allows the authoring of adaptive tutors and underlies part of the work of the IEEE P2247 group on [adaptive instructional systems](https://sagroups.ieee.org/ltsc/workgroups/), but it follows the classic model of intelligent tutoring systems, without generative AI. Among authoring tools, [H5P Branching Scenario](https://h5p.org/branching-scenario) allows the creation of branching content, but without recording the student's state or generating content with AI.**

**Outside education, two families of tools come close to the architecture of Edukors Graph. Interactive-fiction tools such as [Twine](https://twinery.org), [Ink](https://www.inklestudios.com/ink/) and [Yarn](https://yarnspinner.dev) combine a graph, variables and conditions, but have no pedagogical focus. AI workflow description languages, such as the [Open Agent Specification](https://arxiv.org/abs/2510.04173), represent flows in JSON as graphs, with nodes that call language models and nodes for conditional branching, but they have no notion of student, assessment, grade or teaching content. Forms with conditional logic described in JSON, such as those of [SurveyJS](https://surveyjs.io), also share part of this logic, without the purpose of teaching.**

**The initiative closest to Edukors Graph is EduKG ([edukg.org](https://edukg.org)), a standardization effort conducted within the IEEE under project [P2807.6](https://standards.ieee.org/ieee/2807.6/10884/), "Guide for Architectural Framework and Application of Educational Knowledge Graphs", with the participation of institutions such as Tsinghua, Beijing Normal University, Shanghai Jiao Tong, Squirrel AI, Intel and Lenovo.**

## ****Why is Edukors Graph different from what already exists?****

**Edukors Graph sits at the intersection of two worlds that have so far moved separately: the pedagogical sequencing of educational standards and the workflows built on generative AI. We know of no other open, single-file specification that describes the adaptive course itself, with its nodes, its branching rules, the points where AI generates content, and the student's state.**

**Some characteristics reinforce this difference. Branching rules have simple, predictable semantics: the first condition that holds decides the path, there is always a default path (the "fallback"), and a missing piece of information never satisfies a condition. The student's state (for example, the score in a quiz or the goal declared in a form) uses a single naming system, valid both in branching conditions and in the instructions sent to the AI. Dynamically generated content is stored, so the student always sees the same result when revisiting a node. Support for multiple languages is native. HTML content, especially the content generated by AI, runs in an isolated environment (a "sandbox"), for safety. Finally, the specifications are described in enough detail for a language model to generate valid courses, which makes authoring possible for teachers with no technical background.**

**The comparison with EduKG is the one that best delimits this scope, precisely because they are two standards with similar names and different purposes. EduKG is a knowledge-representation standard: it describes the domain, the available resources and the pedagogical rules that apply to them, to be consulted by learning systems. Edukors Graph describes the course itself, the path the student follows, in a single JSON file, readable and editable by a teacher and executable by a player. There are two further, deeper differences. The first is the role of AI: in EduKG it consumes the graph, whereas in Edukors Graph it is also the author of the course and, in dynamic nodes, the generator of content at runtime. The second is the barrier to entry. Building an EduKG presupposes a technical team, an ontology and semantic infrastructure, whereas Edukors Graph was designed so that a single teacher, supported by an AI assistant, can produce a complete course. The two are complementary, and an EduKG can perfectly well serve as input for designing a course in Edukors Graph.**

# ****Technical overview****

**Edukors Graph is a standard and a set of resources for developing and implementing learning graphs.**

**Developing courses in graph form makes it possible to personalize learning paths, extracting the most value from artificial intelligence to offer students adaptive experiences that adjust to each individual profile, taking into account learning gaps, preferences (pains and desires) and needs for deeper study.**

**Edukors Graph is built on the following core principles:**

- ****Free of charge**: the resources made available here can be used by anyone at no cost.**
- ****Open**: the resources are open, the source code is accessible and community contributions are welcome.**
- ****Multilingual**: the resources allow courses to be built in any language.**
- ****Responsible use**: the resources are intended exclusively for education and must be employed with the goal of the sustainable development of society and the planet through education.**

**The project has three parts. The **schema** is the standard itself. The **builder** and the **player** are the tools around it, and both must stay compatible with the schema. The schema, the player and a native Moodle activity plugin live in this repository; the builder, [Edukors Graph Editor](https://github.com/mgarlabx/edukors_graph_editor), is a desktop app with a repository of its own.**

## ****Schema****

**The centerpiece is the schema ([schema](schema) folder): a [JSON Schema](https://json-schema.org) (draft 2020-12) describing a course as a single JSON file, saved with the `.egf` extension (Edukors Graph Format), with three required parts and an optional resource library.**

- **`info` — metadata: title, author, version, languages, the `start` node and an optional course-wide `system-prompt` for the AI.**
- **`nodes` — the steps of the course, including content, activities, judgements and actions.**
- **`edges` — **in which order**: directed links between nodes. Because edges can carry conditions, the order is not fixed and the course adapts to each student.**
- **`resources` (optional) — shared styles, scripts, embedded media, templates and localized messages for `static-html-advanced` nodes.**

For multilingual courses, a `static-html-advanced` node holds one HTML body for all languages, and only its messages are translated. See the [authoring and resolution rules](schema/schema.README.md#shared-resources) and [bilingual example](schema/resources.egf). This node type requires support in the target validator and player.

**A course file should name the version of the standard it follows. The field is optional, but it lets editors validate the file as it is typed:**

```json
{
  "$schema": "https://edukors.org/graph/schema/v1/",
  "info":  { "...": "..." },
  "nodes": [ ],
  "edges": [ ]
}
```

**Node ids carry their type as a prefix (`sm1`, `q1`, `f1`, `a1`, and so on).**

| Type             | What it is                                                                          | Stores data? |
| ---------------- | ----------------------------------------------------------------------------------- | :----------: |
| `static-md`    | Markdown written in advance, shown as written.                                      |      No      |
| `static-html`  | HTML built in advance, rendered in a sandbox.                                       |      No      |
| `static-html-advanced` | HTML built in advance from shared resources and translated messages, in a sandbox. |      No      |
| `dynamic-md`   | A prompt the AI runs during the course; the markdown it returns is shown.           |     Yes     |
| `dynamic-html` | A prompt the AI runs during the course; the HTML it returns is shown, in a sandbox. |     Yes     |
| `quiz`         | A set of multiple-choice questions.                                                 |     Yes     |
| `form`         | A form the student fills in — including a writing task.                            |     Yes     |
| `bool`         | A yes/no question, usually asked to choose between two paths.                       |     Yes     |
| `action`       | A request for the player host to run a named service.                               |     Yes     |
| `choice`       | The AI picks one of the options the author listed, and never anything else.         |     Yes     |
| `score`        | The AI places the student on a scale of levels the author wrote.                    |     Yes     |
| `noul`         | The AI answers a yes/no question with the probability that the answer is yes.       |     Yes     |

**`choice`, `score` and `noul` run in the background and judge what the student has already produced. A `choice`, for example, can read what a student wrote and select the remedial, standard or advanced track.**

**A text the student writes is a `form` with a `text-area`; a `score` node judges it against the scale its author wrote, with `points` per level turning that judgement into a grade; and a `dynamic-md` node with `from` writes the comment out of that same judgement. One judgement, one source of truth: the number that routes the student and the number the feedback explains cannot disagree.**

**The course stores student answers, AI judgements and service responses under keys such as `f1.text`, `s1.evidence` and `a1.moderation.status`. A `when` condition tests those values to decide the path. The player takes the first outgoing edge whose condition holds. An edge without `when` is the fallback.**

```json
"edges": [
  { "from": "q1",  "to": "sm2", "when": { "key": "q1.percent", "operator": "gte", "value": 70 } },
  { "from": "q1",  "to": "dm1" }
]
```

**In **prompts**, `{{STORAGE: key}}` inserts the stored value, so a dynamic node can write for one particular student: `Write a study plan for a student whose goal is: {{STORAGE: f1.goal}}`.**

**Every text the student reads is a list of `{ "lang", "text" }` entries, one per language of the course. Markdown accepts inline HTML and LaTeX formulas, which the player typesets with KaTeX.**

**A course file is plain JSON, and `.egf` only says which JSON it is. Applications that write a course should save it as `.egf`, and applications that open one should look for `.egf` first — while still accepting `.json`, the extension used before. Editors need to be told once that `.egf` is JSON to keep validating it as it is typed. See [The .egf file](schema/schema.README.md#the-egf-file) for the details.**

**See the [schema.README](schema/schema.README.md) for the full description of the standard, and the field descriptions inside [schema.json](schema/schema.json) for the exact contract.**

## ****Builder****

**The **builder** is [Edukors Graph Editor](https://github.com/mgarlabx/edukors_graph_editor), a free desktop app for Windows (10 or 11, x64), macOS (11 or later, Apple Silicon and Intel) and Linux (x64) in which authors create and edit courses. It has a repository of its own, and its [README](https://github.com/mgarlabx/edukors_graph_editor#readme) is the entry point for anyone who wants to build a course.**

> **📥 [Download for Windows](https://apps.microsoft.com/detail/9N0N0P3GVRCK) · [Download for macOS](https://github.com/mgarlabx/edukors_graph_editor/releases/latest/download/Edukors-Graph-Editor-mac.dmg) · [Download for Linux](https://github.com/mgarlabx/edukors_graph_editor/releases/latest/download/Edukors-Graph-Editor-linux.AppImage) · [Read the README](https://github.com/mgarlabx/edukors_graph_editor#readme)**
>
> **The apps are notarized and approved: the macOS version is notarized by Apple, and the Windows version is approved by Microsoft and distributed through the Microsoft Store.**
>
> - **Windows:** open the editor's page in the Microsoft Store and click *Install*. Does your school block the Microsoft Store? Download the [`.exe` installer](https://github.com/mgarlabx/edukors_graph_editor/releases/latest/download/Edukors-Graph-Editor-windows.exe). Outside the store, Windows may still show security warnings, even though the app is approved: in the browser, keep the file; on the “Windows protected your PC” warning, click *More info* and then *Run anyway*.
> - **macOS:** a `.dmg` file, notarized by Apple. Open the file and drag the app into the Applications folder.
> - **Linux:** an `.AppImage` file. Make the file executable (`chmod +x`) and open it, no installation needed.
>
> **Once installed, the app updates itself.**

**The author sees the course as a map, in the style of n8n, and builds or adjusts it with their own hands:**

- ****The map**: a box for each node and an arrow for each edge, which can be dragged, connected, copied and arranged automatically. Several courses can be open at once, in tabs.**
- ****The inspector**: a form for the content of each node, in every language the course declares, with edge conditions built from menus.**
- ****Validation**: the course is checked as the author works, against the rules of the standard, and each problem is shown where it is.**
- ****The EGF tab**: the course file itself, editable and kept in step with the map.**
- ****The preview**: the course runs as a student sees it, in the project's own player. AI steps run for real with an [OpenRouter](https://openrouter.ai) key; without one, the author picks the judgements.**
- ****The AI agent**: a panel with an agent (Claude Code, which comes with the app, or Antigravity or Codex) that reads the open course and changes it on request. Each change waits, by default, for the author's approval, and everything can be undone.**
- ****Export**: a single HTML file that runs the course on its own, with no server.**

**Each course is saved as a single `.egf` file, the file the player imports, with no conversion. The position of each box on the map goes in the node's `position` field, which players ignore; the course map draws the boxes where the author left them when every node has one.**

**The app's [README](https://github.com/mgarlabx/edukors_graph_editor#readme) covers the download and installation, and its teacher's guide, in [Portuguese](https://github.com/mgarlabx/edukors_graph_editor/blob/main/docs/teacher-guide.md), [English](https://github.com/mgarlabx/edukors_graph_editor/blob/main/docs/teacher-guide.en.md) and [Spanish](https://github.com/mgarlabx/edukors_graph_editor/blob/main/docs/teacher-guide.es.md), explains how to use it step by step.**

## ****Player****

**The **player** is the server that delivers courses to students. It is a reference implementation in plain PHP (8.1 or later, no framework, no Composer dependency) with MySQL. It takes the standalone player in [player/assets](player/assets), unchanged, and adds around it what a real deployment needs:**

- ****LTI 1.3**: students arrive from Moodle, Canvas or Blackboard, already identified. The integration is one-way, with no grade passback.**
- ****Inference**: dynamic nodes and judgements both run on the server, through [OpenRouter](https://openrouter.ai), with the server's own key and any model it names. The prompts of a course never reach the browser — nor the rubric, the points or the options of a `choice`, `score` or `noul` node, which the browser is simply told the result of. Every call is checked against where the student actually is, with an hourly limit per student and a daily limit for the whole server.**
- ****Progress**: where each student is, what they answered and what the AI wrote for them, stored in MySQL, so any device resumes where the last one stopped.**
- ****Offline copy**: one self-contained HTML file the student can download and run with no network.**
- ****Admin**: courses and their versions, students, LMS platforms and a log of AI calls.**

**This player is only one example of an implementation. Other players may be developed by the community to meet specific needs.**

**See the [player.README](player/player.README.md) for installation, LMS registration and the design decisions.**

## ****Moodle plugin****

**The [Moodle plugin](plugin/plugin.README.md) delivers `.egf` courses as native Moodle activities, with an administrative course library, a fixed course snapshot per activity, progress and AI results stored per student, and quiz or AI `score` grades sent to the Moodle gradebook on completion. It uses Moodle authentication and storage; no separate Edukors server or LTI registration is required. AI calls run on the server with the administrator's OpenRouter configuration.**

**The current release is an experimental proof of concept, `0.1.2-poc`, manually accepted on Moodle 5.0.7+ (Build: 20260519). Compatibility with other versions has not been established. Backup/restore and multiple attempts are not implemented. The integration is GPL-3.0-or-later, with MIT notices preserved for reused Edukors code. See [plugin.README](plugin/plugin.README.md) for installation, configuration, tests, limitations and licenses.**

# ****Getting started****

****Explore a course.** Eight example courses, with explanations, are in the [samples](samples/samples.README.md) folder. Open one in the builder to see its map and walk it as a student in the preview, or open it at [edukors.org/graph](https://edukors.org/graph/), where each example also runs in the player and has a short video. Read a course's `.egf` file next to the [schema.README](schema/schema.README.md) to learn the standard.**

****Build a course.** Download [Edukors Graph Editor](https://github.com/mgarlabx/edukors_graph_editor) for [Windows](https://apps.microsoft.com/detail/9N0N0P3GVRCK), [macOS](https://github.com/mgarlabx/edukors_graph_editor/releases/latest/download/Edukors-Graph-Editor-mac.dmg) or [Linux](https://github.com/mgarlabx/edukors_graph_editor/releases/latest/download/Edukors-Graph-Editor-linux.AppImage), create a course or open an `.egf` file, and work on its map. The app's [README](https://github.com/mgarlabx/edukors_graph_editor#readme) walks through the installation, and its teacher's guide through everything else.**

****Deliver a course to students.** Deploy the [player](player) server (PHP 8.1+ with `pdo_mysql`, `curl`, `openssl` and `json`, a MySQL database, an OpenRouter key and HTTPS), import the course `.egf` file and register the server as an LTI 1.3 tool in the LMS. The [player.README](player/player.README.md) walks through every step, including Moodle.**

**Deliver directly in Moodle.** Install the [Moodle plugin ZIP](plugin/dist/mod_edukorsplayer-0.1.2.zip), configure it, upload an `.egf` to its administrative library and add an Edukors Graph activity to a course. Follow the [plugin installation guide](plugin/plugin.README.md#instalar-e-testar).

# ****Repository layout****

**[schema](schema) holds the standard, [player](player) the standalone server, [samples](samples) the example courses, and [plugin](plugin/plugin.README.md) the native Moodle integration with its tests and installable ZIP. Only `schema/schema.json` is copied verbatim into the builder's repository: it changes here, and the builder takes it as it is. The builder's player and course map are its own code, separate from the ones in `player/assets/`.**

# ****An ecosystem****

**More than a standard or a specification, Edukors Graph can become the basis of a global ecosystem:**

- ****Authors**: teachers anywhere in the world will be able to produce advanced courses in the builder, with its AI agent alongside. The `.egf` files created are small and very light, easy to port, and can form international catalogues of open courses. Translating a course in the Edukors Graph standard takes a single request to the builder's AI agent.**
- ****Providers**: courses created by authors can be hosted by providers, those who have the player developed and deployed on their infrastructure. This allows providers of all kinds: internal or open, commercial or community-run, and so on. Course marketplaces, with different monetization models, may even emerge.**
- ****Consumers**: learning management systems (LMS) deployed in educational institutions across the planet will be able to consume the courses developed by authors and made available by providers. Some consumers may even integrate the whole cycle, being authors and providers as well.**

# ****Contributing****

**This project is open source and community-driven, contributions of any size are welcome.**

**Whether you want to fix a typo, report a bug, improve the documentation, suggest a feature, or implement something new, there's a place for you here. You don't need to be an expert, and you don't need permission to get started. Teachers count too: a course that broke, a rule that read badly, a translation that came out wrong. Each of those is worth an issue.**

****Ways to help:****

- ****Report bugs** — open an [issue](https://github.com/mgarlabx/edukors_graph/issues) describing what happened and how to reproduce it. If a course misbehaved, attach its `.egf` file.**
- ****Suggest ideas** — start a [discussion](https://github.com/mgarlabx/edukors_graph/discussions) before writing code for larger changes, and always before changing the schema.**
- ****Write code** — the player is plain PHP, and the viewer and player are single HTML files. Nothing here needs a build step or a dependency. The builder has a [repository of its own](https://github.com/mgarlabx/edukors_graph_editor).**
- ****Improve the docs** — clearer documentation is as valuable as a new feature.**
- ****Review pull requests** — a second pair of eyes always helps.**

****Getting started:****

1. **Fork the repository and clone it locally.**
2. **Create a branch for your change: `git checkout -b my-change`.**
3. **Make your changes and commit them with a clear message.**
4. **Push the branch and open a pull request describing what you changed and why.**

****Before you open a pull request:****

- ****Remember the builder.** `schema/schema.json` is copied verbatim into the builder's repository, and its validator follows the same rules as `player/src/validate.php`. The builder has its own player and course map: a change to the two HTML files in `player/assets/` is ported there by hand, never by copying the file.**
- **Remember the Moodle plugin.** It bundles adapted copies of the player, validator, AI helpers and schema. Review shared-source changes against `plugin/docs/upstream.json`, preserve Moodle adaptations and run the checks documented in [plugin.README](plugin/plugin.README.md#verificação-local).

- ****Treat the schema as the contract.** A change to it also touches the validators (`player/src/validate.php` here, and the builder's own) and [schema.README](schema/schema.README.md). They move together or not at all.**

**If anything is unclear or you get stuck, open an issue and ask — questions are contributions too.**

# ****License****

**The schema, standalone player and original Edukors resources are licensed under the MIT License — see [LICENSE](LICENSE.md). The Moodle integration in `plugin/edukorsplayer/` is GPL-3.0-or-later — see [COPYING.txt](plugin/edukorsplayer/COPYING.txt). Reused MIT code retains its original license and notices; see [THIRD_PARTY.md](plugin/edukorsplayer/THIRD_PARTY.md).**

**Copyright (c) 2026 Edukors.org - Maurício Garcia**
