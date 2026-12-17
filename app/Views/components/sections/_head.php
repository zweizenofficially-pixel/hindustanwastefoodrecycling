<?php /** Section heading from a section's eyebrow/title/intro. @var array $s */ ?>
<?php if ($s['title'] !== '' || ($s['eyebrow'] ?? '') !== ''): ?>
<?= component('section_heading', ['eyebrow' => tok($s['eyebrow'] ?? ''), 'title' => tok($s['title']), 'intro' => tok($s['intro'] ?? ''), 'center' => ($s['center'] ?? '0') === '1']) ?>
<?php endif ?>
