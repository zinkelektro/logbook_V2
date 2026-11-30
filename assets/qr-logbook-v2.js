(() => {
  'use strict';
  const form = document.getElementById('logbook-form');
  if (!form) return;
  const select = form.elements.alat_id;
  const status = document.getElementById('qr-status');
  const manual = document.getElementById('manual-code');
  const native = document.getElementById('native-scan');
  if (navigator.userAgent.includes('LabLogbookNativeQR/2')) native.hidden = false;
  function nowWita() {
    const parts = new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Asia/Makassar', year: 'numeric', month: '2-digit', day: '2-digit',
      hour: '2-digit', minute: '2-digit', hourCycle: 'h23'
    }).formatToParts(new Date());
    const p = Object.fromEntries(parts.map(x => [x.type, x.value]));
    return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`;
  }
  let lastScanned = null;
  function apply(raw) {
    const code = typeof raw === 'string' ? raw.trim() : '';
    if (!code || code.length > 160) { select.value = ''; lastScanned = null; status.textContent = 'Kode tidak valid.'; status.className = 'qr-error'; return false; }
    const options = Array.from(select.options).filter(o => o.dataset.code !== undefined);
    const exact = options.filter(o => o.dataset.code === code);
    const matches = exact.length ? exact : options.filter(o => o.dataset.code.toUpperCase() === code.toUpperCase());
    if (matches.length !== 1) {
      select.value = ''; lastScanned = null;
      status.textContent = 'Kode tidak ditemukan, tidak aktif, atau tidak unik: ' + code + '. Periksa label dan data inventaris.';
      status.className = 'qr-error';
      return false;
    }
    const match = matches[0];
    const changed = select.value !== match.value || lastScanned !== match.value;
    select.value = match.value;
    manual.value = match.dataset.code;
    if (changed) {
      form.elements.waktu_mulai.value = nowWita();
      form.elements.waktu_selesai.value = '';
    }
    lastScanned = match.value;
    status.textContent = 'Alat terpilih: ' + match.textContent + '. Lengkapi waktu selesai dan data penggunaan.';
    status.className = 'qr-ok';
    return true;
  }
  window.labApplyScannedCode = apply;
  document.getElementById('find-code').addEventListener('click', () => apply(manual.value));
  manual.addEventListener('keydown', e => { if(e.key === 'Enter') {e.preventDefault(); apply(manual.value);} });
  select.addEventListener('change', () => { lastScanned = null; status.textContent = 'Alat dipilih manual.'; status.className = ''; });
  form.querySelectorAll('[data-time]').forEach(b => b.addEventListener('click', () => {form.elements[b.dataset.time].value = nowWita();}));
  form.addEventListener('submit', e => {
    if (form.elements.waktu_selesai.value < form.elements.waktu_mulai.value) {
      e.preventDefault(); status.textContent = 'Waktu selesai tidak boleh lebih awal dari waktu mulai.'; status.className = 'qr-error'; form.elements.waktu_selesai.focus();
    }
  });
})();
