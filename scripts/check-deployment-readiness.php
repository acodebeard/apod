<?php

declare(strict_types=1);

defined('APOD_ROOT') || define('APOD_ROOT', dirname(__DIR__));
defined('APOD_APP') || define('APOD_APP', APOD_ROOT . '/app');
defined('APOD_DATA_FILE') || define('APOD_DATA_FILE', APOD_ROOT . '/data/apod.local.json');
defined('APOD_BASE_PATH') || define('APOD_BASE_PATH', '');

require_once APOD_APP . '/includes/paths.php';
require_once APOD_APP . '/includes/assets.php';
require_once APOD_APP . '/includes/media.php';
require_once APOD_APP . '/includes/security.php';

function assert_deployment_value(mixed $actual, mixed $expected, string $message): void
{
  if ($actual !== $expected) {
    fwrite(STDERR, $message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
    exit(1);
  }
}

assert_deployment_value(apod_normalize_base_path('/apod/'), '/apod', 'Subdirectory paths normalize consistently.');
assert_deployment_value(apod_normalize_base_path('/'), '', 'The production host root normalizes to an empty base path.');
assert_deployment_value(apod_normalize_base_path('/unsafe path'), '', 'Unsafe base paths are rejected.');

putenv('APOD_BASE_PATH');
assert_deployment_value(
  apod_detect_base_path(['SCRIPT_NAME' => '/apod/index.php']),
  '/apod',
  'The local front controller detects its subdirectory.'
);
assert_deployment_value(
  apod_detect_base_path(['SCRIPT_NAME' => '/index.php']),
  '',
  'The production front controller detects a host-root deployment.'
);

assert_deployment_value(
  apod_valid_image_url('/apod/assets/img/stars.webp'),
  '/assets/img/stars.webp',
  'Legacy catalog paths are rebased at the production host root.'
);
assert_deployment_value(
  apod_public_asset_relative_path('//example.com/assets/img/stars.webp'),
  null,
  'Protocol-relative external URLs are not mistaken for local assets.'
);
assert_deployment_value(
  apod_asset_url('assets/img/stars.webp'),
  '/assets/img/stars.webp?v=' . filemtime(APOD_ROOT . '/assets/img/stars.webp'),
  'Versioned assets resolve at the production host root.'
);
assert_deployment_value(
  apod_csp_report_blocked_origin('https://example.com/private/path?token=secret'),
  'https://example.com',
  'CSP logging discards paths and query strings.'
);
assert_deployment_value(
  apod_csp_report_blocked_origin('javascript:alert(1)'),
  'other',
  'Unexpected CSP report schemes are reduced to a generic value.'
);
assert_deployment_value(
  apod_trusted_types_directives([
    'HTTP_HOST' => 'localhost',
    'REMOTE_ADDR' => '127.0.0.1',
  ]),
  ['trusted-types apod forceInner'],
  'Direct local development permits WAVE without enforcing Trusted Types sinks.'
);
assert_deployment_value(
  apod_trusted_types_directives([
    'HTTP_HOST' => 'alanfullbeard.com',
    'REMOTE_ADDR' => '203.0.113.10',
  ]),
  ["require-trusted-types-for 'script'", 'trusted-types apod'],
  'Production enforces Trusted Types with only the reviewed APOD policy.'
);
assert_deployment_value(
  apod_trusted_types_directives([
    'HTTP_HOST' => 'localhost',
    'REMOTE_ADDR' => '203.0.113.10',
  ]),
  ["require-trusted-types-for 'script'", 'trusted-types apod'],
  'A remote request cannot enable WAVE compatibility with a spoofed Host header.'
);

$stylesheetTemplates = (string)file_get_contents(APOD_ROOT . '/index.php')
  . (string)file_get_contents(APOD_APP . '/includes/conditions.php');
assert_deployment_value(
  substr_count($stylesheetTemplates, 'rel="stylesheet"'),
  2,
  'Public routes load the critical font layer and interface stylesheet.'
);
assert_deployment_value(
  str_contains($stylesheetTemplates, "assets/css/critical.min.css"),
  true,
  'The critical font stylesheet loads first.'
);
assert_deployment_value(
  str_contains($stylesheetTemplates, "assets/css/refined.min.css"),
  true,
  'The interface stylesheet is the second public CSS entry point.'
);

fwrite(STDOUT, "Deployment readiness check passed.\n");
