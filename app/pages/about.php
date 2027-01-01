<?php

declare(strict_types=1);

$apodData = is_array($apodData ?? null) ? $apodData : [];
$entryCount = count($apodData);
$videoCount = count(array_filter(
  $apodData,
  static fn(array $item): bool => apod_media_type($item) === 'video'
));
$imageCount = $entryCount - $videoCount;
$newestDate = (string)($apodData[0]['date'] ?? '');
$oldestDate = (string)($apodData[$entryCount - 1]['date'] ?? '');
$rateLimitActive = getenv('APOD_RATE_LIMIT_ACTIVE') === '1';
?>

<article class="case-study">
  <header class="case-study-hero">
    <p class="eyebrow">Frontend case study</p>
    <h1>A quieter way to explore the universe.</h1>
    <p class="case-study-lede">APOD, Reimagined preserves the daily image and expert explanation while making the experience faster to scan, easier to navigate, and more comfortable to use across devices.</p>
    <div class="case-study-links">
      <a class="button button-primary" href="<?= APOD_BASE_PATH ?>/">View today’s discovery</a>
      <a class="button" href="https://apod.nasa.gov/apod/archivepix.html" target="_blank" rel="noopener noreferrer">Visit the original APOD archive</a>
    </div>
  </header>

  <section class="case-study-stats" aria-label="Current archive statistics">
    <div><strong><?= $entryCount ?></strong><span>Curated entries</span></div>
    <div><strong><?= $imageCount ?></strong><span>Image stories</span></div>
    <div><strong><?= $videoCount ?></strong><span>Video stories</span></div>
    <div><strong>3 years</strong><span>Rolling archive target</span></div>
  </section>

  <section class="case-study-section" aria-labelledby="design-title">
    <div class="case-study-heading">
      <p class="eyebrow">Design direction</p>
      <h2 id="design-title">Lead with wonder, then add context.</h2>
    </div>
    <div class="case-study-grid">
      <article class="case-study-card">
        <span>01</span>
        <h3>Image first</h3>
        <p>The daily media occupies the opening view. The explanation follows in a restrained reading layout, so context supports the image instead of delaying it.</p>
      </article>
      <article class="case-study-card">
        <span>02</span>
        <h3>Progressive viewing</h3>
        <p>Every image is a direct link to its full-size source. Supporting browsers enhance that link with a keyboard-operated dialog and four useful zoom levels.</p>
      </article>
      <article class="case-study-card">
        <span>03</span>
        <h3>Private convenience</h3>
        <p>Favorites store only entry slugs in the current browser. Sharing uses the device share sheet when available and otherwise copies the canonical entry link.</p>
      </article>
      <article class="case-study-card">
        <span>04</span>
        <h3>Intentional video</h3>
        <p>Third-party players are not loaded with the page. A poster and native button appear first; the approved video host is contacted only after activation.</p>
      </article>
    </div>
  </section>

  <section class="case-study-section case-study-split" aria-labelledby="performance-title">
    <div class="case-study-heading">
      <p class="eyebrow">Performance architecture</p>
      <h2 id="performance-title">Useful before JavaScript arrives.</h2>
    </div>
    <div class="case-study-copy">
      <p>PHP renders the daily story, archive results, navigation, pagination, metadata, and image links on the server. The browser receives meaningful HTML immediately instead of waiting for a client application to construct the page.</p>
      <ul class="case-study-list">
        <li>Responsive WebP derivatives reduce image transfer size.</li>
        <li>The leading image and primary fonts are preloaded.</li>
        <li>Archive images use native lazy loading.</li>
        <li>Fonts and interface assets are self-hosted and versioned.</li>
        <li>Viewer, video, favorite, and sharing scripts load only where needed.</li>
      </ul>
    </div>
  </section>

  <section class="case-study-section" aria-labelledby="security-title">
    <div class="case-study-heading">
      <p class="eyebrow">Security and privacy</p>
      <h2 id="security-title">A deliberately small public surface.</h2>
    </div>
    <div class="case-study-security">
      <article>
        <p class="case-study-status">In this build</p>
        <h3>Application safeguards</h3>
        <ul class="case-study-list">
          <li>No database, accounts, content-mutation endpoints, analytics, or advertising trackers.</li>
          <li>Known routes and stored slugs are validated before template selection.</li>
          <li>Data-derived text and attributes are escaped before output.</li>
          <li>JSON, application files, utility scripts, hidden files, and directory listings are blocked from public access.</li>
          <li>Video embeds require HTTPS and an explicit NASA, YouTube, or Vimeo host allowlist.</li>
          <li>Clickjacking, MIME sniffing, opener access, referrer leakage, and unnecessary browser permissions are restricted with response headers.</li>
          <li>A nonce-aware CSP, strict script loading, and Trusted Types are enforced. Violation reports retain only the directive and blocked origin in the server security log.</li>
        </ul>
      </article>
      <article>
        <p class="case-study-status<?= $rateLimitActive ? '' : ' case-study-status-pending' ?>"><?= $rateLimitActive ? 'Active at the edge' : 'Public launch gate' ?></p>
        <h3>Rate limiting belongs at the edge</h3>
        <p>Request throttling is intentionally not implemented with application-level IP files. That would add privacy-sensitive state and remain easier to exhaust during an attack.</p>
        <?php if ($rateLimitActive): ?>
          <p>The public server applies short burst and sustained request windows before PHP runs, returns <code>429 Too Many Requests</code> when a client exceeds them, and avoids storing client identifiers in the application or its privacy-minimized access log.</p>
        <?php else: ?>
          <p>The public deployment should apply per-client burst and sustained request limits at its reverse proxy or web server, return <code>429 Too Many Requests</code>, exclude normal static-asset delivery where appropriate, and log only enough information to tune false positives. Those rules must be load-tested before this case study describes rate limiting as active.</p>
        <?php endif; ?>
      </article>
    </div>
  </section>

  <section class="case-study-section case-study-split" aria-labelledby="accessibility-title">
    <div class="case-study-heading">
      <p class="eyebrow">Inclusive interaction</p>
      <h2 id="accessibility-title">Native controls and resilient paths.</h2>
    </div>
    <div class="case-study-copy">
      <p>Navigation, actions, disclosures, and dialogs use native elements. The essential reading experience works without JavaScript; scripts add zoom, video activation, favorites, and sharing without replacing the underlying content.</p>
      <ul class="case-study-list">
        <li>Visible focus indicators and 44-pixel minimum action targets.</li>
        <li>Keyboard zoom shortcuts and focus restoration through the native dialog.</li>
        <li>Live status announcements for favorite and sharing results.</li>
        <li>Reduced-motion and forced-colors accommodations.</li>
        <li>Decorative archive thumbnails use empty alt text while primary media retains its title.</li>
      </ul>
    </div>
  </section>

  <aside class="case-study-note" aria-labelledby="scope-title">
    <div>
      <p class="eyebrow">Scope and attribution</p>
      <h2 id="scope-title">A reimagining, not a replacement.</h2>
    </div>
    <div>
      <p>The current local collection runs from <time datetime="<?= apod_h($oldestDate) ?>"><?= apod_h(apod_format_date($oldestDate)) ?></time> through <time datetime="<?= apod_h($newestDate) ?>"><?= apod_h(apod_format_date($newestDate)) ?></time>. It intentionally keeps a few recent years rather than reproducing APOD’s complete archive.</p>
      <p>APOD text and imagery remain credited to their respective authors and creators. NASA material may be reusable under NASA’s media guidelines, while third-party works can have separate restrictions. Downloading an image through this interface does not change those rights.</p>
      <p>This independent portfolio case study is not affiliated with or endorsed by NASA.</p>
    </div>
  </aside>
</article>
