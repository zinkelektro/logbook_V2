(() => {
  'use strict';
  const form = document.getElementById('pdf-settings-form');
  const status = document.getElementById('pdf-preview-status');
  const frame = document.getElementById('pdf-frame');
  const placeholder = document.getElementById('pdf-placeholder');
  const open = document.getElementById('pdf-open');
  const download = document.getElementById('pdf-download');
  const logos = ['left','right'].map(side => {
    const get = key => document.getElementById(`pdf-logo-${side}-${key}`);
    return {value: get('value'), file: get('file'), image: get('image'), empty: get('empty'), error: get('error'), remove: get('remove'), token: 0, loading: false};
  });
  const loadingLogo = () => logos.some(logo => logo.loading);
  let revision = 0, timer, running = false, pending = false, url = null;
  const links = [open, download];
  function invalidate(message) {
    frame.hidden = true;
    placeholder.hidden = false;
    placeholder.textContent = message;
    status.textContent = message;
    links.forEach(a => { a.removeAttribute('href'); a.setAttribute('aria-disabled', 'true'); a.classList.add('pdf-disabled'); });
  }
  function schedule(delay = 500) {
    revision++;
    pending = true;
    invalidate('Memperbarui preview otomatis…');
    clearTimeout(timer);
    timer = setTimeout(render, delay);
  }
  async function render() {
    if (running || loadingLogo() || !pending) return;
    pending = false;
    running = true;
    const requested = revision;
    try {
      const response = await fetch(form.action, {method: 'POST', body: new FormData(form), credentials: 'same-origin', cache: 'no-store'});
      if (!response.ok || !(response.headers.get('content-type') || '').includes('application/pdf')) {
        const type = response.headers.get('content-type') || '';
        const message = type.includes('text/plain') ? (await response.text()).slice(0, 250) : 'Sesi berakhir atau PDF gagal dibuat. Muat ulang halaman jika diperlukan.';
        throw new Error(message);
      }
      const blob = await response.blob();
      if (requested !== revision) return;
      const next = URL.createObjectURL(blob);
      const previous = url;
      url = next;
      frame.src = url;
      frame.hidden = false;
      placeholder.hidden = true;
      open.href = url;
      download.href = url;
      download.download = form.dataset.filename;
      links.forEach(a => { a.removeAttribute('aria-disabled'); a.classList.remove('pdf-disabled'); });
      status.textContent = 'Preview terbaru siap. Cetak dan unduh menggunakan PDF yang sama.';
      // Do not revoke a blob while another tab may still be opening it.
      if (previous) setTimeout(() => URL.revokeObjectURL(previous), 60000);
    } catch (err) {
      if (requested === revision) invalidate('Gagal memperbarui: ' + err.message + ' Klik Perbarui preview untuk mencoba lagi.');
    } finally {
      running = false;
      if (pending && !loadingLogo()) { clearTimeout(timer); timer = setTimeout(render, 100); }
    }
  }
  function showLogo(logo) {
    if (logo.value.value) { logo.image.src = logo.value.value; logo.image.hidden = false; logo.empty.hidden = true; }
    else { logo.image.removeAttribute('src'); logo.image.hidden = true; logo.empty.hidden = false; }
  }
  function clearLogo(logo) {
    logo.token++; logo.loading = false; logo.value.value = ''; logo.file.value = ''; logo.error.textContent = ''; showLogo(logo);
  }
  async function normalizeLogo(file) {
    if (!['image/png','image/jpeg'].includes(file.type) || file.size > 5 * 1024 * 1024) throw new Error('Gunakan gambar PNG/JPG maksimal 5 MB.');
    const source = URL.createObjectURL(file);
    try {
      const img = new Image();
      await new Promise((resolve, reject) => { img.onload = resolve; img.onerror = () => reject(new Error('Gambar tidak dapat dibaca.')); img.src = source; });
      if (!img.naturalWidth || !img.naturalHeight || img.naturalWidth * img.naturalHeight > 40000000) throw new Error('Dimensi logo terlalu besar.');
      const scale = Math.min(1, 600 / Math.max(img.naturalWidth, img.naturalHeight));
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(img.naturalWidth * scale)); canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
      const ctx = canvas.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0,0,canvas.width,canvas.height); ctx.drawImage(img,0,0,canvas.width,canvas.height);
      const data = canvas.toDataURL('image/jpeg', 0.85);
      if (!data.startsWith('data:image/jpeg;base64,') || data.length > 530000) throw new Error('Logo terlalu besar setelah diproses.');
      return data;
    } finally { URL.revokeObjectURL(source); }
  }
  logos.forEach(logo => {
    logo.file.addEventListener('change', async () => {
      const file = logo.file.files[0]; if (!file) return;
      const token = ++logo.token;
      logo.loading = true; logo.error.textContent = ''; revision++; pending = true; clearTimeout(timer);
      invalidate('Memproses logo…');
      try { const data = await normalizeLogo(file); if (token !== logo.token) return; logo.value.value = data; showLogo(logo); }
      catch (err) { if (token !== logo.token) return; logo.error.textContent = err.message + ' Logo sebelumnya tetap digunakan.'; }
      finally { if (token === logo.token) { logo.loading = false; logo.file.value = ''; schedule(0); } }
    });
    logo.remove.addEventListener('click', () => { clearLogo(logo); schedule(0); });
  });
  form.addEventListener('input', e => { if (!logos.some(logo => e.target === logo.file)) schedule(); });
  form.addEventListener('change', e => { if (!logos.some(logo => e.target === logo.file)) schedule(); });
  form.addEventListener('submit', e => { e.preventDefault(); schedule(0); });
  document.getElementById('pdf-reset-letterhead')?.addEventListener('click', () => {
    const defaults = JSON.parse(document.getElementById('pdf-defaults').textContent);
    ['pdf_institution','pdf_lab','pdf_address'].forEach(key => { form.elements.namedItem(key).value = defaults[key]; });
    schedule(0);
  });
  document.getElementById('pdf-reset').addEventListener('click', () => {
    if (!confirm('Reset kop dan pengesahan untuk kedua laporan, hapus kedua logo, dan reset identitas dokumen laporan ini?')) return;
    const defaults = JSON.parse(document.getElementById('pdf-defaults').textContent);
    Object.entries(defaults).forEach(([key, value]) => { if (form.elements.namedItem(key)) form.elements.namedItem(key).value = value; });
    logos.forEach(clearLogo); schedule(0);
  });
  links.forEach(a => a.addEventListener('click', e => { if (a.getAttribute('aria-disabled') === 'true') e.preventDefault(); }));
  schedule(0);
})();
