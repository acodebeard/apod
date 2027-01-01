<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$rawDataFile = $root . '/data/apod.json';
$localDataFile = $root . '/data/apod.local.json';
$basePath = '/apod';
$sourceBase = 'https://apod.nasa.gov/apod/';

$options = getopt('', ['start:', 'end:', 'retention-years:', 'replace', 'fill-gaps', 'dry-run']);

const APOD_DEFAULT_RETENTION_YEARS = 3;
const APOD_MAX_RETENTION_YEARS = 10;

/**
 * @return list<array<string, mixed>>
 */
function apod_read_json_array(string $path): array
{
  $data = json_decode((string)file_get_contents($path), true);
  if (!is_array($data)) {
    throw new RuntimeException("Could not decode JSON array: {$path}");
  }

  return array_values(array_filter($data, 'is_array'));
}

/**
 * @param list<array<string, mixed>> $entries
 */
function apod_write_json_atomically(string $path, array $entries): void
{
  $json = json_encode(
    $entries,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
  ) . "\n";
  $temporaryPath = tempnam(dirname($path), '.apod-update-');
  if ($temporaryPath === false) {
    throw new RuntimeException("Could not create a temporary catalog beside {$path}.");
  }

  if (file_put_contents($temporaryPath, $json, LOCK_EX) !== strlen($json)) {
    throw new RuntimeException("Could not write the complete temporary catalog for {$path}.");
  }

  chmod($temporaryPath, 0644);
  if (!rename($temporaryPath, $path)) {
    throw new RuntimeException("Could not atomically publish the catalog to {$path}.");
  }
}

function apod_fetch_url(string $url): string
{
  $context = stream_context_create([
    'http' => [
      'header' => "User-Agent: Mozilla/5.0 (APOD local updater)\r\n",
      'timeout' => 30,
    ],
  ]);

  $lastError = null;
  for ($attempt = 1; $attempt <= 3; $attempt++) {
    $body = @file_get_contents($url, false, $context);
    if (is_string($body) && $body !== '') {
      return $body;
    }
    $lastError = error_get_last()['message'] ?? 'unknown error';
    sleep($attempt);
  }

  throw new RuntimeException("Failed to fetch {$url}: {$lastError}");
}

function apod_absolute_url(string $url, string $base): string
{
  if (preg_match('/^https?:\/\//i', $url) === 1) {
    return $url;
  }

  if (str_starts_with($url, '//')) {
    $scheme = (string)(parse_url($base, PHP_URL_SCHEME) ?? 'https');
    return $scheme . ':' . $url;
  }

  $baseDir = preg_replace('/\/[^\/]*$/', '/', $base) ?? $base;

  return rtrim($baseDir, '/') . '/' . ltrim($url, '/');
}

function apod_decode_html(string $html): string
{
  if (str_starts_with($html, "\xEF\xBB\xBF")) {
    return substr($html, 3);
  }

  if (str_starts_with($html, "\xFF\xFE")) {
    return mb_convert_encoding(substr($html, 2), 'UTF-8', 'UTF-16LE');
  }

  if (str_starts_with($html, "\xFE\xFF")) {
    return mb_convert_encoding(substr($html, 2), 'UTF-8', 'UTF-16BE');
  }

  $sampleLength = min(strlen($html), 4096);
  $evenNulls = 0;
  $oddNulls = 0;
  for ($i = 0; $i < $sampleLength; $i++) {
    if ($html[$i] !== "\0") {
      continue;
    }

    if ($i % 2 === 0) {
      $evenNulls++;
    } else {
      $oddNulls++;
    }
  }

  if ($sampleLength > 0 && $oddNulls > ($sampleLength / 4) && $oddNulls > ($evenNulls * 5)) {
    return mb_convert_encoding($html, 'UTF-8', 'UTF-16LE');
  }

  if ($sampleLength > 0 && $evenNulls > ($sampleLength / 4) && $evenNulls > ($oddNulls * 5)) {
    return mb_convert_encoding($html, 'UTF-8', 'UTF-16BE');
  }

  return $html;
}

function apod_clean_text(string $html): string
{
  $html = preg_replace('/<br\s*\/?>/i', ' ', $html) ?? $html;
  $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $text = str_replace("\xc2\xa0", ' ', $text);
  $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

  return trim($text);
}

function apod_slugify(string $text): string
{
  $slug = strtolower($text);
  $slug = preg_replace('/[^\w\s-]/u', '', $slug) ?? '';
  $slug = preg_replace('/\s+/u', '-', $slug) ?? '';
  $slug = preg_replace('/-+/u', '-', $slug) ?? '';

  return trim($slug, '-') ?: 'untitled';
}

/**
 * @return list<string>
 */
function apod_concepts(string $title, string $explanation): array
{
  $stop = array_fill_keys([
    'the', 'and', 'for', 'are', 'but', 'not', 'you', 'your', 'with', 'from',
    'that', 'this', 'was', 'were', 'has', 'have', 'had', 'its', 'into', 'than',
    'then', 'they', 'their', 'there', 'about', 'also', 'will', 'can', 'could',
    'would', 'should', 'been', 'being', 'over', 'under', 'what', 'when', 'where',
    'why', 'how', 'our', 'out', 'all', 'who', 'may', 'day', 'image', 'pictured',
  ], true);

  preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\'-]*/u', strtolower($title . ' ' . $explanation), $matches);
  $concepts = [];
  foreach ($matches[0] as $word) {
    $word = trim($word, "'-");
    if (mb_strlen($word) < 3 || isset($stop[$word])) {
      continue;
    }
    $concepts[$word] = true;
  }

  return array_slice(array_keys($concepts), 0, 90);
}

/**
 * @return array{date: string, title: string, explanation: string, copyright: string, media_type: string, hdurl: string, url: string, thumbnail_url: string}|null
 */
function apod_parse_page(string $html, string $date, string $pageUrl): ?array
{
  $title = '';
  if (preg_match('/<title>\s*APOD:\s*\d{4}\s+\p{L}+(?:\s+\d+)?\s*(.*?)\s*<\/title>/isu', $html, $match) === 1) {
    $title = apod_clean_text($match[1]);
    $title = trim(preg_replace('/^[\p{P}\p{C}\s]+/u', '', $title) ?? $title);
  }

  if (preg_match('/<\/center>\s*<center>\s*<b>\s*(.*?)\s*<\/b>\s*<br/isu', $html, $match) === 1) {
    $bodyTitle = apod_clean_text($match[1]);
    if ($bodyTitle !== '') {
      $title = $bodyTitle;
    }
  }

  libxml_use_internal_errors(true);
  $dom = new DOMDocument();
  $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
  libxml_clear_errors();

  $videoUrl = '';
  $thumbnailUrl = '';
  foreach ($dom->getElementsByTagName('iframe') as $iframe) {
    $candidate = apod_supported_video_url((string)$iframe->getAttribute('src'), $pageUrl);
    if ($candidate !== '') {
      $videoUrl = $candidate;
      break;
    }
  }

  if ($videoUrl === '') {
    foreach ($dom->getElementsByTagName('video') as $video) {
      $poster = (string)$video->getAttribute('poster');
      if ($poster !== '') {
        $thumbnailUrl = apod_absolute_url($poster, $pageUrl);
      }

      $candidate = apod_supported_video_url((string)$video->getAttribute('src'), $pageUrl);
      if ($candidate !== '') {
        $videoUrl = $candidate;
        break;
      }

      foreach ($video->getElementsByTagName('source') as $source) {
        $candidate = apod_supported_video_url((string)$source->getAttribute('src'), $pageUrl);
        if ($candidate !== '') {
          $videoUrl = $candidate;
          break 2;
        }
      }
    }
  }

  if ($thumbnailUrl === '' && $videoUrl !== '') {
    $thumbnailUrl = apod_youtube_thumbnail_url($videoUrl);
  }

  $imageSrc = '';
  $fullHref = '';
  if ($videoUrl === '') {
    foreach ($dom->getElementsByTagName('img') as $img) {
      $src = (string)$img->getAttribute('src');
      if (preg_match('/(?:^|\/)image\/.+\.(?:jpe?g|png|webp|gif|tiff?)(?:\?.*)?$/i', $src) !== 1) {
        continue;
      }

      $imageSrc = apod_absolute_url($src, $pageUrl);
      $node = $img->parentNode;
      while ($node instanceof DOMNode) {
        if ($node instanceof DOMElement && strtolower($node->tagName) === 'a') {
          $href = (string)$node->getAttribute('href');
          if (preg_match('/\.(?:jpe?g|png|webp|gif|tiff?)(?:\?.*)?$/i', $href) === 1) {
            $fullHref = apod_absolute_url($href, $pageUrl);
          }
          break;
        }
        $node = $node->parentNode;
      }
      break;
    }
  }

  if ($imageSrc === '' && $videoUrl === '') {
    return null;
  }

  if ($fullHref === '') {
    $fullHref = $imageSrc;
  }

  if ($title === '') {
    $title = 'APOD ' . $date;
  }

  $credit = '';
  if (preg_match('/<b>\s*(?:Image|Video|Illustration|Composite)?\s*Credit\b.*?<\/b>(.*?)(?:<\/center>|<p\s*>)/isu', $html, $match) === 1) {
    $credit = apod_clean_text($match[1]);
  }

  $explanation = '';
  if (preg_match('/<b>\s*Explanation:\s*<\/b>(.*?)(?:<p>\s*<center>|<center>\s*<p>|<p>\s*<hr>|<hr>)/isu', $html, $match) === 1) {
    $explanation = apod_clean_text($match[1]);
  }

  return [
    'date' => $date,
    'title' => $title,
    'explanation' => $explanation,
    'copyright' => $credit,
    'media_type' => $videoUrl !== '' ? 'video' : 'image',
    'hdurl' => $videoUrl !== '' ? $videoUrl : $fullHref,
    'url' => $videoUrl !== '' ? $videoUrl : $imageSrc,
    'thumbnail_url' => $thumbnailUrl,
  ];
}

function apod_supported_video_url(string $url, string $pageUrl): string
{
  if ($url === '') {
    return '';
  }

  $absoluteUrl = apod_absolute_url($url, $pageUrl);
  $parts = parse_url($absoluteUrl);
  $scheme = strtolower((string)($parts['scheme'] ?? ''));
  $host = strtolower((string)($parts['host'] ?? ''));
  $path = strtolower((string)($parts['path'] ?? ''));

  if ($scheme !== 'https') {
    return '';
  }

  if (in_array($host, ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com', 'player.vimeo.com'], true)) {
    return $absoluteUrl;
  }

  if ($host === 'apod.nasa.gov' && preg_match('/\.(?:mp4|webm|ogv)$/', $path) === 1) {
    return $absoluteUrl;
  }

  return '';
}

function apod_youtube_thumbnail_url(string $url): string
{
  $parts = parse_url($url);
  $host = strtolower((string)($parts['host'] ?? ''));
  $path = (string)($parts['path'] ?? '');

  if (!in_array($host, ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com'], true)) {
    return '';
  }

  if (preg_match('#/embed/([a-zA-Z0-9_-]+)#', $path, $match) !== 1) {
    return '';
  }

  return 'https://img.youtube.com/vi/' . $match[1] . '/hqdefault.jpg';
}

function apod_local_full_path(string $date, string $url): string
{
  $path = (string)(parse_url($url, PHP_URL_PATH) ?? '');
  $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
  if ($ext === 'jpeg') {
    $ext = 'jpg';
  }
  if (!in_array($ext, ['jpg', 'png', 'webp', 'gif', 'tif', 'tiff'], true)) {
    $ext = 'jpg';
  }

  return "images/full/apod-{$date}-full.{$ext}";
}

function apod_download_file(string $url, string $dest): void
{
  if (is_file($dest) && filesize($dest) > 0) {
    return;
  }

  $dir = dirname($dest);
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    throw new RuntimeException("Could not create {$dir}");
  }

  $tmp = $dest . '.tmp';
  $body = apod_fetch_url($url);
  if (file_put_contents($tmp, $body) === false) {
    throw new RuntimeException("Could not write {$tmp}");
  }
  rename($tmp, $dest);
}

function apod_convert_image(string $source, string $dest, int $width, int $quality): void
{
  $dir = dirname($dest);
  if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    throw new RuntimeException("Could not create {$dir}");
  }

  $command = [
    'convert',
    $source,
    '-auto-orient',
    '-strip',
    '-resize',
    $width . 'x>',
    '-quality',
    (string)$quality,
    $dest,
  ];

  $escaped = array_map('escapeshellarg', $command);
  exec(implode(' ', $escaped) . ' 2>&1', $output, $status);
  if ($status !== 0) {
    throw new RuntimeException("Image conversion failed for {$source}: " . implode("\n", $output));
  }
}

function apod_next_day(string $date): string
{
  return (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d');
}

function apod_is_valid_date(string $date): bool
{
  $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

  return $parsed instanceof DateTimeImmutable && $parsed->format('Y-m-d') === $date;
}

function apod_retention_cutoff(string $endDate, int $retentionYears): string
{
  return (new DateTimeImmutable($endDate))
    ->modify("-{$retentionYears} years")
    ->modify('+1 day')
    ->format('Y-m-d');
}

function apod_current_publication_date(): string
{
  return (new DateTimeImmutable('now', new DateTimeZone('America/New_York')))->format('Y-m-d');
}

function apod_page_name(string $date): string
{
  return 'ap' . (new DateTimeImmutable($date))->format('ymd') . '.html';
}

function apod_date_range(string $start, string $end): Generator
{
  $current = new DateTimeImmutable($start);
  $last = new DateTimeImmutable($end);
  while ($current <= $last) {
    yield $current->format('Y-m-d');
    $current = $current->modify('+1 day');
  }
}

if (defined('APOD_UPDATER_LIBRARY_ONLY')) {
  return;
}

$lockHandle = fopen($root . '/data/.update.lock', 'c');
if ($lockHandle === false || !flock($lockHandle, LOCK_EX | LOCK_NB)) {
  fwrite(STDERR, "Another APOD update is already running.\n");
  exit(1);
}

$rawEntries = apod_read_json_array($rawDataFile);
$localEntries = apod_read_json_array($localDataFile);
$previousRawEntries = $rawEntries;
$previousLocalEntries = $localEntries;
$existingDates = array_fill_keys(array_column($localEntries, 'date'), true);

$latestLocalDate = $existingDates !== [] ? max(array_keys($existingDates)) : '';
$earliestLocalDate = $existingDates !== [] ? min(array_keys($existingDates)) : '';
$fillGaps = isset($options['fill-gaps']);
$defaultStartDate = $fillGaps ? $earliestLocalDate : apod_next_day($latestLocalDate);
$startDate = isset($options['start']) ? (string)$options['start'] : $defaultStartDate;
$endDate = isset($options['end']) ? (string)$options['end'] : apod_current_publication_date();
$retentionYears = isset($options['retention-years']) ? (int)$options['retention-years'] : APOD_DEFAULT_RETENTION_YEARS;
$replaceExisting = isset($options['replace']);
$dryRun = isset($options['dry-run']);

if ($latestLocalDate === '') {
  fwrite(STDERR, "The local APOD dataset is empty. Supply an explicit --start=YYYY-MM-DD date.\n");
  exit(1);
}

if (!apod_is_valid_date($startDate) || !apod_is_valid_date($endDate)) {
  fwrite(STDERR, "Dates must use the YYYY-MM-DD format and represent real calendar dates.\n");
  exit(1);
}

if ($retentionYears < 1 || $retentionYears > APOD_MAX_RETENTION_YEARS) {
  fwrite(STDERR, 'Retention must be between 1 and ' . APOD_MAX_RETENTION_YEARS . " years.\n");
  exit(1);
}

if ($startDate > $endDate) {
  if ($dryRun) {
    fwrite(STDOUT, "Local APOD data is already current through {$latestLocalDate}.\n");
    exit(0);
  }
  $startDate = apod_next_day($endDate);
}

$retentionCutoff = apod_retention_cutoff($endDate, $retentionYears);
if ($startDate < $retentionCutoff) {
  fwrite(STDOUT, "Limiting the requested start date to the {$retentionYears}-year cutoff: {$retentionCutoff}.\n");
  $startDate = $retentionCutoff;
}

$candidateDates = $startDate <= $endDate
  ? iterator_to_array(apod_date_range($startDate, $endDate))
  : [];
$datesToFetch = array_values(array_filter(
  $candidateDates,
  static fn(string $date): bool => $replaceExisting || !isset($existingDates[$date])
));

if ($dryRun) {
  $retainedCount = count(array_filter(
    $localEntries,
    static fn(array $entry): bool => (string)($entry['date'] ?? '') >= $retentionCutoff
  ));
  fwrite(STDOUT, "APOD update plan (no files changed)\n");
  fwrite(STDOUT, "  archive window: {$retentionCutoff} through {$endDate} ({$retentionYears} years)\n");
  fwrite(STDOUT, '  existing entries retained: ' . $retainedCount . "\n");
  fwrite(STDOUT, '  dates to inspect: ' . count($datesToFetch) . "\n");
  fwrite(STDOUT, "  media policy: images use a full original plus 440, 640, 980, and 1200 pixel WebP derivatives\n");
  fwrite(STDOUT, "  video policy: click-to-load player with a localized poster when available\n");
  exit(0);
}

$replaceDates = $replaceExisting ? array_fill_keys(iterator_to_array(apod_date_range($startDate, $endDate)), true) : [];
$existingSlugs = array_fill_keys(array_filter(array_map(
  static fn(array $entry): string => isset($replaceDates[(string)($entry['date'] ?? '')]) ? '' : (string)($entry['slug'] ?? ''),
  $localEntries
)), true);

$newRaw = [];
$newLocal = [];
$skipped = [];

foreach (apod_date_range($startDate, $endDate) as $date) {
  if (isset($existingDates[$date]) && !$replaceExisting) {
    continue;
  }

  $pageUrl = $sourceBase . apod_page_name($date);
  fwrite(STDOUT, "Fetching {$date} {$pageUrl}\n");
  $html = apod_decode_html(apod_fetch_url($pageUrl));
  $parsed = apod_parse_page($html, $date, $pageUrl);
  if ($parsed === null) {
    $skipped[] = $date;
    fwrite(STDOUT, "  skipped unsupported APOD media\n");
    continue;
  }

  $concepts = apod_concepts($parsed['title'], $parsed['explanation']);
  $slugBase = apod_slugify($parsed['title']);
  $slug = $slugBase;
  if (isset($existingSlugs[$slug])) {
    $slug = $slugBase . '-' . $date;
  }
  $existingSlugs[$slug] = true;

  $mediaType = $parsed['media_type'];
  $mainRelPaths = [];
  $fullRelPath = '';
  $thumbRel = '';
  $posterSource = $mediaType === 'video' ? $parsed['thumbnail_url'] : $parsed['hdurl'];
  $mediaSuffix = $mediaType === 'video' ? 'poster' : 'full';

  if ($posterSource !== '') {
    $fullRelPath = apod_local_full_path($date, $posterSource);
    if ($mediaType === 'video') {
      $fullRelPath = str_replace('-full.', '-poster.', $fullRelPath);
    }
    $fullAbsPath = $root . '/' . $fullRelPath;
    apod_download_file($posterSource, $fullAbsPath);

    foreach ([1200, 980, 640, 440] as $width) {
      $rel = "images/main/{$width}/apod-{$date}-{$mediaSuffix}.webp";
      apod_convert_image($fullAbsPath, $root . '/' . $rel, $width, 82);
      $mainRelPaths[(string)$width] = $basePath . '/' . $rel;
    }

    $thumbRel = "thumbs/{$date}.webp";
    apod_convert_image($fullAbsPath, $root . '/' . $thumbRel, 480, 78);
  }

  $raw = [
    'copyright' => $parsed['copyright'],
    'date' => $date,
    'explanation' => $parsed['explanation'],
    'hdurl' => $parsed['hdurl'],
    'media_type' => $mediaType,
    'service_version' => 'v1',
    'title' => $parsed['title'],
    'url' => $parsed['url'],
    'thumbnail_url' => $parsed['thumbnail_url'],
    'source_url' => $pageUrl,
    'concepts' => $concepts,
  ];

  $local = [
    'copyright' => $parsed['copyright'],
    'date' => $date,
    'explanation' => $parsed['explanation'],
    'media_type' => $mediaType,
    'service_version' => 'v1',
    'title' => $parsed['title'],
    'concepts' => $concepts,
    'slug' => $slug,
    'source_url' => $pageUrl,
  ];

  if ($mediaType === 'video') {
    $local['url'] = $parsed['url'];
    $local['url_video'] = $parsed['url'];
    $local['thumbnail_url'] = $parsed['thumbnail_url'];
  } else {
    $local['url_full'] = $basePath . '/' . $fullRelPath;
  }

  if ($thumbRel !== '') {
    $local['url_thumb'] = $basePath . '/' . $thumbRel;
  }
  if ($mainRelPaths !== []) {
    $local['url_main'] = $mainRelPaths;
  }

  $newRaw[] = $raw;
  $newLocal[] = $local;
}

$newDates = array_fill_keys(array_column($newLocal, 'date'), true);
if ($replaceExisting && $newDates !== []) {
  $rawEntries = array_values(array_filter(
    $rawEntries,
    static fn(array $entry): bool => !isset($newDates[(string)($entry['date'] ?? '')])
  ));
  $localEntries = array_values(array_filter(
    $localEntries,
    static fn(array $entry): bool => !isset($newDates[(string)($entry['date'] ?? '')])
  ));
}

$rawEntries = array_merge($newRaw, $rawEntries);
$localEntries = array_merge($newLocal, $localEntries);
$rawEntries = array_values(array_filter(
  $rawEntries,
  static fn(array $entry): bool => (string)($entry['date'] ?? '') >= $retentionCutoff
));
$localEntries = array_values(array_filter(
  $localEntries,
  static fn(array $entry): bool => (string)($entry['date'] ?? '') >= $retentionCutoff
));
$sortDescending = static function (array $left, array $right): int {
  return strcmp((string)$right['date'], (string)$left['date']);
};
usort($rawEntries, $sortDescending);
usort($localEntries, $sortDescending);

apod_write_json_atomically($rawDataFile . '.previous', $previousRawEntries);
apod_write_json_atomically($localDataFile . '.previous', $previousLocalEntries);
apod_write_json_atomically($rawDataFile, $rawEntries);
apod_write_json_atomically($localDataFile, $localEntries);

fwrite(STDOUT, "Added " . count($newLocal) . " APOD entries from {$startDate} through {$endDate}.\n");
fwrite(STDOUT, "Retained metadata from {$retentionCutoff} forward ({$retentionYears}-year rolling window).\n");
fwrite(STDOUT, "Generated media outside the metadata window is not deleted automatically.\n");
if ($skipped !== []) {
  fwrite(STDOUT, "Skipped unsupported media dates: " . implode(', ', $skipped) . "\n");
}
