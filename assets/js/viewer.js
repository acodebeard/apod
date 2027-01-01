'use strict';

document.querySelectorAll('[data-apod-viewer]').forEach((viewer) => {
  const trigger = viewer.querySelector('[data-viewer-open]');
  const dialog = viewer.querySelector('[data-viewer-dialog]');
  const stage = viewer.querySelector('[data-viewer-stage]');
  const image = viewer.querySelector('[data-viewer-image]');
  const closeButton = viewer.querySelector('[data-viewer-close]');
  const zoomOutButton = viewer.querySelector('[data-viewer-zoom-out]');
  const zoomInButton = viewer.querySelector('[data-viewer-zoom-in]');
  const resetButton = viewer.querySelector('[data-viewer-reset]');
  const status = viewer.querySelector('[data-viewer-status]');
  const visualViewport = window.visualViewport;
  const mobileViewerQuery = window.matchMedia('(max-width: 820px)');

  if (!(trigger instanceof HTMLAnchorElement) ||
      typeof HTMLDialogElement === 'undefined' ||
      !(dialog instanceof HTMLDialogElement) ||
      !(stage instanceof HTMLElement) ||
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
  let activePointerId = null;
  const activePointers = new Map();
  let pinchDistance = null;
  let dragStartX = 0;
  let dragStartY = 0;
  let dragStartScrollLeft = 0;
  let dragStartScrollTop = 0;

  const clearVisualViewport = () => {
    dialog.style.removeProperty('--apod-viewer-viewport-top');
    dialog.style.removeProperty('--apod-viewer-viewport-left');
    dialog.style.removeProperty('--apod-viewer-viewport-width');
    dialog.style.removeProperty('--apod-viewer-viewport-height');
  };

  const syncVisualViewport = () => {
    if (!dialog.open || !mobileViewerQuery.matches || !visualViewport) {
      clearVisualViewport();
      return;
    }

    dialog.style.setProperty('--apod-viewer-viewport-top', `${visualViewport.offsetTop}px`);
    dialog.style.setProperty('--apod-viewer-viewport-left', `${visualViewport.offsetLeft}px`);
    dialog.style.setProperty('--apod-viewer-viewport-width', `${visualViewport.width}px`);
    dialog.style.setProperty('--apod-viewer-viewport-height', `${visualViewport.height}px`);
  };

  const startVisualViewportTracking = () => {
    syncVisualViewport();

    if (!visualViewport) {
      return;
    }

    visualViewport.addEventListener('resize', syncVisualViewport);
    visualViewport.addEventListener('scroll', syncVisualViewport);
    window.addEventListener('resize', syncVisualViewport);
    window.requestAnimationFrame(syncVisualViewport);
  };

  const stopVisualViewportTracking = () => {
    if (visualViewport) {
      visualViewport.removeEventListener('resize', syncVisualViewport);
      visualViewport.removeEventListener('scroll', syncVisualViewport);
      window.removeEventListener('resize', syncVisualViewport);
    }

    clearVisualViewport();
  };

  const stopDragging = (releaseCapture = true) => {
    if (activePointerId === null) {
      return;
    }

    const pointerId = activePointerId;
    activePointerId = null;
    stage.classList.remove('is-dragging');

    if (releaseCapture && stage.hasPointerCapture(pointerId)) {
      stage.releasePointerCapture(pointerId);
    }
  };

  const currentPinchDistance = () => {
    const pointers = Array.from(activePointers.values());

    if (pointers.length < 2) {
      return null;
    }

    return Math.hypot(
      pointers[0].x - pointers[1].x,
      pointers[0].y - pointers[1].y,
    );
  };

  const startDragging = (pointerId, x, y) => {
    activePointerId = pointerId;
    dragStartX = x;
    dragStartY = y;
    dragStartScrollLeft = stage.scrollLeft;
    dragStartScrollTop = stage.scrollTop;
    stage.classList.add('is-dragging');
  };

  const continueWithRemainingPointer = () => {
    if (activePointers.size !== 1 || zoomIndex === 0) {
      return;
    }

    const [pointerId, pointer] = activePointers.entries().next().value;
    startDragging(pointerId, pointer.x, pointer.y);
  };

  const finishPointer = (event, releaseCapture = true) => {
    activePointers.delete(event.pointerId);

    if (activePointerId === event.pointerId) {
      stopDragging(false);
    }

    if (releaseCapture && stage.hasPointerCapture(event.pointerId)) {
      stage.releasePointerCapture(event.pointerId);
    }

    if (activePointers.size < 2) {
      pinchDistance = null;
      continueWithRemainingPointer();
    }
  };

  const resetPointerGestures = () => {
    const pointerIds = Array.from(activePointers.keys());
    activePointers.clear();
    pinchDistance = null;
    stopDragging();

    pointerIds.forEach((pointerId) => {
      if (stage.hasPointerCapture(pointerId)) {
        stage.releasePointerCapture(pointerId);
      }
    });
  };

  const currentCenter = () => ({
    x: stage.scrollWidth > 0
      ? (stage.scrollLeft + stage.clientWidth / 2) / stage.scrollWidth
      : 0.5,
    y: stage.scrollHeight > 0
      ? (stage.scrollTop + stage.clientHeight / 2) / stage.scrollHeight
      : 0.5,
  });

  const restoreCenter = (center) => {
    window.requestAnimationFrame(() => {
      stage.scrollLeft = stage.scrollWidth * center.x - stage.clientWidth / 2;
      stage.scrollTop = stage.scrollHeight * center.y - stage.clientHeight / 2;
    });
  };

  const updateZoom = (resetPosition = false) => {
    const center = resetPosition ? { x: 0.5, y: 0.5 } : currentCenter();
    const zoom = zoomLevels[zoomIndex];
    const percentage = `${zoom * 100}%`;

    stopDragging();
    dialog.dataset.zoom = String(zoom);
    resetButton.textContent = percentage;
    status.textContent = zoomIndex === 0
      ? `Zoom ${percentage}`
      : `Zoom ${percentage}. Drag the image or use the arrow keys to pan.`;
    zoomOutButton.disabled = zoomIndex === 0;
    zoomInButton.disabled = zoomIndex === zoomLevels.length - 1;
    restoreCenter(center);
  };

  const resetViewer = () => {
    resetPointerGestures();
    zoomIndex = 0;
    updateZoom(true);
    stage.scrollLeft = 0;
    stage.scrollTop = 0;
    image.removeAttribute('src');
    image.alt = '';
  };

  trigger.addEventListener('click', (event) => {
    event.preventDefault();
    image.src = trigger.href;
    image.alt = trigger.querySelector('img')?.alt ?? '';
    dialog.showModal();
    startVisualViewportTracking();
    updateZoom(true);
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
    updateZoom(true);
  });

  stage.addEventListener('pointerdown', (event) => {
    if (event.button !== 0) {
      return;
    }

    event.preventDefault();
    activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
    stage.setPointerCapture(event.pointerId);
    stage.focus({ preventScroll: true });

    if (activePointers.size === 2) {
      stopDragging(false);
      pinchDistance = currentPinchDistance();
    } else if (activePointers.size === 1 && zoomIndex > 0) {
      startDragging(event.pointerId, event.clientX, event.clientY);
    }
  });

  stage.addEventListener('pointermove', (event) => {
    if (!activePointers.has(event.pointerId)) {
      return;
    }

    event.preventDefault();
    activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

    if (activePointers.size >= 2) {
      const distance = currentPinchDistance();

      if (distance === null || pinchDistance === null) {
        pinchDistance = distance;
        return;
      }

      const scale = distance / pinchDistance;

      if (scale >= 1.18 && zoomIndex < zoomLevels.length - 1) {
        zoomIndex += 1;
        pinchDistance = distance;
        updateZoom();
      } else if (scale <= 0.85 && zoomIndex > 0) {
        zoomIndex -= 1;
        pinchDistance = distance;
        updateZoom();
      }

      return;
    }

    if (activePointerId !== event.pointerId) {
      return;
    }

    stage.scrollLeft = dragStartScrollLeft - (event.clientX - dragStartX);
    stage.scrollTop = dragStartScrollTop - (event.clientY - dragStartY);
  });

  stage.addEventListener('pointerup', finishPointer);
  stage.addEventListener('pointercancel', finishPointer);
  stage.addEventListener('lostpointercapture', (event) => finishPointer(event, false));

  stage.addEventListener('keydown', (event) => {
    if (zoomIndex === 0) {
      return;
    }

    const distance = event.shiftKey ? 160 : 60;
    let left = 0;
    let top = 0;

    if (event.key === 'ArrowLeft') {
      left = -distance;
    } else if (event.key === 'ArrowRight') {
      left = distance;
    } else if (event.key === 'ArrowUp') {
      top = -distance;
    } else if (event.key === 'ArrowDown') {
      top = distance;
    } else {
      return;
    }

    event.preventDefault();
    stage.scrollBy({ left, top });
  });

  image.addEventListener('dragstart', (event) => event.preventDefault());
  image.addEventListener('load', () => {
    if (dialog.open) {
      restoreCenter({ x: 0.5, y: 0.5 });
    }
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

  dialog.addEventListener('close', () => {
    stopVisualViewportTracking();
    resetViewer();
  });
});
