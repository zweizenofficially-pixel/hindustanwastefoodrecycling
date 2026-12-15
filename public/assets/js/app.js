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

  // Contact-link clicks → dataLayer (whatsapp_click / phone_click / email_click). Server-side counting comes in Phase 7.
  document.addEventListener('click', function (ev) {
    var link = ev.target.closest('[data-track]');
    if (!link) return;
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event: link.getAttribute('data-track') + '_click', link_location: link.getAttribute('data-track-location') || '' });
  });
})();
