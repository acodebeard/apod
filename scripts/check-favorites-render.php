#!/usr/bin/env php
<?php

declare(strict_types=1);

$_GET = ['page' => 'favorites'];
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/apod/favorites';
$_SERVER['SCRIPT_NAME'] = '/apod/index.php';
$_SERVER['HTTPS'] = 'off';

ob_start();
require __DIR__ . '/../index.php';
$html = (string)ob_get_clean();

$data = json_decode((string)file_get_contents(__DIR__ . '/../data/apod.local.json'), true);
if (!is_array($data) || $data === []) {
  fwrite(STDERR, "APOD data did not decode for the Favorites check.\n");
  exit(1);
}

$cardCount = substr_count($html, 'data-favorite-card');
if ($cardCount !== count($data)) {
  fwrite(STDERR, "Expected " . count($data) . " server-rendered favorite candidates, found {$cardCount}.\n");
  exit(1);
}

foreach (['data-favorites-empty', 'data-clear-favorites', 'data-favorite-image', 'assets/js/favorites.js'] as $needle) {
  if (!str_contains($html, $needle)) {
    fwrite(STDERR, "Favorites markup is missing {$needle}.\n");
    exit(1);
  }
}

fwrite(STDOUT, "Favorites render check passed.\n");
