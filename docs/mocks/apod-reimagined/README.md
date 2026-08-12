# APOD mock direction

The canonical visual direction is `apod-mock-refined.html`.

## Direction

- Use a dark, restrained interface so the astronomical imagery remains the brightest and most prominent element.
- Lead with the primary image on Today and story views; do not place marketing or explanatory copy before it.
- Keep page introductions short. Archive search belongs over an image-led discovery panel, and saved imagery should appear immediately after a compact Favorites heading.
- Use Libre Baskerville for editorial titles and Jost for navigation, metadata, controls, and supporting text.
- Favor full-bleed photographs, large thumbnails, quiet borders, and compact controls over decorative interface chrome.
- Preserve text alternatives, visible focus, strong contrast, and explicit control labels. Images must not be the only carrier of meaning or state.
- Use compact case-study infoboxes to pair a visible feature with its reason, implementation approach, and verification or guardrail. Keep these annotations after the demonstrated interface so they do not interrupt the image-first experience.

## Rendering architecture

- Render essential content, archive results, navigation, pagination, forms, and state-bearing controls on the server with PHP.
- Use JavaScript only as progressive enhancement for interactions such as zoom, native sharing, and optional browser-local display preferences.
- The daily image, its story, and archive navigation must remain usable when JavaScript is unavailable.

The Viazen case-study mocks may retain their lighter editorial presentation because they explain the work rather than represent the APOD product itself.
