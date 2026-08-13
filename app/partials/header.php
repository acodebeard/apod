<?php
$randomUrl = is_string($randomUrl ?? null) ? $randomUrl : APOD_BASE_PATH . '/random';
$currentPage = is_string($page ?? null) ? $page : '';

/** @return string */
$ariaCurrent = static function (string $target) use ($currentPage): string {
  return $currentPage === $target ? ' aria-current="page"' : '';
};
?>
<a href="#main" class="skip-link">Skip to main content</a>
<header class="site-header">
  <div class="site-header-inner">
    <a class="site-brand" href="<?= APOD_BASE_PATH ?>/">
      <span>APOD, Reimagined</span>
      <small>Independent case study</small>
    </a>

    <nav class="site-navigation" aria-label="Primary navigation">
      <a href="<?= APOD_BASE_PATH ?>/"<?= $ariaCurrent('today') ?>>Today</a>
      <a href="<?= APOD_BASE_PATH ?>/gallery"<?= $ariaCurrent('gallery') ?>>Archive</a>
      <a href="<?= APOD_BASE_PATH ?>/favorites"<?= $ariaCurrent('favorites') ?>>Favorites</a>
      <a href="<?= apod_h($randomUrl) ?>">Random</a>
      <a class="site-navigation-case" href="<?= APOD_BASE_PATH ?>/about"<?= $ariaCurrent('about') ?>>About this concept</a>
    </nav>

    <details class="site-navigation-mobile">
      <summary>Menu</summary>
      <nav aria-label="Mobile navigation">
        <a href="<?= APOD_BASE_PATH ?>/"<?= $ariaCurrent('today') ?>>Today</a>
        <a href="<?= APOD_BASE_PATH ?>/gallery"<?= $ariaCurrent('gallery') ?>>Archive</a>
        <a href="<?= APOD_BASE_PATH ?>/favorites"<?= $ariaCurrent('favorites') ?>>Favorites</a>
        <a href="<?= apod_h($randomUrl) ?>">Random</a>
        <a href="<?= APOD_BASE_PATH ?>/about"<?= $ariaCurrent('about') ?>>About this concept</a>
      </nav>
    </details>
  </div>
</header>
