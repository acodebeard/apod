<?php

declare(strict_types=1);

$currentEntry = is_array($entry ?? null) ? $entry : [];
$currentPage = is_string($page ?? null) ? $page : '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$rawHost = is_string($_SERVER['HTTP_HOST'] ?? null) ? $_SERVER['HTTP_HOST'] : 'localhost';
$host = preg_match('/^[a-z0-9.-]+(?::[0-9]+)?$/i', $rawHost) === 1 ? $rawHost : 'localhost';
$requestUri = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : APOD_BASE_PATH . '/';
$baseUrl = $scheme . '://' . $host;
$pageUrl = $baseUrl . $requestUri;

$date = (string)($currentEntry['date'] ?? '');
$title = (string)($currentEntry['title'] ?? 'APOD, Reimagined');
$description = (string)($currentEntry['explanation'] ?? 'Explore Astronomy Picture of the Day through an independent, accessible interface concept.');
$mediaType = apod_media_type($currentEntry);

$shareRelativePath = APOD_BASE_PATH . '/images/share/apod-' . $date . '-full.webp';
$sharePath = apod_image_url_is_usable($shareRelativePath)
  ? $shareRelativePath
  : apod_video_poster_url($currentEntry);
$shareUrl = str_starts_with($sharePath, 'http') ? $sharePath : $baseUrl . $sharePath;

$jsonLd = null;

if ($currentPage === 'today' || $currentPage === 'image') {
  echo '<script defer src="' . apod_asset_url('assets/js/entry-tools.js') . '"></script>';
  $structuredType = $mediaType === 'video' ? 'VideoObject' : 'ImageObject';
  $jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => $structuredType,
    'name' => $title,
    'description' => $description,
    'thumbnailUrl' => [$shareUrl],
    'url' => $pageUrl,
    'datePublished' => $date,
    'dateModified' => $date,
    'author' => [
      '@type' => 'Organization',
      'name' => 'NASA',
    ],
    'license' => 'https://apod.nasa.gov/apod/lib/ApodCopyright.php',
  ];

  if ($mediaType === 'video') {
    $videoUrl = apod_video_embed_url($currentEntry);
    if ($videoUrl !== '') {
      $jsonLd['embedUrl'] = $videoUrl;
    }
  } else {
    $jsonLd['contentUrl'] = $shareUrl;
  }
  ?>
  <meta name="description" content="<?= apod_h($description) ?>">
  <link rel="canonical" href="<?= apod_h($pageUrl) ?>">
  <meta property="og:type" content="article">
  <meta property="og:title" content="<?= apod_h($title) ?>">
  <meta property="og:description" content="<?= apod_h($description) ?>">
  <meta property="og:url" content="<?= apod_h($pageUrl) ?>">
  <meta property="og:image" content="<?= apod_h($shareUrl) ?>">
  <meta property="og:image:alt" content="<?= apod_h($title) ?>">
  <meta property="og:site_name" content="APOD, Reimagined">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= apod_h($title) ?>">
  <meta name="twitter:description" content="<?= apod_h($description) ?>">
  <meta name="twitter:image" content="<?= apod_h($shareUrl) ?>">
  <meta name="twitter:image:alt" content="<?= apod_h($title) ?>">
  <?php
  if ($mediaType === 'video') {
    echo '<script defer src="' . apod_asset_url('assets/js/video.min.js') . '"></script>';
  } else {
    echo '<script defer src="' . apod_asset_url('assets/js/viewer.js') . '"></script>';
  }
}

if ($currentPage === 'gallery') {
  $jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => 'APOD Archive',
    'description' => 'Search and browse Astronomy Pictures of the Day.',
    'url' => $pageUrl,
  ];
  echo '<link rel="stylesheet" href="' . apod_asset_url('assets/css/gallery.min.css') . '" type="text/css">';
}

if ($currentPage === 'favorites') {
  $jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => 'Favorite APOD Entries',
    'description' => 'APOD entries saved privately in this browser.',
    'url' => $pageUrl,
  ];
  echo '<script defer src="' . apod_asset_url('assets/js/favorites.js') . '"></script>';
}

if ($currentPage === 'about') {
  $jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'AboutPage',
    'name' => 'About APOD, Reimagined',
    'description' => 'An independent front-end case study reimagining the Astronomy Picture of the Day experience.',
    'url' => $pageUrl,
  ];
}

if (is_array($jsonLd)) {
  $encodedJsonLd = json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  if (is_string($encodedJsonLd)) {
    $nonceAttribute = is_string($cspNonce ?? null) ? ' nonce="' . apod_h($cspNonce) . '"' : '';
    echo '<script type="application/ld+json"' . $nonceAttribute . '>' . $encodedJsonLd . '</script>';
  }
}
