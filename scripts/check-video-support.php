#!/usr/bin/env php
<?php

declare(strict_types=1);

define('APOD_ROOT', dirname(__DIR__));
define('APOD_APP', APOD_ROOT . '/app');
define('APOD_BASE_PATH', '/apod');

require_once APOD_APP . '/includes/media.php';

function assert_contains(string $needle, string $haystack, string $message): void
{
    if (!str_contains($haystack, $needle)) {
        fwrite(STDERR, "FAIL: {$message}\nMissing: {$needle}\n");
        exit(1);
    }
}

function assert_not_contains(string $needle, string $haystack, string $message): void
{
    if (str_contains($haystack, $needle)) {
        fwrite(STDERR, "FAIL: {$message}\nUnexpected: {$needle}\n");
        exit(1);
    }
}

function assert_iframe_has_no_src(string $html, string $message): void
{
    if (preg_match('/<iframe\b[^>]*\ssrc\s*=/i', $html) === 1) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

$videoEntry = [
    'date' => '2025-01-05',
    'title' => 'Rocket Launch as Seen from the International Space Station',
    'slug' => 'rocket-launch-as-seen-from-the-international-space-station',
    'media_type' => 'video',
    'url' => 'https://www.youtube.com/embed/B1R3dTdcpSU?rel=0',
    'thumbnail_url' => 'https://img.youtube.com/vi/B1R3dTdcpSU/0.jpg',
    'url_thumb' => '/apod/assets/img/stars.webp',
    'url_main' => ['980' => '/apod/assets/img/stars.png'],
];

$imageEntry = [
    'date' => '2025-07-11',
    'title' => 'The Veins of Heaven',
    'slug' => 'the-veins-of-heaven',
    'media_type' => 'image',
    // Use a tracked image distinct from the stars.webp fallback in source-only checkouts.
    'url_full' => '/apod/assets/img/stars.png',
    'url_thumb' => '/apod/assets/img/stars.webp',
    'url_main' => ['640' => '/apod/assets/img/stars.webp'],
];

$blockedVideoEntry = $videoEntry;
$blockedVideoEntry['url'] = 'http://evil.example/embed';
$blockedVideoEntry['url_video'] = 'javascript:alert(1)';

$directVideoEntry = $videoEntry;
$directVideoEntry['title'] = 'Direct NASA Video';
$directVideoEntry['slug'] = 'direct-nasa-video';
$directVideoEntry['url'] = 'https://apod.nasa.gov/apod/image/2608/example.mp4';

$videoHtml = apod_render_media($videoEntry);
assert_contains('data-apod-video', $videoHtml, 'Video entries render the video component wrapper.');
assert_contains('src="/apod/assets/img/stars.png"', $videoHtml, 'A local poster takes priority over the thumbnail.');
assert_not_contains('img.youtube.com', $videoHtml, 'A local poster avoids third-party thumbnail requests.');
assert_contains('data-src="https://www.youtube.com/embed/B1R3dTdcpSU?rel=0"', $videoHtml, 'Video embed URL is stored in data-src.');
assert_iframe_has_no_src($videoHtml, 'Video iframe does not load third-party source initially.');
assert_contains('Load video player', $videoHtml, 'Video entries expose an activation control.');
assert_contains('aria-expanded="false"', $videoHtml, 'Video activation control exposes collapsed state.');
assert_contains('<iframe', $videoHtml, 'Video entries include an iframe placeholder.');
assert_not_contains('data-apod-viewer', $videoHtml, 'Video entries do not use image viewer markup.');

foreach (['youtube.com', 'youtube-nocookie.com'] as $host) {
    $bareHostEntry = $videoEntry;
    $bareHostEntry['url'] = "https://{$host}/embed/MT8tg5b3b8E?rel=0";
    assert_contains('data-src="https://www.' . $host . '/embed/MT8tg5b3b8E?rel=0"', apod_render_media($bareHostEntry), 'YouTube embeds use CSP-approved frame origins.');
}

$blockedVideoHtml = apod_render_media($blockedVideoEntry);
assert_not_contains('<iframe', $blockedVideoHtml, 'Blocked video URLs do not render iframe placeholders.');
assert_not_contains('javascript:alert', $blockedVideoHtml, 'Blocked video URLs are not exposed in markup.');

$imageHtml = apod_render_media($imageEntry);
assert_contains('data-apod-viewer', $imageHtml, 'Image entries retain progressive image viewer markup.');
assert_contains('href="/apod/assets/img/stars.png"', $imageHtml, 'Image entries retain a direct full-size image link.');
assert_contains('aria-haspopup="dialog"', $imageHtml, 'Image entries expose the enhanced viewer relationship.');
assert_not_contains('data-apod-video', $imageHtml, 'Image entries do not render video wrappers.');

$directVideoHtml = apod_render_media($directVideoEntry);
assert_contains('<video', $directVideoHtml, 'Direct video files use the native video player.');
assert_contains('data-src="https://apod.nasa.gov/apod/image/2608/example.mp4"', $directVideoHtml, 'Direct video files are lazy loaded from their approved source.');
assert_contains('controls', $directVideoHtml, 'Direct video files expose native playback controls.');
assert_not_contains('<iframe', $directVideoHtml, 'Direct video files are not framed.');

$directVideoPreviewHtml = apod_render_video_preview($directVideoEntry, '/apod/image/direct-nasa-video');
assert_contains('href="/apod/image/direct-nasa-video"', $directVideoPreviewHtml, 'Video previews link to the entry detail page.');
assert_contains('View video', $directVideoPreviewHtml, 'Video previews explain that the linked entry is a video.');
assert_not_contains('data-apod-video-load', $directVideoPreviewHtml, 'Video previews do not expose an inline playback control.');
assert_not_contains('<video', $directVideoPreviewHtml, 'Video previews do not embed native players.');
assert_not_contains('<iframe', $directVideoPreviewHtml, 'Video previews do not embed framed players.');

$refinedCss = (string) file_get_contents(APOD_ROOT . '/assets/css/refined.css');
if (preg_match('/\.apod-video-poster\s*\{[^}]*display:\s*block;[^}]*width:\s*100%;/s', $refinedCss) !== 1) {
    fwrite(STDERR, "FAIL: Video poster must be a block-level containing box for its centered overlay.\n");
    exit(1);
}

if (preg_match('/\.apod-viewer\s*\{[^}]*position:\s*fixed;[^}]*top:\s*var\(--apod-viewer-viewport-top,[^}]*width:\s*100dvw;[^}]*height:\s*100dvh;[^}]*margin:\s*0;/s', $refinedCss) !== 1) {
    fwrite(STDERR, "FAIL: Mobile image viewer must be anchored to the dynamic visual viewport.\n");
    exit(1);
}

if (preg_match('/\.apod-viewer-stage\s*\{[^}]*touch-action:\s*none;/s', $refinedCss) !== 1) {
    fwrite(STDERR, "FAIL: Image viewer stage must contain touch gestures without disabling page zoom globally.\n");
    exit(1);
}

$viewerJs = (string) file_get_contents(APOD_ROOT . '/assets/js/viewer.js');
assert_contains('window.visualViewport', $viewerJs, 'Image viewer detects the visual viewport.');
assert_contains("visualViewport.addEventListener('resize', syncVisualViewport)", $viewerJs, 'Image viewer follows visual viewport resizes.');
assert_contains("visualViewport.addEventListener('scroll', syncVisualViewport)", $viewerJs, 'Image viewer follows visual viewport movement.');
assert_contains("--apod-viewer-viewport-top", $viewerJs, 'Image viewer supplies the visible viewport offset to CSS.');
assert_contains("--apod-viewer-viewport-height", $viewerJs, 'Image viewer supplies the visible viewport height to CSS.');
assert_contains('const activePointers = new Map()', $viewerJs, 'Image viewer tracks multiple touch pointers.');
assert_contains('currentPinchDistance', $viewerJs, 'Image viewer converts pinch distance into image zoom steps.');

fwrite(STDOUT, "Video support check passed.\n");
