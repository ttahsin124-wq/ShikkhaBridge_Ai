/* Grading page: live rubric total and "Draft with AI" (fills the form; the teacher still saves it). */
(function () {
  'use strict';
  const form = document.querySelector('[data-grade-form]');
  if (!form) return;
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const inputs = [...form.querySelectorAll('[data-rubric-score]')];
  const total = form.querySelector('[data-rubric-total]');
  const note = form.querySelector('[data-ai-note]');
  const btn = form.querySelector('[data-ai-draft]');
  const feedback = form.querySelector('#feedback');

  function sum() {
    if (!total) return;
    total.textContent = inputs.reduce((t, i) => {
      const v = Math.max(0, Math.min(Number(i.max) || 0, Number(i.value) || 0));
      return t + v;
    }, 0);
  }
  inputs.forEach(i => i.addEventListener('input', sum));
  sum();

  if (!btn) return;
  btn.addEventListener('click', async () => {
    if (feedback.value.trim() && !window.confirm('Replace the feedback you have written with an AI draft?')) return;
    btn.disabled = true;
    btn.querySelector('.spinner-border').classList.remove('d-none');
    note.className = 'small mt-1 mb-0 text-body-secondary';
    note.textContent = 'The AI is reading the answer…';
    try {
      const res = await fetch(form.dataset.aiUrl, {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ lang: form.dataset.lang || 'en' }).toString()
      });
      let data;
      try { data = await res.json(); } catch (e) { data = { ok: false, message: 'Something went wrong (HTTP ' + res.status + ').' }; }
      if (!res.ok || !data.ok) { note.className = 'small mt-1 mb-0 text-danger-emphasis'; note.textContent = data.message || 'The AI could not draft feedback.'; return; }
      feedback.value = data.feedback;
      if (Array.isArray(data.scores)) data.scores.forEach((v, i) => { if (inputs[i]) inputs[i].value = v; });
      sum();
      note.className = 'small mt-1 mb-0 ai-draft-note';
      note.textContent = (data.demo ? 'Demo draft (no API key). ' : 'AI draft: ') + 'read it, change anything you disagree with, then save. Nothing is saved yet.';
      feedback.focus();
    } catch (e) {
      note.className = 'small mt-1 mb-0 text-danger-emphasis';
      note.textContent = 'Network problem. Please try again.';
    } finally {
      btn.disabled = false;
      btn.querySelector('.spinner-border').classList.add('d-none');
    }
  });
})();
