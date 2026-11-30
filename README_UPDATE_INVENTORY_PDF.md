# Update Preview PDF Inventory dan Logbook

## Fitur baru
- Inventory Alat Laboratorium → **Preview & Cetak PDF**, di samping Export Excel dan Template Excel. PDF mengikuti pencarian dan filter yang sudah diterapkan di halaman inventaris, bukan isian filter yang belum disubmit.
- Kop dan pengesahan dapat diedit di kedua halaman preview. Dua logo independen (kiri dan kanan) PNG/JPG (maksimum 5 MB per logo) diperkecil hingga 600 px dan dikonversi menjadi JPEG dengan latar putih di browser. Tidak perlu GD/Composer. Kedua logo tampil di setiap halaman; gunakan Hapus logo kiri atau Hapus logo kanan untuk menghapus secara terpisah.
- Setelah berhenti mengetik sekitar 0,5 detik, preview PDF dibuat kembali secara otomatis. Tombol Perbarui preview juga dapat digunakan. Cetak/unduh dinonaktifkan saat format berubah, sampai file PDF terbaru berhasil dibuat. Buka / Cetak PDF dan Unduh PDF memakai blob PDF yang sama dengan preview sehingga format dan data sama; perubahan database setelah preview baru masuk setelah pembaruan berikutnya.
- Identitas instansi, laboratorium, alamat, kontak, kota, tanggal pengesahan, nama/jabatan/NIP, footer, opsi tanda tangan dan logo dibagikan melalui sesi login akun yang sama. Buka kembali halaman preview laporan lain untuk memperoleh pengaturan terakhir yang berhasil diterapkan. Judul, nomor dokumen, revisi dan tanggal berlaku disimpan terpisah untuk Inventory dan Logbook. Tidak ada penyimpanan permanen atau sinkronisasi tab yang sudah terbuka. Logout atau kedaluwarsa sesi menghapus pengaturan; nilai awal identitas berasal dari config.php. Reset menghapus kedua logo dan mengembalikan isian bersama serta identitas dokumen laporan yang sedang dibuka.
- PDF A4 landscape, 14 kolom inventaris termasuk kode, nama, merk/tipe, lokasi, status kalibrasi sesuai tampilan inventaris, tanggal kalibrasi, interval, jatuh tempo, sertifikat, tahun, kondisi, status aktif, dan catatan. Kop, tabel, nomor halaman berulang; pengesahan opsional di halaman terakhir.
- Hak akses tetap: Inventory untuk admin/petugas, Logbook untuk viewer/petugas/admin. Export Excel, import, dan pengelolaan data tidak diubah. Pengaturan preview tidak mengubah data inventaris atau logbook dalam database.
- JavaScript dan browser modern diperlukan untuk pembaruan otomatis/logo. Jika penampil PDF dalam iframe tidak didukung, gunakan Buka / Cetak PDF atau Unduh PDF.

## Pemasangan di server yang sudah berjalan (disarankan: patch)
Patch dibuat berdasarkan ZIP aplikasi yang Anda kirim, tanpa config.php, database, atau SQL. Backup dahulu. Sesuaikan lokasi aplikasi dan lokasi ZIP dengan server Anda. Contoh SSH:

```bash
APP="/media/devmon/sda3-ata-ST500LM012_HN-M5/SERVER/Website/lab-logbook"
PATCH="/root/patch_inventory_pdf_live.zip"
BACKUP="/root/backup-inventory-pdf-$(date +%Y%m%d-%H%M%S).tar.gz"
tar -czf "$BACKUP" -C "$APP" . && unzip -o "$PATCH" -d "$APP"
cd "$APP"
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

Pastikan file dapat dibaca PHP-FPM. Tidak perlu migrasi SQL atau instalasi ulang. Jika opcode cache tidak mendeteksi perubahan, restart PHP-FPM sesuai versi di server (misalnya `systemctl restart php8.2-fpm`). Jangan mengganti config.php produksi dengan file dari paket lengkap.

## Uji setelah pemasangan
1. Login admin/petugas, pilih pencarian/filter Inventory, buka preview, periksa kecocokan data.
2. Unggah kedua logo resmi, ubah alamat atau nama pengesah, tunggu preview otomatis selesai. Buka/cetak/unduh dan bandingkan dengan preview.
3. Buka Logbook → Preview & Cetak PDF. Logo dan kop harus sama; judul tetap laporan logbook. Ubah footer, buka ulang preview Inventory dan periksa hasilnya.
4. Uji hapus logo kiri/kanan secara terpisah dan reset, data kosong, tanda tangan nonaktif, serta laporan beberapa halaman. Uji akun viewer tidak dapat mengakses preview Inventory, tetapi dapat membuka preview Logbook.
5. Uji kembali import/export Excel dan data di database. Logout/login: format sesi kembali default.

## Verifikasi lokal
Seluruh file PHP lolos php -l, JavaScript lolos node --check, generator PDF diuji dengan logo contoh, 35 baris inventaris, data kosong, catatan sangat panjang, logbook, dan logo invalid. PDF diperiksa dengan Poppler. Integrasi login, database MySQL/MariaDB dan interaksi browser di server produksi belum diuji di lingkungan ini (driver PDO MySQL tidak tersedia). Logo contoh bukan logo resmi dan tidak disertakan dalam aplikasi.

### Susunan kop PDF terbaru

Inventory dan Logbook: kop dengan logo kiri dan kanan → garis pembatas → tabel nomor dokumen/revisi/tanggal berlaku (opsional) → judul → ringkasan filter/periode → tabel data. Tabel identitas dokumen ditampilkan apabila minimal satu isian terisi; isian lain yang kosong ditampilkan sebagai tanda `-`. Bila ketiganya kosong, tabel dan ruangnya dihilangkan.
