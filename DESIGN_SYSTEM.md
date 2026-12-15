# DESIGN SYSTEM (Phase 3)

Live reference: `/style-guide` (development only, returns 404 in production, `noindex`).

## Foundations
| Token | Value | Use |
|---|---|---|
| `--hw-forest` | #14532D | Headings, dark sections, outline buttons |
| `--hw-eco` | #22A447 | Accents, focus rings |
| `--hw-eco-600` | #1C8A3C | Primary buttons and links (meets WCAG AA contrast with white text) |
| `--hw-charcoal` | #202B28 | Body text, footer |
| `--hw-natural` | #F3F7F1 | Alternate section background |
| `--hw-forest-900` | #0E3B20 | Top bar, hero overlay |
| `--hw-leaf-100` | #E3F1E4 | Icon tiles, active nav |

Typography: **Manrope** (headings) and **Inter** (body). Both are self-hosted variable WOFF2 files under the SIL OFL licence, in `public/assets/fonts`. Fluid sizes use `clamp()`.

Framework: Bootstrap 5.3.9, served locally from `public/assets/vendor/bootstrap` (MIT). There is no CDN dependency and no jQuery.

## Brand assets (`public/assets/images/brand`)
| File | Source | Use |
|---|---|---|
| `logo-header.png/.webp` (600×267) | Wide logo without the service row and tagline, so it stays readable at small sizes | Header, footer |
| `logo-full.png/.webp` (1000×447) | Complete wide logo | Open Graph image, print |
| `icon-512/192/180/48/32/16.png` + `public/favicon.ico` | Emblem from the stacked circular design | Favicon, apple-touch icon, web manifest |

To regenerate: `php tools/build-brand-assets.php public/assets/images/brand 520 652`. The source files are JPEGs with a white background. A transparent PNG or SVG would allow a logo on dark backgrounds; until then the footer shows the logo on a white tile.

## Components
| File | Purpose |
|---|---|
| `Views/layouts/main.php` | HTML shell: SEO meta, canonical, Open Graph, favicons, fonts preload, scripts (defer) |
| `Views/partials/navbar.php` | Top bar (service area, phone, WhatsApp), sticky header, desktop nav, mobile off-canvas menu |
| `Views/partials/footer.php` | Logo, service and company links, contact details from settings. Empty settings are hidden, never invented. |
| `Views/partials/whatsapp_float.php` | Floating WhatsApp button with the configured number and prefilled message |
| `components/page_hero` | Inner-page hero with breadcrumb, H1, lead and actions, plus an optional background photo |
| `components/breadcrumb` | Accessible breadcrumb with BreadcrumbList JSON-LD |
| `components/section_heading` | Eyebrow, H2 and intro |
| `components/service_card` | Icon card with an arrow link (whole card clickable) |
| `components/cta` | Conversion band: Request Collection and WhatsApp |

Render components with `component('name', [...])` (helper in `app/Helpers/hwfr_helper.php`). It uses an isolated renderer, so variables never leak between components.

## Behaviour (`public/assets/js/app.js`)
- Header shadow on scroll
- Subtle reveal-on-scroll, switched off for `prefers-reduced-motion`
- `data-track="whatsapp|phone|email"` links push `*_click` events to `dataLayer`. Server-side counting is added in Phase 7.

## Checked
- `/style-guide` renders at 1440×900 desktop, 768×1024 tablet and 375×812 mobile. The mobile off-canvas menu opens and closes.
- No console errors and no broken images (11 images).
