#!/usr/bin/env php
<?php

declare(strict_types=1);

define('APOD_ROOT', dirname(__DIR__));
define('APOD_APP', APOD_ROOT . '/app');
define('APOD_DATA_FILE', APOD_ROOT . '/tests/fixtures/apod-edge-cases.local.json');
define('APOD_BASE_PATH', '/apod');

require_once APOD_APP . '/includes/assets.php';
require_once APOD_APP . '/includes/media.php';

function fail(string $message): never
{
  fwrite(STDERR, "FAIL: {$message}\n");
  exit(1);
}

function assert_contains_edge(string $needle, string $haystack, string $message): void
{
  if (!str_contains($haystack, $needle)) {
    fail($message . "\nMissing: {$needle}");
  }
}

function assert_not_contains_edge(string $needle, string $haystack, string $message): void
{
  if (str_contains($haystack, $needle)) {
    fail($message . "\nUnexpected: {$needle}");
  }
}

/**
 * @return array<string, mixed>
 */
function fixture_entry(string $slug): array
{
  $data = json_decode((string)file_get_contents(APOD_DATA_FILE), true);
  if (!is_array($data)) {
    fail('Fixture data did not decode.');
  }

  foreach ($data as $entry) {
    if (is_array($entry) && ($entry['slug'] ?? '') === $slug) {
      return $entry;
    }
  }

  fail("Fixture entry not found: {$slug}");
}

function render_fixture_gallery(): string
{
  $apodData = json_decode((string)file_get_contents(APOD_DATA_FILE), true);
  if (!is_array($apodData)) {
    fail('Fixture data did not decode for gallery render.');
  }

  $query = 'Sun & "Moon" <sky>';
  // Enough matches to exercise pagination with a query containing HTML delimiters.
  $apodData = array_merge($apodData, $apodData, $apodData);
  foreach (array_keys($apodData) as $index) {
    $apodData[$index]['explanation'] = $query;
  }
  $_GET = ['page' => 'gallery', 'q' => $query];
  ob_start();
  include APOD_APP . '/pages/gallery.php';

  return (string)ob_get_clean();
}

function render_fixture_404_route(): string
{
  $_GET = [
    'page' => 'image',
    'slug' => 'fixture-slug-does-not-exist',
  ];
  $_SERVER['HTTP_HOST'] = 'localhost';
  $_SERVER['REQUEST_URI'] = '/apod/image/fixture-slug-does-not-exist';
  $_SERVER['HTTPS'] = 'off';

  ob_start();
  require APOD_ROOT . '/index.php';
  $html = (string)ob_get_clean();

  if (http_response_code() !== 404) {
    fail('Missing image slugs should set a 404 response code.');
  }

  return $html;
}

$fallbackUrl = APOD_BASE_PATH . '/assets/img/stars.webp';

$missingImageHtml = apod_render_media(fixture_entry('fixture-missing-image-assets'));
assert_contains_edge($fallbackUrl, $missingImageHtml, 'Missing image assets should render the fallback image.');
assert_not_contains_edge('/apod/tests/fixtures/missing-', $missingImageHtml, 'Missing image asset URLs should not be emitted in detail markup.');
assert_not_contains_edge('data-full="/apod/tests/fixtures/missing-full.webp"', $missingImageHtml, 'Missing full-size image URLs should not be emitted for lightbox use.');

$corruptImageHtml = apod_render_media(fixture_entry('fixture-corrupt-image-asset'));
assert_contains_edge($fallbackUrl, $corruptImageHtml, 'Corrupt image assets should render the fallback image.');
assert_not_contains_edge('/apod/tests/fixtures/broken-image.webp', $corruptImageHtml, 'Corrupt image asset URLs should not be emitted in detail markup.');

$thumbnailOnlyHtml = apod_render_media(fixture_entry('fixture-thumbnail-only-image'));
assert_contains_edge('src="' . $fallbackUrl . '"', $thumbnailOnlyHtml, 'Images without a full-size source should use fallback for lightbox target.');
assert_contains_edge('src="' . APOD_BASE_PATH . '/assets/img/stars.webp"', $thumbnailOnlyHtml, 'Images with only a usable thumbnail should still render a usable image.');

$videoHtml = apod_render_media(fixture_entry('fixture-video-missing-poster'));
assert_contains_edge('data-apod-video', $videoHtml, 'Video fixture should render the video component.');
assert_contains_edge($fallbackUrl, $videoHtml, 'Video fixtures with missing posters should render the fallback poster.');
assert_not_contains_edge('/apod/tests/fixtures/missing-video-poster', $videoHtml, 'Missing video poster URLs should not be emitted.');

$galleryHtml = render_fixture_gallery();
assert_contains_edge('value="Sun &amp; &quot;Moon&quot; &lt;sky&gt;"', $galleryHtml, 'Search input must escape attribute values.');
assert_contains_edge('Results for “Sun &amp; &quot;Moon&quot; &lt;sky&gt;”', $galleryHtml, 'Results heading must escape search text.');
assert_not_contains_edge('<sky>', $galleryHtml, 'Search text must not become markup.');
assert_contains_edge('href="/apod/gallery?archive_page=2&amp;q=Sun+%26+%22Moon%22+%3Csky%3E"', $galleryHtml, 'Pagination must preserve the query and escape the URL for HTML.');
assert_contains_edge($fallbackUrl, $galleryHtml, 'Gallery cards with missing thumbnails should render the fallback image.');
assert_not_contains_edge('/apod/tests/fixtures/missing-thumb.webp', $galleryHtml, 'Gallery should not emit missing thumbnail URLs.');
assert_not_contains_edge('/apod/tests/fixtures/broken-image.webp', $galleryHtml, 'Gallery should not emit corrupt thumbnail URLs.');
assert_contains_edge('media-label', $galleryHtml, 'Gallery should retain video labels for video fixtures.');

$notFoundHtml = render_fixture_404_route();
assert_contains_edge('class="message"', $notFoundHtml, 'Invalid image slugs should render the custom 404 page.');
assert_contains_edge('Please try again.', $notFoundHtml, 'Custom 404 page should include recovery copy.');
assert_contains_edge('href="/apod/"', $notFoundHtml, 'Custom 404 page should link back to APOD.');
assert_not_contains_edge('Image not found.', $notFoundHtml, 'Invalid slugs should not use the plain image-page not-found fallback.');
assert_not_contains_edge('nope', $notFoundHtml, 'Custom 404 responses should not include metadata debug output.');

fwrite(STDOUT, "Edge-case fallback check passed.\n");
