-- SPK Kelurahan: database TANPA dataset (kriteria, usulan, nilai, dan AHP diisi lewat website)
-- Impor ke server yang BELUM punya database spk_kelurahan.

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

-- Pilihan jenis pembangunan (belum ada halaman untuk mengisinya)
INSERT INTO jenis_pembangunan (id, nama) VALUES
 (1,'Perbaikan jalan'), (2,'Drainase'), (3,'Penerangan jalan'),
 (4,'Ruang terbuka hijau'), (5,'Sarana olahraga');

-- Tabel cookie dan akun login
CREATE TABLE IF NOT EXISTS token_ingat (
  selector    CHAR(24) PRIMARY KEY,
  token_hash  CHAR(64) NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  berlaku     DATETIME NOT NULL,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun awal: admin / admin123 dan lurah / lurah123
INSERT IGNORE INTO pengguna (nama, username, password_hash, peran) VALUES
 ('Administrator', 'admin', '$2y$10$ki0MhUm6GYUJujW6YhGHJu8nOnCuAT1Ba5ELJ5h1L201EHIJ1rZNK', 'admin'),
 ('Lurah', 'lurah', '$2y$10$Tu1nsyqr9dFf9yWrcm81NuKrmd/GV27Ps6.8xB8PVrtxuVGaRehTe', 'lurah');