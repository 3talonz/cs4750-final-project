/* UVA SideQuest: dynamic behaviour (no framework). */
(() => {
  'use strict';
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => Array.from(el.querySelectorAll(s));

  /* ---------- confirm before destructive submits ---------- */
  document.addEventListener('submit', (ev) => {
    const btn = ev.submitter;
    const msg = (btn && btn.dataset.confirm) || ev.target.dataset.confirm;
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });

  /* ---------- selects that apply immediately ---------- */
  $$('form[data-autosubmit]').forEach((f) => {
    f.addEventListener('change', () => f.requestSubmit ? f.requestSubmit() : f.submit());
  });

  /* ---------- Explore: live search / filter / sort without reloading ---------- */
  const form = $('#explore-form');
  const results = $('#results');
  if (form && results) {
    let timer = null;
    let ctrl = null;
    const load = async (url, push = true) => {
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      results.classList.add('is-loading');
      try {
        const res = await fetch(url + (url.includes('?') ? '&' : '?') + 'partial=1', {
          signal: ctrl.signal, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin',
        });
        if (res.redirected || !res.ok) { window.location = url; return; }
        results.innerHTML = await res.text();
        if (push) history.replaceState(null, '', url);
      } catch (e) {
        if (e.name !== 'AbortError') window.location = url;
      } finally {
        results.classList.remove('is-loading');
      }
    };
    const urlFromForm = () => {
      const params = new URLSearchParams(new FormData(form));
      for (const [k, v] of [...params]) if (v === '') params.delete(k);
      const qs = params.toString();
      return '/explore' + (qs ? '?' + qs : '');
    };
    form.addEventListener('input', (e) => {
      clearTimeout(timer);
      timer = setTimeout(() => load(urlFromForm()), e.target.type === 'search' ? 250 : 0);
    });
    form.addEventListener('submit', (e) => { e.preventDefault(); load(urlFromForm()); });
    results.addEventListener('click', (e) => {
      const more = e.target.closest('[data-load-more]');
      if (!more) return;
      e.preventDefault();
      load(more.getAttribute('href'));
    });
  }

  /* ---------- Quest page: check off stops ---------- */
  const route = $('.route-live');
  if (route) {
    const pid = route.dataset.participation;
    const fmt = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    route.addEventListener('click', async (e) => {
      const btn = e.target.closest('.stop-toggle');
      if (!btn) return;
      const li = btn.closest('.stop');
      const done = !li.classList.contains('is-done');
      const allDone = $$('.stop', route).every((s) => s.classList.contains('is-done'));
      if (!done && allDone && route.dataset.hasReview === '1'
          && !window.confirm('Unchecking a stop makes the quest incomplete, and your review will be removed. Continue?')) return;

      btn.setAttribute('aria-busy', 'true');
      const body = new FormData();
      body.append('_csrf', csrf);
      body.append('participation_id', pid);
      body.append('task_num', btn.dataset.task);
      body.append('done', done ? '1' : '0');
      try {
        const res = await fetch('/api/progress', { method: 'POST', body, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const p = await res.json();
        li.classList.toggle('is-done', done);
        btn.setAttribute('aria-pressed', done ? 'true' : 'false');
        $('.stop-when', btn).textContent = done ? fmt.format(new Date()) : 'tap to check off';
        // progress readout
        const box = $('[data-progress]');
        if (box) {
          $('[data-done]', box).textContent = p.done;
          $('[data-total]', box).textContent = p.total;
          $('[data-pct]', box).textContent = p.pct;
          const fill = $('.meter-fill', box);
          fill.style.width = p.pct + '%';
          $('.meter', box).setAttribute('aria-valuenow', p.pct);
        }
        $('[data-done-banner]')?.toggleAttribute('hidden', !p.complete);
        $('[data-review-form]')?.toggleAttribute('hidden', !p.complete);
        $('[data-leave]')?.toggleAttribute('hidden', p.complete);
        const status = $('[data-status]');
        if (status) status.textContent = p.complete ? 'Completed' : 'In progress';
        if (p.review_removed) {
          route.dataset.hasReview = '0';
          window.location.reload();
        }
      } catch (err) {
        window.alert('Could not save that change. Check your connection and try again.');
      } finally {
        btn.removeAttribute('aria-busy');
      }
    });
  }

  /* ---------- Quest form: add / remove / reorder stops ---------- */
  const editor = $('[data-task-editor]');
  if (editor) {
    const renumber = () => $$('input', editor).forEach((inp, i) => inp.setAttribute('aria-label', 'Stop ' + (i + 1)));
    $('[data-add-task]').addEventListener('click', () => {
      const tpl = editor.lastElementChild.cloneNode(true);
      $('input', tpl).value = '';
      editor.appendChild(tpl);
      renumber();
      $('input', tpl).focus();
    });
    editor.addEventListener('click', (e) => {
      const row = e.target.closest('.task-row');
      if (!row) return;
      if (e.target.closest('[data-remove]')) {
        if (editor.children.length > 1) row.remove(); else $('input', row).value = '';
      } else if (e.target.closest('[data-move="up"]') && row.previousElementSibling) {
        editor.insertBefore(row, row.previousElementSibling);
      } else if (e.target.closest('[data-move="down"]') && row.nextElementSibling) {
        editor.insertBefore(row.nextElementSibling, row);
      }
      renumber();
    });
    // cap tags at 5
    const qf = $('#quest-form');
    qf?.addEventListener('change', (e) => {
      if (e.target.name !== 'tags[]') return;
      const checked = $$('input[name="tags[]"]:checked', qf);
      if (checked.length > 5) { e.target.checked = false; window.alert('Choose up to 5 tags.'); }
    });
  }
})();
