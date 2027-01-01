<?php

declare(strict_types=1);

/**
 * WAVE injects a Trusted Types policy named `forceInner`, but its sidebar also
 * writes plain strings to protected DOM sinks. Direct local audit responses
 * therefore permit the WAVE policy without enabling sink enforcement.
 *
 * @param array<string, mixed> $server
 * @return list<string>
 */
function apod_trusted_types_directives(array $server): array
{
  $hostHeader = strtolower(trim((string)($server['HTTP_HOST'] ?? '')));
  $host = parse_url('http://' . $hostHeader, PHP_URL_HOST);
  $remoteAddress = (string)($server['REMOTE_ADDR'] ?? '');
  $loopbackHosts = ['localhost', '127.0.0.1', '::1'];

  $isDirectLoopback = is_string($host)
    && in_array($host, $loopbackHosts, true)
    && in_array($remoteAddress, ['127.0.0.1', '::1'], true);

  if ($isDirectLoopback) {
    return ['trusted-types apod forceInner'];
  }

  return [
    "require-trusted-types-for 'script'",
    'trusted-types apod',
  ];
}

function apod_send_security_headers(): string
{
  try {
    $nonce = base64_encode(random_bytes(18));
  } catch (Throwable) {
    $nonce = base64_encode(hash('sha256', __FILE__ . microtime(true), true));
  }

  if (headers_sent()) {
    return $nonce;
  }

  header_remove('X-Powered-By');

  $reportPath = APOD_BASE_PATH . '/csp-report';
  $policyDirectives = [
    "default-src 'self'",
    "script-src 'self' 'nonce-{$nonce}' 'strict-dynamic'",
    "style-src 'self'",
    "img-src 'self' data: https://img.youtube.com",
    "font-src 'self'",
    "media-src 'self' https://apod.nasa.gov",
    "frame-src https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://apod.nasa.gov",
    "connect-src 'self'",
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
    "frame-ancestors 'none'",
    ...apod_trusted_types_directives($_SERVER),
    'report-uri ' . $reportPath,
    'report-to apod-csp',
  ];

  if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    $policyDirectives[] = 'upgrade-insecure-requests';
  }

  $policy = implode('; ', $policyDirectives);
  header('Reporting-Endpoints: apod-csp="' . $reportPath . '"');
  header('Content-Security-Policy: ' . $policy);

  return $nonce;
}

function apod_csp_report_blocked_origin(string $blockedUrl): string
{
  if (in_array($blockedUrl, ['', 'inline', 'eval', 'self'], true)) {
    return $blockedUrl;
  }

  $parts = parse_url($blockedUrl);
  $scheme = strtolower((string)($parts['scheme'] ?? ''));
  $host = strtolower((string)($parts['host'] ?? ''));

  if (!in_array($scheme, ['http', 'https', 'data', 'blob'], true)) {
    return 'other';
  }

  if ($host === '') {
    return $scheme . ':';
  }

  return $scheme . '://' . substr($host, 0, 190);
}

function apod_receive_csp_report(): never
{
  header('Cache-Control: no-store');
  header('Content-Type: application/json; charset=UTF-8');

  $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
  if ($method !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo '{"error":"Method not allowed"}';
    exit;
  }

  $contentLength = filter_var(
    $_SERVER['CONTENT_LENGTH'] ?? 0,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0, 'max_range' => 32768]]
  );
  if ($contentLength === false) {
    http_response_code(413);
    echo '{"error":"Report too large"}';
    exit;
  }

  $body = file_get_contents('php://input', false, null, 0, 32768);
  $decoded = is_string($body) ? json_decode($body, true) : null;
  if (!is_array($decoded)) {
    http_response_code(400);
    echo '{"error":"Invalid report"}';
    exit;
  }

  $report = is_array($decoded['csp-report'] ?? null)
    ? $decoded['csp-report']
    : $decoded;
  if (array_is_list($report)) {
    $firstReport = $report[0] ?? [];
    $report = is_array($firstReport['body'] ?? null) ? $firstReport['body'] : $firstReport;
  }

  $directive = preg_replace(
    '/[^a-z0-9-]/',
    '',
    strtolower((string)($report['effective-directive'] ?? $report['effectiveDirective'] ?? 'unknown'))
  );
  $blockedUrl = (string)($report['blocked-uri'] ?? $report['blockedURL'] ?? '');
  $blockedOrigin = apod_csp_report_blocked_origin($blockedUrl);

  error_log(
    'APOD CSP violation: directive=' . ($directive !== '' ? $directive : 'unknown') .
    ' blocked=' . $blockedOrigin
  );

  http_response_code(204);
  exit;
}
