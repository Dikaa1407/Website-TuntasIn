<?php require 'inc.php'; need('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $back = 'Location: admin.php'.(!empty($_GET['status'])?'?status='.urlencode($_GET['status']):'');
  if (isset($_POST['hapus'])) {
    $f = $pdo->prepare('SELECT foto_sebelum, foto_sesudah FROM pengaduan WHERE id=?'); $f->execute([$_POST['hapus']]); $fo = $f->fetch();
    $pdo->prepare('DELETE FROM pengaduan WHERE id=?')->execute([$_POST['hapus']]);
    if ($fo) { hapus_foto($fo['foto_sebelum']); hapus_foto($fo['foto_sesudah']); }
    flash('Pengaduan dihapus.');
  } elseif (in_array($_POST['status'], STATUS)) {
    $o = $pdo->prepare('SELECT status, tanggapan, foto_sesudah FROM pengaduan WHERE id=?'); $o->execute([$_POST['id']]); $old = $o->fetch();
    if ($old) {
      $tg = trim($_POST['tanggapan']);
      $foto = simpan_foto($_FILES['foto_sesudah'] ?? null);
      if ($foto === false) { flash('Foto tidak valid. Gunakan JPG/PNG/WebP maksimal 3 MB.', true); header($back); exit; }
      $berubah = $_POST['status'] !== $old['status'] || ($tg !== '' && $tg !== (string)$old['tanggapan']) || $foto !== null;
      if ($berubah) {
        if ($foto !== null) hapus_foto($old['foto_sesudah']);
        $pdo->prepare('UPDATE pengaduan SET status=?, tanggapan=?, foto_sesudah=COALESCE(?,foto_sesudah), eskalasi=0 WHERE id=?')
            ->execute([$_POST['status'], $tg, $foto, $_POST['id']]);
        log_add($pdo, $_POST['id'], $_POST['status'], $tg, 'admin');
        flash('Pengaduan diperbarui. Riwayat pelacakan ditambahkan.');
      } else flash('Tidak ada perubahan.');
    }
  }
  header($back); exit;
}
$cnt = array_fill_keys(STATUS, 0);
foreach ($pdo->query('SELECT status, COUNT(*) c FROM pengaduan GROUP BY status') as $r) $cnt[$r['status']] = $r['c'];
$nEsk = $pdo->query("SELECT COUNT(*) FROM pengaduan WHERE eskalasi=1 AND status NOT IN ('Selesai','Ditolak')")->fetchColumn();
$f = $_GET['status'] ?? '';
$w = ''; $par = [];
if (in_array($f, STATUS)) { $w = ' WHERE p.status=?'; $par = [$f]; }
elseif ($f === 'eskalasi') $w = " WHERE p.eskalasi=1 AND p.status NOT IN ('Selesai','Ditolak')";
$s = $pdo->prepare('SELECT p.*, u.nama, '.SQL_JAM.' AS jam FROM pengaduan p JOIN users u ON u.id=p.user_id'.$w.' ORDER BY p.eskalasi DESC, p.id DESC');
$s->execute($par); $rows = $s->fetchAll();
head('Dasbor admin'); banner('Dasbor admin', 'Kelola dan tindak lanjuti pengaduan masyarakat dari satu tempat.'); ?>
<div class="stats"><?php foreach (STATUS as $st): ?><a class="card stat" href="admin.php?status=<?= $st ?>"><b><?= $cnt[$st] ?></b><span><?= $st ?></span></a><?php endforeach; ?>
<a class="card stat" href="admin.php?status=eskalasi"><b><?= $nEsk ?></b><span>Dieskalasi</span></a>
<a class="card stat" href="admin.php"><b><?= array_sum($cnt) ?></b><span>Semua</span></a></div>
<?php if (!$rows) kosong('Tidak ada pengaduan pada filter ini.');
foreach ($rows as $r): ?>
<article class="card"><div class="row"><div><h3><?= e($r['judul']) ?></h3><span class="kode"><?= kode($r['id']) ?></span></div>
<div class="badges"><?php if (tertunda($r)) echo '<span class="badge tunda">Tertunda</span>'; if ($r['eskalasi']) echo '<span class="badge eskalasi">Dieskalasi</span>'; ?>
<span class="badge <?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></div></div>
<p class="muted">Oleh <?= e($r['nama']) ?> · <?= e($r['kategori']) ?> · <?= e($r['lokasi']) ?> · <?= e(date('d M Y H:i', strtotime($r['created_at']))) ?>
<a class="lnk" href="lacak.php?id=<?= $r['id'] ?>"><?= $r['lat'] !== null ? 'Lihat peta &amp; riwayat' : 'Lihat riwayat' ?></a></p>
<p><?= nl2br(e($r['isi'])) ?></p>
<form method="post" enctype="multipart/form-data" class="inline"><input type="hidden" name="id" value="<?= $r['id'] ?>">
<select name="status"><?php foreach (STATUS as $st) echo '<option'.($st===$r['status']?' selected':'').'>'.$st.'</option>'; ?></select>
<input name="tanggapan" value="<?= e($r['tanggapan']) ?>" placeholder="Catatan/tanggapan untuk pelapor">
<button>Simpan</button>
<label class="full">Foto setelah ditangani (opsional)<input type="file" name="foto_sesudah" accept="image/jpeg,image/png,image/webp"></label></form>
<form method="post" onsubmit="return confirm('Hapus pengaduan ini?')"><input type="hidden" name="hapus" value="<?= $r['id'] ?>"><button class="ghost">Hapus</button></form>
</article><?php endforeach; foot();
