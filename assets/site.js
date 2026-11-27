/* Společný skript: mobilní menu, cookie lišta, mapa po kliknutí, poptávkový formulář. */
(function () {
  'use strict';
  document.documentElement.classList.add('js');

  /* ---------- Mobilní menu ---------- */
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('hlavni-menu');
  if (toggle && nav) {
    var setOpen = function (open) {
      toggle.setAttribute('aria-expanded', String(open));
      toggle.querySelector('.nav-toggle__label').textContent = open ? 'ZAVŘÍT' : 'MENU';
      nav.classList.toggle('is-open', open);
    };
    toggle.addEventListener('click', function () {
      setOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) setOpen(false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
        setOpen(false);
        toggle.focus();
      }
    });
    document.addEventListener('click', function (e) {
      if (toggle.getAttribute('aria-expanded') === 'true' && !e.target.closest('.site-header')) setOpen(false);
    });
  }

  /* ---------- Souhlas s cookies ----------
     Kategorie: "externi" (mapa Google), "analytika" (zatím nic – připraveno pro měření).
     Nezbytné úložiště = jen tato volba v localStorage.
     Měřicí kód později vložte takto:
       CoolConsent.on('analytika', function () { ...načíst skript... });            */
  var KEY = 'coolteam-cookies-v1';
  var listeners = { externi: [], analytika: [] };
  var consent = null;
  try { consent = JSON.parse(localStorage.getItem(KEY)); } catch (e) { consent = null; }

  function fire() {
    Object.keys(listeners).forEach(function (cat) {
      if (consent && consent[cat]) {
        listeners[cat].splice(0).forEach(function (fn) { fn(); });
      }
    });
  }
  function save(c) {
    consent = { externi: !!c.externi, analytika: !!c.analytika, datum: new Date().toISOString() };
    try { localStorage.setItem(KEY, JSON.stringify(consent)); } catch (e) { /* soukromý režim */ }
    fire();
  }
  window.CoolConsent = {
    on: function (cat, fn) {
      if (consent && consent[cat]) fn(); else listeners[cat].push(fn);
    },
    get: function () { return consent; },
    grant: function (cat) {
      var c = consent || { externi: false, analytika: false };
      c[cat] = true;
      save(c);
    }
  };

  var bar = document.getElementById('cookiebar');
  if (bar) {
    var chkExt = bar.querySelector('[name="externi"]');
    var chkAn = bar.querySelector('[name="analytika"]');
    var opts = bar.querySelector('.cookiebar__opts');
    var openBar = function (showOptions) {
      if (consent) { chkExt.checked = !!consent.externi; chkAn.checked = !!consent.analytika; }
      opts.hidden = !showOptions;
      bar.querySelector('[data-cookie="save"]').hidden = !showOptions;
      bar.querySelector('[data-cookie="settings"]').hidden = showOptions;
      bar.hidden = false;
    };
    var closeBar = function () { bar.hidden = true; };
    bar.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cookie]');
      if (!b) return;
      var a = b.getAttribute('data-cookie');
      if (a === 'all') { save({ externi: true, analytika: true }); closeBar(); }
      if (a === 'necessary') { save({ externi: false, analytika: false }); closeBar(); }
      if (a === 'settings') { openBar(true); chkExt.focus(); }
      if (a === 'save') { save({ externi: chkExt.checked, analytika: chkAn.checked }); closeBar(); }
    });
    document.querySelectorAll('[data-open-cookies]').forEach(function (el) {
      el.addEventListener('click', function (e) { e.preventDefault(); openBar(true); });
    });
    if (!consent) openBar(false);
  }

  /* ---------- Mapa: načte se až po souhlasu nebo kliknutí ---------- */
  document.querySelectorAll('.map[data-src]').forEach(function (box) {
    var load = function () {
      if (box.querySelector('iframe')) return;
      var f = document.createElement('iframe');
      f.src = box.getAttribute('data-src');
      f.title = box.getAttribute('data-title') || 'Mapa';
      f.loading = 'lazy';
      f.referrerPolicy = 'no-referrer-when-downgrade';
      box.innerHTML = '';
      box.appendChild(f);
    };
    var btn = box.querySelector('button');
    if (btn) btn.addEventListener('click', function () { window.CoolConsent.grant('externi'); });
    window.CoolConsent.on('externi', load);
  });

  /* ---------- Poptávkový formulář ---------- */
  var form = document.getElementById('poptavka');
  if (form) {
    var note = document.getElementById('form-note');
    var started = form.querySelector('[name="t"]');
    if (started) started.value = String(Date.now());

    // Cloudflare Turnstile – načte se jen pokud je vyplněný data-sitekey
    var ts = form.querySelector('.cf-turnstile');
    if (ts && ts.getAttribute('data-sitekey')) {
      var s = document.createElement('script');
      s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
      s.async = true; s.defer = true;
      document.head.appendChild(s);
    } else if (ts) {
      ts.remove();
    }

    var setNote = function (msg, isError) {
      note.textContent = msg;
      note.classList.toggle('is-error', !!isError);
    };

    // Návrat z odeslání bez JavaScriptu (poptavka.php přesměruje zpět s ?poptavka=...)
    var q = new URLSearchParams(location.search).get('poptavka');
    if (q === 'odeslano') setNote('Děkujeme, poptávku jsme přijali. Ozveme se vám co nejdřív.');
    if (q === 'chyba') setNote('Poptávku se nepodařilo odeslat. Zkuste to prosím znovu, nebo nám napište na info@cool-team.cz.', true);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var tel = form.querySelector('[name="telefon"]');
      var mail = form.querySelector('[name="email"]');
      if (!tel.value.trim() && !mail.value.trim()) {
        setNote('Vyplňte prosím telefon nebo e-mail, ať se vám můžeme ozvat.', true);
        tel.focus();
        return;
      }
      if (!form.reportValidity()) return;
      var btn = form.querySelector('button[type="submit"]');
      btn.disabled = true;
      setNote('Odesílám…');
      fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json' }
      }).then(function (r) {
        return r.json().catch(function () { return { ok: false }; });
      }).then(function (res) {
        if (res.ok) {
          form.reset();
          if (started) started.value = String(Date.now());
          setNote(res.message || 'Děkujeme, poptávku jsme přijali. Ozveme se vám co nejdřív.');
        } else {
          setNote(res.message || 'Poptávku se nepodařilo odeslat. Zkuste to prosím znovu, nebo nám napište na info@cool-team.cz.', true);
        }
        if (window.turnstile) window.turnstile.reset();
      }).catch(function () {
        setNote('Poptávku se nepodařilo odeslat (chyba spojení). Zkuste to prosím znovu, nebo nám zavolejte na +420 608 114 404.', true);
      }).then(function () {
        btn.disabled = false;
      });
    });
  }
})();
