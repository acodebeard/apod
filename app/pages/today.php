<?php

declare(strict_types=1);

$apodData = is_array($apodData ?? null) ? $apodData : [];

if (!is_array($entry ?? null) || $entry === []) {
  echo '<section class="empty-state"><h1>Today’s image is unavailable.</h1><p>Please try the archive while the daily entry is restored.</p></section>';
  return;
}

$title = (string)($entry['title'] ?? 'Astronomy Picture of the Day');
$date = (string)($entry['date'] ?? '');
$slug = (string)($entry['slug'] ?? '');
$explanation = (string)($entry['explanation'] ?? '');
$credit = (string)($entry['credit'] ?? $entry['copyright'] ?? 'NASA / APOD');
$mediaType = apod_media_type($entry);
$detailUrl = APOD_BASE_PATH . '/image/' . rawurlencode($slug);

$formattedDate = apod_format_date($date);

$relatedEntries = array_slice($apodData, 1, 3);
?>

<article class="today-entry">
  <section class="today-hero" aria-labelledby="today-title">
    <div class="today-hero-media">
      <?= $mediaType === 'video'
        ? apod_render_video_preview($entry, $detailUrl)
        : apod_render_media($entry) ?>
    </div>
    <div class="today-hero-copy">
      <div>
        <p class="eyebrow">Astronomy Picture of the Day · <time datetime="<?= apod_h($date) ?>"><?= apod_h($formattedDate) ?></time></p>
        <h1 id="today-title"><?= apod_h($title) ?></h1>
      </div>
      <div class="today-actions">
        <a class="button" href="#today-story">Read the story</a>
        <a class="button button-primary" href="<?= apod_h($detailUrl) ?>">Open <?= $mediaType === 'video' ? 'video' : 'image' ?> page</a>
      </div>
    </div>
  </section>

  <section id="today-story" class="today-story" aria-labelledby="today-story-title">
    <h2 id="today-story-title"><span>Today’s story</span><?= apod_h($title) ?></h2>
    <div class="today-story-copy">
      <p><?= apod_h($explanation) ?></p>
      <p class="entry-credit"><?= $mediaType === 'video' ? 'Video' : 'Image' ?> credit: <?= apod_h($credit) ?></p>
      <?php
      $toolEntry = $entry;
      $toolContext = 'today';
      include APOD_APP . '/partials/entry-tools.php';
      ?>
    </div>
  </section>

  <?php if ($relatedEntries !== []): ?>
    <section class="today-archive" aria-labelledby="continue-title">
      <div class="section-heading">
        <div>
          <p class="eyebrow">From the archive</p>
          <h2 id="continue-title">Keep exploring</h2>
        </div>
        <a href="<?= APOD_BASE_PATH ?>/gallery">Search the full archive</a>
      </div>
      <div class="entry-card-grid">
        <?php foreach ($relatedEntries as $relatedEntry): ?>
          <?php
          $relatedTitle = (string)($relatedEntry['title'] ?? 'Untitled');
          $relatedDate = (string)($relatedEntry['date'] ?? '');
          $relatedSlug = (string)($relatedEntry['slug'] ?? '');
          $relatedImage = apod_video_poster_url($relatedEntry);
          ?>
          <a class="entry-card" href="<?= APOD_BASE_PATH ?>/image/<?= rawurlencode($relatedSlug) ?>">
            <img src="<?= apod_h($relatedImage) ?>" alt="" width="640" height="360" loading="lazy" decoding="async">
            <span class="entry-card-copy">
              <time datetime="<?= apod_h($relatedDate) ?>"><?= apod_h(apod_format_date($relatedDate)) ?></time>
              <strong><?= apod_h($relatedTitle) ?></strong>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</article>
