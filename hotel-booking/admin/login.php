<?php
require dirname(__DIR__) . '/app/bootstrap.php';
if (Auth::user()) redirect('admin/index.php');
$error = '';
if (is_post()) {
    csrf_check();
    $error = Auth::attempt(strtolower(post('email')), (string)($_POST['password'] ?? '')) ?? '';
    if (!$error) redirect('admin/index.php');
}
$authStaff = true;
$authTitle = 'Staff sign in';
$authHeading = 'Staff sign in';
$authSub = APP_NAME . ' booking admin';
include dirname(__DIR__) . '/views/auth_top.php';
?>
<?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <label class="form-label" for="email">Staff email</label>
  <div class="input-icon mb-3"><i class="bi bi-envelope"></i>
    <input class="form-control" id="email" name="email" type="email" autocomplete="username" required autofocus value="<?= e(post('email')) ?>"></div>
  <label class="form-label" for="password">Password</label>
  <div class="input-icon mb-4"><i class="bi bi-lock"></i>
    <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
    <button class="pw-toggle" type="button" data-toggle-password="password" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
  <button class="btn btn-oxblood btn-lg w-100" type="submit">Sign in</button>
</form>
<p class="auth-alt small text-muted">Booking as a guest? <a href="<?= url('login.php') ?>">Guest sign in</a></p>
<?php include dirname(__DIR__) . '/views/auth_bottom.php'; ?>
