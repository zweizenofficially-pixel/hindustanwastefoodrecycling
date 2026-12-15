/* Hindustan Waste Food Recycling: site behaviour (no dependencies besides Bootstrap's bundle). */
(function () {
  'use strict';
  document.documentElement.classList.remove('no-js');

  // Header shadow once the page scrolls
  var header = document.querySelector('.site-header');
  if (header) {
    var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Reveal-on-scroll (CSS disables it for prefers-reduced-motion)
  var items = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && items.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) { entry.target.classList.add('is-visible'); io.unobserve(entry.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.1 });
    items.forEach(function (el) { io.observe(el); });
  } else {
    items.forEach(function (el) { el.classList.add('is-visible'); });
  }

  var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.getAttribute('content') : ''; };
  // GTM reads dataLayer events itself; with GA4 only (no GTM) the same events are sent through gtag().
  var push = function (o) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(o);
    if (window.hwfrAnalytics === 'ga4' && typeof window.gtag === 'function') {
      var params = {};
      Object.keys(o).forEach(function (k) { if (k !== 'event') params[k] = o[k]; });
      window.gtag('event', o.event, params);
    }
  };

  // Contact-link clicks → dataLayer (whatsapp_click / phone_click / email_click) and a server-side count.
  document.addEventListener('click', function (ev) {
    var link = ev.target.closest('[data-track]');
    if (!link) return;
    var type = link.getAttribute('data-track');
    push({ event: type + '_click', link_location: link.getAttribute('data-track-location') || '' });
    if (navigator.sendBeacon) {
      var fd = new FormData();
      fd.append('type', type);
      fd.append('page', location.pathname);
      navigator.sendBeacon(meta('site-url').replace(/\/?$/, '/') + 'track/click', fd);
    }
  });

  // First-touch UTM values for this visit, so they survive navigating to the form page.
  var utm = (function () {
    var out = {}, sp = new URLSearchParams(location.search);
    ['utm_source', 'utm_medium', 'utm_campaign'].forEach(function (k) { var v = sp.get(k); if (v) out[k] = v.slice(0, 100); });
    try {
      if (Object.keys(out).length) sessionStorage.setItem('hwfr_utm', JSON.stringify(out));
      else out = JSON.parse(sessionStorage.getItem('hwfr_utm') || '{}') || {};
    } catch (e) { /* storage unavailable */ }
    return out;
  })();

  // Enquiry forms: the same checks as the server (LeadService), then a fetch POST. The server validates again.
  var MOBILE = /^[6-9]\d{9}$/, EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var MIN = { name: 2, contact_person: 2, company_name: 2, location: 2, address: 10, message: 10 };
  var tracked = {};
  var mobileDigits = function (v) {
    var d = v.replace(/\D+/g, '');
    if (d.length === 12 && d.indexOf('91') === 0) d = d.slice(2);
    else if (d.length === 11 && d.charAt(0) === '0') d = d.slice(1);
    return d;
  };

  document.querySelectorAll('[data-enquiry]').forEach(function (root) {
    var type = root.getAttribute('data-enquiry');
    var form = root.querySelector('[data-enquiry-form]');
    var okBox = root.querySelector('[data-enquiry-success]');
    var errBox = root.querySelector('[data-enquiry-error]');
    var btn = root.querySelector('[data-enquiry-submit]');
    if (!form) return;
    Object.keys(utm).forEach(function (k) { if (form.elements[k]) form.elements[k].value = utm[k]; });

    var fields = Array.prototype.filter.call(form.elements, function (el) {
      return el.name && el.type !== 'hidden' && el.name !== 'website' && el.type !== 'submit';
    });
    var setError = function (el, msg) {
      var fb = document.getElementById(el.id + '-error');
      el.classList.toggle('is-invalid', !!msg);
      if (msg) el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid');
      if (fb) fb.textContent = msg || '';
    };
    var check = function (el) {
      var v = el.value.trim();
      if (!v) return el.required ? (el.tagName === 'SELECT' ? 'Please choose an option.' : 'This field is required.') : '';
      if (el.type === 'tel' && !MOBILE.test(mobileDigits(v))) return 'Please enter a valid 10-digit Indian mobile number.';
      if (el.type === 'email' && !EMAIL.test(v)) return 'Please enter a valid email address.';
      if (MIN[el.name] && el.required && v.length < MIN[el.name]) return 'Please enter at least ' + MIN[el.name] + ' characters.';
      return '';
    };
    var showFormError = function (msg) { errBox.textContent = msg || ''; errBox.classList.toggle('d-none', !msg); };
    var busy = function (on) {
      btn.disabled = on;
      btn.querySelector('[data-idle]').classList.toggle('d-none', on);
      btn.querySelector('[data-busy]').classList.toggle('d-none', !on);
    };
    var refreshCsrf = function (hash) {
      if (!hash) return;
      document.querySelectorAll('input[name="' + meta('csrf-name') + '"]').forEach(function (i) { i.value = hash; });
      var m = document.querySelector('meta[name="csrf-hash"]');
      if (m) m.setAttribute('content', hash);
    };

    fields.forEach(function (el) {
      el.addEventListener(el.tagName === 'SELECT' ? 'change' : 'input', function () { if (el.classList.contains('is-invalid')) setError(el, check(el)); });
      el.addEventListener('blur', function () { if (el.value.trim()) setError(el, check(el)); });
    });

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var first = null;
      fields.forEach(function (el) { var m = check(el); setError(el, m); if (m && !first) first = el; });
      if (first) { showFormError('Please check the highlighted fields.'); first.focus(); return; }
      showFormError('');
      busy(true);

      var headers = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
      headers[meta('csrf-header')] = meta('csrf-hash');
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: headers, credentials: 'same-origin' })
        .then(function (res) { return res.json().catch(function () { return { ok: false }; }); })
        .then(function (data) {
          busy(false);
          refreshCsrf(data.csrf);
          if (!data.ok) {
            var fe = data.fieldErrors || {};
            fields.forEach(function (el) { if (fe[el.name]) setError(el, fe[el.name]); });
            showFormError(data.error || 'Your enquiry could not be sent. Please try again, or call or WhatsApp us.');
            var bad = fields.filter(function (el) { return fe[el.name]; })[0];
            if (bad) bad.focus();
            return;
          }
          root.querySelector('[data-enquiry-success-text]').textContent = data.message;
          form.classList.add('d-none');
          okBox.classList.remove('d-none');
          okBox.focus();
          // Conversion events fire only for a newly saved lead, once per reference.
          if (!data.duplicate && !tracked[data.reference]) {
            tracked[data.reference] = true;
            push({ event: 'form_submit', form_type: type });
            push({ event: 'generate_lead', form_type: type, lead_reference: data.reference });
            push({ event: type + '_enquiry', lead_reference: data.reference });
          }
          form.reset();
        })
        .catch(function () {
          busy(false);
          showFormError('We could not reach the server. Please check your connection and try again, or call or WhatsApp us.');
        });
    });

    var again = root.querySelector('[data-enquiry-again]');
    if (again) again.addEventListener('click', function () {
      okBox.classList.add('d-none');
      form.classList.remove('d-none');
      fields.forEach(function (el) { setError(el, ''); });
      fields[0].focus();
    });
  });
})();
