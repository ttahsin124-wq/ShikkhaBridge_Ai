/* Topic page: "Draft with AI" fills the lesson-plan box; the teacher edits and saves the form. */
(function () {
  'use strict';
  const form = document.querySelector('[data-lesson-plan]');
  if (!form) return;
  const csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const btn = form.querySelector('[data-lp-draft]');
  const note = form.querySelector('[data-lp-note]');
  const box = form.querySelector('#lp-plan');
  const source = form.querySelector('[data-lp-source]');
  const spin = btn.querySelector('.spinner-border');

  box.addEventListener('input', () => { if (source.value === 'ai' && !box.value.trim()) source.value = 'manual'; });

  btn.addEventListener('click', async () => {
    // something already in the box = the teacher wants a new version, not the saved draft
    const fresh = box.value.trim() !== '';
    if (fresh && !window.confirm('Replace the plan in the box with a new AI draft?')) return;
    btn.disabled = true;
    spin.classList.remove('d-none');
    note.className = 'small mt-1 mb-2 text-body-secondary';
    note.textContent = 'The AI is writing the plan (this can take up to a minute)…';
    try {
      const res = await fetch(form.dataset.aiUrl, {
        method: 'POST',
        headers: { 'X-CSRF-Token': csrf, 'X-Requested-With': 'fetch', 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ minutes: form.elements.minutes.value, lang: form.elements.lang.value, focus: form.elements.focus.value, fresh: fresh ? '1' : '' }).toString()
      });
      let data;
      try { data = await res.json(); } catch (e) { data = { ok: false, message: 'Something went wrong (HTTP ' + res.status + ').' }; }
      if (!res.ok || !data.ok) { note.className = 'small mt-1 mb-2 text-danger-emphasis'; note.textContent = data.message || 'The AI could not write a plan.'; return; }
      box.value = data.plan;
      source.value = 'ai';
      note.className = 'small mt-1 mb-2 ai-draft-note';
      note.textContent = (data.demo ? 'Demo plan (no API key). ' : data.cached ? 'Saved AI draft from an earlier request (no AI cost; press Draft with AI again for a new version): ' : 'AI draft: ') + 'read it, fix anything wrong for your class, then press Save. Nothing is saved yet.';
      box.focus();
    } catch (e) {
      note.className = 'small mt-1 mb-2 text-danger-emphasis';
      note.textContent = 'Network problem. Please try again.';
    } finally {
      btn.disabled = false;
      spin.classList.add('d-none');
    }
  });
})();
