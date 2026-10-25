import fs from 'node:fs/promises';
import vm from 'node:vm';
import assert from 'node:assert/strict';
const bridge = await fs.readFile('edukorsplayer/assets/moodle-bridge.js', 'utf8');
const template = await fs.readFile('edukorsplayer/assets/course_player.html', 'utf8');
const start = template.indexOf('<script>', template.indexOf('<script type="application/json" id="edukors-player-boot">')) + 8;
const script = template.slice(start, template.indexOf('</script>', start));
new vm.Script(script); // Syntax of the actual patched executable script.
let serverRevision = 4;
let fail = false;
let inFlight = 0;
let maximum = 0;
let serverState;
const sent = [];
const listeners = {};
const elements = {'edukors-save-label': {}, 'edukors-save-retry': {hidden: true}};
const config = {scope: 'fixture', state: {currentId: 'f1', history: [], vars: {}, answers: {}}, revision: 4,
  sesskey: 'session', url: '/api', gradeNode: 's1', strings: {saving: 'saving', saved: 'saved', conflict: 'conflict', savefailed: 'failed', aifailed: 'AI failed'}};
const context = vm.createContext({console, Response, Blob, setTimeout, clearTimeout,
  MutationObserver: class { observe() {} },
  document: {documentElement: {}, getElementById: id => id === 'edukors-server' ? {textContent: JSON.stringify(config)} : elements[id],
    querySelector: () => null, addEventListener: (event, fn) => {listeners[event] = fn;}},
  navigator: {sendBeacon() {}}, location: {reload() {}},
  localStorage: {setItem() { throw new Error('Storage denied'); }},
  addEventListener: (event, fn) => { listeners[event] = fn; },
  fetch: async (_url, options) => {
    const body = JSON.parse(options.body);
    sent.push(body); inFlight++; maximum = Math.max(maximum, inFlight);
    await new Promise(resolve => setTimeout(resolve, 5)); inFlight--;
    if (body.revision !== serverRevision) return new Response(JSON.stringify({error: {message: 'conflict'}}), {status: 409});
    if (fail) return new Response(JSON.stringify({error: {message: 'failed'}}), {status: 503});
    if (body.action === 'ai') return new Response(JSON.stringify({content: [{type: 'text', text: 'generated'}]}));
    serverState = body.state; serverRevision++;
    return new Response(JSON.stringify({state: serverState, revision: serverRevision}));
  }
});
context.window = context;
vm.runInContext(bridge, context);
assert.equal(context.edukorsRead().currentId, 'f1', 'Server seed works without browser storage');
const next = {...config.state, currentId: 'dm1', history: ['f1']};
await context.edukorsCommit(next);
assert.equal(context.edukorsRead().currentId, 'dm1');
context.edukorsDraft({...next, lang: 'pt'});
const response = await context.fetch('https://api.anthropic.com/v1/messages', {body: JSON.stringify({messages: [{content: '#edukors:dm1'}]})});
assert.equal((await response.json()).content[0].text, 'generated');
assert.deepEqual(sent.slice(-2).map(x => x.action), ['save', 'ai'], 'Draft flushed before AI');
await Promise.all([context.edukorsCommit({...next, lang: 'en'}), context.edukorsCommit({...next, lang: 'pt'})]);
assert.equal(maximum, 1, 'Saves serialized');
assert.equal(serverState.lang, 'pt');
fail = true;
await assert.rejects(() => context.edukorsCommit({...next, currentId: 'q1'}));
assert.equal(context.edukorsRead().currentId, 'dm1', 'Failed commit does not change local position');
assert.equal(elements['edukors-save-retry'].hidden, false);
fail = false;
await context.edukorsCommit({...next, currentId: 'q1'});
assert.equal(context.edukorsRead().currentId, 'q1');
serverRevision++;
await assert.rejects(() => context.edukorsCommit({...next, currentId: null}), /conflict/);
assert.equal(context.edukorsRead().currentId, 'q1', 'Stale tab cannot overwrite current state');

// Exercise real inherited view classes and the Moodle-specific generation/judge gates.
const playerContext = vm.createContext({console, setTimeout, clearTimeout, window: {}, document: {querySelector: () => null},
  navigator: {language: 'pt'}, MutationObserver: class { observe() {} }});
const executable = script.slice(0, script.indexOf('const startPlayer=')) +
  ';globalThis.views={QuizView,DynamicView,JudgeView,Texts};';
vm.runInContext(executable, playerContext);
const {QuizView, DynamicView, JudgeView, Texts} = playerContext.views;
const doc = JSON.parse(await fs.readFile('samples/moodle-quiz-ai.egf'));
const texts = new Texts('pt');
const quiz = new QuizView({step: doc.nodes.find(n => n.id === 'q1'), texts, isLive: true, answer: [1,null]});
assert.equal(quiz.isReady, false);
quiz.handleAction('quiz-option', {dataset: {question: '1', option: '1'}});
assert.equal(quiz.isReady, true);
assert.equal(quiz.collect().vars['q1.percent'], 50);
const dynamic = new DynamicView({step: doc.nodes.find(n => n.id === 'dm1'), texts, isLive: true, ai: {generate: async () => {throw new Error('offline');}}});
dynamic.mountEffects(); await new Promise(r => setTimeout(r, 10));
assert.equal(dynamic.status, 'failed'); assert.equal(dynamic.isReady, false);
let advanced = false; let retry = false;
playerContext.window.edukorsIsGradeNode = () => true;
playerContext.window.edukorsJudgeFailed = () => {retry = true;};
const judge = new JudgeView({step: {id: 's1', type: 'score', content: {items: []}}, texts, isLive: true,
  ai: {judge: async () => {throw new Error('offline');}}, onAdvance: () => {advanced = true;}});
judge.mountEffects(); await new Promise(r => setTimeout(r, 10));
assert.equal(advanced, false); assert.equal(retry, true);
console.log('JavaScript checks passed: server seed, storage denial, serialized saves, flush before AI, save failure/retry, stale-tab conflict, quiz resume, AI/judge failure gates; player syntax valid.');
