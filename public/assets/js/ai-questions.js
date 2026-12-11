/* AI question studio: generate drafts, let the teacher review/edit them, save only the kept ones. */
(function () {
  'use strict';
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const FIELDS = ['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'explanation'];

  async function post(url, data) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(data).toString()
    });
    let json;
    try { json = await res.json(); } catch (e) { json = { ok: false, message: 'Something went wrong (HTTP ' + res.status + '). Please try again.' }; }
    if (!res.ok) json.ok = false;
    return json;
  }

  function busy(btn, on) {
    btn.disabled = on;
    btn.querySelector('.spinner-border').classList.toggle('d-none', !on);
  }

  document.querySelectorAll('[data-aiq]').forEach(root => {
    const form = root.querySelector('[data-aiq-form]');
    const genBtn = root.querySelector('[data-aiq-generate]');
    const status = root.querySelector('[data-aiq-status]');
    const review = root.querySelector('[data-aiq-review]');
    const list = root.querySelector('[data-aiq-drafts]');
    const tpl = root.querySelector('[data-aiq-template]');
    const saveBtn = root.querySelector('[data-aiq-save]');
    const selected = root.querySelector('[data-aiq-selected]');
    const demoNote = root.querySelector('[data-aiq-demo]');
    const bank = root.dataset.mode === 'bank';
    let uid = 0, dirty = false;

    // ---------- drafts ----------
    function addDraft(q, source) {
      const li = tpl.content.firstElementChild.cloneNode(true);
      const n = ++uid;
      li.dataset.source = source;
      li.querySelectorAll('[data-f="correct_option"]').forEach(r => { r.name = 'aiq-correct-' + root.dataset.mode + '-' + n; });
      FIELDS.forEach(f => { li.querySelector('[data-f="' + f + '"]').value = (q && q[f]) || ''; });
      if (q && q.correct_option) { const r = li.querySelector('[data-f="correct_option"][value="' + q.correct_option + '"]'); if (r) r.checked = true; }
      li.querySelector('.aiq-badge').textContent = source === 'ai' ? 'AI draft' : 'Written by you';
      li.querySelector('.aiq-badge').classList.toggle('is-ai', source === 'ai');
      list.appendChild(li);
      review.hidden = false;
      renumber();
      return li;
    }

    function renumber() {
      const items = list.querySelectorAll('.aiq-draft');
      items.forEach((li, i) => { li.querySelector('.aiq-num').textContent = 'Question ' + (i + 1); });
      const kept = list.querySelectorAll('[data-f="keep"]:checked').length;
      selected.textContent = kept + ' of ' + items.length + ' selected';
      saveBtn.disabled = kept === 0;
      saveBtn.querySelector('.btn-label').textContent = kept ? 'Save ' + kept + ' question' + (kept === 1 ? '' : 's') : 'Save selected';
      if (!items.length) { review.hidden = true; dirty = false; }
    }

    function read(li) {
      const q = { source: li.dataset.source };
      FIELDS.forEach(f => { q[f] = li.querySelector('[data-f="' + f + '"]').value.trim(); });
      const c = li.querySelector('[data-f="correct_option"]:checked');
      q.correct_option = c ? c.value : '';
      return q;
    }

    function check(li, q) {
      const err = li.querySelector('[data-aiq-error]');
      li.querySelectorAll('.is-invalid').forEach(x => x.classList.remove('is-invalid'));
      const problems = [];
      if (!q.question_text) { problems.push('Write the question.'); li.querySelector('[data-f="question_text"]').classList.add('is-invalid'); }
      const opts = ['option_a', 'option_b', 'option_c', 'option_d'];
      opts.forEach(f => { if (!q[f]) li.querySelector('[data-f="' + f + '"]').classList.add('is-invalid'); });
      if (opts.some(f => !q[f])) problems.push('Fill in all four options.');
      else if (new Set(opts.map(f => q[f].toLowerCase())).size < 4) problems.push('The four options must be different.');
      if (!q.correct_option) problems.push('Pick the correct answer (the round button next to it).');
      err.textContent = problems.join(' ');
      err.hidden = !problems.length;
      li.classList.toggle('has-error', problems.length > 0);
      return !problems.length;
    }

    list.addEventListener('input', () => { dirty = true; });
    list.addEventListener('change', e => { dirty = true; if (e.target.matches('[data-f="keep"]')) { e.target.closest('.aiq-draft').classList.toggle('is-off', !e.target.checked); renumber(); } });
    list.addEventListener('click', e => {
      const rm = e.target.closest('[data-aiq-remove]');
      if (rm) { rm.closest('.aiq-draft').remove(); renumber(); }
    });
    root.querySelector('[data-aiq-all]').addEventListener('click', () => { list.querySelectorAll('[data-f="keep"]').forEach(c => { c.checked = true; c.closest('.aiq-draft').classList.remove('is-off'); }); renumber(); });
    root.querySelector('[data-aiq-none]').addEventListener('click', () => { list.querySelectorAll('[data-f="keep"]').forEach(c => { c.checked = false; c.closest('.aiq-draft').classList.add('is-off'); }); renumber(); });
    root.querySelector('[data-aiq-blank]').addEventListener('click', () => { const li = addDraft(null, 'manual'); li.querySelector('textarea').focus(); dirty = true; });
    root.querySelector('[data-aiq-discard]').addEventListener('click', () => {
      list.innerHTML = ''; renumber();
      status.textContent = 'Drafts discarded.';
    });

    // ---------- generate ----------
    form.addEventListener('submit', async e => {
      e.preventDefault();
      if (bank && !form.elements.topic_id.value) { form.elements.topic_id.classList.add('is-invalid'); form.elements.topic_id.focus(); status.textContent = 'Choose the topic the questions belong to.'; return; }
      if (bank) form.elements.topic_id.classList.remove('is-invalid');
      busy(genBtn, true);
      const started = Date.now();
      const tick = () => { status.textContent = 'The AI is reading your material and writing questions… ' + Math.round((Date.now() - started) / 1000) + 's'; };
      tick();
      const timer = setInterval(tick, 1000);
      try {
        const res = await post(root.dataset.generateUrl, Object.fromEntries(new FormData(form)));
        if (!res.ok) { status.textContent = res.message || 'The AI could not write questions. Please try again.'; return; }
        const first = list.children.length;
        res.questions.forEach(q => addDraft(q, 'ai'));
        demoNote.hidden = !res.demo;
        dirty = true;
        status.textContent = res.message + ' Review them below.';
        const firstNew = list.children[first];
        if (firstNew) firstNew.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } catch (err) {
        status.textContent = 'Network problem. Check your connection and try again.';
      } finally {
        clearInterval(timer);
        busy(genBtn, false);
      }
    });

    // ---------- save ----------
    saveBtn.addEventListener('click', async () => {
      const kept = [...list.querySelectorAll('.aiq-draft')].filter(li => li.querySelector('[data-f="keep"]').checked);
      let ok = true;
      const rows = kept.map(li => { const q = read(li); if (!check(li, q)) ok = false; return q; });
      list.querySelectorAll('.aiq-draft.is-off [data-aiq-error]').forEach(x => { x.hidden = true; });
      if (!ok) { const bad = list.querySelector('.has-error:not(.is-off)'); if (bad) bad.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
      const data = { questions: JSON.stringify(rows) };
      if (bank) {
        if (!form.elements.topic_id.value) { form.elements.topic_id.classList.add('is-invalid'); form.elements.topic_id.scrollIntoView({ block: 'center' }); return; }
        data.topic_id = form.elements.topic_id.value;
      }
      busy(saveBtn, true);
      try {
        const res = await post(root.dataset.saveUrl, data);
        if (!res.ok) { status.textContent = res.message || 'Could not save. Please try again.'; selected.textContent = res.message || ''; return; }
        dirty = false;
        window.location.reload();   // the saved questions (and a confirmation) appear in the list
      } catch (err) {
        selected.textContent = 'Network problem. Your drafts are still here; try again.';
      } finally {
        busy(saveBtn, false);
      }
    });

    window.addEventListener('beforeunload', e => { if (dirty && list.children.length) { e.preventDefault(); e.returnValue = ''; } });

    // another form on this page (e.g. "add a question by hand") reloads it: ask in plain words instead of the browser's "Leave site?"
    document.addEventListener('submit', e => {
      if (e.defaultPrevented || root.contains(e.target) || !dirty || !list.children.length) return;   // invalid form, or nothing to lose
      const n = list.children.length;
      if (confirm('You have ' + n + ' unsaved AI draft' + (n === 1 ? '' : 's') + ' above. This reloads the page and discards them.\n\nPress Cancel to save the drafts first, or OK to continue.')) dirty = false;
      else e.preventDefault();
    });
  });
})();
