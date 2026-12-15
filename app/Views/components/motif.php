<?php
/**
 * Small animated icon (inline SVG, 96x96) that shows what a step or card describes. Decorative.
 * Uses the same play-while-visible and reduced-motion handling as components/scene.
 * @var string $motif site|plan|segregate|process|factory|network|campus|market|enquiry|discuss|proposal|onboard
 */
$F = '#14532D'; $E = '#22A447'; $L = '#8FD9A3'; $G = '#E8C37A'; $P = '#F3F7F1';
?>
<span class="motif<?= empty($small) ? "" : " motif-sm" ?>" data-scene aria-hidden="true"><svg viewBox="0 0 96 96" xmlns="http://www.w3.org/2000/svg" focusable="false">
<rect width="96" height="96" rx="24" fill="#E3F1E4"/>
<?php switch ($motif ?? ''):
case 'site': ?>
  <rect x="28" y="20" width="34" height="62" rx="7" fill="<?= $F ?>"/><rect x="32" y="28" width="26" height="44" rx="3" fill="<?= $P ?>"/>
  <rect x="35" y="44" width="20" height="11" rx="5" fill="<?= $E ?>"/>
  <circle class="s-dot" cx="40" cy="49.5" r="1.8" fill="#fff"/><circle class="s-dot s-md2" cx="45" cy="49.5" r="1.8" fill="#fff"/><circle class="s-dot s-md3" cx="50" cy="49.5" r="1.8" fill="#fff"/>
  <g class="s-bounce"><path d="M72 38s-9-8-9-15a9 9 0 0 1 18 0c0 7-9 15-9 15z" fill="<?= $E ?>"/><circle cx="72" cy="23" r="3.2" fill="#fff"/></g>
  <ellipse class="s-shadow" cx="72" cy="42" rx="5" ry="1.6" fill="<?= $F ?>" fill-opacity=".25"/>
<?php break; case 'plan': ?>
  <rect x="16" y="22" width="64" height="58" rx="7" fill="#fff" stroke="<?= $F ?>" stroke-width="2.5"/>
  <path d="M16 36h64V29a7 7 0 0 0-7-7H23a7 7 0 0 0-7 7z" fill="<?= $F ?>"/>
  <path d="M30 16v10M66 16v10" stroke="<?= $F ?>" stroke-width="4" stroke-linecap="round"/>
  <?php foreach ([[26, 44], [44, 44], [62, 44], [26, 61], [44, 61], [62, 61]] as $n => [$x, $y]): ?>
    <rect x="<?= $x ?>" y="<?= $y ?>" width="12" height="12" rx="3" fill="#E3F1E4"/>
    <?php if ($n % 2 === 0): ?><path class="s-tick s-t<?= $n / 2 ?>" d="M<?= $x + 2.5 ?> <?= $y + 6 ?>l3 3 5-6" fill="none" stroke="<?= $E ?>" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" pathLength="1"/><?php endif ?>
  <?php endforeach ?>
<?php break; case 'segregate': ?>
  <g class="s-fall"><ellipse cx="40" cy="12" rx="6" ry="3.5" fill="<?= $L ?>" transform="rotate(-30 40 12)"/></g>
  <g class="s-fall s-md2"><circle cx="50" cy="10" r="4.5" fill="<?= $G ?>"/></g>
  <g class="s-fall s-md3"><path d="M54 8q6 2 4 8" fill="none" stroke="<?= $G ?>" stroke-width="3.5" stroke-linecap="round"/></g>
  <path d="M28 46h40l-5 36H33z" fill="<?= $E ?>"/>
  <path d="M40 54v20M48 54v20M56 54v20" stroke="#fff" stroke-opacity=".45" stroke-width="2.5" stroke-linecap="round"/>
  <g class="s-lid"><rect x="24" y="38" width="48" height="8" rx="3" fill="<?= $F ?>"/><rect x="42" y="34" width="12" height="5" rx="2" fill="<?= $F ?>"/></g>
<?php break; case 'process': ?>
  <path d="M60 46V24h14" fill="none" stroke="<?= $F ?>" stroke-width="4" stroke-linejoin="round"/>
  <g class="s-mflame"><path d="M76 24c-7-4-6-12-1-17 0 4 3 6 5 6 0-5 3-8 6-10-2 6 3 9 3 14s-5 11-13 7z" fill="<?= $G ?>"/></g>
  <path d="M18 54a26 16 0 0 1 52 0v26H18z" fill="<?= $F ?>"/>
  <path d="M18 64q6.5-3 13 0t13 0 13 0 13 0v16H18z" fill="<?= $E ?>"/>
  <circle class="s-mbub" cx="30" cy="76" r="2.4" fill="<?= $L ?>"/><circle class="s-mbub s-md2" cx="44" cy="76" r="3" fill="<?= $L ?>"/><circle class="s-mbub s-md3" cx="56" cy="76" r="2" fill="<?= $L ?>"/>
  <path d="M14 80h60" stroke="<?= $F ?>" stroke-width="3" stroke-linecap="round"/>
<?php break; case 'factory': ?>
  <g class="s-puff"><circle cx="66" cy="18" r="5" fill="#BFD6C4"/></g><g class="s-puff s-md2"><circle cx="66" cy="18" r="4" fill="#BFD6C4"/></g>
  <path d="M14 66V40l14 9v-9l14 9v-9l14 9V22h14v44z" fill="<?= $F ?>"/>
  <rect class="s-mwin" x="20" y="54" width="6" height="5" rx="1" fill="<?= $G ?>"/><rect class="s-mwin s-md2" x="34" y="54" width="6" height="5" rx="1" fill="<?= $G ?>"/><rect class="s-mwin s-md3" x="48" y="54" width="6" height="5" rx="1" fill="<?= $G ?>"/>
  <rect x="10" y="70" width="76" height="8" rx="4" fill="<?= $F ?>" fill-opacity=".25"/>
  <path class="s-belt" d="M12 74h72" stroke="<?= $E ?>" stroke-width="5" stroke-dasharray="8 6" stroke-linecap="round"/>
<?php break; case 'network': ?>
  <path class="s-belt" d="M20 22L48 50M76 22L48 50M20 78L48 50M76 78L48 50" stroke="<?= $E ?>" stroke-width="3" stroke-dasharray="2 7" stroke-linecap="round"/>
  <circle class="s-pulse" cx="48" cy="50" r="13" fill="none" stroke="<?= $E ?>" stroke-width="2"/>
  <circle cx="48" cy="50" r="11" fill="<?= $F ?>"/><path d="M43 52l3 3 6-7" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
  <?php foreach ([[12, 14], [68, 14], [12, 70], [68, 70]] as $n => [$x, $y]): ?>
    <g class="s-hop s-h<?= $n ?>"><rect x="<?= $x ?>" y="<?= $y ?>" width="16" height="16" rx="3" fill="<?= $n % 2 ? $E : $F ?>"/><rect x="<?= $x + 4 ?>" y="<?= $y + 4 ?>" width="3" height="3" fill="#fff" fill-opacity=".7"/><rect x="<?= $x + 9 ?>" y="<?= $y + 4 ?>" width="3" height="3" fill="#fff" fill-opacity=".7"/></g>
  <?php endforeach ?>
<?php break; case 'campus': ?>
  <path d="M14 36L48 18l34 18z" fill="<?= $F ?>"/><rect x="18" y="36" width="60" height="5" fill="<?= $F ?>"/>
  <path d="M24 42v22M36 42v22M60 42v22M72 42v22" stroke="<?= $F ?>" stroke-width="5"/><rect x="16" y="64" width="64" height="5" rx="2" fill="<?= $F ?>"/>
  <path d="M42 64V50h12v14z" fill="<?= $E ?>"/>
  <path d="M30 80h36a18 6 0 0 1-36 0z" fill="<?= $E ?>"/>
  <path class="s-steam2" d="M40 74q-3-4 0-8M48 74q-3-4 0-8M56 74q-3-4 0-8" fill="none" stroke="<?= $L ?>" stroke-width="2.4" stroke-linecap="round"/>
<?php break; case 'market': ?>
  <path d="M14 20h68l6 16H8z" fill="<?= $E ?>"/>
  <path d="M8 36q6 7 13 0 7 7 13 0 7 7 14 0 7 7 13 0 7 7 13 0 7 7 14 0" fill="<?= $F ?>"/>
  <rect x="14" y="44" width="68" height="36" rx="3" fill="#fff" stroke="<?= $F ?>" stroke-width="2"/>
  <rect x="22" y="62" width="20" height="14" rx="2" fill="#C9A26B"/><rect x="54" y="62" width="20" height="14" rx="2" fill="#C9A26B"/>
  <g class="s-hop s-h0"><circle cx="28" cy="58" r="4.5" fill="#D93025"/></g><g class="s-hop s-h1"><circle cx="37" cy="58" r="4.5" fill="<?= $G ?>"/></g>
  <g class="s-hop s-h2"><circle cx="60" cy="58" r="4.5" fill="<?= $E ?>"/></g><g class="s-hop s-h3"><circle cx="69" cy="58" r="4.5" fill="#F28C28"/></g>
<?php break; case 'enquiry': ?>
  <path class="s-trail" d="M10 70q20-10 40-30" fill="none" stroke="<?= $L ?>" stroke-width="2.5" stroke-dasharray="3 5" stroke-linecap="round"/>
  <g class="s-fly"><rect x="44" y="20" width="38" height="26" rx="4" fill="#fff" stroke="<?= $F ?>" stroke-width="2.5"/><path d="M45 22l18 13 18-13" fill="none" stroke="<?= $F ?>" stroke-width="2.5" stroke-linejoin="round"/></g>
  <rect x="18" y="58" width="60" height="22" rx="5" fill="<?= $F ?>"/><path d="M18 66h18l4 6h16l4-6h18" fill="none" stroke="<?= $L ?>" stroke-width="2.4"/>
  <circle class="s-badge" cx="76" cy="58" r="7" fill="#D93025"/>
<?php break; case 'discuss': ?>
  <g class="s-pop1"><path d="M14 22h44a6 6 0 0 1 6 6v18a6 6 0 0 1-6 6H30l-10 8v-8h-6a6 6 0 0 1-6-6V28a6 6 0 0 1 6-6z" fill="<?= $F ?>"/><path d="M18 33h36M18 41h24" stroke="#fff" stroke-opacity=".7" stroke-width="3" stroke-linecap="round"/></g>
  <g class="s-pop2"><path d="M82 46H40a6 6 0 0 0-6 6v16a6 6 0 0 0 6 6h28l10 8v-8h4a6 6 0 0 0 6-6V52a6 6 0 0 0-6-6z" fill="<?= $E ?>"/><path d="M42 56h34M42 64h20" stroke="#fff" stroke-opacity=".8" stroke-width="3" stroke-linecap="round"/></g>
<?php break; case 'proposal': ?>
  <path d="M24 12h34l14 14v58H24z" fill="#fff" stroke="<?= $F ?>" stroke-width="2.5" stroke-linejoin="round"/><path d="M58 12v14h14" fill="none" stroke="<?= $F ?>" stroke-width="2.5"/>
  <?php foreach ([34, 42, 50, 58] as $n => $y): ?><path class="s-write s-w<?= $n ?>" d="M32 <?= $y ?>h<?= $n === 3 ? 18 : 32 ?>" stroke="<?= $n ? $L : $F ?>" stroke-width="3.5" stroke-linecap="round" pathLength="1"/><?php endforeach ?>
  <g class="s-stamp"><circle cx="64" cy="72" r="12" fill="<?= $E ?>"/><path d="M58 72l4 4 8-9" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></g>
<?php break; case 'onboard': ?>
  <g fill="<?= $E ?>"><rect x="12" y="52" width="12" height="18" rx="2"/><rect x="28" y="52" width="12" height="18" rx="2"/></g><g fill="<?= $F ?>"><rect x="10" y="48" width="16" height="5" rx="2"/><rect x="26" y="48" width="16" height="5" rx="2"/></g>
  <g class="s-arrive"><rect x="48" y="46" width="28" height="18" rx="3" fill="<?= $F ?>"/><path d="M76 52h8l6 7v5H76z" fill="<?= $E ?>"/><circle cx="56" cy="66" r="4" fill="#202B28"/><circle cx="82" cy="66" r="4" fill="#202B28"/></g>
  <path d="M6 72h84" stroke="<?= $F ?>" stroke-opacity=".3" stroke-width="2.5" stroke-linecap="round"/>
  <g class="s-stamp"><circle cx="72" cy="24" r="12" fill="<?= $E ?>"/><path d="M66 24l4 4 8-9" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></g>
<?php break; endswitch ?>
</svg></span>
