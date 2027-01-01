<?php

declare(strict_types=1);

function apod_normalize_base_path(string $path): string
{
  $path = trim(str_replace('\\', '/', $path));
  if ($path === '' || $path === '/' || $path === '.') {
    return '';
  }

  $path = '/' . trim($path, '/');
  if (preg_match('#^/(?:[a-zA-Z0-9._~-]+/)*[a-zA-Z0-9._~-]+$#', $path) !== 1) {
    return '';
  }

  return $path;
}

/**
 * @param array<string, mixed> $server
 */
function apod_detect_base_path(array $server): string
{
  $configuredPath = getenv('APOD_BASE_PATH');
  if (is_string($configuredPath) && trim($configuredPath) !== '') {
    return apod_normalize_base_path($configuredPath);
  }

  $scriptName = is_string($server['SCRIPT_NAME'] ?? null)
    ? $server['SCRIPT_NAME']
    : '/index.php';

  return apod_normalize_base_path(dirname($scriptName));
}
