<?php

declare(strict_types=1);

$apodData = is_array($apodData ?? null) ? $apodData : [];
$randomUrl = is_string($randomUrl ?? null) ? $randomUrl : APOD_BASE_PATH . '/random';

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
  $title = (string)preg_replace('/[^\\w\\s-]/', '', $title);
  $title = (string)preg_replace('/\\s+/', '-', $title);
  $title = (string)preg_replace('/-+/', '-', $title);

  return trim($title, '-') ?: 'untitled';
}

function apod_gallery_page_href(int $pageNumber, string $query): string
{
  $parameters = [];
  if ($pageNumber > 1) {
    $parameters['archive_page'] = $pageNumber;
  }
  if ($query !== '') {
    $parameters['q'] = $query;
  }

  $href = APOD_BASE_PATH . '/gallery';
  return $parameters === [] ? $href : $href . '?' . http_build_query($parameters);
}

/**
 * @return list<int>
 */
function apod_gallery_pagination_range(int $currentPage, int $totalPages, int $visiblePages = 7): array
{
  $half = intdiv($visiblePages, 2);
  $start = max(1, $currentPage - $half);
  $end = min($totalPages, $start + $visiblePages - 1);
  $start = max(1, $end - $visiblePages + 1);

  $pages = [];
  for ($pageNumber = $start; $pageNumber <= $end; $pageNumber++) {
    $pages[] = $pageNumber;
  }

  return $pages;
}

$galleryData = [];
foreach ($apodData as $item) {
  if (is_array($item)) {
    $galleryData[] = $item;
  }
}

$rawQuery = $_GET['q'] ?? '';
$searchQuery = is_string($rawQuery) ? trim(substr($rawQuery, 0, 80)) : '';
$normalizedQuery = strtolower($searchQuery);

if ($normalizedQuery !== '') {
  $galleryData = array_values(array_filter(
    $galleryData,
    static function (array $item) use ($normalizedQuery): bool {
      $concepts = is_array($item['concepts'] ?? null) ? implode(' ', $item['concepts']) : '';
      $haystack = strtolower(
        (string)($item['title'] ?? '') . ' ' .
        (string)($item['explanation'] ?? '') . ' ' .
        $concepts
      );

      return str_contains($haystack, $normalizedQuery);
    }
  ));
}

$perPage = 12;
$totalEntries = count($galleryData);
$totalPages = max(1, (int)ceil($totalEntries / $perPage));
$rawArchivePage = $_GET['archive_page'] ?? 1;
$requestedArchivePage = is_string($rawArchivePage) || is_int($rawArchivePage)
  ? filter_var($rawArchivePage, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
  : false;
$currentPage = is_int($requestedArchivePage) ? min($requestedArchivePage, $totalPages) : 1;
$pageStart = ($currentPage - 1) * $perPage;
$visibleEntries = array_slice($galleryData, $pageStart, $perPage);
$paginationRange = apod_gallery_pagination_range($currentPage, $totalPages);
$heroEntry = $apodData[0] ?? [];
$heroImage = is_array($heroEntry) ? apod_video_poster_url($heroEntry) : apod_fallback_image_url();
?>

<section class="archive-hero" aria-labelledby="archive-title">
  <img src="<?= apod_h($heroImage) ?>" alt="" width="1200" height="675" decoding="async" fetchpriority="high">
  <div class="archive-hero-shade" aria-hidden="true"></div>
  <div class="archive-hero-copy">
    <div>
      <p class="eyebrow">Thirty years of daily discovery</p>
      <h1 id="archive-title">Explore the archive</h1>
      <p>Search the stories or let chance take you somewhere unexpected.</p>
    </div>
    <form class="archive-search" action="<?= APOD_BASE_PATH ?>/gallery" method="get" role="search">
      <label for="archive-query">Search the archive</label>
      <div>
        <input id="archive-query" name="q" type="search" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>" maxlength="80" placeholder="Galaxies, missions, nebulae, people…">
        <button type="submit">Search</button>
      </div>
      <a href="<?= apod_h($randomUrl) ?>">Surprise me →</a>
    </form>
  </div>
</section>

<section class="archive-results" aria-labelledby="results-title">
  <div class="archive-results-heading">
    <div>
      <p class="eyebrow"><?= $searchQuery === '' ? 'Latest discoveries' : 'Search results' ?></p>
      <h2 id="results-title">
        <?php if ($searchQuery === ''): ?>
          Browse the cosmos
        <?php else: ?>
          Results for “<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>”
        <?php endif; ?>
      </h2>
    </div>
    <p><?= $totalEntries ?> <?= $totalEntries === 1 ? 'story' : 'stories' ?></p>
  </div>

  <?php if ($visibleEntries === []): ?>
    <div class="empty-state">
      <h3>No stories matched that search.</h3>
      <p>Try a broader astronomical term or return to the complete archive.</p>
      <a class="button" href="<?= APOD_BASE_PATH ?>/gallery">Clear search</a>
    </div>
  <?php else: ?>
    <div class="entry-card-grid archive-card-grid">
      <?php foreach ($visibleEntries as $entryIndex => $archiveEntry): ?>
        <?php
        $title = (string)($archiveEntry['title'] ?? 'Untitled');
        $date = (string)($archiveEntry['date'] ?? '');
        $slug = apod_gallery_entry_slug($archiveEntry);
        $imageUrl = apod_video_poster_url($archiveEntry);
        ?>
        <a class="entry-card" href="<?= APOD_BASE_PATH ?>/image/<?= htmlspecialchars(rawurlencode($slug), ENT_QUOTES, 'UTF-8') ?>">
          <img
            src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') ?>"
            alt=""
            width="640"
            height="360"
            loading="<?= $entryIndex < 2 ? 'eager' : 'lazy' ?>"
            decoding="async">
          <span class="entry-card-copy">
            <time datetime="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(apod_format_date($date), ENT_QUOTES, 'UTF-8') ?></time>
            <strong><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></strong>
            <?php if (apod_media_type($archiveEntry) === 'video'): ?>
              <span class="media-label">Video</span>
            <?php endif; ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($totalPages > 1): ?>
    <nav class="archive-pagination" aria-label="Archive pages">
      <?php if ($currentPage > 1): ?>
        <a rel="prev" href="<?= htmlspecialchars(apod_gallery_page_href($currentPage - 1, $searchQuery), ENT_QUOTES, 'UTF-8') ?>">Previous</a>
      <?php endif; ?>

      <?php foreach ($paginationRange as $pageNumber): ?>
        <?php $pageLabel = htmlspecialchars((string)$pageNumber, ENT_QUOTES, 'UTF-8'); ?>
        <?php if ($pageNumber === $currentPage): ?>
          <span aria-current="page"><?= $pageLabel ?></span>
        <?php else: ?>
          <a href="<?= htmlspecialchars(apod_gallery_page_href($pageNumber, $searchQuery), ENT_QUOTES, 'UTF-8') ?>" aria-label="Go to page <?= $pageLabel ?>"><?= $pageLabel ?></a>
        <?php endif; ?>
      <?php endforeach; ?>

      <?php if ($currentPage < $totalPages): ?>
        <a rel="next" href="<?= htmlspecialchars(apod_gallery_page_href($currentPage + 1, $searchQuery), ENT_QUOTES, 'UTF-8') ?>">Next</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
