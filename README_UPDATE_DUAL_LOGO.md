# Koreksi dua logo kiri dan kanan

Patch ini mencakup seluruh perubahan patch Inventory PDF sebelumnya serta koreksi dua logo untuk kedua laporan. Ekstrak ke root aplikasi dengan overwrite setelah membuat backup. Tidak menyertakan config.php, database, atau migrasi SQL.

- Unggah logo kiri dan kanan secara independen, PNG/JPG maksimal 5 MB per file. Masing-masing bisa dihapus sendiri; tidak ada duplikasi otomatis.
- Logo lama di sesi tetap menjadi logo kiri. Logo kanan kosong sampai diunggah.
- Kop berada di tengah, logo di sisi kiri dan kanan. Garis pembatas tepat di bawah kop dan kedua logo, diikuti tabel nomor dokumen, revisi dan tanggal berlaku jika minimal satu isian terisi. Jika semua kosong, judul langsung di bawah garis.
- Kedua logo disimpan bersama pengaturan kop selama sesi login setelah preview berhasil. Buka ulang preview laporan lain untuk mengambil perubahan terbaru. Tidak ada sinkronisasi langsung antar tab yang sudah terbuka atau penyimpanan setelah sesi berakhir.
- Reset format menghapus kedua logo. Cetak dan unduh memakai PDF terbaru.
- Jika perlu lakukan Ctrl+F5 setelah pemasangan.

Uji lokal: syntax PHP dan JS, PDF Inventory dan Logbook dengan dua logo, hanya kiri, hanya kanan, dan tanpa logo; pengulangan logo pada tiga halaman Logbook; penyimpanan pengaturan bersama melalui sesi simulasi. Pengujian browser dan database di server produksi masih diperlukan.
