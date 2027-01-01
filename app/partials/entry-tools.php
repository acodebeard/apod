<?php

declare(strict_types=1);

$toolEntry = is_array($toolEntry ?? null) ? $toolEntry : [];
$toolContext = is_string($toolContext ?? null) ? $toolContext : 'entry';
$toolSlug = (string)($toolEntry['slug'] ?? '');
$toolTitle = (string)($toolEntry['title'] ?? 'Astronomy Picture of the Day');
$toolDate = (string)($toolEntry['date'] ?? '');
$toolMediaType = apod_media_type($toolEntry);
$toolStatusId = 'entry-tools-status-' . preg_replace('/[^a-z0-9-]+/', '-', strtolower($toolContext . '-' . $toolSlug));
$toolShareUrl = APOD_BASE_PATH . '/image/' . rawurlencode($toolSlug);

$downloadUrl = $toolMediaType === 'image'
  ? (apod_valid_image_url($toolEntry['url_full'] ?? null) ?? '')
  : '';
$downloadExtension = strtolower(pathinfo((string)(parse_url($downloadUrl, PHP_URL_PATH) ?? ''), PATHINFO_EXTENSION));
if (!in_array($downloadExtension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'tif', 'tiff'], true)) {
  $downloadExtension = 'jpg';
}
$downloadName = 'apod-' . $toolDate . '-' . $toolSlug . '.' . $downloadExtension;
?>

<section
  class="entry-tools"
  data-entry-tools
  data-entry-slug="<?= apod_h($toolSlug) ?>"
  data-entry-title="<?= apod_h($toolTitle) ?>"
  data-share-url="<?= apod_h($toolShareUrl) ?>"
  aria-label="Save and share this entry">
  <div class="entry-tools-actions">
    <button
      class="entry-tool"
      type="button"
      data-favorite-toggle
      aria-pressed="false"
      aria-describedby="<?= apod_h($toolStatusId) ?>"
      hidden>
      <span class="entry-tool-icon" aria-hidden="true">☆</span>
      <span data-favorite-label>Favorite</span>
    </button>
    <button
      class="entry-tool"
      type="button"
      data-share-entry
      aria-describedby="<?= apod_h($toolStatusId) ?>"
      hidden>
      <span class="entry-tool-icon" aria-hidden="true">↗</span>
      <span>Share</span>
    </button>
    <?php if ($downloadUrl !== ''): ?>
      <a
        class="entry-tool"
        href="<?= apod_h($downloadUrl) ?>"
        download="<?= apod_h($downloadName) ?>"
        aria-describedby="<?= apod_h($toolStatusId) ?>">
        <span class="entry-tool-icon" aria-hidden="true">↓</span>
        <span>Download image</span>
      </a>
    <?php endif; ?>
  </div>
  <p id="<?= apod_h($toolStatusId) ?>" class="entry-tools-status" data-entry-tools-status aria-live="polite">
    <?php if ($downloadUrl !== ''): ?>Downloads retain the usage rights shown in the creator credit.<?php endif; ?>
  </p>
  <label class="entry-share-fallback" data-share-fallback hidden>
    <span>Copy this entry link</span>
    <input type="text" value="<?= apod_h($toolShareUrl) ?>" readonly>
  </label>
</section>
