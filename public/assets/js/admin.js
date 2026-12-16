/*
 * admin.js: previzualizarea imaginilor alese în formularul de joc, înainte de trimitere.
 * Un <input type="file" data-preview-input data-preview-target="{id}"> afișează fișierul ales
 * în imaginea cu id-ul dat; adresa blob: este permisă de CSP (img-src 'self' blob:).
 */
(() => {
  'use strict';

  const inputs = document.querySelectorAll('[data-preview-input]');

  inputs.forEach((input) => {
    const preview = document.getElementById(input.dataset.previewTarget);
    if (preview === null) {
      return;
    }

    let objectUrl = null;

    input.addEventListener('change', () => {
      const file = input.files.length > 0 ? input.files[0] : null;
      if (file === null) {
        return;
      }

      // Adresa anterioară se eliberează, ca browserul să nu păstreze în memorie imaginile vechi.
      if (objectUrl !== null) {
        URL.revokeObjectURL(objectUrl);
      }
      objectUrl = URL.createObjectURL(file);
      preview.src = objectUrl;
      preview.hidden = false;
    });
  });
})();
