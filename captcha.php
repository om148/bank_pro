<?php
session_start();

header("Content-type: image/png");

$width = 150;
$height = 50;

$image = imagecreate($width, $height);

// Background
$bg = imagecolorallocate($image, 30, 0, 60);

// Random captcha string
$characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha = '';
for ($i = 0; $i < 6; $i++) {
    $captcha .= $characters[rand(0, strlen($characters) - 1)];
}

$_SESSION['captcha'] = $captcha;

// Text color
$textColor = imagecolorallocate($image, 0, 195, 255);

// Add noise lines
for ($i = 0; $i < 6; $i++) {
    $lineColor = imagecolorallocate($image, rand(0,255), rand(0,255), rand(0,255));
    imageline($image, rand(0,$width), rand(0,$height), rand(0,$width), rand(0,$height), $lineColor);
}

// Add captcha text
$fontSize = 20;
$x = 20;
$y = 30;

imagestring($image, 5, $x, $y-15, $captcha, $textColor);

imagepng($image);
imagedestroy($image);
?>
