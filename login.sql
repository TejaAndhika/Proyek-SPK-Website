-- Impor SEKALI ke database spk_kelurahan (setelah database.sql)
USE spk_kelurahan;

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