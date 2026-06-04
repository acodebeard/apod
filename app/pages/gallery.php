<?php

/**
 * @phpstan-param ApodEntry $entry
 */
function apod_gallery_entry_slug(array $entry): string
{
  $slug = trim((string)($entry['slug'] ?? ''));
  if ($slug !== '') {
    return $slug;
  }

  $title = strtolower((string)($entry['title'] ?? 'untitled'));
  $title = (string)preg_replace('/[^\w\s-]/', '', $title);
  $title = (string)preg_replace('/\s+/', '-', $title);
  $title = (string)preg_replace('/-+/', '-', $title);

  return trim($title, '-') ?: 'untitled';
}

function apod_gallery_page_href(int $pageNumber): string
{
  if ($pageNumber <= 1) {
    return APOD_BASE_PATH . '/gallery';
  }

  return APOD_BASE_PATH . '/gallery?archive_page=' . $pageNumber;
}

/**
 * @return list<int>
 */
function apod_gallery_pagination_range(int $currentPage, int $totalPages, int $visiblePages = 7): array
{
  $half = intdiv($visiblePages, 2);
  $start = max(1, $currentPage - $half);
  $end = $start + $visiblePages - 1;

  if ($end > $totalPages) {
    $end = $totalPages;
    $start = max(1, $end - $visiblePages + 1);
  }

  $pages = [];
  for ($pageNumber = $start; $pageNumber <= $end; $pageNumber++) {
    $pages[] = $pageNumber;
  }

  return $pages;
}

$galleryData = [];
if (is_array($apodData ?? null)) {
  foreach ($apodData as $item) {
    if (is_array($item)) {
      /** @var ApodEntry $entry */
      $entry = $item;
      $galleryData[] = $entry;
    }
  }
}

$perPage = 12;
$totalEntries = count($galleryData);
$totalPages = max(1, (int)ceil($totalEntries / $perPage));
$requestedPage = filter_input(INPUT_GET, 'archive_page', FILTER_VALIDATE_INT, [
  'options' => [
    'default' => 1,
    'min_range' => 1,
  ],
]);

if (!is_int($requestedPage)) {
  $requestedPage = 1;
}

$currentPage = min($requestedPage, $totalPages);
$pageStart = ($currentPage - 1) * $perPage;
$visibleEntries = array_slice($galleryData, $pageStart, $perPage);
$paginationRange = apod_gallery_pagination_range($currentPage, $totalPages);
?>

<div class="gallery-block">
  <div class="gallery-nav">
    <div class="view-toggle" role="presentation">
      <button aria-label="Show list view" aria-pressed="false" id="listViewBtn" class="tab-button" type="button"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="30" height="30" aria-hidden="true" focusable="false"><!--!Font Awesome Free 6.7.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.-->
          <path d="M64 144a48 48 0 1 0 0-96 48 48 0 1 0 0 96zM192 64c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L192 64zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zM64 464a48 48 0 1 0 0-96 48 48 0 1 0 0 96zm48-208a48 48 0 1 0 -96 0 48 48 0 1 0 96 0z" />
        </svg> <span>List View</span></button>
      <button aria-label="Show gallery view" aria-pressed="true" id="thumbViewBtn" class="tab-button active" type="button"><svg width="30" height="30" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" aria-hidden="true" focusable="false"><!--!Font Awesome Free 6.7.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.-->
          <path d="M448 80c8.8 0 16 7.2 16 16l0 319.8-5-6.5-136-176c-4.5-5.9-11.6-9.3-19-9.3s-14.4 3.4-19 9.3L202 340.7l-30.5-42.7C167 291.7 159.8 288 152 288s-15 3.7-19.5 10.1l-80 112L48 416.3l0-.3L48 96c0-8.8 7.2-16 16-16l384 0zM64 32C28.7 32 0 60.7 0 96L0 416c0 35.3 28.7 64 64 64l384 0c35.3 0 64-28.7 64-64l0-320c0-35.3-28.7-64-64-64L64 32zm80 192a48 48 0 1 0 0-96 48 48 0 1 0 0 96z" />
        </svg><span>Gallery View</span></button>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav id="paginationControls" class="pagination-controls margin-left-auto" aria-label="Gallery pages">
        <div class="pagination-scroll">
          <?php if ($currentPage > 1): ?>
            <a class="prev-next-button" rel="prev" href="<?= apod_h(apod_gallery_page_href($currentPage - 1)) ?>" aria-label="Go to previous page">Previous</a>
          <?php else: ?>
            <span class="prev-next-button" aria-disabled="true">Previous</span>
          <?php endif; ?>

          <?php foreach ($paginationRange as $pageNumber): ?>
            <?php if ($pageNumber === $currentPage): ?>
              <span class="page-button active" aria-current="page"><?= $pageNumber ?></span>
            <?php else: ?>
              <a class="page-button" href="<?= apod_h(apod_gallery_page_href($pageNumber)) ?>" aria-label="Go to page <?= $pageNumber ?>"><?= $pageNumber ?></a>
            <?php endif; ?>
          <?php endforeach; ?>

          <?php if ($currentPage < $totalPages): ?>
            <a class="prev-next-button" rel="next" href="<?= apod_h(apod_gallery_page_href($currentPage + 1)) ?>" aria-label="Go to next page">Next</a>
          <?php else: ?>
            <span class="prev-next-button" aria-disabled="true">Next</span>
          <?php endif; ?>
        </div>
      </nav>
    <?php endif; ?>
  </div>

  <div id="apodGallery" class="apod-grid grid-view">
    <?php foreach ($visibleEntries as $entryIndex => $entry): ?>
      <?php
      $title = (string)($entry['title'] ?? 'Untitled');
      $date = (string)($entry['date'] ?? '');
      $slug = apod_gallery_entry_slug($entry);
      $thumbUrl = (string)($entry['url_thumb'] ?? '');
      if ($thumbUrl === '' && $date !== '') {
        $thumbUrl = APOD_BASE_PATH . '/thumbs/' . $date . '.webp';
      }
      $thumbUrl = apod_image_url_or_fallback($thumbUrl);
      $mediaType = apod_media_type($entry);
      ?>
      <a class="apod-card" href="<?= APOD_BASE_PATH ?>/image/<?= apod_h($slug) ?>">
        <span class="apod-thumb">
          <img
            src="<?= apod_h($thumbUrl) ?>"
            alt="<?= apod_h($title) ?>"
            width="480"
            height="270"
            decoding="async"
            fetchpriority="<?= $entryIndex === 0 ? 'high' : 'auto' ?>">
          <?php if ($mediaType === 'video'): ?>
            <span class="media-badge media-badge-video">Video</span>
          <?php endif; ?>
        </span>

        <span class="apod-meta">
          <span class="apod-date"><time datetime="<?= apod_h($date) ?>"><?= apod_h($date) ?></time></span>
          <span class="apod-title"><?= apod_h($title) ?></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<script defer src="<?= apod_asset_url('assets/js/apod.min.js') ?>"></script>
