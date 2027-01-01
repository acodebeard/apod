<?php

declare(strict_types=1);

$apodData = is_array($apodData ?? null) ? $apodData : [];
?>

<section class="favorites-page" aria-labelledby="favorites-title">
  <header class="favorites-header">
    <div>
      <p class="eyebrow">Your private collection</p>
      <h1 id="favorites-title">Favorites</h1>
      <p>Saved entries stay in this browser. Nothing is sent to an account, analytics service, or server-side profile.</p>
    </div>
    <button class="button" type="button" data-clear-favorites hidden>Clear favorites</button>
  </header>

  <p class="favorites-loading" data-favorites-loading>Loading favorites from this browser…</p>
  <div class="empty-state" data-favorites-empty hidden>
    <h2>No favorites yet.</h2>
    <p>Choose Favorite on an image or video story, then return here to build a personal shortlist.</p>
    <a class="button button-primary" href="<?= APOD_BASE_PATH ?>/gallery">Explore the archive</a>
  </div>

  <div class="entry-card-grid archive-card-grid favorites-grid" data-favorites-grid aria-live="polite">
    <?php foreach ($apodData as $favoriteEntry): ?>
      <?php
      $favoriteSlug = (string)($favoriteEntry['slug'] ?? '');
      $favoriteTitle = (string)($favoriteEntry['title'] ?? 'Untitled');
      $favoriteDate = (string)($favoriteEntry['date'] ?? '');
      $favoriteImage = apod_video_poster_url($favoriteEntry);
      ?>
      <a
        class="entry-card"
        href="<?= APOD_BASE_PATH ?>/image/<?= rawurlencode($favoriteSlug) ?>"
        data-favorite-card
        data-entry-slug="<?= apod_h($favoriteSlug) ?>"
        hidden>
        <img
          src="<?= APOD_BASE_PATH ?>/assets/img/stars.webp"
          data-favorite-image="<?= apod_h($favoriteImage) ?>"
          alt=""
          width="640"
          height="360"
          loading="lazy"
          decoding="async">
        <span class="entry-card-copy">
          <time datetime="<?= apod_h($favoriteDate) ?>"><?= apod_h(apod_format_date($favoriteDate)) ?></time>
          <strong><?= apod_h($favoriteTitle) ?></strong>
          <?php if (apod_media_type($favoriteEntry) === 'video'): ?>
            <span class="media-label">Video</span>
          <?php endif; ?>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
  <p class="visually-hidden" data-favorites-status aria-live="polite"></p>
</section>
