/* Moodle owns identity, durable state and grades. No API credentials live here. */
(function () {
  'use strict';
  const config = JSON.parse(document.getElementById('edukors-server').textContent);
  const key = 'edukors.player.' + config.scope;
  const nativeFetch = window.fetch.bind(window);
  let revision = config.revision;
  let finalGrade = config.grade ?? null;
  window.edukorsGrade = () => finalGrade;
  let queue = Promise.resolve();
  let draft = null;
  let timer;
  let active = 0;
  let failed = null;
  let conflict = false;
  let message = config.strings.saved;
  let memory = JSON.stringify(config.state);
  let committing = false;
  const copy = value => JSON.parse(JSON.stringify(value));

  // Memory also works when localStorage is unavailable. The Moodle seed always wins.
  window.edukorsRead = () => JSON.parse(memory);
  window.edukorsWrite = state => {
    memory = JSON.stringify(state);
    try { localStorage.setItem(key, memory); } catch (_) { /* Optional cache only. */ }
  };
  window.edukorsWrite(config.state);

  function status(text, error) {
    message = text;
    const label = document.getElementById('edukors-save-label');
    if (label) label.textContent = text;
    const button = document.getElementById('edukors-save-retry');
    if (button) button.hidden = !error;
  }

  async function request(payload) {
    const response = await nativeFetch(config.url, {
      method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({...payload, revision, sesskey: config.sesskey})
    });
    if (response.status === 409) conflict = true;
    const data = await response.json();
    if (!response.ok) throw new Error(data.error?.message || config.strings.savefailed);
    return data;
  }

  function save(state) {
    const snapshot = copy(state);
    active++;
    status(config.strings.saving, false);
    const next = queue.catch(() => {}).then(async () => {
      if (conflict) throw new Error(config.strings.conflict);
      const result = await request({action: 'save', state: snapshot});
      revision = result.revision;
      if (result.grade !== null && result.grade !== undefined) finalGrade = Number(result.grade);
      failed = null;
      status(config.strings.saved, false);
      return result.state;
    }).catch(error => {
      failed = snapshot;
      status(error.message || config.strings.savefailed, true);
      throw error;
    }).finally(() => { active--; });
    queue = next;
    return next;
  }

  function flush() {
    clearTimeout(timer);
    if (draft) {
      const state = draft;
      draft = null;
      return save(state);
    }
    return queue;
  }

  window.edukorsDraft = state => {
    if (committing || conflict) return;
    draft = copy(state);
    status(config.strings.saving, false);
    clearTimeout(timer);
    timer = setTimeout(() => { flush().catch(() => {}); }, 200);
  };
  window.edukorsCommit = async state => {
    committing = true;
    try {
      // The complete snapshot contains the latest answer, including any unsent draft.
      clearTimeout(timer);
      draft = null;
      const canonical = await save(state);
      window.edukorsWrite(canonical);
      return canonical;
    } finally { committing = false; }
  };

  window.claude = {complete: () => Promise.reject(new Error(config.strings.aifailed))};
  window.fetch = function (input, init) {
    const url = typeof input === 'string' ? input : input?.url || '';
    if (!url.includes('api.anthropic.com')) return nativeFetch(input, init);
    return (async () => {
      const sent = JSON.parse(init?.body || '{}');
      const marker = /#edukors:((?:dm|dh|c|s|n)[0-9]+)/.exec(String(sent.messages?.[0]?.content || ''));
      if (!marker) throw new Error(config.strings.aifailed);
      await flush();
      const data = await request({action: 'ai', node: marker[1]});
      return new Response(JSON.stringify(data), {status: 200, headers: {'Content-Type': 'application/json'}});
    })();
  };

  // Grading failures stay on the selected judge, with a retry action.
  window.edukorsJudgeFailed = () => status(config.strings.aifailed, true);
  window.edukorsIsGradeNode = id => id === config.gradeNode;
  document.addEventListener('click', event => {
    if (event.target.closest('[data-action^="restart"]') ||
        (committing && event.target.closest('[data-action], [data-field]'))) {
      event.preventDefault(); event.stopImmediatePropagation();
    }
  }, true);

  function mount() {
    if (document.getElementById('edukors-save-status')) return;
    const bar = document.querySelector('.edukors-player-bar');
    if (!bar) return;
    const box = document.createElement('div');
    box.id = 'edukors-save-status';
    const label = document.createElement('span');
    label.id = 'edukors-save-label'; label.role = 'status'; label.textContent = message;
    const retry = document.createElement('button');
    retry.id = 'edukors-save-retry'; retry.textContent = config.strings.retry; retry.hidden = !failed;
    retry.addEventListener('click', async () => {
      if (conflict || !failed) { location.reload(); return; }
      try { await save(failed); location.reload(); } catch (_) { /* Keep visible. */ }
    });
    const back = document.createElement('a');
    back.href = config.courseUrl; back.textContent = config.strings.backtocourse;
    box.append(label, retry, back); bar.append(box);
  }
  new MutationObserver(mount).observe(document.documentElement, {childList: true, subtree: true});
  document.addEventListener('DOMContentLoaded', mount);
  window.addEventListener('beforeunload', event => {
    if (draft || active || failed) { event.preventDefault(); event.returnValue = ''; }
  });
  window.addEventListener('pagehide', () => {
    if (!draft || active || conflict) return;
    navigator.sendBeacon(config.url, new Blob([JSON.stringify({action: 'save', state: draft,
      revision, sesskey: config.sesskey})], {type: 'application/json'}));
  });
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') flush().catch(() => {});
  });
})();
