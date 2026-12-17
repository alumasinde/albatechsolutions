/* AlbaTech site, no dependencies */
(() => {
  'use strict';

  // Mobile menu
  const toggle = document.querySelector('[data-menu-toggle]');
  const nav = document.getElementById('mobileNav');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!open));
      nav.classList.toggle('hidden', open);
    });
    nav.querySelectorAll('a').forEach(a => a.addEventListener('click', () => { nav.classList.add('hidden'); toggle.setAttribute('aria-expanded', 'false'); }));
  }

  // Carousels: any [data-carousel] wrapping a .snap-row gets dots and arrows while the row
  // overflows (phones, or .scroller rows everywhere). data-autoplay="ms" advances it on its own,
  // pausing on hover, focus, touch, a hidden tab, off-screen, and never with reduced motion.
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('[data-carousel]').forEach(root => {
    const track = root.querySelector('.snap-row');
    const bar = root.querySelector('.carousel-bar');
    if (!track || !bar) return;
    const dotsEl = bar.querySelector('.carousel-dots');
    const prev = bar.querySelector('[data-prev]');
    const next = bar.querySelector('[data-next]');
    const label = root.dataset.label || 'item';
    let stops = [], current = 0, timer = null, paused = false, visible = true, resumeAt = 0;

    const measure = () => {
      const items = Array.from(track.children);
      if (!items.length) return;
      const max = track.scrollWidth - track.clientWidth;
      if (max < 4) { stops = []; bar.hidden = true; return; }
      const base = track.getBoundingClientRect().left - track.scrollLeft;
      const first = items[0].getBoundingClientRect().left - base;
      const seen = new Set();
      stops = [];
      items.forEach(it => {
        const pos = Math.min(Math.round(it.getBoundingClientRect().left - base - first), Math.round(max));
        if (!seen.has(pos)) { seen.add(pos); stops.push(pos); }
      });
      bar.hidden = stops.length < 2;
      dotsEl.innerHTML = '';
      stops.forEach((pos, i) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'carousel-dot';
        b.setAttribute('aria-label', `Show ${label} ${i + 1} of ${stops.length}`);
        b.addEventListener('click', () => { go(i); hold(); });
        dotsEl.appendChild(b);
      });
      sync();
    };
    const sync = () => {
      if (!stops.length) return;
      const x = track.scrollLeft;
      let best = 0;
      stops.forEach((pos, i) => { if (Math.abs(pos - x) < Math.abs(stops[best] - x)) best = i; });
      current = best;
      dotsEl.querySelectorAll('.carousel-dot').forEach((d, i) => d.setAttribute('aria-current', String(i === current)));
      if (prev) prev.disabled = current === 0;
      if (next) next.disabled = current === stops.length - 1;
    };
    const go = i => { if (stops.length) track.scrollTo({ left: stops[(i + stops.length) % stops.length], behavior: still ? 'auto' : 'smooth' }); };
    const hold = (ms = 8000) => { resumeAt = Date.now() + ms; };

    prev && prev.addEventListener('click', () => { go(current - 1); hold(); });
    next && next.addEventListener('click', () => { go(current + 1); hold(); });
    let raf = 0;
    track.addEventListener('scroll', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(sync); }, { passive: true });
    let rt = 0;
    addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(measure, 150); });
    measure();
    addEventListener('load', measure);

    const delay = parseInt(root.dataset.autoplay || '0', 10);
    if (delay >= 2000 && !still) {
      root.addEventListener('mouseenter', () => { paused = true; });
      root.addEventListener('mouseleave', () => { paused = false; });
      root.addEventListener('focusin', () => { paused = true; });
      root.addEventListener('focusout', () => { paused = false; });
      track.addEventListener('touchstart', () => hold(10000), { passive: true });
      track.addEventListener('pointerdown', () => hold(10000));
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(es => { visible = es[0].isIntersecting; }, { threshold: 0.4 }).observe(track);
      }
      timer = setInterval(() => {
        if (paused || !visible || document.hidden || Date.now() < resumeAt || stops.length < 2) return;
        go(current + 1);
      }, delay);
    }
  });

  // Hero typing words (skipped when the visitor prefers reduced motion)
  const typing = document.querySelector('[data-typing]');
  if (typing && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    let words; try { words = JSON.parse(typing.dataset.typing); } catch (e) { words = []; }
    if (words.length > 1) {
      let w = 0, i = words[0].length, del = true;
      const tick = () => {
        typing.textContent = words[w].slice(0, i);
        if (del) { if (--i < 0) { del = false; w = (w + 1) % words.length; i = 0; } setTimeout(tick, 40); }
        else if (++i > words[w].length) { del = true; i = words[w].length; setTimeout(tick, 1700); }
        else setTimeout(tick, 80);
      };
      setTimeout(tick, 2000);
    }
  }

  // Form time-trap (bots submit instantly)
  document.querySelectorAll('[data-ts]').forEach(el => { el.value = Math.floor(Date.now() / 1000); });

  // Cookie consent + GA4 (loads only after "Accept all")
  const KEY = 'atk_consent';
  const getC = n => (document.cookie.split('; ').find(r => r.startsWith(n + '=')) || '').split('=')[1];
  const setC = v => { document.cookie = `${KEY}=${v}; max-age=${180 * 86400}; path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`; };
  const banner = document.getElementById('cookieBanner');
  const GA = (document.body.dataset.ga || '').match(/^G-[A-Z0-9]+$/i) ? document.body.dataset.ga : '';
  const FBP = (document.body.dataset.fbp || '').match(/^\d{5,20}$/) ? document.body.dataset.fbp : '';
  let gaLoaded = false;
  const loadGA = () => {
    if (gaLoaded || !GA) return; gaLoaded = true;
    const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA; document.head.appendChild(s);
    window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
    gtag('js', new Date()); gtag('config', GA);
  };
  let fbpLoaded = false;
  const loadFBP = () => {
    if (fbpLoaded || !FBP) return; fbpLoaded = true;
    const s = document.createElement('script'); s.async = true; s.src = 'https://connect.facebook.net/en_US/fbevents.js'; document.head.appendChild(s);
    const fbq = function () { fbq.queue ? fbq.queue.push(arguments) : (fbq.queue = [arguments]); };
    window.fbq = window.fbq || fbq;
    fbq('init', FBP); fbq('track', 'PageView');
  };
  const loadTrackers = () => { loadGA(); loadFBP(); };
  const consent = getC(KEY);
  if (consent === 'all') loadTrackers();
  else if (!consent && banner && (GA || FBP)) setTimeout(() => banner.classList.remove('hidden'), 1500);
  document.querySelectorAll('[data-cookie]').forEach(b => b.addEventListener('click', () => {
    setC(b.dataset.cookie); banner.classList.add('hidden'); if (b.dataset.cookie === 'all') loadTrackers();
  }));
  document.querySelectorAll('[data-cookie-settings]').forEach(b => b.addEventListener('click', () => banner && banner.classList.remove('hidden')));

  // Lead tracking: every WhatsApp / CTA click is a GA4 "generate_lead" event (after consent)
  document.addEventListener('click', e => {
    const a = e.target.closest('[data-track]');
    if (a && window.gtag && getC(KEY) === 'all') gtag('event', 'generate_lead', { method: a.dataset.track });
  });

  // PAYE calculator: live recalc via the ?partial=1 fragment, shareable URL kept in sync
  const payeForm = document.querySelector('[data-paye-form]');
  if (payeForm) {
    const result = document.querySelector('[data-paye-result]');
    const grossBox = payeForm.querySelector('[data-paye-gross]');
    const netBox = payeForm.querySelector('[data-paye-net]');
    const yearSel = payeForm.querySelector('#paye-year');
    const monthSel = payeForm.querySelector('#paye-month');
    const periods = JSON.parse(payeForm.dataset.periods || '[]');
    const monthNames = ['','January','February','March','April','May','June','July','August','September','October','November','December'];
    let timer = null, seq = 0;

    const paintMode = () => {
      const mode = payeForm.querySelector('input[name="mode"]:checked')?.value || 'gross';
      payeForm.querySelectorAll('[data-mode-label]').forEach(l => {
        const on = l.dataset.modeLabel === mode;
        l.classList.toggle('bg-teal', on); l.classList.toggle('text-white', on);
      });
      grossBox.classList.toggle('hidden', mode !== 'gross');
      netBox.classList.toggle('hidden', mode !== 'net');
    };

    const paintMonths = () => {
      const p = periods.find(p => p.year == yearSel.value);
      if (!p) return;
      const keep = parseInt(monthSel.value, 10);
      monthSel.innerHTML = p.months.map(m => `<option value="${m}"${m === keep ? ' selected' : ''}>${monthNames[m]}</option>`).join('');
    };

    const recalc = () => {
      const params = new URLSearchParams(new FormData(payeForm));
      params.set('partial', '1');
      const url = payeForm.action + '?' + params.toString();
      const my = ++seq;
      fetch(url, { headers: { Accept: 'text/html' } })
        .then(r => r.ok ? r.text() : Promise.reject(r.status))
        .then(html => {
          if (my !== seq) return; // a newer keystroke won the race
          result.innerHTML = html;
          history.replaceState(null, '', payeForm.action + '?' + new URLSearchParams(new FormData(payeForm)).toString());
        })
        .catch(() => {});
    };
    const queue = () => { clearTimeout(timer); timer = setTimeout(recalc, 250); };

    paintMode();
    payeForm.addEventListener('input', queue);
    payeForm.addEventListener('change', e => {
      if (e.target === yearSel) paintMonths();
      if (e.target.name === 'mode') paintMode();
      queue();
    });
    payeForm.addEventListener('submit', e => { e.preventDefault(); recalc(); });
  }

  // EV calculator: switching vehicle swaps in that vehicle's typical figures.
  const evForm = document.querySelector('[data-ev-form]');
  if (evForm) {
    const sel = evForm.querySelector('[data-ev-presets]');
    let presets = {}; try { presets = JSON.parse(sel.dataset.evPresets || '{}'); } catch (e) {}
    sel.addEventListener('change', () => {
      const p = presets[sel.value];
      if (!p) return;
      evForm.elements.km_per_day.value = p.km_per_day;
      evForm.elements.km_per_litre.value = p.km_per_litre;
      evForm.elements.kwh_per_km.value = p.kwh_per_km;
    });
  }

  // Generic GET-tool live recalc: any form[data-live-form] swaps its
  // ?partial=1 response into the element its attribute points to.
  document.querySelectorAll('form[data-live-form]').forEach(form => {
    const result = document.querySelector(form.dataset.liveForm);
    if (!result) return;
    let timer = null, seq = 0;
    const paintChecks = () => {
      form.querySelectorAll('[data-check-label]').forEach(l => {
        const on = !!l.querySelector('input')?.checked;
        l.classList.toggle('border-teal', on);
        l.classList.toggle('bg-teal-50', on);
      });
    };
    const recalc = () => {
      const params = new URLSearchParams(new FormData(form));
      params.set('partial', '1');
      const my = ++seq;
      fetch(form.action + '?' + params.toString(), { headers: { Accept: 'text/html' } })
        .then(r => r.ok ? r.text() : Promise.reject(r.status))
        .then(html => {
          if (my !== seq) return;
          result.innerHTML = html;
          history.replaceState(null, '', form.action + '?' + new URLSearchParams(new FormData(form)).toString());
        })
        .catch(() => {});
    };
    const queue = () => { clearTimeout(timer); timer = setTimeout(recalc, 250); };
    paintChecks();
    form.addEventListener('input', queue);
    form.addEventListener('change', () => { paintChecks(); queue(); });
    form.addEventListener('submit', e => { e.preventDefault(); recalc(); });
  });

  // WhatsApp link + QR generator: link rebuilds and QR repaints live.
  const waTool = document.querySelector('[data-wa-tool]');
  if (waTool) {
    const form = waTool.querySelector('form');
    const phoneIn = form.querySelector('#wa-phone');
    const msgIn = form.querySelector('#wa-message');
    const out = waTool.querySelector('[data-wa-output]');
    const empty = waTool.querySelector('[data-wa-empty]');
    const linkText = waTool.querySelector('[data-wa-link-text]');
    const openA = waTool.querySelector('[data-wa-open]');
    const qrBox = waTool.querySelector('[data-wa-qr]');
    const dlA = waTool.querySelector('[data-wa-qr-download]');
    const copyBtn = waTool.querySelector('[data-wa-copy]');
    const norm = raw => {
      let d = (raw || '').replace(/\D+/g, '');
      if (d.startsWith('254')) d = d.slice(3);
      else if (d.startsWith('0')) d = d.slice(1);
      return d.length === 9 && (d[0] === '7' || d[0] === '1') ? '254' + d : null;
    };
    const paintQr = url => {
      qrBox.innerHTML = '';
      if (typeof qrcode !== 'function') return;
      const qr = qrcode(0, 'M');
      qr.addData(url);
      qr.make();
      const n = qr.getModuleCount(), cell = 4, m = 2;
      const c = document.createElement('canvas');
      c.width = c.height = (n + m * 2) * cell;
      const ctx = c.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, c.width, c.height);
      ctx.fillStyle = '#111827';
      for (let r = 0; r < n; r++)
        for (let col = 0; col < n; col++)
          if (qr.isDark(r, col)) ctx.fillRect((col + m) * cell, (r + m) * cell, cell, cell);
      c.style.width = c.style.height = '160px';
      qrBox.appendChild(c);
      dlA.onclick = e => {
        e.preventDefault();
        const a = document.createElement('a');
        a.href = c.toDataURL('image/png');
        a.download = 'whatsapp-qr.png';
        a.click();
      };
    };
    const update = push => {
      const p = norm(phoneIn.value);
      if (!p) {
        out.hidden = true;
        empty.hidden = false;
        return;
      }
      const url = 'https://wa.me/' + p + (msgIn.value.trim() ? '?text=' + encodeURIComponent(msgIn.value.trim()) : '');
      linkText.textContent = url;
      openA.href = url;
      out.hidden = false;
      empty.hidden = true;
      paintQr(url);
      if (push !== false) {
        const q = new URLSearchParams(new FormData(form)).toString();
        history.replaceState(null, '', form.action + (q ? '?' + q : ''));
      }
    };
    copyBtn.addEventListener('click', () => {
      navigator.clipboard.writeText(linkText.textContent).then(() => {
        copyBtn.textContent = 'Copied!';
        setTimeout(() => { copyBtn.textContent = 'Copy link'; }, 1500);
      });
    });
    form.addEventListener('input', () => update());
    form.addEventListener('submit', e => { e.preventDefault(); update(); });
    update(false);
  }
})();
