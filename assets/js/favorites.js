'use strict';

(() => {
  const storageKey = 'apod:favorites:v1';
  const slugPattern = /^[a-z0-9-]{1,180}$/;
  const cards = Array.from(document.querySelectorAll('[data-favorite-card]'));
  const loading = document.querySelector('[data-favorites-loading]');
  const empty = document.querySelector('[data-favorites-empty]');
  const clearButton = document.querySelector('[data-clear-favorites]');
  const status = document.querySelector('[data-favorites-status]');

  if (!(loading instanceof HTMLElement) ||
      !(empty instanceof HTMLElement) ||
      !(clearButton instanceof HTMLButtonElement) ||
      !(status instanceof HTMLElement)) {
    return;
  }

  const readFavorites = () => {
    try {
      const parsedValue = JSON.parse(window.localStorage.getItem(storageKey) ?? '[]');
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

  const renderFavorites = () => {
    const favorites = new Set(readFavorites());
    let visibleCount = 0;

    cards.forEach((card) => {
      const slug = card.dataset.entrySlug ?? '';
      const image = card.querySelector('[data-favorite-image]');
      const shouldShow = slugPattern.test(slug) && favorites.has(slug);

      card.hidden = !shouldShow;
      if (!shouldShow) {
        return;
      }

      visibleCount += 1;
      if (image instanceof HTMLImageElement) {
        const imageUrl = image.dataset.favoriteImage ?? '';
        if (imageUrl.startsWith('/')) {
          image.loading = 'eager';
          image.src = imageUrl;
        }
      }
    });

    loading.hidden = true;
    empty.hidden = visibleCount !== 0;
    clearButton.hidden = visibleCount === 0;
    status.textContent = visibleCount === 1
      ? 'Showing 1 favorite.'
      : `Showing ${visibleCount} favorites.`;
  };

  clearButton.addEventListener('click', () => {
    try {
      window.localStorage.removeItem(storageKey);
    } catch {
      status.textContent = 'Favorites could not be cleared in this browser.';
      return;
    }

    renderFavorites();
    status.textContent = 'Favorites cleared from this browser.';
  });

  renderFavorites();
  window.addEventListener('storage', renderFavorites);
})();
