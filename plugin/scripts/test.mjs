import fs from 'node:fs/promises';
import path from 'node:path';
import {fileURLToPath, pathToFileURL} from 'node:url';
import {execFileSync} from 'node:child_process';
import assert from 'node:assert/strict';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
process.chdir(root);
const {chromium} = await import(process.env.PLAYWRIGHT_MODULE ? pathToFileURL(process.env.PLAYWRIGHT_MODULE).href : 'playwright');
const php = data => JSON.parse(execFileSync('php', ['tests/browser-fixture.php'], {input: JSON.stringify(data), encoding: 'utf8'}));
const initial = php({action: 'initial'});
const records = new Map();
const get = user => {
  if (!records.has(user)) records.set(user, {state: structuredClone(initial.state), revision: 0, ai: {}, calls: 0, grade: null});
  return records.get(user);
};
const template = await fs.readFile('edukorsplayer/assets/course_player.html', 'utf8');
const bridge = await fs.readFile('edukorsplayer/assets/moodle-bridge.js', 'utf8');
const css = await fs.readFile('edukorsplayer/assets/moodle.css', 'utf8');
let failSave = false;
let failAI = false;
const errors = [];
const browser = await chromium.launch({headless: true});
async function open(user) {
  const context = await browser.newContext();
  await context.route('**/*', async route => {
    const url = new URL(route.request().url());
    if (url.hostname !== 'edukors.test') return route.abort();
    const record = get(user);
    if (url.pathname === '/api') {
      const body = route.request().postDataJSON();
      if (body.sesskey !== 'fixture-session') return route.fulfill({status: 403, json: {error: {message: 'session'}}});
      if (body.revision !== record.revision) return route.fulfill({status: 409, json: {error: {message: 'Conflito: recarregue'}}});
      if (body.action === 'ai') {
        if (failAI) return route.fulfill({status: 503, json: {error: {message: 'IA indisponível'}}});
        assert.equal(body.node, record.state.currentId);
        if (!record.ai[body.node]) { record.ai[body.node] = {text: 'Conteúdo gerado para ' + user}; record.calls++; }
        return route.fulfill({json: {content: [{type: 'text', text: record.ai[body.node].text}]}});
      }
      if (failSave) return route.fulfill({status: 503, json: {error: {message: 'Falha simulada ao salvar'}}});
      const result = php({action: 'save', old: record.state, state: body.state, owned: record.ai[record.state.currentId] || {}});
      if (result.error) return route.fulfill({status: 400, json: {error: {message: result.error}}});
      record.state = result.state; record.grade = result.grade; record.revision++;
      return route.fulfill({json: {...result, revision: record.revision}});
    }
    const config = {scope: 'test.' + user, state: record.state, revision: record.revision,
      grade: record.grade, url: 'http://edukors.test/api', sesskey: 'fixture-session', gradeNode: 'q1', courseUrl: '/course',
      strings: {saving: 'Salvando', saved: 'Salvo no Moodle', savefailed: 'Falha ao salvar', conflict: 'Conflito',
        retry: 'Tentar novamente', backtocourse: 'Voltar ao curso', aifailed: 'IA indisponível'}};
    const payload = JSON.stringify({course: initial.course, scope: config.scope, lang: 'pt'}).replaceAll('<', '\\u003c');
    let html = template.replace(/(<script type="application\/json" id="edukors-player-boot">)[\s\S]*?<\/script>/,
      (_, start) => start + payload + '</script><script type="application/json" id="edukors-server">' +
        JSON.stringify(config).replaceAll('<', '\\u003c') + '</script><script>' + bridge + '</script>');
    html = html.replace('</head>', '<style>' + css + '</style></head>');
    return route.fulfill({contentType: 'text/html', body: html});
  });
  const page = await context.newPage();
  page.on('pageerror', error => errors.push(error.message));
  await page.goto('http://edukors.test/view');
  if (await page.locator('[data-action="start"]').isVisible()) await page.locator('[data-action="start"]').click();
  return {context, page};
}
async function eventually(check, label) {
  for (let i = 0; i < 100; i++) { if (check()) return; await new Promise(r => setTimeout(r, 50)); }
  throw new Error(label);
}
async function complete(page) {
  const section = page.locator('[data-action="open-section"]');
  if (await section.isVisible()) await section.click();
  await page.locator('[data-action="complete"]').click();
}
try {
  let {context, page} = await open('student1');
  await complete(page);
  await eventually(() => get('student1').state.currentId === 'f1', 'form transition');
  await page.locator('[data-field="objetivo"]').fill('Aprender a integrar o Moodle.');
  await eventually(() => get('student1').state.answers.f1?.objetivo === 'Aprender a integrar o Moodle.', 'draft persisted');
  await context.close();
  ({context, page} = await open('student1'));
  assert.equal(await page.locator('[data-field="objetivo"]').inputValue(), 'Aprender a integrar o Moodle.');
  failAI = true;
  await complete(page);
  await eventually(() => get('student1').state.currentId === 'dm1', 'AI transition');
  await page.locator('[data-action="generate"]').waitFor();
  assert.equal(await page.locator('[data-action="complete"]').isDisabled(), true);
  failAI = false;
  await page.locator('[data-action="generate"]').click();
  await eventually(() => get('student1').calls === 1, 'AI generation');
  await page.getByText('Conteúdo gerado para student1', {exact: true}).waitFor();
  await context.close();
  ({context, page} = await open('student1'));
  await page.getByText('Conteúdo gerado para student1', {exact: true}).waitFor();
  assert.equal(get('student1').calls, 1);
  await complete(page);
  await page.locator('[data-question="0"][data-option="1"]').click();
  await eventually(() => get('student1').state.answers.q1?.[0] === 1, 'partial quiz persisted');
  await context.close();
  ({context, page} = await open('student1'));
  assert.equal(await page.locator('[data-question="0"][data-option="0"]').isDisabled(), true);
  await page.locator('[data-question="1"][data-option="1"]').click();
  failSave = true;
  await complete(page);
  await page.getByText('Falha simulada ao salvar', {exact: true}).waitFor();
  assert.equal(get('student1').state.currentId, 'q1');
  failSave = false;
  await page.locator('#edukors-save-retry').click();
  if (await page.locator('[data-action="start"]').isVisible()) await page.locator('[data-action="start"]').click();
  await eventually(() => get('student1').state.currentId === 'sm2', 'save retry resumes');
  await complete(page);
  await eventually(() => get('student1').state.currentId === null, 'completion persisted');
  assert.equal(get('student1').grade, 50);
  assert.equal(await page.locator('[data-action="restart"]:visible').count(), 0);
  await fs.mkdir('test-results', {recursive: true});
  await page.screenshot({path: 'test-results/completed.png', fullPage: true});
  await context.close();
  ({context, page} = await open('student1'));
  assert.equal(get('student1').grade, 50);
  assert.equal(get('student1').state.currentId, null);
  await context.close();
  ({context, page} = await open('student2'));
  assert.equal(get('student2').state.currentId, 'sm1');
  assert.deepEqual(get('student2').state.answers, {});
  const other = await open('student2');
  await complete(page);
  await eventually(() => get('student2').state.currentId === 'f1', 'second user progress');
  await complete(other.page);
  await other.page.getByText('Conflito: recarregue', {exact: true}).waitFor();
  assert.equal(get('student2').state.currentId, 'f1');
  await other.context.close(); await context.close();
  assert.deepEqual(errors, []);
  console.log('Browser flow passed: drafts, new-browser resume, AI failure/cache, partial quiz, failed-save retry, grade 50, completion, independent users, stale-tab conflict.');
} finally { await browser.close(); }
