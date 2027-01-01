<?php

declare(strict_types=1);

define('APOD_RATE_LIMITER_LIBRARY_ONLY', true);
ob_start();
require dirname(__DIR__) . '/deploy/libexec/apod-rate-limit.php';
ob_end_clean();

function assert_rate_limit_value(mixed $actual, mixed $expected, string $message): void
{
  if ($actual !== $expected) {
    fwrite(STDERR, $message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
    exit(1);
  }
}

$burstClients = [];
for ($request = 1; $request <= APOD_RATE_BURST_REQUESTS; $request++) {
  assert_rate_limit_value(
    apod_rate_limit_decision($burstClients, '192.0.2.10', 1000.0),
    'allow',
    'Requests inside the burst allowance should pass.'
  );
}
assert_rate_limit_value(
  apod_rate_limit_decision($burstClients, '192.0.2.10', 1000.0),
  'deny',
  'The first request beyond the burst allowance should be denied.'
);
assert_rate_limit_value(
  apod_rate_limit_decision($burstClients, '192.0.2.11', 1000.0),
  'allow',
  'One client must not consume another client’s allowance.'
);
assert_rate_limit_value(
  apod_rate_limit_decision($burstClients, 'not-an-ip-address', 1000.0),
  'allow',
  'Malformed map keys should fail open.'
);

$sustainedClients = [];
$sustainedDecision = 'allow';
for ($request = 0; $request <= APOD_RATE_SUSTAINED_REQUESTS; $request++) {
  $sustainedDecision = apod_rate_limit_decision(
    $sustainedClients,
    '2001:db8::10',
    2000.0 + ($request * 0.5)
  );
}
assert_rate_limit_value(
  $sustainedDecision,
  'deny',
  'The sustained allowance should deny without tripping the shorter burst window.'
);

apod_rate_limit_prune($sustainedClients, 2200.0);
assert_rate_limit_value($sustainedClients, [], 'Inactive client state should be pruned from memory.');

fwrite(STDOUT, "Rate limiter check passed.\n");
