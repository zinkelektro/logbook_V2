# Update tiga baris identitas instansi

Patch kumulatif dari versi Paraf sebelum Catatan. Berlaku untuk Preview & Cetak PDF Logbook dan Inventaris karena keduanya menggunakan kop yang sama. Ekspor Excel, laporan pengujian material terpisah, dan database tidak diubah. Kolom Paraf tetap khusus PDF Logbook, sebelum Catatan.

## Pemasangan pada aplikasi yang sudah berjalan
1. Backup ketiga file: `logbook_pdf.php`, `report_pdf_workspace.php`, `assets/report_pdf.js`.
2. Ekstrak patch ke root aplikasi dengan overwrite (pertahankan folder `assets/`). Jangan mengganti config.php atau database.
3. Muat ulang halaman Preview & Cetak PDF. Jika sesi masih memuat identitas lama, klik **Gunakan identitas instansi bawaan**. Tombol ini hanya mengganti tiga isian kop, tidak menghapus logo, pengesahan, atau metadata dokumen.
4. Periksa preview, kemudian cetak atau unduh PDF.

## Identitas bawaan
- Baris 1: DINAS PEKERJAAN UMUM PENATAAN RUANG PERUMAHAN DAN KAWASAN PERMUKIMAN PROVINSI NUSA TENGGARA BARAT
- Baris 2: UPTD BINA JASA KONSTRUKSI DAN PENGUJIAN MATERIAL
- Baris 3: JL.MAJAPAHIT NO.8

Ketiga textarea menerima hingga 250 karakter per kolom. Spasi antar kata dipertahankan. Ukuran huruf menyesuaikan lebar kop; jika isian kustom terlalu panjang untuk satu baris dengan ukuran yang masih terbaca, teks dibungkus otomatis. Kontak/email tetap opsional sebagai baris tambahan. Isian dapat diedit dan disimpan selama sesi login seperti sebelumnya. Untuk mengubah default permanen secara opsional, definisikan `LAB_PDF_INSTITUTION`, `LAB_PDF_UNIT`, `LAB_PDF_ADDRESS` di config.php; konstanta lama tidak diubah agar laporan pengujian material terpisah tetap sama.

## Pengujian
Seluruh file PHP dan JS yang diubah lolos pemeriksaan sintaks. Generator diuji dengan 35 baris Logbook (5 halaman masing-masing tanpa logo dan dengan dua logo dummy), serta PDF Inventaris dengan dua logo dummy (1 halaman). Ketiga baris identitas tampil utuh pada setiap halaman, termasuk di antara kedua logo; Paraf tetap sebelum Catatan pada Logbook dan tidak muncul di Inventaris. Pengujian browser langsung dan database/server produksi belum dilakukan.
