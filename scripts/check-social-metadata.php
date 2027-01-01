#!/usr/bin/env php
<?php

declare(strict_types=1);

defined('APOD_ROOT') || define('APOD_ROOT', dirname(__DIR__));
defined('APOD_APP') || define('APOD_APP', APOD_ROOT . '/app');
defined('APOD_BASE_PATH') || define('APOD_BASE_PATH', '/apod');

require_once APOD_APP . '/includes/assets.php';
require_once APOD_APP . '/includes/media.php';

function assert_social_contains(string $needle, string $haystack, string $message): void
{
  if (!str_contains($haystack, $needle)) {
    fwrite(STDERR, "FAIL: {$message}\nMissing: {$needle}\n");
    exit(1);
  }
}

function assert_social_not_contains(string $needle, string $haystack, string $message): void
{
  if (str_contains($haystack, $needle)) {
    fwrite(STDERR, "FAIL: {$message}\nUnexpected: {$needle}\n");
    exit(1);
  }
}

/**
 * @param array<string, mixed> $testEntry
 */
function render_social_metadata(string $testPage, array $testEntry, string $requestUri): string
{
  $_SERVER['HTTPS'] = 'on';
  $_SERVER['HTTP_HOST'] = 'alanfullbeard.com';
  $_SERVER['REQUEST_URI'] = $requestUri;

  $page = $testPage;
  $entry = $testEntry;
  $cspNonce = 'social-metadata-test';

  ob_start();
  include APOD_APP . '/includes/conditions.php';
  return (string) ob_get_clean();
}

$shareImagePath = APOD_ROOT . '/assets/img/social/apod-reimagined-og.jpg';
$shareImageInfo = getimagesize($shareImagePath);
if (!is_array($shareImageInfo)) {
  fwrite(STDERR, "FAIL: Branded social image is not readable.\n");
  exit(1);
}

if ($shareImageInfo[0] !== 1200 || $shareImageInfo[1] !== 630) {
  fwrite(STDERR, "FAIL: Branded social image must be exactly 1200x630.\n");
  exit(1);
}

if ($shareImageInfo['mime'] !== 'image/jpeg') {
  fwrite(STDERR, "FAIL: Branded social image must be a JPEG.\n");
  exit(1);
}

$siteIcons = [
  'favicon-32x32.png' => [32, 32],
  'apple-touch-icon.png' => [180, 180],
  'favicon-192x192.png' => [192, 192],
  'mstile-270x270.png' => [270, 270],
];
$indexTemplate = (string) file_get_contents(APOD_ROOT . '/index.php');

foreach ($siteIcons as $filename => [$expectedWidth, $expectedHeight]) {
  $iconInfo = getimagesize(APOD_ROOT . '/assets/img/site-icons/' . $filename);
  if (!is_array($iconInfo)) {
    fwrite(STDERR, "FAIL: Site icon {$filename} is not readable.\n");
    exit(1);
  }

  if ($iconInfo[0] !== $expectedWidth || $iconInfo[1] !== $expectedHeight || $iconInfo['mime'] !== 'image/png') {
    fwrite(STDERR, "FAIL: Site icon {$filename} does not have its expected PNG dimensions.\n");
    exit(1);
  }

  assert_social_contains('assets/img/site-icons/' . $filename, $indexTemplate, "Site icon {$filename} is declared in the document head.");
}

$galleryHtml = render_social_metadata('gallery', [], '/apod/gallery?utm_source=test');
$defaultShareUrl = 'https://alanfullbeard.com/apod/assets/img/social/apod-reimagined-og.jpg';

assert_social_contains('<link rel="canonical" href="https://alanfullbeard.com/apod/gallery">', $galleryHtml, 'Canonical URLs exclude tracking query strings.');
assert_social_contains('<meta property="og:type" content="website">', $galleryHtml, 'Collection pages use the website Open Graph type.');
assert_social_contains('<meta property="og:image" content="' . $defaultShareUrl . '">', $galleryHtml, 'Collection pages use the branded social image.');
assert_social_contains('<meta property="og:image:secure_url" content="' . $defaultShareUrl . '">', $galleryHtml, 'HTTPS pages expose a secure share-image URL.');
assert_social_contains('<meta property="og:image:type" content="image/jpeg">', $galleryHtml, 'The default image MIME type is declared.');
assert_social_contains('<meta property="og:image:width" content="1200">', $galleryHtml, 'The Open Graph image width is declared.');
assert_social_contains('<meta property="og:image:height" content="630">', $galleryHtml, 'The Open Graph image height is declared.');
assert_social_contains('<meta name="twitter:card" content="summary_large_image">', $galleryHtml, 'A large Twitter card is declared.');
assert_social_contains('<meta name="twitter:image" content="' . $defaultShareUrl . '">', $galleryHtml, 'Twitter uses the branded social image.');

$videoEntry = [
  'date' => '2026-08-19',
  'title' => 'A Sample APOD Video',
  'explanation' => str_repeat('A detailed explanation of this astronomy video. ', 10),
  'media_type' => 'video',
  'slug' => 'a-sample-apod-video',
  'url' => 'https://apod.nasa.gov/apod/image/2608/example.mp4',
];
$videoHtml = render_social_metadata('image', $videoEntry, '/apod/image/a-sample-apod-video?ref=share');

assert_social_contains('<meta property="og:type" content="article">', $videoHtml, 'Entry pages use the article Open Graph type.');
assert_social_contains('<meta property="og:title" content="A Sample APOD Video">', $videoHtml, 'Entry titles are shared.');
assert_social_contains('<meta property="og:image" content="' . $defaultShareUrl . '">', $videoHtml, 'Video entries use the branded social image.');
assert_social_contains('<meta property="article:published_time" content="2026-08-19">', $videoHtml, 'Entry publication dates are shared.');
assert_social_contains('<link rel="canonical" href="https://alanfullbeard.com/apod/image/a-sample-apod-video">', $videoHtml, 'Entry canonical URLs exclude query strings.');

$notFoundHtml = render_social_metadata('404', [], '/apod/missing');
assert_social_contains('<meta name="robots" content="noindex,follow">', $notFoundHtml, 'Not-found pages are excluded from search results.');
assert_social_not_contains('property="og:image"', $notFoundHtml, 'Not-found pages do not expose share metadata.');

fwrite(STDOUT, "Social metadata check passed.\n");
