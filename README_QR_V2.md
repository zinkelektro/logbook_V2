# Lab_Logbook Mobile 2.0.0 — QR / Barcode

Paket ini menggabungkan Android WebView Kotlin dari repository yang diunggah dengan versi PHP terakhir (kop 3 baris, Paraf sebelum Catatan, PDF inventaris). Tidak ada perubahan skema DB. Tidak ada dump database atau keystore. Config repository menggunakan variabel lingkungan LAB_DB_HOST, LAB_DB_NAME, LAB_DB_USER, LAB_DB_PASS; jangan mengganti config.php server produksi dengan config paket.

## A. Update website yang sudah memakai versi Instansi 3 Baris

1. Sinkronkan antrean offline dengan akun yang sama saat online. Cadangkan source dan database server.
2. Ekstrak `Patch_Web_QR_Logbook_V2.zip` ke root website (folder yang berisi logbook.php). Pertahankan config.php, logo, SQL dan file PDF yang sudah ada. Patch ini ditujukan untuk versi Instansi 3 Baris, bukan PHP awal repository. File mobile/ dan sw.js disediakan dari source mobile untuk mempertahankan fungsi offline; jika telah dikustomisasi, gabungkan perubahan secara manual. Update dilakukan saat online karena cache versi lama perlu dimuat ulang.
3. Buka https://logbook.balaibijak.my.id/logbook.php. Login petugas/admin. Uji ketik kode dan tombol Pilih kode terlebih dahulu. Buka Data Alat → QR di baris alat atau Cetak QR Semua Alat Aktif. Print dari Chrome/desktop atau APK V2.
4. Jika website ternyata masih versi awal repository (tanpa inventory_data.php/PDF), gunakan source lengkap untuk menggabungkan perubahan web terlebih dahulu, tetap pertahankan config produksi dan backup data. Jangan menyalin folder android ke webroot atau menyajikan .github/keystore/dump SQL pada server.

## B. Update source Android / build APK

1. Ekstrak `Lab_Logbook_Mobile_V2_QR.zip` dan salin folder android/ serta .github/workflows/android-apk.yml ke repository yang sudah ada. Source PHP yang terintegrasi juga dapat di-commit jika dibutuhkan (jangan commit config berisi password atau data produksi).
2. Push ke main/master. Buka GitHub Actions → Build Lab_Logbook Android APK. Jika belum berjalan, Run workflow.
3. Workflow memakai Gradle 8.7, Java 17, Android SDK 35 dan keystore lama. Pastikan secrets ANDROID_KEYSTORE_BASE64, ANDROID_KEYSTORE_PASSWORD, ANDROID_KEY_ALIAS, ANDROID_KEY_PASSWORD masih tersedia. Jangan bagikan nilai secret.
4. Jika build berhasil, unduh artifact Lab_Logbook-Mobile-release-signed, ekstrak app-release.apk, instal di HP. Paket Android tetap com.lablogbook.mobile, versionCode 2, versionName 2.0.0. Untuk update in-place, signing key harus sama dan versionCode harus lebih besar dari APK yang terpasang. APK baru tetap meminta alamat server pada instalasi baru, dengan URL https://logbook.balaibijak.my.id sebagai isian awal.

## C. Penggunaan

- Menu Logbook → Scan Kamera HP → izinkan kamera. ZXing native membaca QR, CODE_128, CODE_39. QR berisi teks kode inventaris saja (contoh OVN-01), bukan URL.
- Alat aktif otomatis dipilih. Nama operator berasal dari akun login (bisa diedit), waktu mulai mengikuti WITA, waktu selesai wajib diisi sendiri atau dengan Selesai sekarang. Rescan kode sama tidak mereset waktu yang telah diisi.
- Lengkapi kondisi, nomor sampel/job, kegiatan, catatan, lalu Simpan Logbook. Tidak ada autosave atau catatan sesi pemakaian yang sedang berlangsung. Untuk pengisian satu form, tidak perlu migrasi database.
- Kode tidak ditemukan/nonaktif/ambigu ditolak. Pilih kode manual jika kamera tidak tersedia. Halaman web browser biasa tidak menyediakan kamera native; gunakan APK V2.
- Cetak label dari Data Alat, satuan atau seluruh alat aktif. Label 59 mm lebar, QR 32 mm dengan quiet zone empat modul; print A4 ukuran aktual. Ganti label jika kode inventaris berubah. Gunakan browser desktop jika sistem cetak Android tidak tersedia.

## D. Status pengujian dan batasan

PHP lint dan JavaScript syntax check dilakukan. QR generator diuji dengan decode ulang empat kode contoh, termasuk OVN-01. Pencocokan scan dan pengisian form diuji dengan simulasi JavaScript. Tidak ada Android SDK/Gradle atau signing key di lingkungan pengujian, sehingga APK belum dibangun/ditandatangani; uji kamera, izin, print Android, penyimpanan database, dan sinkronisasi offline secara langsung masih diperlukan. Mekanisme antrean offline lama dipertahankan; jangan menganggap antrean sebagai penyimpanan server sebelum laporan menampilkan data. Uji data baru dengan koneksi online terlebih dahulu. Tidak ada upload/deploy ke GitHub/server yang dilakukan.

## E. Rollback

Kembalikan file website dari backup jika ada masalah. Jangan hapus APK lama sebelum antrean offline tersinkron. Gunakan signing key yang sama; Android dapat menolak downgrade versionCode. Untuk rollback Android, siapkan build dari source lama dengan versionCode lebih tinggi, atau backup/sinkronkan data sebelum instal ulang.

Library: ZXing Android Embedded 4.3.0 (Apache 2.0), QRCode for JavaScript (MIT; lihat assets/QR_LICENSE.txt). Tidak ada CDN atau layanan QR eksternal untuk encode/decode.
