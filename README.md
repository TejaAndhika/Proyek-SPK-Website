# SPK Prioritas Pembangunan Infrastruktur Kelurahan

Sistem pendukung keputusan untuk menentukan usulan proyek yang diprioritaskan.
Bobot kriteria dihitung dengan AHP, lalu usulan diperingkat dengan SAW, WP, TOPSIS, dan AHP-TOPSIS.
TOPSIS memakai bobot sama rata, sedangkan AHP-TOPSIS memakai bobot AHP.

## Kebutuhan
- XAMPP (PHP 8.1 atau lebih baru, MySQL 8 atau MariaDB 10.4+)

## Instalasi
1. Salin atau clone proyek ke folder `htdocs`.
2. Jalankan Apache dan MySQL.
3. Impor `database.sql`, lalu `login.sql`, lewat phpMyAdmin.
4. Sesuaikan koneksi database di `config.php`.
5. Buka `http://localhost/Proyek-SPK-Website/`.

## Alur pemakaian
1. Login
2. Isi data kriteria
3. Isi usulan proyek dan nilainya
4. Isi perbandingan AHP (CR harus 0,1 atau kurang)
5. Tekan Hitung
6. Lihat Dashboard, Perbandingan Hasil, dan Kesimpulan

## Catatan
- Data contoh di `database.sql` bersifat fiktif.
- Kesimpulan memakai rata-rata peringkat empat metode; jika seri, dipakai peringkat AHP-TOPSIS.

## Akun awal
| Username | Password | Hak akses |
|---|---|---|
| admin | admin123 | Semua halaman |
| lurah | lurah123 | Dashboard, tahapan metode, perbandingan, kesimpulan |

Ganti password ini sebelum dipakai di luar laptop sendiri.
Centang "Tetap masuk" untuk menyimpan cookie selama 30 hari. Tombol Keluar mengakhiri session dan menghapus cookie.