'use strict';

document.querySelectorAll('[data-apod-viewer]').forEach((viewer) => {
  const trigger = viewer.querySelector('[data-viewer-open]');
  const dialog = viewer.querySelector('[data-viewer-dialog]');
  const image = viewer.querySelector('[data-viewer-image]');
  const closeButton = viewer.querySelector('[data-viewer-close]');
  const zoomOutButton = viewer.querySelector('[data-viewer-zoom-out]');
  const zoomInButton = viewer.querySelector('[data-viewer-zoom-in]');
  const resetButton = viewer.querySelector('[data-viewer-reset]');
  const status = viewer.querySelector('[data-viewer-status]');

  if (!(trigger instanceof HTMLAnchorElement) ||
      typeof HTMLDialogElement === 'undefined' ||
      !(dialog instanceof HTMLDialogElement) ||
      !(image instanceof HTMLImageElement) ||
      !(closeButton instanceof HTMLButtonElement) ||
      !(zoomOutButton instanceof HTMLButtonElement) ||
      !(zoomInButton instanceof HTMLButtonElement) ||
      !(resetButton instanceof HTMLButtonElement) ||
      !(status instanceof HTMLElement) ||
      typeof dialog.showModal !== 'function') {
    return;
  }

  const zoomLevels = [1, 2, 3, 4];
  let zoomIndex = 0;

  const updateZoom = () => {
    const zoom = zoomLevels[zoomIndex];
    const percentage = `${zoom * 100}%`;

    dialog.dataset.zoom = String(zoom);
    resetButton.textContent = percentage;
    status.textContent = `Zoom ${percentage}`;
    zoomOutButton.disabled = zoomIndex === 0;
    zoomInButton.disabled = zoomIndex === zoomLevels.length - 1;
  };

  const resetViewer = () => {
    zoomIndex = 0;
    updateZoom();
    image.removeAttribute('src');
    image.alt = '';
  };

  trigger.addEventListener('click', (event) => {
    event.preventDefault();
    image.src = trigger.href;
    image.alt = trigger.querySelector('img')?.alt ?? '';
    updateZoom();
    dialog.showModal();
    closeButton.focus();
  });

  closeButton.addEventListener('click', () => dialog.close());

  zoomOutButton.addEventListener('click', () => {
    zoomIndex = Math.max(0, zoomIndex - 1);
    updateZoom();
  });

  zoomInButton.addEventListener('click', () => {
    zoomIndex = Math.min(zoomLevels.length - 1, zoomIndex + 1);
    updateZoom();
  });

  resetButton.addEventListener('click', () => {
    zoomIndex = 0;
    updateZoom();
  });

  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });

  dialog.addEventListener('keydown', (event) => {
    if (event.key === '+' || event.key === '=') {
      event.preventDefault();
      zoomIndex = Math.min(zoomLevels.length - 1, zoomIndex + 1);
      updateZoom();
    }

    if (event.key === '-') {
      event.preventDefault();
      zoomIndex = Math.max(0, zoomIndex - 1);
      updateZoom();
    }

    if (event.key === '0') {
      event.preventDefault();
      zoomIndex = 0;
      updateZoom();
    }
  });

  dialog.addEventListener('close', resetViewer);
});
