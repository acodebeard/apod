<?php

declare(strict_types=1);

function apod_slugify(string $text): string
{
  // Keep generated paths within the route and Favorites character set.
  if (class_exists(Normalizer::class)) {
    $text = Normalizer::normalize($text, Normalizer::FORM_D) ?: $text;
  }
  $slug = preg_replace('/[^a-z0-9\s-]/u', '', strtolower($text)) ?? '';
  $slug = preg_replace('/[\s-]+/u', '-', $slug) ?? '';

  return trim(substr(trim($slug, '-'), 0, 180), '-') ?: 'untitled';
}
