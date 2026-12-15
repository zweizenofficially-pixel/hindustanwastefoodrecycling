<?php
/**
 * Animated illustration (inline SVG + CSS keyframes in app.css). Decorative: hidden from screen readers.
 * Animations run only while the scene is on screen (app.js toggles .is-playing) and never for reduced motion.
 * @var string $scene collection|biogas|fertilizer|industry|cycle
 * @var string $class extra classes
 */
$scene ??= 'cycle';
?>
<figure class="scene scene-<?= e($scene) ?> <?= e($class ?? '') ?>" data-scene aria-hidden="true">
<?php if ($scene === 'collection'): ?>
  <svg viewBox="0 0 480 300" xmlns="http://www.w3.org/2000/svg" focusable="false">
    <g class="s-bldg">
      <rect x="22" y="92" width="120" height="168" rx="6" fill="#0E3B20" stroke="#8FD9A3" stroke-opacity=".35"/>
      <rect x="14" y="80" width="136" height="18" rx="4" fill="#22A447"/>
      <g fill="#8FD9A3" fill-opacity=".22"><rect x="38" y="112" width="34" height="26" rx="3" class="s-win"/><rect x="92" y="112" width="34" height="26" rx="3" class="s-win s-d2"/><rect x="38" y="152" width="34" height="26" rx="3" class="s-win s-d3"/></g>
      <rect x="92" y="196" width="34" height="64" rx="3" fill="#14532D" stroke="#8FD9A3" stroke-opacity=".4"/>
      <text x="82" y="93" fill="#fff" font-size="10" font-weight="700" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1.5">KITCHEN</text>
    </g>
    <g class="s-bin-still"><rect x="150" y="226" width="22" height="34" rx="3" fill="#22A447"/><rect x="147" y="221" width="28" height="7" rx="2" fill="#8FD9A3"/></g>
    <g class="s-truck">
      <rect x="236" y="150" width="150" height="88" rx="8" fill="#F3F7F1"/>
      <rect x="236" y="150" width="150" height="16" rx="6" fill="#22A447"/>
      <path d="M248 196h126" stroke="#14532D" stroke-opacity=".25" stroke-width="2"/>
      <path d="M386 178h40l26 30v30h-66z" fill="#DCE5DA"/>
      <path d="M394 186h28l18 22h-46z" fill="#1C4E8C" fill-opacity=".55"/>
      <rect x="248" y="206" width="70" height="14" rx="3" fill="#14532D" fill-opacity=".85"/>
      <text x="283" y="216.5" fill="#8FD9A3" font-size="8" font-weight="800" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1">FOOD WASTE</text>
      <rect x="452" y="222" width="8" height="10" rx="2" fill="#E8C37A"/>
      <path d="M222 168l14-6v48l-14-6z" fill="#14532D"/>
    </g>
    <g class="s-lift"><g class="s-bin"><rect x="196" y="226" width="22" height="34" rx="3" fill="#22A447"/><rect x="193" y="221" width="28" height="7" rx="2" fill="#8FD9A3"/></g></g>
    <g class="s-crumbs" fill="#E8C37A"><circle cx="226" cy="150" r="3"/><circle cx="232" cy="156" r="2.5"/><circle cx="222" cy="160" r="2"/></g>
    <g class="s-wheel" style="transform-origin: 280px 244px"><circle cx="280" cy="244" r="17" fill="#202B28"/><circle cx="280" cy="244" r="7" fill="#DCE5DA"/><path d="M280 231v26M267 244h26" stroke="#5A6763" stroke-width="3"/></g>
    <g class="s-wheel" style="transform-origin: 420px 244px"><circle cx="420" cy="244" r="17" fill="#202B28"/><circle cx="420" cy="244" r="7" fill="#DCE5DA"/><path d="M420 231v26M407 244h26" stroke="#5A6763" stroke-width="3"/></g>
    <path d="M0 262h480" stroke="#8FD9A3" stroke-opacity=".5" stroke-width="2"/>
    <path class="s-road" d="M0 282h480" stroke="#8FD9A3" stroke-opacity=".35" stroke-width="4" stroke-dasharray="28 22"/>
  </svg>
<?php elseif ($scene === 'biogas'): ?>
  <svg viewBox="0 0 480 300" xmlns="http://www.w3.org/2000/svg" focusable="false">
    <defs><clipPath id="sc-tank"><path d="M120 120a90 46 0 0 1 180 0v136H120z"/></clipPath>
      <linearGradient id="sc-slurry" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#22A447"/><stop offset="1" stop-color="#14532D"/></linearGradient></defs>
    <path d="M28 150h60l-10 40H38z" fill="#DCE5DA"/><path d="M58 190v34h62" fill="none" stroke="#DCE5DA" stroke-width="8"/>
    <path class="s-flow" d="M58 194v30h60" fill="none" stroke="#E8C37A" stroke-width="3" stroke-dasharray="6 10"/>
    <text x="58" y="142" fill="#CFE3D3" font-size="10" font-weight="700" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1.2">FOOD WASTE</text>
    <path d="M120 120a90 46 0 0 1 180 0v136H120z" fill="#0E3B20" stroke="#8FD9A3" stroke-opacity=".5" stroke-width="2"/>
    <g clip-path="url(#sc-tank)">
      <path class="s-wave" d="M60 170q30-10 60 0t60 0 60 0 60 0 60 0 60 0v100H60z" fill="url(#sc-slurry)" fill-opacity=".9"/>
      <g fill="#8FD9A3" fill-opacity=".8"><circle class="s-bub" cx="150" cy="250" r="4"/><circle class="s-bub s-d2" cx="190" cy="250" r="3"/><circle class="s-bub s-d3" cx="228" cy="250" r="5"/><circle class="s-bub s-d4" cx="262" cy="250" r="3.5"/><circle class="s-bub s-d5" cx="172" cy="250" r="2.5"/></g>
    </g>
    <path d="M136 256h148" stroke="#8FD9A3" stroke-opacity=".5" stroke-width="2"/>
    <text x="210" y="216" fill="#fff" font-size="11" font-weight="800" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1.5">DIGESTER</text>
    <path d="M210 74v-20h140v70" fill="none" stroke="#DCE5DA" stroke-width="8" stroke-linejoin="round"/>
    <path class="s-flow s-gas" d="M210 72V58h136v62" fill="none" stroke="#8FD9A3" stroke-width="3" stroke-dasharray="6 10"/>
    <rect x="322" y="120" width="56" height="16" rx="3" fill="#DCE5DA"/><rect x="340" y="136" width="20" height="40" fill="#DCE5DA"/>
    <g class="s-flame"><path d="M350 118c-16-10-12-30-2-42 0 10 6 14 10 14 0-14 8-24 18-28-6 14 6 22 6 34s-12 30-32 22z" fill="#E8C37A"/><path d="M354 116c-6-6-4-14 0-20 2 6 6 8 8 6 0 8 4 12 2 16-4 2-8 0-10-2z" fill="#fff" fill-opacity=".85"/></g>
    <text x="350" y="196" fill="#CFE3D3" font-size="10" font-weight="700" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1.2">BIOGAS</text>
    <path d="M0 262h480" stroke="#8FD9A3" stroke-opacity=".5" stroke-width="2"/>
  </svg>
<?php elseif ($scene === 'fertilizer'): ?>
  <svg viewBox="0 0 480 300" xmlns="http://www.w3.org/2000/svg" focusable="false">
    <g class="s-sun" style="transform-origin: 400px 64px"><circle cx="400" cy="64" r="22" fill="#E8C37A"/><path d="M400 26v-12M400 114v-12M362 64h-12M450 64h-12M373 37l-8-8M435 99l-8-8M427 37l8-8M365 99l8-8" stroke="#E8C37A" stroke-width="4" stroke-linecap="round"/></g>
    <path d="M30 70h96v16H30z" fill="#DCE5DA"/><path d="M126 78h22" stroke="#DCE5DA" stroke-width="8"/>
    <text x="78" y="62" fill="#CFE3D3" font-size="10" font-weight="700" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1.2">DIGESTATE</text>
    <g fill="#8B5E34"><circle class="s-drop" cx="150" cy="92" r="4"/><circle class="s-drop s-d2" cx="150" cy="92" r="3"/><circle class="s-drop s-d3" cx="150" cy="92" r="3.5"/></g>
    <path d="M0 230q60-14 120 0t120 0 120 0 120 0v70H0z" fill="#3B2A1C"/>
    <path d="M0 230q60-14 120 0t120 0 120 0 120 0" fill="none" stroke="#8B5E34" stroke-width="3"/>
    <g fill="#8B5E34" fill-opacity=".6"><circle cx="40" cy="262" r="3"/><circle cx="110" cy="276" r="2"/><circle cx="210" cy="258" r="3"/><circle cx="300" cy="280" r="2.5"/><circle cx="380" cy="262" r="3"/><circle cx="450" cy="278" r="2"/></g>
    <?php foreach ([[170, 0], [270, 1], [370, 2]] as [$x, $i]): ?>
      <g class="s-plant s-p<?= $i ?>">
        <path class="s-stem" d="M<?= $x ?> 232c0-30 2-60 0-96" fill="none" stroke="#22A447" stroke-width="5" stroke-linecap="round" pathLength="100"/>
        <path class="s-leaf s-l1" d="M<?= $x ?> 186c-8-22-28-28-46-24 6 20 24 30 46 24z" fill="#22A447" style="transform-origin: <?= $x ?>px 186px"/>
        <path class="s-leaf s-l2" d="M<?= $x ?> 160c8-22 28-30 46-26-6 20-24 32-46 26z" fill="#8FD9A3" style="transform-origin: <?= $x ?>px 160px"/>
        <path class="s-leaf s-l3" d="M<?= $x ?> 138c-6-16-2-30 10-38 6 14 2 30-10 38z" fill="#22A447" style="transform-origin: <?= $x ?>px 138px"/>
      </g>
    <?php endforeach ?>
  </svg>
<?php elseif ($scene === 'network'): ?>
  <svg viewBox="0 0 480 300" xmlns="http://www.w3.org/2000/svg" focusable="false">
    <?php $sites = [[70, 60, 'HOTELS'], [70, 150, 'FACTORY'], [70, 240, 'CAMPUS']]; ?>
    <?php foreach ($sites as $n => [$x, $y, $label]): ?>
      <path d="M<?= $x + 46 ?> <?= $y ?>C240 <?= $y ?> 250 150 360 150" fill="none" stroke="#8FD9A3" stroke-opacity=".25" stroke-width="10" stroke-linecap="round"/>
      <path class="s-route s-r<?= $n ?>" d="M<?= $x + 46 ?> <?= $y ?>C240 <?= $y ?> 250 150 360 150" fill="none" stroke="#22A447" stroke-width="4" stroke-dasharray="3 16" stroke-linecap="round"/>
      <g class="s-site s-r<?= $n ?>" style="transform-origin: <?= $x ?>px <?= $y ?>px">
        <rect x="<?= $x - 40 ?>" y="<?= $y - 26 ?>" width="86" height="52" rx="10" fill="#0E3B20" stroke="#8FD9A3" stroke-opacity=".45"/>
        <text x="<?= $x + 3 ?>" y="<?= $y + 4 ?>" fill="#fff" font-size="12" font-weight="800" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1"><?= $label ?></text>
      </g>
    <?php endforeach ?>
    <circle class="s-hub" cx="400" cy="150" r="50" fill="none" stroke="#22A447" stroke-width="3" style="transform-origin: 400px 150px"/>
    <circle cx="400" cy="150" r="44" fill="#14532D" stroke="#8FD9A3" stroke-opacity=".6" stroke-width="2"/>
    <text x="400" y="146" fill="#fff" font-size="12" font-weight="800" text-anchor="middle" font-family="Manrope, sans-serif">ONE</text>
    <text x="400" y="162" fill="#8FD9A3" font-size="11" font-weight="700" text-anchor="middle" font-family="Manrope, sans-serif">PROGRAMME</text>
    <g class="s-doc"><rect x="214" y="18" width="52" height="64" rx="6" fill="#F3F7F1"/><path d="M224 34h32M224 44h32M224 54h20" stroke="#14532D" stroke-opacity=".5" stroke-width="3" stroke-linecap="round"/><circle cx="252" cy="68" r="9" fill="#22A447"/><path d="M247.5 68l3 3 6-6" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round"/></g>
  </svg>
<?php elseif ($scene === 'industry'): ?>
  <svg viewBox="0 0 480 300" xmlns="http://www.w3.org/2000/svg" focusable="false">
    <path d="M20 250V130l50 32v-32l50 32v-32l50 32V70h34v180z" fill="#0E3B20" stroke="#8FD9A3" stroke-opacity=".4"/>
    <g class="s-steam" fill="#DCE5DA" fill-opacity=".5"><circle cx="187" cy="58" r="8"/><circle cx="196" cy="44" r="10" class="s-d2"/><circle cx="186" cy="28" r="12" class="s-d3"/></g>
    <g fill="#E8C37A"><rect x="40" y="190" width="18" height="14" rx="2" class="s-win"/><rect x="90" y="190" width="18" height="14" rx="2" class="s-win s-d2"/><rect x="140" y="190" width="18" height="14" rx="2" class="s-win s-d3"/><rect x="176" y="120" width="18" height="14" rx="2" class="s-win s-d4"/></g>
    <rect x="204" y="214" width="170" height="14" rx="7" fill="#DCE5DA"/>
    <?php foreach ([216, 250, 284, 318, 352] as $rx): ?><g class="s-roller" style="transform-origin: <?= $rx + 6 ?>px 236px"><circle cx="<?= $rx + 6 ?>" cy="236" r="7" fill="#202B28"/><path d="M<?= $rx ?> 236h12" stroke="#5A6763" stroke-width="2"/></g><?php endforeach ?>
    <g class="s-crates"><rect x="196" y="190" width="26" height="22" rx="3" fill="#22A447"/><rect x="256" y="190" width="26" height="22" rx="3" fill="#8FD9A3"/><rect x="316" y="190" width="26" height="22" rx="3" fill="#22A447"/></g>
    <path d="M384 120a46 26 0 0 1 92 0v130h-92z" fill="#14532D" stroke="#8FD9A3" stroke-opacity=".5"/>
    <rect x="366" y="178" width="22" height="40" fill="#0E3B20" stroke="#8FD9A3" stroke-opacity=".4"/>
    <circle cx="430" cy="160" r="16" fill="#F3F7F1"/><path class="s-needle" d="M430 160l0-12" stroke="#14532D" stroke-width="3" stroke-linecap="round" style="transform-origin: 430px 160px"/>
    <text x="430" y="214" fill="#fff" font-size="10" font-weight="800" text-anchor="middle" font-family="Manrope, sans-serif" letter-spacing="1.2">TREATMENT</text>
    <path d="M0 252h480" stroke="#8FD9A3" stroke-opacity=".5" stroke-width="2"/>
  </svg>
<?php else: ?>
  <svg viewBox="0 0 480 300" xmlns="http://www.w3.org/2000/svg" focusable="false">
    <circle cx="240" cy="150" r="104" fill="none" stroke="#8FD9A3" stroke-opacity=".25" stroke-width="2"/>
    <circle class="s-ring" cx="240" cy="150" r="104" fill="none" stroke="#22A447" stroke-width="3" stroke-dasharray="40 613" stroke-linecap="round" style="transform-origin: 240px 150px"/>
    <g class="s-orbit" style="transform-origin: 240px 150px"><circle cx="240" cy="46" r="6" fill="#8FD9A3"/></g>
    <text x="240" y="146" fill="#fff" font-size="14" font-weight="800" text-anchor="middle" font-family="Manrope, sans-serif">Food waste</text>
    <text x="240" y="166" fill="#8FD9A3" font-size="12" font-weight="700" text-anchor="middle" font-family="Manrope, sans-serif">is a resource</text>
    <?php foreach ([[240, 46, 'Collect', '#22A447', 0], [344, 150, 'Digest', '#1C8A3C', 1], [240, 254, 'Biogas', '#E8C37A', 2], [136, 150, 'Soil', '#8FD9A3', 3]] as [$cx, $cy, $label, $fill, $i]): ?>
      <g class="s-node s-n<?= $i ?>" style="transform-origin: <?= $cx ?>px <?= $cy ?>px">
        <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="30" fill="#0E3B20" stroke="<?= $fill ?>" stroke-width="3"/>
        <text x="<?= $cx ?>" y="<?= $cy + 4 ?>" fill="#fff" font-size="11" font-weight="800" text-anchor="middle" font-family="Manrope, sans-serif"><?= $label ?></text>
      </g>
    <?php endforeach ?>
  </svg>
<?php endif ?>
</figure>
