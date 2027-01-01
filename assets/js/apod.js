const thumbBtn = document.getElementById('thumbViewBtn');
const listBtn = document.getElementById('listViewBtn');
const apodGallery = document.getElementById('apodGallery');
const galleryViewPreferenceKey = 'apodGalleryView';

function getStoredGalleryView() {
  try {
    return window.localStorage.getItem(galleryViewPreferenceKey);
  } catch (err) {
    return null;
  }
}

function storeGalleryView(view) {
  try {
    window.localStorage.setItem(galleryViewPreferenceKey, view);
  } catch (err) {
    // The toggle still works when storage is blocked.
  }
}

function setGalleryView(isGridView) {
  apodGallery.classList.toggle('grid-view', isGridView);
  apodGallery.classList.toggle('list-view', !isGridView);
  thumbBtn.classList.toggle('active', isGridView);
  listBtn.classList.toggle('active', !isGridView);
  thumbBtn.setAttribute('aria-pressed', isGridView ? 'true' : 'false');
  listBtn.setAttribute('aria-pressed', isGridView ? 'false' : 'true');
}

if (thumbBtn && listBtn && apodGallery) {
  setGalleryView(getStoredGalleryView() !== 'list');

  thumbBtn.addEventListener('click', () => {
    setGalleryView(true);
    storeGalleryView('grid');
  });

  listBtn.addEventListener('click', () => {
    setGalleryView(false);
    storeGalleryView('list');
  });
}
