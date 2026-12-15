// Admin helpers: confirm destructive actions, and fill slugs from titles.
document.addEventListener('submit', (e) => {
  const msg = e.target.getAttribute('data-confirm');
  if (msg && !window.confirm(msg)) e.preventDefault();
});

document.querySelectorAll('[data-slug-from]').forEach((slug) => {
  const source = document.getElementById(slug.getAttribute('data-slug-from'));
  if (!source) return;
  let touched = slug.value !== '';
  slug.addEventListener('input', () => { touched = true; });
  source.addEventListener('input', () => {
    if (touched) return;
    slug.value = source.value.toLowerCase().normalize('NFKD').replace(/[^\w\s-]/g, '').trim().replace(/[\s_-]+/g, '-').slice(0, 190);
  });
});
