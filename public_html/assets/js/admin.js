/* AlbaTech admin helpers — no dependencies */
(() => {
  'use strict';
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  // Mobile sidebar
  const btn = document.querySelector('[data-admin-menu]');
  const nav = document.getElementById('adminNav');
  if (btn && nav) btn.addEventListener('click', () => {
    const open = nav.classList.toggle('hidden') === false;
    nav.classList.toggle('flex', open); nav.classList.toggle('flex-col', open);
    btn.setAttribute('aria-expanded', String(open));
  });

  // Dismiss flash messages
  $$('[data-dismiss]').forEach(b => b.addEventListener('click', () => b.parentElement.remove()));

  // Confirm destructive actions
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  // Busy state on slow actions (mail checks, sending)
  $$('form').forEach(f => f.addEventListener('submit', () => {
    const b = f.querySelector('[data-loading]');
    if (b) { setTimeout(() => { b.disabled = true; b.textContent = b.dataset.loading; }, 0); }
  }));

  // Character counters
  $$('[data-count]').forEach(el => {
    const max = +el.getAttribute('maxlength');
    const out = document.createElement('span');
    out.className = 'float-right text-xs text-ink-300';
    const label = el.closest('div')?.querySelector('label');
    if (label) label.appendChild(out);
    const upd = () => { out.textContent = `${el.value.length}/${max}`; out.style.color = el.value.length > max * 0.95 ? '#dc2626' : ''; };
    el.addEventListener('input', upd); upd();
  });

  // Live Google preview on the service form
  const form = document.querySelector('[data-seo-form]');
  if (form) {
    const q = s => form.querySelector(s);
    const slugify = t => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const upd = () => {
      const title = q('[data-seo-title]').value || q('[data-seo-name]').value;
      const desc = q('[data-seo-desc]').value || (q('#f-summary') || {}).value || '';
      const slug = q('[data-seo-slug]').value || slugify(q('[data-seo-name]').value);
      const pt = document.querySelector('[data-preview-title]'); if (pt) pt.textContent = title;
      const pd = document.querySelector('[data-preview-desc]'); if (pd) pd.textContent = desc.length > 160 ? desc.slice(0, 157) + '…' : desc;
      const ps = document.querySelector('[data-preview-slug]'); if (ps) ps.textContent = slug;
    };
    ['[data-seo-title]', '[data-seo-desc]', '[data-seo-slug]', '[data-seo-name]', '#f-summary'].forEach(s => { const el = q(s); if (el) el.addEventListener('input', upd); });
  }

  // Copy email into username when empty (mailbox form)
  $$('[data-copy-to]').forEach(el => el.addEventListener('input', () => {
    const t = document.getElementById(el.dataset.copyTo);
    if (t && (!t.value || t.dataset.auto)) { t.value = el.value; t.dataset.auto = '1'; }
  }));

  // Auto-grow reply box; Ctrl/Cmd+Enter sends
  $$('[data-autosize]').forEach(t => {
    const fit = () => { t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight, 480) + 'px'; };
    t.addEventListener('input', fit);
    t.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) t.form.requestSubmit(); });
  });

  // Unread badge (polls every 60s, pauses when tab hidden)
  const badges = $$('[data-unread]');
  const poll = () => {
    if (document.hidden || !badges.length) return;
    fetch('/admin/inbox/unread.json', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(r => r.ok ? r.json() : null)
      .then(d => {
        if (!d) return;
        badges.forEach(b => { b.textContent = d.unread > 99 ? '99+' : d.unread; b.classList.toggle('hidden', !d.unread); });
        document.title = document.title.replace(/^\(\d+\+?\) /, '');
        if (d.unread) document.title = `(${d.unread}) ` + document.title;
      }).catch(() => {});
  };
  poll(); setInterval(poll, 60000);
  document.addEventListener('visibilitychange', poll);

  // Inbox pages: reload when new unread mail/WhatsApp lands, unless the admin is typing
  if (document.querySelector('[data-live-inbox]')) {
    let seen = null;
    const typing = () => {
      const ae = document.activeElement;
      return ae && (ae.tagName === 'TEXTAREA' || ae.tagName === 'INPUT') && ae.value.trim() !== '';
    };
    setInterval(() => {
      if (document.hidden) return;
      fetch('/admin/inbox/unread.json', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(r => r.ok ? r.json() : null)
        .then(d => {
          if (!d) return;
          if (seen !== null && d.unread > seen && !typing()) location.reload();
          seen = d.unread;
        }).catch(() => {});
    }, 20000);
  }
})();
