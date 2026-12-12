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

  // Tabbed pages (Settings): panels switch client-side inside one form, so all
  // inputs still submit together. The URL hash deep-links a tab; on a validation
  // bounce we auto-open whichever panel holds the first field error.
  const tabs = $$('[data-tab]');
  if (tabs.length) {
    const panels = $$('[data-panel]');
    const extras = $$('[data-panel-extra]');
    const activate = id => {
      tabs.forEach(t => {
        const on = t.dataset.tab === id;
        t.classList.toggle('bg-teal', on); t.classList.toggle('text-white', on); t.classList.toggle('border-teal', on);
        t.classList.toggle('bg-white', !on); t.classList.toggle('border-line', !on);
        t.setAttribute('aria-selected', String(on));
      });
      panels.forEach(p => p.classList.toggle('hidden', p.dataset.panel !== id));
      extras.forEach(p => p.classList.toggle('hidden', p.dataset.panelExtra !== id));
      history.replaceState(null, '', '#' + id);
    };
    tabs.forEach(t => t.addEventListener('click', () => activate(t.dataset.tab)));
    const errPanel = document.querySelector('.field-error')?.closest('[data-panel]');
    const start = errPanel?.dataset.panel || location.hash.slice(1) || tabs[0].dataset.tab;
    activate(panels.some(p => p.dataset.panel === start) ? start : tabs[0].dataset.tab);
  }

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

  // Saved replies: insert at the cursor, filling {first_name}, {topic} etc. from the conversation
  $$('[data-saved-reply]').forEach(sel => sel.addEventListener('change', () => {
    const opt = sel.selectedOptions[0];
    const form = sel.closest('form');
    const box = form && form.querySelector('textarea[name="body"]');
    if (!opt || !opt.value || !box) return;
    const text = opt.dataset.body.replace(/\{(first_name|name|topic|business|hours|phone)\}/g, (m, k) => form.dataset['fill' + k.replace('_', '').replace(/^\w/, c => c.toUpperCase())] || m);
    const start = box.selectionStart ?? box.value.length, end = box.selectionEnd ?? box.value.length;
    const before = box.value.slice(0, start), after = box.value.slice(end);
    const pad = before && !/\n$/.test(before) ? '\n\n' : '';
    box.value = before + pad + text + after;
    const pos = (before + pad + text).length;
    box.focus(); box.setSelectionRange(pos, pos);
    box.dispatchEvent(new Event('input'));
    sel.value = '';
  }));

  // Template picker: show the chosen template's fields and a live preview
  $$('[data-template-form]').forEach(form => {
    const select = form.querySelector('[data-template-select]');
    const blocks = $$('[data-template]', form);
    const preview = block => {
      const out = block.querySelector('[data-template-preview]');
      if (!out) return;
      let text = out.dataset.text;
      $$('[data-param]', block).forEach(i => { text = text.split('{{' + i.dataset.param + '}}').join(i.value || '{{' + i.dataset.param + '}}'); });
      out.textContent = text;
    };
    const show = () => blocks.forEach(b => {
      const on = select && b.dataset.template === select.value;
      b.classList.toggle('hidden', !on);
      $$('input', b).forEach(i => { i.disabled = !on; });
      if (on) preview(b);
    });
    if (select) select.addEventListener('change', show);
    blocks.forEach(b => $$('[data-param]', b).forEach(i => i.addEventListener('input', () => preview(b))));
    show();
  });

  // New-message alerts: soft chime on growth; browser notification when the tab
  // is hidden. Both need one user gesture first (browser autoplay rules), so the
  // AudioContext + permission are set up on the first click anywhere.
  let ac = null;
  document.addEventListener('pointerdown', () => {
    try { ac = ac || new (window.AudioContext || window.webkitAudioContext)(); if (ac.state === 'suspended') ac.resume(); } catch (e) {}
    if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
  }, { once: true });
  const chime = () => {
    if (!ac) return;
    try {
      const o = ac.createOscillator(), g = ac.createGain();
      o.type = 'sine'; o.frequency.value = 880;
      g.gain.setValueAtTime(0.0001, ac.currentTime);
      g.gain.exponentialRampToValueAtTime(0.06, ac.currentTime + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, ac.currentTime + 0.4);
      o.connect(g); g.connect(ac.destination);
      o.start(); o.stop(ac.currentTime + 0.45);
    } catch (e) {}
  };
  const alertNew = (prev, next, body) => {
    if (prev === null || !(next > prev)) return;
    chime();
    if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
      new Notification('New message — AlbaTech inbox', { body: body || 'A customer just wrote in.', icon: '/assets/brand/icon-192.png' });
    }
  };

  // Unread badge (polls every 60s, pauses when tab hidden)
  const badges = $$('[data-unread]');
  let badgeSeen = null;
  const poll = () => {
    if (document.hidden || !badges.length) return;
    fetch('/admin/inbox/unread.json', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(r => r.ok ? r.json() : null)
      .then(d => {
        if (!d) return;
        alertNew(badgeSeen, d.unread, null);
        badgeSeen = d.unread;
        badges.forEach(b => { b.textContent = d.unread > 99 ? '99+' : d.unread; b.classList.toggle('hidden', !d.unread); });
        document.title = document.title.replace(/^\(\d+\+?\) /, '');
        if (d.unread) document.title = `(${d.unread}) ` + document.title;
      }).catch(() => {});
  };
  poll(); setInterval(poll, 60000);
  document.addEventListener('visibilitychange', poll);

  // Per-conversation message filter (client-side, applies to live-appended bubbles too)
  const live = document.querySelector('[data-live-inbox]');
  const filterBox = document.querySelector('[data-msg-filter]');
  const applyFilter = () => {
    if (!live || !filterBox) return;
    const q = filterBox.value.trim().toLowerCase();
    $$('li[data-mid]', live).forEach(li => li.classList.toggle('hidden', q !== '' && !li.textContent.toLowerCase().includes(q)));
  };
  if (filterBox) filterBox.addEventListener('input', applyFilter);

  // Live inbox: an open conversation polls tail.json every ~2s and appends new
  // bubbles in place (no reload, keeps scroll + draft); the inbox list polls the
  // unread count every ~4s and reloads only when it grows while you're not typing.
  if (live) {
    const convId = live.dataset.conv;
    let last = parseInt(live.dataset.last || '0', 10);
    let seen = null, pending = false, cooldown = 0;
    const typing = () => {
      const ae = document.activeElement;
      return ae && (ae.tagName === 'TEXTAREA' || ae.tagName === 'INPUT') && ae.value.trim() !== '';
    };
    const nearBottom = () => window.innerHeight + window.scrollY >= document.body.scrollHeight - 220;
    const setBadge = n => $$('[data-unread]').forEach(b => { b.textContent = n > 99 ? '99+' : n; b.classList.toggle('hidden', !n); });
    const tick = () => {
      if (document.hidden || pending) return;
      if (cooldown > 0) { cooldown--; return; }
      pending = true;
      // tail.json is POST + CSRF because it has side effects (marks the
      // conversation read and sends the customer a blue tick).
      const req = convId
        ? [`/admin/inbox/${convId}/tail.json?after=${last}`, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content } }]
        : ['/admin/inbox/unread.json', { credentials: 'same-origin', headers: { Accept: 'application/json' } }];
      fetch(...req)
        .then(r => r.ok ? r.json() : Promise.reject(r.status))
        .then(d => {
          if (convId) {
            if (d.last > last) last = d.last;
            if (d.html) {
              const stick = nearBottom();
              live.insertAdjacentHTML('beforeend', d.html);
              applyFilter();
              if (stick) window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
            }
            if (typeof d.unread === 'number') { alertNew(seen, d.unread, d.preview); setBadge(d.unread); seen = d.unread; }
          } else if (typeof d.unread === 'number') {
            alertNew(seen, d.unread, null);
            if (seen !== null && d.unread > seen && !typing()) location.reload();
            seen = d.unread;
          }
        })
        .catch(() => { cooldown = 15; }) // back off ~30s after a failed poll
        .finally(() => { pending = false; });
    };
    setInterval(tick, convId ? 2000 : 4000);
  }
})();
