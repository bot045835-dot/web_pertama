CREATE DATABASE IF NOT EXISTS db_sip
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_sip;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  peran ENUM('piket', 'mapel', 'satpam') NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS kelas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_kelas VARCHAR(30) NOT NULL,
  jurusan VARCHAR(30) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kelas_nama (nama_kelas)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS siswa (
  nis VARCHAR(20) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  jk ENUM('L', 'P') NOT NULL,
  kelas_id INT UNSIGNED NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (nis),
  KEY idx_siswa_kelas (kelas_id),
  CONSTRAINT fk_siswa_kelas
    FOREIGN KEY (kelas_id) REFERENCES kelas (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS izin (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  diajukan_oleh INT UNSIGNED NOT NULL,
  kelas VARCHAR(30) NOT NULL,
  alasan ENUM('Urusan keluarga', 'Sakit', 'Keperluan sekolah', 'Lainnya') NOT NULL,
  jenis ENUM('Sementara', 'Pulang') NOT NULL,
  tanggal DATE NOT NULL,
  jam_keluar TIME NOT NULL,
  jam_kembali TIME NULL,
  status ENUM(
    'Menunggu',
    'Disetujui Guru Mapel',
    'Ditolak Guru Mapel',
    'Disetujui',
    'Sudah Keluar',
    'Selesai'
  ) NOT NULL DEFAULT 'Menunggu',
  disetujui_oleh INT UNSIGNED NULL,
  divalidasi_keluar_oleh INT UNSIGNED NULL,
  waktu_keluar DATETIME NULL,
  divalidasi_kembali_oleh INT UNSIGNED NULL,
  waktu_kembali DATETIME NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_izin_tanggal_status (tanggal, status),
  KEY idx_izin_diajukan_oleh (diajukan_oleh),
  CONSTRAINT fk_izin_piket
    FOREIGN KEY (diajukan_oleh) REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_izin_mapel
    FOREIGN KEY (disetujui_oleh) REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT fk_izin_satpam_keluar
    FOREIGN KEY (divalidasi_keluar_oleh) REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL,
  CONSTRAINT fk_izin_satpam_kembali
    FOREIGN KEY (divalidasi_kembali_oleh) REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS izin_siswa (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  izin_id BIGINT UNSIGNED NOT NULL,
  nis VARCHAR(20) NOT NULL,
  nama_siswa VARCHAR(100) NOT NULL,
  urutan TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_izin_siswa_urutan (izin_id, urutan),
  KEY idx_izin_siswa_nis (nis),
  CONSTRAINT fk_izin_siswa_izin
    FOREIGN KEY (izin_id) REFERENCES izin (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS riwayat_status_izin (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  izin_id BIGINT UNSIGNED NOT NULL,
  diubah_oleh INT UNSIGNED NULL,
  status VARCHAR(30) NOT NULL,
  catatan VARCHAR(255) NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_riwayat_status_izin (izin_id, dibuat_pada),
  CONSTRAINT fk_riwayat_status_izin
    FOREIGN KEY (izin_id) REFERENCES izin (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_riwayat_status_user
    FOREIGN KEY (diubah_oleh) REFERENCES users (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO users (username, nama, peran, password_hash) VALUES
  ('piket', 'Guru Piket', 'piket', '$2y$10$Bbdy0uOtWFMBvgRdYG/B2uaZGUFMgfiyRhzLKYmvVaCxRWAynzCw.'),
  ('mapel', 'Guru Mapel', 'mapel', '$2y$10$Y1WutMGOvPs1rsjYUbylD.55SOIf.fs8G6sljkk0VDcFGpy9IYHZC'),
  ('satpam', 'Satpam', 'satpam', '$2y$10$h8qqJMqw1Tt5MdCgLKXexOZQNpU5nqKenPw7StLDiwZEg96NDHySu');

INSERT IGNORE INTO kelas (nama_kelas, jurusan) VALUES
  ('XI RPL 1', 'RPL'),
  ('XI TKJ 1', 'TKJ'),
  ('XI DKV 1', 'DKV'),
  ('XI AKL 1', 'AKL');

-- Semua baris berikut adalah data siswa contoh/fiktif.
INSERT IGNORE INTO siswa (nis, nama, jk, kelas_id)
SELECT contoh.nis, contoh.nama, contoh.jk, kelas.id
FROM (
  SELECT '11001' AS nis, 'Aditya Pratama' AS nama, 'L' AS jk, 'XI RPL 1' AS nama_kelas
  UNION ALL SELECT '11002', 'Alya Putri', 'P', 'XI RPL 1'
  UNION ALL SELECT '11003', 'Andi Saputra', 'L', 'XI RPL 1'
  UNION ALL SELECT '11004', 'Annisa Rahma', 'P', 'XI RPL 1'
  UNION ALL SELECT '11005', 'Bagas Maulana', 'L', 'XI RPL 1'
  UNION ALL SELECT '11006', 'Citra Lestari', 'P', 'XI RPL 1'
  UNION ALL SELECT '11007', 'Dimas Ramadhan', 'L', 'XI RPL 1'
  UNION ALL SELECT '11008', 'Fajar Nugraha', 'L', 'XI RPL 1'
  UNION ALL SELECT '11009', 'Intan Permata', 'P', 'XI RPL 1'
  UNION ALL SELECT '11010', 'Maya Anggraini', 'P', 'XI RPL 1'
  UNION ALL SELECT '11011', 'Rafi Kurniawan', 'L', 'XI RPL 1'
  UNION ALL SELECT '11012', 'Rani Oktavia', 'P', 'XI RPL 1'
  UNION ALL SELECT '11013', 'Rizky Firmansyah', 'L', 'XI RPL 1'
  UNION ALL SELECT '11014', 'Siti Nurhaliza', 'P', 'XI RPL 1'
  UNION ALL SELECT '11015', 'Yoga Pratama', 'L', 'XI RPL 1'
  UNION ALL SELECT '12001', 'Akbar Maulana', 'L', 'XI TKJ 1'
  UNION ALL SELECT '12002', 'Bella Safitri', 'P', 'XI TKJ 1'
  UNION ALL SELECT '12003', 'Cahyo Setiawan', 'L', 'XI TKJ 1'
  UNION ALL SELECT '12004', 'Dewi Kartika', 'P', 'XI TKJ 1'
  UNION ALL SELECT '12005', 'Eko Firmansyah', 'L', 'XI TKJ 1'
  UNION ALL SELECT '12006', 'Fitri Amelia', 'P', 'XI TKJ 1'
  UNION ALL SELECT '12007', 'Gilang Ramadhan', 'L', 'XI TKJ 1'
  UNION ALL SELECT '12008', 'Hana Aprilia', 'P', 'XI TKJ 1'
  UNION ALL SELECT '12009', 'Ilham Fauzi', 'L', 'XI TKJ 1'
  UNION ALL SELECT '12010', 'Jihan Aulia', 'P', 'XI TKJ 1'
  UNION ALL SELECT '12011', 'Kevin Saputra', 'L', 'XI TKJ 1'
  UNION ALL SELECT '12012', 'Laila Zahra', 'P', 'XI TKJ 1'
  UNION ALL SELECT '12013', 'Miko Prasetyo', 'L', 'XI TKJ 1'
  UNION ALL SELECT '12014', 'Nadia Putri', 'P', 'XI TKJ 1'
  UNION ALL SELECT '12015', 'Rangga Wijaya', 'L', 'XI TKJ 1'
  UNION ALL SELECT '13001', 'Aldi Setiawan', 'L', 'XI DKV 1'
  UNION ALL SELECT '13002', 'Anisa Fitri', 'P', 'XI DKV 1'
  UNION ALL SELECT '13003', 'Bayu Pamungkas', 'L', 'XI DKV 1'
  UNION ALL SELECT '13004', 'Clara Maharani', 'P', 'XI DKV 1'
  UNION ALL SELECT '13005', 'Daffa Alfarizi', 'L', 'XI DKV 1'
  UNION ALL SELECT '13006', 'Elsa Novita', 'P', 'XI DKV 1'
  UNION ALL SELECT '13007', 'Farhan Akmal', 'L', 'XI DKV 1'
  UNION ALL SELECT '13008', 'Gita Puspita', 'P', 'XI DKV 1'
  UNION ALL SELECT '13009', 'Hafiz Rahman', 'L', 'XI DKV 1'
  UNION ALL SELECT '13010', 'Indah Wulandari', 'P', 'XI DKV 1'
  UNION ALL SELECT '13011', 'Joko Santoso', 'L', 'XI DKV 1'
  UNION ALL SELECT '13012', 'Kirana Dewi', 'P', 'XI DKV 1'
  UNION ALL SELECT '13013', 'Lutfi Hakim', 'L', 'XI DKV 1'
  UNION ALL SELECT '13014', 'Mila Apriliani', 'P', 'XI DKV 1'
  UNION ALL SELECT '13015', 'Naufal Hidayat', 'L', 'XI DKV 1'
  UNION ALL SELECT '14001', 'Arif Nugroho', 'L', 'XI AKL 1'
  UNION ALL SELECT '14002', 'Ayu Lestari', 'P', 'XI AKL 1'
  UNION ALL SELECT '14003', 'Bima Prakoso', 'L', 'XI AKL 1'
  UNION ALL SELECT '14004', 'Dina Marlina', 'P', 'XI AKL 1'
  UNION ALL SELECT '14005', 'Fikri Ramadhan', 'L', 'XI AKL 1'
  UNION ALL SELECT '14006', 'Gina Aprilia', 'P', 'XI AKL 1'
  UNION ALL SELECT '14007', 'Hendra Saputra', 'L', 'XI AKL 1'
  UNION ALL SELECT '14008', 'Intan Pertiwi', 'P', 'XI AKL 1'
  UNION ALL SELECT '14009', 'Kiki Amelia', 'P', 'XI AKL 1'
  UNION ALL SELECT '14010', 'Leo Kurniawan', 'L', 'XI AKL 1'
  UNION ALL SELECT '14011', 'Mira Anggraini', 'P', 'XI AKL 1'
  UNION ALL SELECT '14012', 'Nanda Putra', 'L', 'XI AKL 1'
  UNION ALL SELECT '14013', 'Putri Handayani', 'P', 'XI AKL 1'
  UNION ALL SELECT '14014', 'Reza Firmansyah', 'L', 'XI AKL 1'
  UNION ALL SELECT '14015', 'Salsa Oktaviani', 'P', 'XI AKL 1'
) AS contoh
JOIN kelas ON kelas.nama_kelas = contoh.nama_kelas;
