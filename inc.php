<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
$pdo = new PDO('mysql:host=localhost;dbname=pengaduan_kota;charset=utf8mb4', 'root', '', [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

const KATEGORI = ['Jalan rusak','Sampah','Lampu jalan','Banjir & drainase','Keamanan','Fasilitas umum','Lainnya'];
// Alur status yang dilihat pelapor (urut). 'Ditolak' adalah status akhir alternatif.
const STATUS = ['Dikirim','Diverifikasi','Diproses','Selesai','Ditolak'];
const ALUR   = ['Dikirim','Diverifikasi','Diproses','Selesai'];
const LABEL  = ['Dikirim'=>'Laporan dikirim','Diverifikasi'=>'Sedang diverifikasi','Diproses'=>'Sedang diproses','Selesai'=>'Selesai ditangani','Ditolak'=>'Laporan ditolak'];
const DESKRIPSI = ['Dikirim'=>'Laporan sudah tercatat di sistem.','Diverifikasi'=>'Petugas memeriksa kelengkapan laporan dan lokasinya.','Diproses'=>'Petugas sedang menangani masalah di lapangan.','Selesai'=>'Masalah sudah ditangani.','Ditolak'=>'Laporan tidak dapat ditindaklanjuti.'];
const HARI_TUNDA = 3;                       // laporan dianggap tertunda bila tanpa pembaruan petugas selama N hari
const PETA_DEFAULT = [-6.2088, 106.8456, 12]; // lat, lng, zoom awal peta (ganti sesuai kota Anda)
define('UPLOAD_DIR', __DIR__.'/uploads/');
// Subquery waktu pembaruan terakhir dari petugas/sistem (alias tabel pengaduan = p)
const SQL_JAM = "TIMESTAMPDIFF(HOUR,(SELECT MAX(l.created_at) FROM pengaduan_log l WHERE l.pengaduan_id=p.id AND l.oleh<>'user'),NOW())";

// Migrasi otomatis (aman dijalankan berulang): menambah kolom & tabel fitur peta + tracking
function migrasi($pdo){
  $ada = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pengaduan' AND COLUMN_NAME='lat'")->fetchColumn();
  if ($ada) return;
  $pdo->exec("ALTER TABLE pengaduan MODIFY status ENUM('Menunggu','Dikirim','Diverifikasi','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Dikirim'");
  $pdo->exec("UPDATE pengaduan SET status='Dikirim' WHERE status='Menunggu'");
  $pdo->exec("ALTER TABLE pengaduan MODIFY status ENUM('Dikirim','Diverifikasi','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Dikirim',
    ADD lat DECIMAL(10,7) NULL, ADD lng DECIMAL(10,7) NULL,
    ADD foto_sebelum VARCHAR(255) NULL, ADD foto_sesudah VARCHAR(255) NULL,
    ADD eskalasi TINYINT(1) NOT NULL DEFAULT 0");
  $pdo->exec("CREATE TABLE IF NOT EXISTS pengaduan_log (
    id INT AUTO_INCREMENT PRIMARY KEY, pengaduan_id INT NOT NULL, status VARCHAR(20) NOT NULL,
    catatan TEXT NULL, oleh ENUM('sistem','admin','user') NOT NULL DEFAULT 'sistem',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengaduan_id) REFERENCES pengaduan(id) ON DELETE CASCADE)");
  // Isi riwayat untuk laporan lama
  $pdo->exec("INSERT INTO pengaduan_log(pengaduan_id,status,catatan,oleh,created_at) SELECT id,'Dikirim','Laporan diterima','sistem',created_at FROM pengaduan");
  $pdo->exec("INSERT INTO pengaduan_log(pengaduan_id,status,catatan,oleh) SELECT id,status,tanggapan,'admin' FROM pengaduan WHERE status<>'Dikirim'");
}
migrasi($pdo);

// Buat akun admin otomatis jika belum ada
if (!$pdo->query("SELECT 1 FROM users WHERE role='admin'")->fetch())
  $pdo->prepare("INSERT INTO users(nama,email,password,role) VALUES('Administrator','admin@kota.id',?,'admin')")
      ->execute([password_hash('admin123', PASSWORD_DEFAULT)]);

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function need($role){ if (empty($_SESSION['u']) || $_SESSION['u']['role'] !== $role) { header('Location: index.php'); exit; } }
function flash($m, $err = false){ $_SESSION['flash'] = $m; $_SESSION['flash_err'] = $err; }
function kode($id){ return 'LP-'.str_pad((string)$id, 5, '0', STR_PAD_LEFT); }
function tertunda($r){ return !in_array($r['status'], ['Selesai','Ditolak']) && $r['jam'] !== null && (int)$r['jam'] >= HARI_TUNDA*24; }
function tgl($t){ return date('d M Y, H:i', strtotime($t)); }
function log_add($pdo, $id, $status, $catatan, $oleh){
  $pdo->prepare('INSERT INTO pengaduan_log(pengaduan_id,status,catatan,oleh) VALUES(?,?,?,?)')
      ->execute([$id, $status, ($catatan === '' ? null : $catatan), $oleh]);
}
// Simpan foto upload. Return: null = tidak ada file, false = tidak valid, string = nama file tersimpan
function simpan_foto($f){
  if (empty($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
  if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 3*1024*1024) return false;
  $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if (!isset($ext[$mime]) || !@getimagesize($f['tmp_name'])) return false;
  if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
  $n = bin2hex(random_bytes(12)).'.'.$ext[$mime];
  return move_uploaded_file($f['tmp_name'], UPLOAD_DIR.$n) ? $n : false;
}
function hapus_foto($n){ if ($n && preg_match('/^[a-f0-9]+\.(jpg|png|webp)$/', $n)) @unlink(UPLOAD_DIR.$n); }

function head($t, $map = false, $auth = false){
  $u = $_SESSION['u'] ?? null; ?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#0e8174">
<title><?= e($t) ?> · TuntasIn | Pengaduan &amp; Keluhan Masyarakat</title>
<link rel="icon" type="image/png" href="assets/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="style.css">
<?php if ($map) echo '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">'; ?></head><body<?= $auth ? ' class="auth-page"' : '' ?>>
<?php if ($auth): ?><span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span>
<?php else: ?>
<header><a class="brand" href="index.php" aria-label="TuntasIn - beranda"><img src="assets/logo-sm.png" alt="TuntasIn - Pengaduan &amp; Keluhan Masyarakat"></a>
<nav><?php if ($u): ?><span class="chip"><i><?= e(mb_strtoupper(mb_substr($u['nama'],0,1))) ?></i><?= e($u['nama']) ?> <small><?= e($u['role']) ?></small></span><a class="navbtn" href="logout.php">Keluar</a>
<?php else: ?><a href="index.php">Masuk</a><a class="navbtn" href="register.php">Daftar</a><?php endif; ?></nav></header>
<?php endif; ?><main>
<?php if (!empty($_SESSION['flash'])) { echo '<div class="flash'.(!empty($_SESSION['flash_err'])?' err-box':'').'">'.e($_SESSION['flash']).'</div>'; unset($_SESSION['flash'], $_SESSION['flash_err']); }
}
// Panel kiri halaman masuk/daftar: logo besar + tagline
function auth_hero($judul, $teks){ ?>
<section class="auth-hero">
  <div class="logo-card"><img src="assets/logo.png" alt="TuntasIn - Pengaduan &amp; Keluhan Masyarakat"></div>
  <h1><?= $judul ?></h1><p><?= $teks ?></p>
  <ul class="perks"><li><span>📣</span>Lapor dalam hitungan menit</li><li><span>📍</span>Tandai lokasi langsung di peta</li><li><span>✅</span>Pantau sampai benar-benar tuntas</li></ul>
</section>
<?php }
// Banner sapaan di dasbor
function banner($judul, $sub){ ?>
<section class="banner"><div><h2><?= e($judul) ?></h2><p><?= e($sub) ?></p></div><img src="assets/favicon.png" alt="" aria-hidden="true"></section>
<?php }
function kosong($teks){ echo '<div class="kosong"><img src="assets/favicon.png" alt=""><p>'.e($teks).'</p></div>'; }
function foot($map = false){
  echo '</main><footer><img src="assets/logo-sm.png" alt="TuntasIn"><span>Proyek akhir semester · Sistem Pengaduan &amp; Keluhan Masyarakat</span></footer>';
  if ($map) echo '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script src="peta.js"></script>';
  echo '</body></html>';
}
