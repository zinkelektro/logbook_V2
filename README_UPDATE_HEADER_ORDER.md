# Patch urutan kop PDF — Inventory dan Logbook

Patch kumulatif berdasarkan patch dual logo. Ekstrak dengan overwrite ke root aplikasi lab-logbook setelah backup. Tidak menyertakan config.php, SQL, atau database. Tidak perlu perubahan database atau library tambahan.

Susunan setiap halaman: kop dan logo kiri/kanan, garis pembatas, tabel identitas dokumen opsional, judul laporan, ringkasan filter/periode, tabel data. Garis menyesuaikan tinggi kop yang terbungkus dan tidak memotong logo. Tabel identitas muncul jika nomor dokumen, revisi, atau tanggal berlaku terisi. Isian lain yang kosong ditampilkan sebagai tanda minus. Jika semua kosong (termasuk hanya spasi), tabel dan ruangnya dihilangkan. Nilai revisi 0 tetap dianggap terisi.

Preview otomatis, sinkronisasi pengaturan sesi, tanda tangan, dan ekspor Excel tetap menggunakan fungsi yang sudah ada. Patch ini mengubah generator bersama `logbook_pdf.php` serta petunjuk pada `report_pdf_workspace.php`. Tidak mengubah laporan pengujian material terpisah (`export_pengujian.php`).

Uji lokal: 40 PDF Inventory dan Logbook dengan 35 data contoh masing-masing (110 halaman), variasi metadata lengkap/kosong/sebagian/spasi/panjang dan dua/satu/tanpa logo. Pemeriksaan posisi garis, metadata, judul, tabel data dan logo pada setiap halaman berhasil. Tampilan contoh diperiksa secara visual. Pengujian browser dan MariaDB pada server produksi belum dilakukan.
