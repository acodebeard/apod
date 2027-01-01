<?php
defined('APOD_ROOT') || define('APOD_ROOT', __DIR__);
defined('APOD_APP') || define('APOD_APP', APOD_ROOT . '/app');
defined('APOD_DATA_FILE') || define('APOD_DATA_FILE', APOD_ROOT . '/data/apod.local.json');

require_once APOD_APP . '/includes/paths.php';

defined('APOD_BASE_PATH') || define('APOD_BASE_PATH', apod_detect_base_path($_SERVER));

require_once APOD_APP . '/includes/pretty-errors.php';
require_once APOD_APP . '/includes/assets.php';
require_once APOD_APP . '/includes/media.php';
require_once APOD_APP . '/includes/security.php';

$cspNonce = apod_send_security_headers();

$requestedPage = $_GET['page'] ?? 'today';
$page = is_string($requestedPage) ? $requestedPage : '404';
$requestedSlug = $_GET['slug'] ?? null;
$slug = is_string($requestedSlug) ? $requestedSlug : null;

if ($page === 'csp-report') {
  apod_receive_csp_report();
}

// Only allow known pages
$allowedPages = ['today', 'gallery', 'favorites', 'image', 'about', 'random'];
if (!in_array($page, $allowedPages, true)) {
  http_response_code(404);
  $page = '404';
}

// Load and decode the APOD dataset
$dataJson = file_get_contents(APOD_DATA_FILE);
$decodedData = is_string($dataJson) ? json_decode($dataJson, true) : null;
$apodData = [];

if (is_array($decodedData)) {
  foreach ($decodedData as $item) {
    if (is_array($item)) {
      $apodData[] = $item;
    }
  }
}

$entry = $apodData[0] ?? [];

// Pick a random APOD entry.
$randomUrl = APOD_BASE_PATH . '/gallery';
if ($apodData !== []) {
  $rand = $apodData[array_rand($apodData)];
  $randomSlug = is_string($rand['slug'] ?? null) ? $rand['slug'] : '';
  if ($randomSlug !== '') {
    $randomUrl = APOD_BASE_PATH . '/image/' . rawurlencode($randomSlug);
  }
}

if ($page === 'random') {
  header('Cache-Control: no-store');
  header("Location: {$randomUrl}", true, 302);
  exit;
}

header('Cache-Control: public, max-age=300, stale-while-revalidate=60');

if ($page === 'image') {
  $entry = null;
  foreach ($apodData as $item) {
    if (($item['slug'] ?? '') === $slug) {
      $entry = $item;
      break;
    }
  }

  if (!is_array($entry)) {
    http_response_code(404);
    $page = '404';
    $entry = [];
  }
}

if ($page === 'today' && $entry === []) {
  http_response_code(503);
  $page = '404';
}

$documentTitle = match ($page) {
  'today' => (string)($entry['title'] ?? 'Astronomy Picture of the Day') . ' — APOD, Reimagined',
  'image' => (string)($entry['title'] ?? 'Astronomy Picture of the Day') . ' — APOD, Reimagined',
  'gallery' => 'Explore the archive — APOD, Reimagined',
  'favorites' => 'Your favorites — APOD, Reimagined',
  'about' => 'About this concept — APOD, Reimagined',
  default => 'Page not found — APOD, Reimagined',
};

$preloadImage = null;
if (($page === 'today' || $page === 'image') && apod_media_type($entry) === 'image') {
  foreach ([1200, 980, 640, 440] as $preloadWidth) {
    $candidate = apod_valid_image_url($entry['url_main'][$preloadWidth] ?? null);
    if ($candidate !== null) {
      $preloadImage = $candidate;
      break;
    }
  }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title><?= apod_h($documentTitle) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="<?= apod_asset_url('assets/img/site-icons/favicon-32x32.png') ?>" sizes="32x32">
  <link rel="icon" href="<?= apod_asset_url('assets/img/site-icons/favicon-192x192.png') ?>" sizes="192x192">
  <link rel="apple-touch-icon" href="<?= apod_asset_url('assets/img/site-icons/apple-touch-icon.png') ?>">
  <meta name="msapplication-TileImage" content="<?= apod_asset_url('assets/img/site-icons/mstile-270x270.png') ?>">
  <link rel="preload" href="<?= APOD_BASE_PATH ?>/assets/css/fonts/jost/jost-400.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= APOD_BASE_PATH ?>/assets/css/fonts/libre-baskerville/libre-baskerville-400.woff2" as="font" type="font/woff2" crossorigin>
  <?php if ($preloadImage !== null): ?>
    <link rel="preload" href="<?= apod_h($preloadImage) ?>" as="image" fetchpriority="high">
  <?php endif; ?>

  <?php include APOD_APP . '/includes/conditions.php'; ?>
  <link href="<?= apod_asset_url('assets/css/critical.min.css') ?>" rel="stylesheet" type="text/css">
  <link href="<?= apod_asset_url('assets/css/refined.min.css') ?>" rel="stylesheet" type="text/css">
</head>

<body class="apod-page apod-page-<?= apod_h($page) ?>">

  <?php include APOD_APP . '/partials/header.php'; ?>

  <main id="main" tabindex="-1">
    <?php
    // Page Content
    include APOD_APP . '/pages/' . $page . '.php';

    ?>
  </main>

  <?php include APOD_APP . '/partials/footer.php'; ?>

</body>

</html>
