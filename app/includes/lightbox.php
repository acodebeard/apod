<?php

declare(strict_types=1);

$slug = (string)($entry['slug'] ?? '');
$titleText = (string)($entry['title'] ?? 'Astronomy image');
$fullUrl = apod_image_url_or_fallback($entry['url_full'] ?? null);
$viewerId = 'apod-viewer-' . preg_replace('/[^a-z0-9-]+/', '-', strtolower($slug ?: $titleText));

$srcsetParts = [];
foreach ([1200, 980, 640, 440] as $width) {
  $url = apod_valid_image_url($entry['url_main'][$width] ?? null);
  if ($url !== null) {
    $srcsetParts[] = apod_h($url) . ' ' . $width . 'w';
  }
}

$thumbUrl = apod_valid_image_url($entry['url_thumb'] ?? null);
if ($srcsetParts === [] && $thumbUrl !== null) {
  $srcsetParts[] = apod_h($thumbUrl) . ' 480w';
}
if ($srcsetParts === []) {
  $srcsetParts[] = apod_h(apod_fallback_image_url()) . ' 1200w';
}

$imgSrc = apod_valid_image_url($entry['url_main'][1200] ?? null)
  ?? apod_valid_image_url($entry['url_main'][980] ?? null)
  ?? apod_valid_image_url($entry['url_main'][640] ?? null)
  ?? $thumbUrl
  ?? apod_fallback_image_url();
$fetchPriority = 'high';
?>

<div class="apod-media" data-apod-viewer>
  <a
    class="apod-image-link"
    href="<?= apod_h($fullUrl) ?>"
    data-viewer-open
    aria-label="View and zoom <?= apod_h($titleText) ?>"
    aria-haspopup="dialog"
    aria-controls="<?= apod_h($viewerId) ?>">
    <picture>
      <source
        srcset="<?= implode(', ', $srcsetParts) ?>"
        type="image/webp"
        sizes="(min-width: 1200px) 1200px, 100vw">
      <img
        src="<?= apod_h($imgSrc) ?>"
        alt="<?= apod_h($titleText) ?>"
        width="1200"
        height="675"
        decoding="async"
        fetchpriority="<?= $fetchPriority ?>">
    </picture>
    <span class="apod-image-action">View and zoom</span>
  </a>

  <dialog
    id="<?= apod_h($viewerId) ?>"
    class="apod-viewer"
    data-viewer-dialog
    data-zoom="1"
    aria-labelledby="<?= apod_h($viewerId) ?>-title">
    <h2 id="<?= apod_h($viewerId) ?>-title" class="visually-hidden">View and zoom <?= apod_h($titleText) ?></h2>
    <div class="apod-viewer-toolbar">
      <div class="apod-viewer-zoom" role="group" aria-label="Image zoom controls">
        <button type="button" data-viewer-zoom-out aria-label="Zoom out">−</button>
        <button type="button" data-viewer-reset>100%</button>
        <button type="button" data-viewer-zoom-in aria-label="Zoom in">+</button>
      </div>
      <button class="apod-viewer-close" type="button" data-viewer-close>Close</button>
    </div>
    <div
      class="apod-viewer-stage"
      data-viewer-stage
      tabindex="0"
      aria-label="Image viewing area. When zoomed, drag or use the arrow keys to pan."
      aria-keyshortcuts="ArrowUp ArrowDown ArrowLeft ArrowRight">
      <img data-viewer-image alt="">
    </div>
    <p class="visually-hidden" data-viewer-status aria-live="polite">Zoom 100%</p>
  </dialog>
</div>
