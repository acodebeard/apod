<?php

declare(strict_types=1);

$_GET = ['page' => 'gallery'];
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/apod/gallery';
$_SERVER['SCRIPT_NAME'] = '/apod/index.php';
$_SERVER['HTTPS'] = 'off';

ob_start();
require __DIR__ . '/../index.php';
$html = (string) ob_get_clean();

$data = json_decode((string) file_get_contents(__DIR__ . '/../data/apod.local.json'), true);
if (!is_array($data) || $data === []) {
  fwrite(STDERR, "APOD data did not decode to a non-empty array.\n");
  exit(1);
}

$seenSlugs = [];
foreach ($data as $record) {
  $entrySlug = is_array($record) ? ($record['slug'] ?? '') : '';
  if (!is_string($entrySlug) || !preg_match('/^[a-z0-9-]{1,180}$/D', $entrySlug) || isset($seenSlugs[$entrySlug])) {
    fwrite(STDERR, "Every catalog entry needs a unique slug supported by routing and Favorites.\n");
    exit(1);
  }
  $seenSlugs[$entrySlug] = true;
}

$firstEntry = is_array($data[0] ?? null) ? $data[0] : [];
$firstSlug = (string) ($firstEntry['slug'] ?? '');
$firstImage = apod_video_poster_url($firstEntry);
$cardCount = substr_count($html, 'class="entry-card"');

if ($cardCount < 12) {
  fwrite(STDERR, "Expected at least 12 server-rendered gallery cards, found {$cardCount}.\n");
  exit(1);
}

if ($firstSlug === '' || !str_contains($html, 'href="/apod/image/' . $firstSlug . '"')) {
  fwrite(STDERR, "First gallery card link was not server-rendered.\n");
  exit(1);
}

if (!str_contains($html, 'src="' . $firstImage . '"')) {
  fwrite(STDERR, "First gallery image was not server-rendered.\n");
  exit(1);
}

if (!str_contains($html, 'width="640"') || !str_contains($html, 'height="360"')) {
  fwrite(STDERR, "Gallery images are missing fixed dimensions.\n");
  exit(1);
}

if (!str_contains($html, '<section class="archive-results"')) {
  fwrite(STDERR, "Archive results container was not server-rendered.\n");
  exit(1);
}

echo "Gallery render check passed.\n";
