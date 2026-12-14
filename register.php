<?php require 'inc.php'; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $n = trim($_POST['nama']); $m = trim($_POST['email']); $p = $_POST['password'];
  if (strlen($p) < 6) $err = 'Kata sandi minimal 6 karakter.';
  else {
    $c = $pdo->prepare('SELECT 1 FROM users WHERE email=?'); $c->execute([$m]);
    if ($c->fetch()) $err = 'Email sudah terdaftar.';
    else { $pdo->prepare("INSERT INTO users(nama,email,password,role) VALUES(?,?,?,'user')")
               ->execute([$n,$m,password_hash($p,PASSWORD_DEFAULT)]);
           flash('Akun dibuat. Silakan masuk.'); header('Location: index.php'); exit; }
  }
}
head('Daftar', false, true); ?>
<div class="auth">
<?php auth_hero('Satu suara, satu laporan, satu kota yang lebih baik.', 'Buat akun gratis, laporkan masalah di sekitarmu, dan lihat prosesnya dari dikirim sampai tuntas.'); ?>
<form method="post" class="card auth-card"><img class="auth-mark" src="assets/favicon.png" alt=""><h2>Buat akun</h2><p class="muted sub">Cukup satu menit untuk mulai melapor.</p>
<?php if ($err) echo '<p class="err">'.e($err).'</p>'; ?>
<label>Nama lengkap<input name="nama" placeholder="Nama kamu" required></label>
<label>Email<input type="email" name="email" placeholder="nama@email.com" required></label>
<label>Kata sandi<input type="password" name="password" placeholder="Minimal 6 karakter" required></label>
<button>Daftar</button><p class="muted">Sudah punya akun? <a href="index.php">Masuk</a></p></form>
</div>
<?php foot();
