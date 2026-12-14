<?php require 'inc.php';
if (!empty($_SESSION['u'])) { header('Location: '.($_SESSION['u']['role']==='admin'?'admin.php':'user.php')); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $s = $pdo->prepare('SELECT * FROM users WHERE email=?'); $s->execute([trim($_POST['email'])]); $u = $s->fetch();
  if ($u && password_verify($_POST['password'], $u['password'])) {
    session_regenerate_id(true); $_SESSION['u'] = ['id'=>$u['id'],'nama'=>$u['nama'],'role'=>$u['role']];
    header('Location: index.php'); exit;
  }
  $err = 'Email atau kata sandi salah.';
}
head('Masuk', false, true); ?>
<div class="auth">
<?php auth_hero('Apa yang amburadul di kotamu? Sini, curhat ke Kita.', 'Jalan berlubang, sampah menggunung, lampu padam? Ceritain aja di sini, nanti kamu bisa pantau sampai petugas turun tangan.'); ?>
<form method="post" class="card auth-card"><img class="auth-mark" src="assets/favicon.png" alt=""><h2>Selamat datang kembali</h2><p class="muted sub">Masuk untuk membuat dan memantau pengaduanmu.</p>
<?php if ($err) echo '<p class="err">'.e($err).'</p>'; ?>
<label>Email<input type="email" name="email" placeholder="nama@email.com" required></label>
<label>Kata sandi<input type="password" name="password" placeholder="Masukkan kata sandi" required></label>
<button>Masuk</button><p class="muted">Belum punya akun? <a href="register.php">Daftar</a></p></form>
</div>
<?php foot();
