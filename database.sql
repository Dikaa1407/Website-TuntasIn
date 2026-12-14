CREATE DATABASE IF NOT EXISTS pengaduan_kota CHARACTER SET utf8mb4;
USE pengaduan_kota;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pengaduan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  lokasi VARCHAR(200) NOT NULL,
  isi TEXT NOT NULL,
  status ENUM('Dikirim','Diverifikasi','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Dikirim',
  tanggapan TEXT NULL,
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  foto_sebelum VARCHAR(255) NULL,
  foto_sesudah VARCHAR(255) NULL,
  eskalasi TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Riwayat perjalanan laporan (tracking)
CREATE TABLE IF NOT EXISTS pengaduan_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengaduan_id INT NOT NULL,
  status VARCHAR(20) NOT NULL,
  catatan TEXT NULL,
  oleh ENUM('sistem','admin','user') NOT NULL DEFAULT 'sistem',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengaduan_id) REFERENCES pengaduan(id) ON DELETE CASCADE
);
-- Akun admin dibuat otomatis oleh inc.php saat halaman pertama dibuka:
-- admin@kota.id / admin123
