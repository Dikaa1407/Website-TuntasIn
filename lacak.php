<?php require 'inc.php';
if (empty($_SESSION['u'])) { header('Location: index.php'); exit; }
$u = $_SESSION['u']; $admin = $u['role'] === 'admin'; $id = (int)($_GET['id'] ?? 0);
function ambil($pdo, $id, $u, $admin){
  $sql = 'SELECT p.*, us.nama, '.SQL_JAM.' AS jam FROM pengaduan p JOIN users us ON us.id=p.user_id WHERE p.id=?'.($admin ? '' : ' AND p.user_id=?');
  $s = $pdo->prepare($sql); $s->execute($admin ? [$id] : [$id, $u['id']]); return $s->fetch();
}
$p = ambil($pdo, $id, $u, $admin);
if (!$p) { flash('Laporan tidak ditemukan.', true); header('Location: '.($admin ? 'admin.php' : 'user.php')); exit; }

// Eskalasi oleh pelapor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eskalasi']) && !$admin) {
  if (tertunda($p) && !$p['eskalasi']) {
    $pdo->prepare('UPDATE pengaduan SET eskalasi=1 WHERE id=?')->execute([$id]);
    log_add($pdo, $id, $p['status'], 'Pelapor meminta laporan ini dieskalasi karena belum ada pembaruan.', 'user');
    flash('Laporan dieskalasi. Admin akan menerima penanda prioritas.');
  }
  header('Location: lacak.php?id='.$id); exit;
}

$logs = $pdo->prepare('SELECT * FROM pengaduan_log WHERE pengaduan_id=? ORDER BY id'); $logs->execute([$id]); $logs = $logs->fetchAll();
$per = []; $terakhir = null; $esk = null;
foreach ($logs as $l) {
  if ($l['oleh'] === 'user') { $esk = $l; continue; }
  $per[$l['status']] = $l; $terakhir = $l;
}
// Susun langkah timeline
$ditolak = $p['status'] === 'Ditolak';
if ($ditolak) { $steps = array_values(array_filter(ALUR, fn($s) => isset($per[$s]))); $steps[] = 'Ditolak'; }
else $steps = ALUR;
$cur = array_search($p['status'], $steps);
$tunda = tertunda($p);
$hari = $p['jam'] === null ? 0 : intdiv((int)$p['jam'], 24);
head('Lacak '.kode($id), true); ?>
<div class="detail">
<a class="back" href="<?= $admin ? 'admin.php' : 'user.php' ?>">← <?= $admin ? 'Dasbor admin' : 'Pengaduan saya' ?></a>
<div class="card">
<div class="row"><div><h2 style="margin:0"><?= e($p['judul']) ?></h2>
<p class="muted" style="margin:2px 0"><?= e($p['kategori']) ?> · <?= e($p['lokasi']) ?><?= $admin ? ' · Oleh '.e($p['nama']) : '' ?></p>
<span class="kode"><?= kode($id) ?></span></div>
<div class="badges"><?php if ($tunda) echo '<span class="badge tunda">Tertunda</span>'; if ($p['eskalasi']) echo '<span class="badge eskalasi">Dieskalasi</span>'; ?>
<span class="badge <?= strtolower($p['status']) ?>"><?= e($p['status']) ?></span></div></div>

<div class="latest"><b>Pembaruan terbaru</b>
<?php if ($terakhir && $terakhir['oleh'] === 'admin'): ?>
  <span><?= e(LABEL[$terakhir['status']]) ?> · <?= e(tgl($terakhir['created_at'])) ?></span>
  <?php if ($terakhir['catatan']) echo '<p style="margin:4px 0 0">'.nl2br(e($terakhir['catatan'])).'</p>'; ?>
<?php else: ?><span class="muted">Belum ada pembaruan dari petugas.</span><?php endif; ?>
<?php if ($tunda): ?><p class="muted" style="margin:6px 0 0">Tidak ada pembaruan selama <?= $hari ?> hari.<?= !$admin && !$p['eskalasi'] ? ' Kamu bisa mengeskalasi laporan ini bila terlalu lama.' : '' ?></p><?php endif; ?>
<?php if ($esk): ?><p class="muted" style="margin:6px 0 0">Dieskalasi pada <?= e(tgl($esk['created_at'])) ?>.</p><?php endif; ?></div>

<ol class="timeline">
<?php foreach ($steps as $i => $st):
  $stateCls = $st === 'Ditolak' ? 'fail' : ($i < $cur ? 'done' : ($i === $cur ? (in_array($st, ['Selesai']) ? 'done' : 'now') : 'todo'));
  $lg = $per[$st] ?? null; ?>
  <li class="<?= $stateCls ?>"><span class="dot"><?= $stateCls === 'done' ? '✓' : ($stateCls === 'fail' ? '✕' : '') ?></span>
    <div class="top"><span><?= e(LABEL[$st]) ?></span><?php if ($lg) echo '<time>'.e(tgl($lg['created_at'])).'</time>'; ?></div>
    <p><?= $stateCls === 'todo' ? 'Belum dimulai.' : e($lg && $lg['catatan'] ? $lg['catatan'] : DESKRIPSI[$st]) ?></p></li>
<?php endforeach; ?></ol>

<div class="foto2">
  <div><b>SEBELUM</b><div class="box"><?php if ($p['foto_sebelum']) echo '<img src="uploads/'.e($p['foto_sebelum']).'" alt="Foto sebelum">'; else echo 'Tidak ada foto'; ?></div>
    <?= e(tgl($p['created_at'])) ?><br>Dilaporkan pengguna</div>
  <div><b>SESUDAH</b><div class="box"><?php if ($p['foto_sesudah']) echo '<img src="uploads/'.e($p['foto_sesudah']).'" alt="Foto sesudah">'; else echo 'Belum diperbarui'; ?></div>
    <?= $p['foto_sesudah'] ? 'Diunggah petugas' : 'Menunggu penyelesaian' ?></div>
</div>

<?php if ($p['lat'] !== null): ?>
<h3 style="margin-top:20px">Lokasi kejadian</h3>
<div id="peta-lihat" class="peta peta-lg" data-lat="<?= e($p['lat']) ?>" data-lng="<?= e($p['lng']) ?>"></div>
<p class="muted"><?= e($p['lat']) ?>, <?= e($p['lng']) ?> · <a href="https://www.google.com/maps?q=<?= e($p['lat']) ?>,<?= e($p['lng']) ?>" target="_blank" rel="noopener">Buka di Google Maps</a></p>
<?php endif; ?>

<?php if (!$admin && $tunda && !$p['eskalasi']): ?>
<form method="post" onsubmit="return confirm('Eskalasikan laporan ini?')"><input type="hidden" name="eskalasi" value="1"><button class="btn-esk">Eskalasi laporan</button></form>
<?php endif; ?>
</div></div>
<?php foot(true);
