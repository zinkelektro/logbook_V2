# Update kolom Paraf — PDF Logbook

## Perubahan
- Kolom **Paraf** kosong sebelum Catatan pada PDF Logbook, untuk paraf manual setelah dicetak.
- Lebar kolom 55 pt (sekitar 19 mm), tinggi minimum baris 38 pt (sekitar 13 mm). Header tabel diulang pada setiap halaman.
- Kertas tetap A4 Landscape. Preview, cetak, dan unduhan PDF Logbook menggunakan format yang sama.
- Form input, laporan web, ekspor Excel, PDF inventaris, serta struktur dan data database tidak berubah. Blok pengesahan dan konfigurasi kop/logo tetap tersedia.

## Instalasi pada aplikasi yang sudah berjalan
1. Cadangkan file `logbook_pdf.php` lama.
2. Salin `logbook_pdf.php` dari paket ini ke direktori aplikasi, menggantikan file lama.
3. Tidak perlu mengganti `config.php`, mengimpor backup SQL, atau melakukan migrasi database.
4. Buka **Laporan & Export → Preview & Cetak PDF**. Terapkan filter yang diinginkan, lalu cetak PDF. Kolom Paraf otomatis tersedia.

## Pengujian
Renderer diuji menggunakan PHP CLI dan data contoh: logbook 35 baris (beberapa halaman), data kosong, dan catatan panjang. PDF inventaris contoh identik sebelum dan setelah perubahan. Urutan Paraf dan Catatan serta isi Catatan diverifikasi kembali dengan data contoh. Pengujian pada server/database produksi belum dilakukan.
