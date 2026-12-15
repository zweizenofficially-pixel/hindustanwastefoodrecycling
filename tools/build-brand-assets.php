<?php
// Builds the web logo, header logo, icons and favicon.ico from the two source JPEGs in public/assets/images/brand.
// Usage: php tools/build-brand-assets.php public/assets/images/brand 520 652   (args: brand dir, service-row cut y, icon cut y)
$dir = rtrim($argv[1], '/');
function load($f) { return imagecreatefromjpeg($f); }
function bbox($im, $x0, $y0, $x1, $y1, $thr = 235) { // bounding box of non-white pixels inside a region
    $minx = $x1; $miny = $y1; $maxx = $x0; $maxy = $y0;
    for ($y = $y0; $y < $y1; $y += 1) for ($x = $x0; $x < $x1; $x += 1) {
        $c = imagecolorat($im, $x, $y); $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
        if ($r < $thr || $g < $thr || $b < $thr) { $minx = min($minx, $x); $maxx = max($maxx, $x); $miny = min($miny, $y); $maxy = max($maxy, $y); }
    }
    return [$minx, $miny, $maxx - $minx + 1, $maxy - $miny + 1];
}
function crop($im, $box, $pad = 0) {
    [$x, $y, $w, $h] = $box;
    $out = imagecreatetruecolor($w + 2 * $pad, $h + 2 * $pad);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopy($out, $im, $pad, $pad, $x, $y, $w, $h);
    return $out;
}
function resizeW($im, $w) { $h = (int) round(imagesy($im) * $w / imagesx($im)); $o = imagecreatetruecolor($w, $h); imagecopyresampled($o, $im, 0, 0, 0, 0, $w, $h, imagesx($im), imagesy($im)); return $o; }
function square($im, $size, $padPct = 0.06) {
    $o = imagecreatetruecolor($size, $size); imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255));
    $inner = (int) round($size * (1 - 2 * $padPct)); $s = $inner / max(imagesx($im), imagesy($im));
    $w = (int) round(imagesx($im) * $s); $h = (int) round(imagesy($im) * $s);
    imagecopyresampled($o, $im, (int) (($size - $w) / 2), (int) (($size - $h) / 2), 0, 0, $w, $h, imagesx($im), imagesy($im)); return $o;
}
function save($im, $base) { imagepng($im, "$base.png", 9); imagewebp($im, "$base.webp", 88); }

$logo = load("$dir/logo-horizontal-source.jpg");
save(resizeW(crop($logo, bbox($logo, 0, 0, imagesx($logo), imagesy($logo)), 8), 1000), "$dir/logo-full");
// Header logo: emblem + "Hindustan" + "Waste Food Recycling" (service row and tagline left out for legibility at small sizes)
$hdr = imagecreatetruecolor(imagesx($logo), imagesy($logo)); imagecopy($hdr, $logo, 0, 0, 0, 0, imagesx($logo), imagesy($logo));
$white = imagecolorallocate($hdr, 255, 255, 255);
imagefilledrectangle($hdr, 600, (int) $argv[2], imagesx($hdr), imagesy($hdr), $white); // service row
imagefilledrectangle($hdr, 515, 650, imagesx($hdr), imagesy($hdr), $white); // tagline
save(resizeW(crop($hdr, bbox($hdr, 0, 0, imagesx($hdr), imagesy($hdr)), 4), 600), "$dir/logo-header");

$icon = load("$dir/icon-stacked-source.jpg");
$em = crop($icon, bbox($icon, 330, 0, 1210, (int) $argv[3]));
foreach ([512, 192, 180, 48, 32, 16] as $s) { $sq = square($em, $s, $s <= 48 ? 0.02 : 0.06); imagepng($sq, "$dir/icon-$s.png", 9); if ($s >= 180) imagewebp($sq, "$dir/icon-$s.webp", 88); }
// favicon.ico with embedded PNGs (16, 32, 48)
$imgs = []; foreach ([16, 32, 48] as $s) $imgs[$s] = file_get_contents("$dir/icon-$s.png");
$ico = pack('vvv', 0, 1, count($imgs)); $off = 6 + 16 * count($imgs); $data = '';
foreach ($imgs as $s => $png) { $ico .= pack('CCCCvvVV', $s, $s, 0, 0, 1, 32, strlen($png), $off); $off += strlen($png); $data .= $png; }
file_put_contents("$dir/../../../favicon.ico", $ico . $data);
foreach (glob("$dir/{logo-full,logo-header,icon-}*", GLOB_BRACE) as $f) { [$w, $h] = getimagesize($f); echo basename($f), " {$w}x{$h} ", filesize($f), "\n"; }
