<?php
// Generate the 1200 × 630 social sharing image with GD and a system TrueType font.
if (!extension_loaded('gd') || !function_exists('imagettftext')) {
  fwrite(STDERR, "GD with FreeType is required.\n"); exit(1);
}
$fonts = [
  'C:/Windows/Fonts/segoeuib.ttf', 'C:/Windows/Fonts/arialbd.ttf',
  '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
  '/usr/share/fonts/truetype/liberation2/LiberationSans-Bold.ttf',
];
$font = null;
foreach ($fonts as $candidate) if (is_file($candidate)) { $font = $candidate; break; }
if (!$font) { fwrite(STDERR, "A supported system font is required.\n"); exit(1); }
$im = imagecreatetruecolor(1200, 630);
imageantialias($im, true);
for ($y = 0; $y < 630; $y++) {
  for ($x = 0; $x < 1200; $x++) {
    $g = max(0, 1 - sqrt((($x - 970) / 500) ** 2 + (($y - 270) / 370) ** 2));
    $color = ((int) (16 + 48 * $g) << 16) | ((int) (19 + 31 * $g) << 8) | (42 + (int) (100 * $g));
    imagesetpixel($im, $x, $y, $color);
  }
}
$violet = imagecolorallocate($im, 155, 140, 255);
$cyan = imagecolorallocate($im, 104, 222, 239);
$white = imagecolorallocate($im, 244, 244, 255);
$muted = imagecolorallocate($im, 180, 190, 225);
$grid = imagecolorallocate($im, 49, 49, 95);
for ($x = 670; $x < 1200; $x += 32) for ($y = 12; $y < 630; $y += 32) imagefilledellipse($im, $x, $y, 2, 2, $grid);
imagettftext($im, 23, 0, 74, 97, $violet, $font, 'ALTIORA');
imagettftext($im, 50, 0, 70, 254, $white, $font, 'Your campus,');
imagettftext($im, 50, 0, 70, 329, $violet, $font, 'connected.');
imagettftext($im, 19, 0, 74, 398, $muted, $font, 'Institution management software');
imagettftext($im, 16, 0, 74, 442, $muted, $font, 'Attendance  /  Academics  /  Fees');
imagesetthickness($im, 2);
imagearc($im, 932, 315, 490, 210, 0, 360, $grid);
for ($i = 0; $i < 3; $i++) {
  $y = 350 - $i * 36;
  $points = [760,$y, 932,$y-96, 1104,$y, 932,$y+96];
  imagefilledpolygon($im, $points, imagecolorallocate($im, 38+$i*8, 34+$i*7, 98+$i*15));
  imagepolygon($im, $points, $i === 2 ? $cyan : $violet);
}
imagesetthickness($im, 5);
foreach ([-13, 0, 13] as $offset) {
  imageline($im, 875, 278+$offset, 932, 246+$offset, $cyan);
  imageline($im, 932, 246+$offset, 989, 278+$offset, $cyan);
}
$out = dirname(__DIR__).'/public/art/altiora-social.png';
if (!imagepng($im, $out)) { fwrite(STDERR, "Could not write social image.\n"); exit(1); }
echo "Social image generated.\n";
