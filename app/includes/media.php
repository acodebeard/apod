<?php

declare(strict_types=1);

function apod_h(?string $value): string
{
  return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function apod_format_date(string $date): string
{
  $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
  return $dateObject instanceof DateTimeImmutable ? $dateObject->format('F j, Y') : $date;
}

/**
 * @phpstan-param ApodEntry $entry
 */
function apod_media_type(array $entry): string
{
  return strtolower((string)($entry['media_type'] ?? 'image'));
}

function apod_fallback_image_url(): string
{
  return APOD_BASE_PATH . '/assets/img/stars.webp';
}

function apod_public_url_local_path(?string $url): ?string
{
  if (!is_string($url) || trim($url) === '') {
    return null;
  }

  $path = parse_url($url, PHP_URL_PATH);
  if (!is_string($path) || $path === '') {
    return null;
  }

  $basePath = rtrim(APOD_BASE_PATH, '/');
  $prefix = $basePath . '/';
  if (!str_starts_with($path, $prefix)) {
    return null;
  }

  $relativePath = substr($path, strlen($prefix));
  if ($relativePath === '' || str_contains($relativePath, '..')) {
    return null;
  }

  return APOD_ROOT . '/' . $relativePath;
}

function apod_image_url_is_usable(?string $url): bool
{
  if (!is_string($url) || trim($url) === '') {
    return false;
  }

  $url = trim($url);
  $scheme = strtolower((string)(parse_url($url, PHP_URL_SCHEME) ?? ''));
  if ($scheme === 'http' || $scheme === 'https') {
    return true;
  }

  $localPath = apod_public_url_local_path($url);
  if ($localPath === null || !is_file($localPath)) {
    return false;
  }

  if (strtolower(pathinfo($localPath, PATHINFO_EXTENSION)) === 'svg') {
    return true;
  }

  return @getimagesize($localPath) !== false;
}

function apod_valid_image_url(?string $url): ?string
{
  if (!apod_image_url_is_usable($url)) {
    return null;
  }

  return trim((string)$url);
}

function apod_image_url_or_fallback(?string $url): string
{
  return apod_valid_image_url($url) ?? apod_fallback_image_url();
}

/**
 * @phpstan-param ApodEntry $entry
 */
function apod_render_media(array $entry): string
{
  if (apod_media_type($entry) === 'video') {
    return apod_render_video_media($entry);
  }

  ob_start();
  include APOD_APP . '/includes/lightbox.php';
  return (string)ob_get_clean();
}

/**
 * @phpstan-param ApodEntry $entry
 */
function apod_video_embed_url(array $entry): string
{
  $url = (string)($entry['url_video'] ?? $entry['url'] ?? '');
  if ($url === '') {
    return '';
  }

  $parts = parse_url($url);
  $scheme = strtolower((string)($parts['scheme'] ?? ''));
  $host = strtolower((string)($parts['host'] ?? ''));
  $allowedHosts = [
    'www.youtube.com',
    'youtube.com',
    'www.youtube-nocookie.com',
    'youtube-nocookie.com',
    'player.vimeo.com',
    'apod.nasa.gov',
  ];

  if ($scheme !== 'https' || !in_array($host, $allowedHosts, true)) {
    return '';
  }

  return $url;
}

/**
 * @phpstan-param ApodEntry $entry
 */
function apod_video_poster_url(array $entry): string
{
  foreach ([1200, 980, 640, 440] as $width) {
    $url = apod_valid_image_url($entry['url_main'][$width] ?? null);
    if ($url !== null) {
      return $url;
    }
  }

  $thumbUrl = apod_valid_image_url($entry['url_thumb'] ?? null);
  if ($thumbUrl !== null) {
    return $thumbUrl;
  }

  $thumbnailUrl = apod_valid_image_url($entry['thumbnail_url'] ?? null);
  if ($thumbnailUrl !== null) {
    return $thumbnailUrl;
  }

  return apod_fallback_image_url();
}

/**
 * @phpstan-param ApodEntry $entry
 */
function apod_render_video_media(array $entry): string
{
  $title = (string)($entry['title'] ?? 'Astronomy Picture of the Day video');
  $slug = (string)($entry['slug'] ?? preg_replace('/[^a-z0-9-]+/', '-', strtolower($title)));
  $posterUrl = apod_video_poster_url($entry);
  $embedUrl = apod_video_embed_url($entry);
  $frameId = 'apod-video-frame-' . $slug;
  $panelId = 'apod-video-panel-' . $slug;

  $safeTitle = apod_h($title);
  $safePoster = apod_h($posterUrl);
  $safeEmbed = apod_h($embedUrl);
  $safeFrameId = apod_h($frameId);
  $safePanelId = apod_h($panelId);

  $button = '';
  $frame = '';
  $fallback = '';

  if ($embedUrl !== '') {
    $button = <<<HTML
        <button
          class="apod-video-play"
          type="button"
          data-apod-video-load
          aria-expanded="false"
          aria-controls="{$safePanelId}">
          <span aria-hidden="true" class="apod-video-play-icon"></span>
          <span>Load video player</span>
        </button>
HTML;

    $frame = <<<HTML
    <div id="{$safePanelId}" class="apod-video-frame" tabindex="-1" hidden>
      <iframe
        id="{$safeFrameId}"
        title="Video: {$safeTitle}"
        data-src="{$safeEmbed}"
        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
        allowfullscreen
        referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </div>
HTML;

    $fallback = <<<HTML
      <noscript>
        <p class="apod-video-fallback">
          JavaScript is disabled. <a href="{$safeEmbed}" target="_blank" rel="noopener">Open the video for {$safeTitle}</a>.
        </p>
      </noscript>
HTML;
  }

  return <<<HTML
  <div class="apod-media apod-video" data-apod-video>
    <div class="apod-video-poster">
      <img
        src="{$safePoster}"
        alt="{$safeTitle} video poster"
        width="1200"
        height="675"
        decoding="async">
{$button}
    </div>

{$frame}
{$fallback}
  </div>
HTML;
}
