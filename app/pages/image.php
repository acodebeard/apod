<?php

declare(strict_types=1);

$apodData = is_array($apodData ?? null) ? $apodData : [];
$currentEntry = is_array($entry ?? null) ? $entry : [];
$currentSlug = (string)($currentEntry['slug'] ?? '');
$currentIndex = null;

foreach ($apodData as $index => $item) {
  if (($item['slug'] ?? '') === $currentSlug) {
    $currentIndex = $index;
    break;
  }
}

if ($currentIndex === null || $currentEntry === []) {
  echo '<section class="empty-state"><h1>Image not found.</h1><p>Return to the archive to continue exploring.</p></section>';
  return;
}

$title = (string)($currentEntry['title'] ?? 'Untitled');
$date = (string)($currentEntry['date'] ?? '');
$credit = (string)($currentEntry['credit'] ?? $currentEntry['copyright'] ?? 'NASA / APOD');
$explanation = (string)($currentEntry['explanation'] ?? '');
$mediaType = apod_media_type($currentEntry);
$totalEntries = count($apodData);

$olderEntry = $currentIndex + 1 < $totalEntries ? $apodData[$currentIndex + 1] : null;
$newerEntry = $currentIndex > 0 ? $apodData[$currentIndex - 1] : null;

$formattedDate = apod_format_date($date);

$originalUrl = $mediaType === 'video'
  ? apod_video_embed_url($currentEntry)
  : (apod_valid_image_url($currentEntry['url_full'] ?? null) ?? '');
?>

<article class="detail-layout">
  <section class="detail-media" aria-label="<?= $mediaType === 'video' ? 'Astronomy video' : 'Astronomy image' ?>">
    <?= apod_render_media($currentEntry) ?>
  </section>

  <section class="detail-panel" aria-labelledby="entry-title">
    <div class="detail-story">
      <p class="eyebrow"><time datetime="<?= apod_h($date) ?>"><?= apod_h($formattedDate) ?></time> · Picture of the day</p>
      <h1 id="entry-title"><?= apod_h($title) ?></h1>

      <?php
      $toolEntry = $currentEntry;
      $toolContext = 'detail';
      include APOD_APP . '/partials/entry-tools.php';
      ?>

      <p class="detail-explanation"><?= apod_h($explanation) ?></p>
      <p class="entry-credit"><?= $mediaType === 'video' ? 'Video' : 'Image' ?> credit: <?= apod_h($credit) ?></p>

      <?php if ($mediaType === 'video' && $originalUrl !== ''): ?>
        <a class="button detail-original" href="<?= apod_h($originalUrl) ?>" target="_blank" rel="noopener">
          Open original video
        </a>
      <?php endif; ?>
    </div>

    <nav class="detail-navigation" aria-label="Daily image navigation">
      <?php if (is_array($olderEntry)): ?>
        <a rel="prev" href="<?= APOD_BASE_PATH ?>/image/<?= rawurlencode((string)($olderEntry['slug'] ?? '')) ?>">
          <span>← Previous</span>
          <strong><?= apod_h((string)($olderEntry['title'] ?? 'Earlier discovery')) ?></strong>
        </a>
      <?php else: ?>
        <span></span>
      <?php endif; ?>

      <?php if (is_array($newerEntry)): ?>
        <a rel="next" href="<?= APOD_BASE_PATH ?>/image/<?= rawurlencode((string)($newerEntry['slug'] ?? '')) ?>">
          <span>Next →</span>
          <strong><?= apod_h((string)($newerEntry['title'] ?? 'Newer discovery')) ?></strong>
        </a>
      <?php else: ?>
        <a href="<?= APOD_BASE_PATH ?>/">
          <span>Latest</span>
          <strong>Today’s discovery</strong>
        </a>
      <?php endif; ?>
    </nav>
  </section>
</article>
