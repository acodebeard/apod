document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-apod-video]').forEach((video) => {
    const button = video.querySelector('[data-apod-video-load]');
    const poster = video.querySelector('.apod-video-poster');
    const frame = video.querySelector('.apod-video-frame');
    const player = frame ? frame.querySelector('iframe[data-src], video[data-src]') : null;

    if (!button || !poster || !frame || !player) {
      return;
    }

    button.addEventListener('click', () => {
      const src = player.dataset.src;
      if (!src) {
        return;
      }

      if (!player.getAttribute('src')) {
        player.setAttribute('src', src);
        if (player instanceof HTMLVideoElement) {
          player.load();
        }
      }

      poster.hidden = true;
      frame.hidden = false;
      video.classList.add('is-playing');
      button.setAttribute('aria-expanded', 'true');
      frame.focus();
    });
  });
});
