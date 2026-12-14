<?php require 'inc.php'; need('user'); $uid = $_SESSION['u']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['hapus'])) {
    $f = $pdo->prepare("SELECT foto_sebelum FROM pengaduan WHERE id=? AND user_id=? AND status='Dikirim'"); $f->execute([$_POST['hapus'],$uid]); $foto = $f->fetchColumn();
    $pdo->prepare("DELETE FROM pengaduan WHERE id=? AND user_id=? AND status='Dikirim'")->execute([$_POST['hapus'],$uid]);
    hapus_foto($foto);
    flash('Pengaduan dihapus.');
  } else {
    $lat = filter_var($_POST['lat'] ?? '', FILTER_VALIDATE_FLOAT); $lng = filter_var($_POST['lng'] ?? '', FILTER_VALIDATE_FLOAT);
    if ($lat === false || $lng === false || abs($lat) > 90 || abs($lng) > 180) { flash('Tandai titik lokasi di peta terlebih dahulu.', true); header('Location: user.php'); exit; }
    $foto = simpan_foto($_FILES['foto'] ?? null);
    if ($foto === false) { flash('Foto tidak valid. Gunakan JPG/PNG/WebP maksimal 3 MB.', true); header('Location: user.php'); exit; }
    $k = in_array($_POST['kategori'], KATEGORI) ? $_POST['kategori'] : 'Lainnya';
    $pdo->prepare('INSERT INTO pengaduan(user_id,judul,kategori,lokasi,isi,lat,lng,foto_sebelum) VALUES(?,?,?,?,?,?,?,?)')
        ->execute([$uid, trim($_POST['judul']), $k, trim($_POST['lokasi']), trim($_POST['isi']), $lat, $lng, $foto]);
    log_add($pdo, $pdo->lastInsertId(), 'Dikirim', 'Laporan diterima sistem.', 'sistem');
    flash('Pengaduan terkirim. Kamu bisa memantau perkembangannya lewat tombol "Lacak laporan".');
  }
  header('Location: user.php'); exit;
}
$s = $pdo->prepare('SELECT p.*, '.SQL_JAM.' AS jam FROM pengaduan p WHERE p.user_id=? ORDER BY p.id DESC'); $s->execute([$uid]); $rows = $s->fetchAll();
head('Pengaduan saya', true); banner('Halo, '.$_SESSION['u']['nama'].'!', 'Ada masalah di sekitarmu? Laporkan di sini dan pantau sampai tuntas.'); ?>
<div class="grid">
<form method="post" enctype="multipart/form-data" class="card"><h2>Tulis pengaduan</h2>
<label>Judul<input name="judul" maxlength="150" required placeholder="Contoh: Lubang besar di Jl. Sudirman"></label>
<label>Kategori<select name="kategori"><?php foreach (KATEGORI as $k) echo '<option>'.e($k).'</option>'; ?></select></label>
<label>Lokasi (alamat/patokan)<input name="lokasi" required placeholder="Alamat atau patokan"></label>
<div class="field"><span class="lbl">Titik lokasi di peta</span>
  <div class="cari"><input id="cari-lokasi" type="search" placeholder="Cari jalan atau tempat"><button type="button" id="btn-cari">Cari</button></div>
  <div id="peta-pilih" class="peta" data-lat="<?= PETA_DEFAULT[0] ?>" data-lng="<?= PETA_DEFAULT[1] ?>" data-zoom="<?= PETA_DEFAULT[2] ?>"></div>
  <div class="peta-bar"><span id="koordinat" class="muted">Ketuk peta untuk menandai lokasi masalah</span><button type="button" class="ghost2" id="btn-gps">Lokasi saya</button></div>
  <input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng"></div>
<label>Foto kondisi saat ini (opsional)<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>
<label>Ceritakan masalahnya<textarea name="isi" rows="5" required></textarea></label>
<button>Kirim pengaduan</button></form>
<section><h2>Pengaduan saya (<?= count($rows) ?>)</h2>
<?php if (!$rows) kosong('Belum ada pengaduan. Isi formulir di samping untuk mulai.');
foreach ($rows as $r): ?>
<article class="card"><div class="row"><div><h3><?= e($r['judul']) ?></h3><span class="kode"><?= kode($r['id']) ?></span></div>
<div class="badges"><?php if (tertunda($r)) echo '<span class="badge tunda">Tertunda</span>'; if ($r['eskalasi']) echo '<span class="badge eskalasi">Dieskalasi</span>'; ?>
<span class="badge <?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></div></div>
<p class="muted"><?= e($r['kategori']) ?> · <?= e($r['lokasi']) ?> · <?= e(date('d M Y', strtotime($r['created_at']))) ?></p>
<p><?= nl2br(e($r['isi'])) ?></p>
<?php if ($r['tanggapan']): ?><p class="reply"><b>Tanggapan petugas:</b><br><?= nl2br(e($r['tanggapan'])) ?></p><?php endif; ?>
<a class="btn" href="lacak.php?id=<?= $r['id'] ?>">Lacak laporan</a>
<?php if ($r['status']==='Dikirim'): ?><form method="post" onsubmit="return confirm('Hapus pengaduan ini?')"><input type="hidden" name="hapus" value="<?= $r['id'] ?>"><button class="ghost">Hapus</button></form><?php endif; ?>
</article><?php endforeach; ?></section></div>
<?php foot(true);
