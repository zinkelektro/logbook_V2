# Update PDF Preview — Laporan Logbook

> Untuk versi preview otomatis Inventory dan Logbook, gunakan petunjuk terbaru `README_UPDATE_INVENTORY_PDF.md`.
## Fitur
- Menu **Laporan & Export → Preview & Cetak PDF** mengikuti filter tanggal, alat dan operator yang telah diterapkan pada laporan.
- Form Header: instansi, laboratorium, alamat, kontak, judul, nomor dokumen, revisi, tanggal berlaku.
- Form Footer: kota/tanggal pengesahan, jabatan/nama/NIP pemeriksa dan pengesah, catatan footer, serta pilihan menampilkan/menyembunyikan ruang tanda tangan manual.
- Klik **Terapkan & Preview** setelah mengubah form. **Buka / Cetak PDF** membuka PDF di tab baru; gunakan ikon printer pada penampil PDF. **Unduh PDF** mengunduh format yang sama. Jika browser tidak mendukung PDF di iframe, gunakan tab baru atau unduh PDF.
- A4 landscape, 11 kolom data seperti export Excel, pembungkus teks, tabel/kop berulang dan nomor halaman otomatis, blok tanda tangan pada halaman terakhir. Baris sangat panjang dapat dilanjutkan ke halaman berikutnya.
- Pengaturan hanya untuk cetakan saat ini (tidak disimpan di database). Reset mengambil nilai default `LAB_*` dari `config.php` bila tersedia. Nama/NIP dan identitas dokumen harus diisi sesuai data resmi. Tanda tangan bersifat manual, bukan tanda tangan digital. Font standar PDF mendukung Windows-1252, karakter di luar cakupan dapat ditransliterasi.
- Hak akses tidak berubah: viewer, petugas, admin dapat melihat/mengekspor. Edit/hapus tetap sesuai role sebelumnya. Export XLSX tidak diubah.

## Pemasangan pada instalasi yang sudah berjalan
Gunakan ZIP patch `patch_logbook_pdf_preview.zip`. Tidak perlu migrasi database, Composer, atau pemasangan library PDF baru. Pertahankan konfigurasi database dan backup yang sudah ada.

1. Salin patch ZIP ke server (misalnya `/root/patch_logbook_pdf_preview.zip`).
2. Login melalui SSH, sesuaikan `APP` dengan lokasi website yang sebenarnya, lalu jalankan:

```bash
APP="/media/devmon/sda3-ata-ST500LM012_HN-M5/SERVER/Website/lab-logbook"
BACKUP="/root/backup-logbook-pdf-$(date +%Y%m%d-%H%M%S).tar.gz"
tar -czf "$BACKUP" -C "$APP" .
unzip -o /root/patch_logbook_pdf_preview.zip -d "$APP"
cd "$APP"
php -l laporan.php
php -l export.php
php -l pdf_preview.php
php -l logbook_pdf.php
php -l sidebar.php
```

Pastikan file baru dapat dibaca pengguna PHP-FPM (umumnya `www-data`). Jika server menggunakan cache opcode yang tidak memeriksa perubahan file, restart PHP-FPM sesuai versinya, misalnya `systemctl restart php8.2-fpm`.

3. Buka kembali laporan, terapkan filter, klik **Preview & Cetak PDF**, sesuaikan format, tekan **Terapkan & Preview** dan coba cetak/unduh. Uji juga Excel dan hak akses viewer.

ZIP aplikasi lengkap disediakan sebagai alternatif; untuk instalasi lama lebih aman menggunakan patch. ZIP aplikasi lengkap tidak menyertakan folder dump `database-backup/` dari upload asli, dan jangan menimpa `config.php` produksi atau menjalankan schema instalasi ulang.

## Verifikasi pengembangan
Syntax PHP diperiksa untuk semua file. Renderer diuji dengan data contoh: laporan 28 baris beberapa halaman, tanpa data, catatan panjang lintas halaman, isian header/footer maksimum, dan tanpa tanda tangan. PDF dibuka dengan Poppler dan halaman contoh diperiksa secara visual. Integrasi login, MariaDB dan browser pada server Armbian belum diuji karena lingkungan pengembangan tidak mempunyai koneksi ke database produksi atau driver PDO MySQL. Uji di server sebelum dipakai untuk laporan resmi.

### Susunan kop PDF terbaru

Inventory dan Logbook: kop dengan logo kiri dan kanan → garis pembatas → tabel nomor dokumen/revisi/tanggal berlaku (opsional) → judul → ringkasan filter/periode → tabel data. Tabel identitas dokumen ditampilkan apabila minimal satu isian terisi; isian lain yang kosong ditampilkan sebagai tanda `-`. Bila ketiganya kosong, tabel dan ruangnya dihilangkan.
