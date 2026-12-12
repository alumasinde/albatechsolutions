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
  let gaLoaded = false;
  const loadGA = () => {
    if (gaLoaded || !GA) return; gaLoaded = true;
    const s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA; document.head.appendChild(s);
    window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
    gtag('js', new Date()); gtag('config', GA);
  };
  const consent = getC(KEY);
  if (consent === 'all') loadGA();
  else if (!consent && banner && GA) setTimeout(() => banner.classList.remove('hidden'), 1500);
  document.querySelectorAll('[data-cookie]').forEach(b => b.addEventListener('click', () => {
    setC(b.dataset.cookie); banner.classList.add('hidden'); if (b.dataset.cookie === 'all') loadGA();
  }));
  document.querySelectorAll('[data-cookie-settings]').forEach(b => b.addEventListener('click', () => banner && banner.classList.remove('hidden')));

  // Lead tracking: every WhatsApp / CTA click is a GA4 "generate_lead" event (after consent)
  document.addEventListener('click', e => {
    const a = e.target.closest('[data-track]');
    if (a && window.gtag && getC(KEY) === 'all') gtag('event', 'generate_lead', { method: a.dataset.track });
  });
})();
