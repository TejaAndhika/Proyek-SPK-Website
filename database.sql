-- Database SPK Prioritas Pembangunan Infrastruktur Kelurahan
-- Untuk MySQL 8 / MariaDB 10.4+ (XAMPP). Impor lewat phpMyAdmin, menu "Import".
-- Data contoh di bagian bawah bersifat FIKTIF, ganti dengan data kelompokmu.

CREATE DATABASE IF NOT EXISTS spk_kelurahan
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE spk_kelurahan;

CREATE TABLE pengguna (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,          -- hasil password_hash(), jangan teks asli
  peran         ENUM('admin','lurah') NOT NULL DEFAULT 'admin',
  dibuat_pada   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE jenis_pembangunan (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE kriteria (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode      VARCHAR(5)   NOT NULL UNIQUE,
  nama      VARCHAR(100) NOT NULL,
  satuan    VARCHAR(30)  NULL,
  jenis     ENUM('benefit','cost') NOT NULL,
  bobot_ahp DECIMAL(10,8) NULL                  -- diisi aplikasi setelah CR <= 0,1
) ENGINE=InnoDB;

-- Usulan proyek (baris pada matriks keputusan)
CREATE TABLE alternatif (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  jenis_id    INT UNSIGNED NOT NULL,
  nama        VARCHAR(150) NOT NULL,
  rw          TINYINT UNSIGNED NOT NULL,
  latitude    DECIMAL(10,7) NULL,               -- untuk peta, boleh kosong
  longitude   DECIMAL(10,7) NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (jenis_id) REFERENCES jenis_pembangunan(id)
) ENGINE=InnoDB;

-- Nilai tiap usulan pada tiap kriteria
CREATE TABLE nilai (
  alternatif_id INT UNSIGNED NOT NULL,
  kriteria_id   INT UNSIGNED NOT NULL,
  nilai         DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (alternatif_id, kriteria_id),
  CHECK (nilai > 0),                            -- SAW cost dan WP tidak bisa memakai 0
  FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
  FOREIGN KEY (kriteria_id)   REFERENCES kriteria(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- Hanya segitiga atas matriks AHP. Kebalikannya (1/x) dihitung aplikasi.
CREATE TABLE perbandingan_ahp (
  kriteria_1 INT UNSIGNED NOT NULL,
  kriteria_2 INT UNSIGNED NOT NULL,
  nilai      DECIMAL(10,8) NOT NULL,            -- kriteria_1 dibanding kriteria_2
  PRIMARY KEY (kriteria_1, kriteria_2),
  CHECK (nilai BETWEEN 0.11 AND 9),
  FOREIGN KEY (kriteria_1) REFERENCES kriteria(id) ON DELETE CASCADE,
  FOREIGN KEY (kriteria_2) REFERENCES kriteria(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Riwayat: satu baris setiap kali tombol "Hitung" ditekan
CREATE TABLE perhitungan (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NULL,
  cr          DECIMAL(8,6) NOT NULL,
  bobot       LONGTEXT NOT NULL CHECK (JSON_VALID(bobot)),  -- salinan bobot saat dihitung
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE hasil (
  perhitungan_id INT UNSIGNED NOT NULL,
  alternatif_id  INT UNSIGNED NOT NULL,
  metode         ENUM('SAW','WP','TOPSIS','AHP-TOPSIS') NOT NULL,
  skor           DECIMAL(12,8) NOT NULL,
  peringkat      SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (perhitungan_id, metode, alternatif_id),
  FOREIGN KEY (perhitungan_id) REFERENCES perhitungan(id) ON DELETE CASCADE,
  FOREIGN KEY (alternatif_id)  REFERENCES alternatif(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== Data awal =====
INSERT INTO jenis_pembangunan (id, nama) VALUES
 (1,'Perbaikan jalan'), (2,'Drainase'), (3,'Penerangan jalan'),
 (4,'Ruang terbuka hijau'), (5,'Sarana olahraga');

INSERT INTO kriteria (id, kode, nama, satuan, jenis) VALUES
 (1,'C1','Jumlah penerima manfaat','jiwa','benefit'),
 (2,'C2','Urgensi','skala 1-5','benefit'),
 (3,'C3','Biaya','juta rupiah','cost'),
 (4,'C4','Dampak ekonomi','skala 1-5','benefit'),
 (5,'C5','Dampak sosial','skala 1-5','benefit'),
 (6,'C6','Kemudahan implementasi','skala 1-5','benefit');

-- ===== Data contoh (fiktif) =====
INSERT INTO alternatif (id, jenis_id, nama, rw) VALUES
 (1,1,'Perbaikan jalan RW 01',1), (2,2,'Drainase RW 02',2),
 (3,3,'Penerangan jalan RW 03',3), (4,4,'Ruang terbuka hijau RW 04',4),
 (5,5,'Sarana olahraga RW 05',5);

INSERT INTO nilai (alternatif_id, kriteria_id, nilai) VALUES
 (1,1,850),(1,2,5),(1,3,250),(1,4,5),(1,5,4),(1,6,3),
 (2,1,700),(2,2,5),(2,3,180),(2,4,3),(2,5,4),(2,6,3),
 (3,1,600),(3,2,4),(3,3, 75),(3,4,3),(3,5,4),(3,6,5),
 (4,1,500),(4,2,2),(4,3,150),(4,4,2),(4,5,5),(4,6,3),
 (5,1,400),(5,2,2),(5,3,120),(5,4,2),(5,5,4),(5,6,4);

INSERT INTO perbandingan_ahp (kriteria_1, kriteria_2, nilai) VALUES
 (1,2,1/2),(1,3,2),(1,4,3),(1,5,2),(1,6,5),
 (2,3,3),(2,4,4),(2,5,3),(2,6,6),
 (3,4,2),(3,5,1),(3,6,3),
 (4,5,1/2),(4,6,2),
 (5,6,3);