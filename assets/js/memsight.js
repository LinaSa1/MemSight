(() => {
  const zone = document.getElementById('uploadZone');
  const input = document.getElementById('csvFile');
  const fileLabel = document.getElementById('fileLabel');
  const form = document.getElementById('analyzeForm');
  const overlay = document.getElementById('loadingOverlay');

  if (zone && input) {
    const setFileName = (file) => {
      if (fileLabel) {
        fileLabel.textContent = file ? `${file.name} (${Math.round(file.size / 1024)} KB)` : 'No file selected';
      }
    };

    zone.addEventListener('click', () => input.click());
    zone.addEventListener('dragover', (e) => {
      e.preventDefault();
      zone.classList.add('dragover');
    });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
    zone.addEventListener('drop', (e) => {
      e.preventDefault();
      zone.classList.remove('dragover');
      if (e.dataTransfer.files?.length) {
        input.files = e.dataTransfer.files;
        setFileName(e.dataTransfer.files[0]);
      }
    });
    input.addEventListener('change', () => setFileName(input.files?.[0] || null));
  }

  if (form && overlay) {
    form.addEventListener('submit', () => {
      overlay.classList.add('active');
    });
  }

  // Animate progress bars if present
  document.querySelectorAll('[data-progress]').forEach((el) => {
    const value = Number(el.getAttribute('data-progress') || 0);
    const bar = el.querySelector('span');
    if (bar) {
      requestAnimationFrame(() => {
        bar.style.width = `${Math.max(0, Math.min(100, value))}%`;
      });
    }
  });
})();
