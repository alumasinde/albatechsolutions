/* AlbaTech site — ~2 KB, no dependencies */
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
})();
