<?php

declare(strict_types=1);

$_GET = ['page' => 'gallery'];
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/apod/gallery';
$_SERVER['HTTPS'] = 'off';

ob_start();
require __DIR__ . '/../index.php';
$html = (string) ob_get_clean();

$data = json_decode((string) file_get_contents(__DIR__ . '/../data/apod.local.json'), true);
if (!is_array($data) || $data === []) {
  fwrite(STDERR, "APOD data did not decode to a non-empty array.\n");
  exit(1);
}

$firstEntry = is_array($data[0] ?? null) ? $data[0] : [];
$firstSlug = (string) ($firstEntry['slug'] ?? '');
$firstThumb = (string) ($firstEntry['url_thumb'] ?? '');
$cardCount = substr_count($html, 'class="apod-card"');

if ($cardCount < 12) {
  fwrite(STDERR, "Expected at least 12 server-rendered gallery cards, found {$cardCount}.\n");
  exit(1);
}

if ($firstSlug === '' || !str_contains($html, 'href="/apod/image/' . $firstSlug . '"')) {
  fwrite(STDERR, "First gallery card link was not server-rendered.\n");
  exit(1);
}

if ($firstThumb === '' || !str_contains($html, 'src="' . $firstThumb . '"')) {
  fwrite(STDERR, "First gallery thumbnail was not server-rendered.\n");
  exit(1);
}

if (!str_contains($html, 'width="480"') || !str_contains($html, 'height="270"')) {
  fwrite(STDERR, "Gallery thumbnails are missing fixed dimensions.\n");
  exit(1);
}

if (str_contains($html, '<div id="apodGallery" class="apod-grid grid-view"></div>')) {
  fwrite(STDERR, "Gallery container is still empty in the server response.\n");
  exit(1);
}

echo "Gallery render check passed.\n";
