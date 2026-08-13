'use strict';

(() => {
  const storageKey = 'apod:favorites:v1';
  const slugPattern = /^[a-z0-9-]{1,180}$/;

  const readFavorites = () => {
    try {
      const storedValue = window.localStorage.getItem(storageKey);
      if (storedValue === null) {
        return [];
      }

      const parsedValue = JSON.parse(storedValue);
      if (!Array.isArray(parsedValue)) {
        return [];
      }

      return parsedValue
        .filter((slug) => typeof slug === 'string' && slugPattern.test(slug))
        .slice(0, 200);
    } catch {
      return [];
    }
  };

  const writeFavorites = (favorites) => {
    try {
      window.localStorage.setItem(storageKey, JSON.stringify(favorites));
      return true;
    } catch {
      return false;
    }
  };

  const copyText = async (value, fallbackLabel, fallbackField) => {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      try {
        await navigator.clipboard.writeText(value);
        return true;
      } catch {
        // Continue to the visible, selectable fallback.
      }
    }

    fallbackLabel.hidden = false;
    fallbackField.value = value;
    fallbackField.focus();
    fallbackField.select();
    const copied = document.execCommand('copy');
    return copied;
  };

  const toolGroups = Array.from(document.querySelectorAll('[data-entry-tools]'));

  const updateFavoriteButtons = () => {
    const favorites = new Set(readFavorites());

    toolGroups.forEach((tools) => {
      const button = tools.querySelector('[data-favorite-toggle]');
      const label = tools.querySelector('[data-favorite-label]');
      const icon = button?.querySelector('.entry-tool-icon');
      const slug = tools.dataset.entrySlug ?? '';

      if (!(button instanceof HTMLButtonElement) ||
          !(label instanceof HTMLElement) ||
          !(icon instanceof HTMLElement) ||
          !slugPattern.test(slug)) {
        return;
      }

      const isFavorite = favorites.has(slug);
      button.hidden = false;
      button.setAttribute('aria-pressed', String(isFavorite));
      label.textContent = isFavorite ? 'Favorited' : 'Favorite';
      icon.textContent = isFavorite ? '★' : '☆';
    });
  };

  toolGroups.forEach((tools) => {
    const favoriteButton = tools.querySelector('[data-favorite-toggle]');
    const shareButton = tools.querySelector('[data-share-entry]');
    const status = tools.querySelector('[data-entry-tools-status]');
    const fallbackLabel = tools.querySelector('[data-share-fallback]');
    const fallbackField = fallbackLabel?.querySelector('input');
    const slug = tools.dataset.entrySlug ?? '';
    const title = tools.dataset.entryTitle ?? 'Astronomy Picture of the Day';
    const relativeShareUrl = tools.dataset.shareUrl ?? '';

    if (!(status instanceof HTMLElement) || !slugPattern.test(slug)) {
      return;
    }

    if (favoriteButton instanceof HTMLButtonElement) {
      favoriteButton.addEventListener('click', () => {
        const favorites = new Set(readFavorites());
        const willFavorite = !favorites.has(slug);

        if (willFavorite) {
          favorites.add(slug);
        } else {
          favorites.delete(slug);
        }

        if (!writeFavorites(Array.from(favorites).slice(0, 200))) {
          status.textContent = 'Favorites are unavailable in this browser.';
          return;
        }

        updateFavoriteButtons();
        status.textContent = willFavorite
          ? 'Saved to favorites in this browser.'
          : 'Removed from favorites in this browser.';
      });
    }

    if (shareButton instanceof HTMLButtonElement &&
        fallbackLabel instanceof HTMLLabelElement &&
        fallbackField instanceof HTMLInputElement &&
        relativeShareUrl.startsWith('/')) {
      shareButton.hidden = false;
      shareButton.addEventListener('click', async () => {
        const shareUrl = new URL(relativeShareUrl, window.location.origin).href;
        fallbackLabel.hidden = true;

        try {
          if (typeof navigator.share === 'function') {
            await navigator.share({title, url: shareUrl});
            status.textContent = 'Share options opened.';
            return;
          }

          const copied = await copyText(shareUrl, fallbackLabel, fallbackField);
          fallbackLabel.hidden = copied;
          status.textContent = copied
            ? 'Link copied to the clipboard.'
            : 'Automatic copying is unavailable. Copy the selected link below.';
        } catch (error) {
          if (error instanceof DOMException && error.name === 'AbortError') {
            status.textContent = 'Sharing canceled.';
            return;
          }

          fallbackLabel.hidden = false;
          fallbackField.value = shareUrl;
          fallbackField.focus();
          fallbackField.select();
          status.textContent = 'Automatic sharing is unavailable. Copy the selected link below.';
        }
      });
    }
  });

  updateFavoriteButtons();
  window.addEventListener('storage', updateFavoriteButtons);
})();
