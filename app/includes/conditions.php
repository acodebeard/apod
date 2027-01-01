<?php

declare(strict_types=1);

$currentEntry = is_array($entry ?? null) ? $entry : [];
$currentPage = is_string($page ?? null) ? $page : '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$rawHost = is_string($_SERVER['HTTP_HOST'] ?? null) ? $_SERVER['HTTP_HOST'] : 'localhost';
$host = preg_match('/^[a-z0-9.-]+(?::[0-9]+)?$/i', $rawHost) === 1 ? $rawHost : 'localhost';
$requestUri = is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : APOD_BASE_PATH . '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH);
$requestPath = is_string($requestPath) && $requestPath !== '' ? $requestPath : APOD_BASE_PATH . '/';
$baseUrl = $scheme . '://' . $host;
$pageUrl = $baseUrl . $requestPath;

$date = (string)($currentEntry['date'] ?? '');
$isEntryPage = in_array($currentPage, ['today', 'image'], true);
$title = $isEntryPage
  ? (string)($currentEntry['title'] ?? 'Astronomy Picture of the Day')
  : match ($currentPage) {
    'gallery' => 'Explore the archive',
    'favorites' => 'Your favorites',
    'about' => 'About APOD, Reimagined',
    default => 'APOD, Reimagined',
  };
$description = $isEntryPage
  ? (string)($currentEntry['explanation'] ?? 'Explore Astronomy Picture of the Day through an independent, accessible interface concept.')
  : match ($currentPage) {
    'gallery' => 'Search and browse a curated recent archive of NASA’s Astronomy Picture of the Day.',
    'favorites' => 'Revisit Astronomy Picture of the Day entries saved privately in this browser.',
    'about' => 'An independent, accessible interface case study reimagining NASA’s Astronomy Picture of the Day.',
    default => 'Explore Astronomy Picture of the Day through an independent, accessible interface concept.',
  };
$normalizedDescription = preg_replace('/\s+/', ' ', trim($description));
$metaDescription = is_string($normalizedDescription) ? $normalizedDescription : $description;
if (strlen($metaDescription) > 200) {
  $metaDescription = function_exists('mb_strimwidth')
    ? mb_strimwidth($metaDescription, 0, 197, '…', 'UTF-8')
    : rtrim(substr($metaDescription, 0, 196)) . '...';
}
$mediaType = apod_media_type($currentEntry);

$defaultSharePath = APOD_BASE_PATH . '/assets/img/social/apod-reimagined-og.jpg';
$sharePath = $defaultSharePath;
$shareMime = 'image/jpeg';
$shareAlt = 'APOD, Reimagined — A quieter way to explore the universe.';
if ($isEntryPage && $mediaType === 'image' && $date !== '') {
  $entrySharePath = APOD_BASE_PATH . '/images/share/apod-' . $date . '-full.webp';
  if (apod_image_url_is_usable($entrySharePath)) {
    $sharePath = $entrySharePath;
    $shareMime = 'image/webp';
    $shareAlt = $title;
  }
}
$shareUrl = str_starts_with($sharePath, 'http') ? $sharePath : $baseUrl . $sharePath;
$scriptNonceAttribute = is_string($cspNonce ?? null)
  ? ' nonce="' . apod_h($cspNonce) . '"'
  : '';

$jsonLd = null;
$metadataEnabled = in_array($currentPage, ['today', 'image', 'gallery', 'favorites', 'about'], true);

if ($metadataEnabled) {
  ?>
  <meta name="description" content="<?= apod_h($metaDescription) ?>">
  <link rel="canonical" href="<?= apod_h($pageUrl) ?>">
  <meta property="og:locale" content="en_US">
  <meta property="og:type" content="<?= $isEntryPage ? 'article' : 'website' ?>">
  <meta property="og:title" content="<?= apod_h($title) ?>">
  <meta property="og:description" content="<?= apod_h($metaDescription) ?>">
  <meta property="og:url" content="<?= apod_h($pageUrl) ?>">
  <meta property="og:site_name" content="APOD, Reimagined">
  <meta property="og:image" content="<?= apod_h($shareUrl) ?>">
  <?php if ($scheme === 'https'): ?>
    <meta property="og:image:secure_url" content="<?= apod_h($shareUrl) ?>">
  <?php endif; ?>
  <meta property="og:image:type" content="<?= apod_h($shareMime) ?>">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="<?= apod_h($shareAlt) ?>">
  <?php if ($isEntryPage && $date !== ''): ?>
    <meta property="article:published_time" content="<?= apod_h($date) ?>">
  <?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= apod_h($title) ?>">
  <meta name="twitter:description" content="<?= apod_h($metaDescription) ?>">
  <meta name="twitter:image" content="<?= apod_h($shareUrl) ?>">
  <meta name="twitter:image:alt" content="<?= apod_h($shareAlt) ?>">
  <?php
} else {
  echo '<meta name="robots" content="noindex,follow">';
}

if ($isEntryPage) {
  echo '<script defer src="' . apod_asset_url('assets/js/entry-tools.js') . '"' . $scriptNonceAttribute . '></script>';
  $structuredThumbnailPath = apod_video_poster_url($currentEntry);
  $structuredThumbnailUrl = str_starts_with($structuredThumbnailPath, 'http')
    ? $structuredThumbnailPath
    : $baseUrl . $structuredThumbnailPath;
  $structuredType = $mediaType === 'video' ? 'VideoObject' : 'ImageObject';
  $jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => $structuredType,
    'name' => $title,
    'description' => $description,
    'thumbnailUrl' => [$structuredThumbnailUrl],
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
    $jsonLd['contentUrl'] = $structuredThumbnailUrl;
  }
  if ($mediaType === 'video' && $currentPage === 'image') {
    echo '<script defer src="' . apod_asset_url('assets/js/video.min.js') . '"' . $scriptNonceAttribute . '></script>';
  } elseif ($mediaType === 'image') {
    echo '<script defer src="' . apod_asset_url('assets/js/viewer.js') . '"' . $scriptNonceAttribute . '></script>';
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
}

if ($currentPage === 'favorites') {
  $jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'CollectionPage',
    'name' => 'Favorite APOD Entries',
    'description' => 'APOD entries saved privately in this browser.',
    'url' => $pageUrl,
  ];
  echo '<script defer src="' . apod_asset_url('assets/js/favorites.js') . '"' . $scriptNonceAttribute . '></script>';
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
    echo '<script type="application/ld+json"' . $scriptNonceAttribute . '>' . $encodedJsonLd . '</script>';
  }
}
