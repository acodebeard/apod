#!/usr/bin/env php
<?php

declare(strict_types=1);

define('APOD_ROOT', dirname(__DIR__));
define('APOD_APP', APOD_ROOT . '/app');
define('APOD_BASE_PATH', '/apod');

require_once APOD_APP . '/includes/media.php';

/**
 * @phpstan-param ApodEntry $entry
 */
function render_entry_tools(array $entry, string $context): string
{
  $toolEntry = $entry;
  $toolContext = $context;
  ob_start();
  include APOD_APP . '/partials/entry-tools.php';
  return (string)ob_get_clean();
}

function assert_tools_contains(string $needle, string $haystack, string $message): void
{
  if (!str_contains($haystack, $needle)) {
    fwrite(STDERR, "FAIL: {$message}\nMissing: {$needle}\n");
    exit(1);
  }
}

function assert_tools_excludes(string $needle, string $haystack, string $message): void
{
  if (str_contains($haystack, $needle)) {
    fwrite(STDERR, "FAIL: {$message}\nUnexpected: {$needle}\n");
    exit(1);
  }
}

$imageEntry = [
  'date' => '2026-08-12',
  'title' => 'A Test Image',
  'slug' => 'a-test-image',
  'media_type' => 'image',
  'url_full' => '/apod/assets/img/stars.webp',
];
$videoEntry = [
  'date' => '2026-08-11',
  'title' => 'A Test Video',
  'slug' => 'a-test-video',
  'media_type' => 'video',
  'url_video' => 'https://apod.nasa.gov/apod/image/2608/test.mp4',
];

$imageHtml = render_entry_tools($imageEntry, 'test-image');
assert_tools_contains('data-favorite-toggle', $imageHtml, 'Favorite control is server-rendered.');
assert_tools_contains('data-share-entry', $imageHtml, 'Share control is server-rendered.');
assert_tools_contains('data-share-fallback', $imageHtml, 'Selectable share fallback is server-rendered.');
assert_tools_contains('download="apod-2026-08-12-a-test-image.webp"', $imageHtml, 'Image download uses a descriptive safe filename.');
assert_tools_contains('href="/apod/assets/img/stars.webp"', $imageHtml, 'Image download points to the same-origin original.');

$videoHtml = render_entry_tools($videoEntry, 'test-video');
assert_tools_contains('data-favorite-toggle', $videoHtml, 'Video entries retain Favorite.');
assert_tools_contains('data-share-entry', $videoHtml, 'Video entries retain Share.');
assert_tools_excludes('download=', $videoHtml, 'Video entries do not expose an image download action.');

fwrite(STDOUT, "Entry tools check passed.\n");
