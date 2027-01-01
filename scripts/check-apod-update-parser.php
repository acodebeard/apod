#!/usr/bin/env php
<?php

declare(strict_types=1);

define('APOD_UPDATER_LIBRARY_ONLY', true);
require_once __DIR__ . '/update-apod-local.php';

function assert_update_value(mixed $actual, mixed $expected, string $message): void
{
  if ($actual !== $expected) {
    fwrite(STDERR, "FAIL: {$message}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
    exit(1);
  }
}

foreach (['Tails of Comet Wierzchoś', 'Comet Lemmon Beyond Lomnický Peak', str_repeat('star_', 60)] as $title) {
  assert_update_value(preg_match('/^[a-z0-9-]{1,180}$/D', apod_slugify($title)), 1, 'Generated slugs must work in routes and Favorites.');
}

$iframeHtml = <<<'HTML'
<!doctype html>
<html><head><title>APOD: 2025 January 5 Rocket Launch from the ISS</title></head><body>
<center><iframe src="https://www.youtube.com/embed/B1R3dTdcpSU?rel=0"></iframe></center>
<center><b>Rocket Launch from the ISS</b><br><b>Video Credit:</b> NASA</center>
<b>Explanation:</b> A launch seen from orbit.<p><center>
</body></html>
HTML;

$iframeEntry = apod_parse_page($iframeHtml, '2025-01-05', 'https://apod.nasa.gov/apod/ap250105.html');
assert_update_value($iframeEntry['media_type'] ?? null, 'video', 'YouTube iframe entries are classified as video.');
assert_update_value($iframeEntry['url'] ?? null, 'https://www.youtube.com/embed/B1R3dTdcpSU?rel=0', 'YouTube embed URL is retained.');
assert_update_value($iframeEntry['thumbnail_url'] ?? null, 'https://img.youtube.com/vi/B1R3dTdcpSU/hqdefault.jpg', 'YouTube poster URL is derived.');

$nativeVideoHtml = <<<'HTML'
<!doctype html>
<html><head><title>APOD: 2026 April 6 The Path of Artemis II</title></head><body>
<center><video controls><source src="image/2604/artemis.mp4" type="video/mp4"></video></center>
<center><b>The Path of Artemis II</b><br><b>Video Credit:</b> NASA</center>
<b>Explanation:</b> A mission visualization.<p><center>
</body></html>
HTML;

$nativeVideoEntry = apod_parse_page($nativeVideoHtml, '2026-04-06', 'https://apod.nasa.gov/apod/ap260406.html');
assert_update_value($nativeVideoEntry['media_type'] ?? null, 'video', 'Native APOD video entries are classified as video.');
assert_update_value($nativeVideoEntry['url'] ?? null, 'https://apod.nasa.gov/apod/image/2604/artemis.mp4', 'Relative native video URLs become absolute APOD URLs.');
assert_update_value($nativeVideoEntry['thumbnail_url'] ?? null, '', 'Native videos without posters use the frontend fallback.');

$imageHtml = <<<'HTML'
<!doctype html>
<html><head><title>APOD: 2026 June 3 A Test Nebula</title></head><body>
<center><a href="image/2606/test-full.jpg"><img src="image/2606/test.jpg" alt=""></a></center>
<center><b>A Test Nebula</b><br><b>Image Credit:</b> NASA</center>
<b>Explanation:</b> A test image.<p><center>
</body></html>
HTML;

$imageEntry = apod_parse_page($imageHtml, '2026-06-03', 'https://apod.nasa.gov/apod/ap260603.html');
assert_update_value($imageEntry['media_type'] ?? null, 'image', 'Image parsing remains supported.');
assert_update_value($imageEntry['hdurl'] ?? null, 'https://apod.nasa.gov/apod/image/2606/test-full.jpg', 'Full image URL is retained.');

assert_update_value(apod_supported_video_url('javascript:alert(1)', 'https://apod.nasa.gov/apod/ap260603.html'), '', 'Unsafe video schemes are rejected.');
assert_update_value(apod_supported_video_url('https://evil.example/video.mp4', 'https://apod.nasa.gov/apod/ap260603.html'), '', 'Unapproved video hosts are rejected.');
assert_update_value(apod_is_valid_date(apod_current_publication_date()), true, 'The APOD publication date uses a valid date format.');

fwrite(STDOUT, "APOD update parser check passed.\n");
