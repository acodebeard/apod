<?php

declare(strict_types=1);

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

  $policy = implode('; ', [
    "default-src 'self'",
    "script-src 'self' 'nonce-{$nonce}'",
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
    "require-trusted-types-for 'script'",
    'trusted-types apod',
  ]);
  header('Content-Security-Policy-Report-Only: ' . $policy);

  return $nonce;
}
