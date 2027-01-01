#!/usr/bin/php
<?php

declare(strict_types=1);

const APOD_RATE_BURST_WINDOW_SECONDS = 10.0;
const APOD_RATE_BURST_REQUESTS = 30;
const APOD_RATE_SUSTAINED_WINDOW_SECONDS = 60.0;
const APOD_RATE_SUSTAINED_REQUESTS = 120;
const APOD_RATE_MAX_CLIENTS = 10000;

final class ApodRateClientState
{
  /** @var list<float> */
  public array $burst = [];

  /** @var list<float> */
  public array $sustained = [];

  public function __construct(public float $lastSeen)
  {
  }
}

/**
 * @param array<string, ApodRateClientState> $clients
 * @param-out array<string, ApodRateClientState> $clients
 */
function apod_rate_limit_decision(array &$clients, string $clientAddress, float $now): string
{
  if (filter_var($clientAddress, FILTER_VALIDATE_IP) === false) {
    return 'allow';
  }

  $clientKey = hash('sha256', $clientAddress);
  if (!isset($clients[$clientKey]) && count($clients) >= APOD_RATE_MAX_CLIENTS) {
    // Fail open and shed tracking state instead of allowing address churn to exhaust memory.
    $clients = [];
  }

  $client = $clients[$clientKey] ?? new ApodRateClientState($now);
  $client->burst = array_values(array_filter(
    $client->burst,
    static fn(float $timestamp): bool => $timestamp >= $now - APOD_RATE_BURST_WINDOW_SECONDS
  ));
  $client->sustained = array_values(array_filter(
    $client->sustained,
    static fn(float $timestamp): bool => $timestamp >= $now - APOD_RATE_SUSTAINED_WINDOW_SECONDS
  ));
  $client->burst[] = $now;
  $client->sustained[] = $now;
  $client->lastSeen = $now;
  $clients[$clientKey] = $client;

  if (count($client->burst) > APOD_RATE_BURST_REQUESTS ||
      count($client->sustained) > APOD_RATE_SUSTAINED_REQUESTS) {
    return 'deny';
  }

  return 'allow';
}

/**
 * @param array<string, ApodRateClientState> $clients
 * @param-out array<string, ApodRateClientState> $clients
 */
function apod_rate_limit_prune(array &$clients, float $now): void
{
  $retentionCutoff = $now - (APOD_RATE_SUSTAINED_WINDOW_SECONDS * 2);
  $clients = array_filter(
    $clients,
    static fn(ApodRateClientState $client): bool => $client->lastSeen >= $retentionCutoff
  );
}

if (defined('APOD_RATE_LIMITER_LIBRARY_ONLY')) {
  return;
}

set_time_limit(0);
ob_implicit_flush(true);

$clients = [];
$requestCount = 0;

while (($line = fgets(STDIN)) !== false) {
  $clientAddress = trim($line);
  $now = hrtime(true) / 1_000_000_000;
  $decision = apod_rate_limit_decision($clients, $clientAddress, $now);
  fwrite(STDOUT, $decision . "\n");
  fflush(STDOUT);

  $requestCount++;
  if ($requestCount % 256 === 0) {
    apod_rate_limit_prune($clients, $now);
  }
}
