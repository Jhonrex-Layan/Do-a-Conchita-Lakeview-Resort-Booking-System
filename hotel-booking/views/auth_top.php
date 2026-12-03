<?php
/**
 * Shared two-panel layout for sign in / create account / staff sign in.
 * Expects: $authTitle (page title), $authHeading, $authSub (optional), $authStaff (bool, optional).
 */
$authStaff = $authStaff ?? false;
?><!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#6b1822">
  <?php if ($authStaff): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
  <title><?= e($authTitle) ?> | <?= e(APP_NAME) ?></title>
  <script>(function(){try{var t=localStorage.getItem('dc-theme');if(t!=='dark'&&t!=='light')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';var r=document.documentElement;r.setAttribute('data-theme',t);r.setAttribute('data-bs-theme',t);}catch(e){}})();</script>
  <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="auth">
<div class="auth-shell">
  <aside class="auth-brand">
    <a href="<?= url('index.php') ?>" class="auth-logo-link" aria-label="Back to the home page">
      <img class="auth-logo" src="<?= asset('img/logo-512.png') ?>" width="340" height="340" alt="Doña Conchita Hotel sign">
    </a>
    <div class="auth-points">
      <?php if ($authStaff): ?>
        <p class="auth-tag">Front desk &amp; administration</p>
        <ul>
          <li><i class="bi bi-calendar-check"></i> Bookings, check-in and billing</li>
          <li><i class="bi bi-grid-3x3-gap"></i> Live room monitoring</li>
          <li><i class="bi bi-shield-check"></i> ID verification</li>
        </ul>
      <?php else: ?>
        <p class="auth-tag">Your stay, in one place</p>
        <ul>
          <li><i class="bi bi-lightning-charge"></i> Book faster. Your details are filled in for you</li>
          <li><i class="bi bi-journal-text"></i> See every booking and its status</li>
          <li><i class="bi bi-x-circle"></i> Cancel online before your stay</li>
        </ul>
      <?php endif; ?>
    </div>
  </aside>
  <main class="auth-panel" id="content">
    <button type="button" class="btn theme-toggle auth-theme" data-theme-toggle aria-label="Switch to dark mode" aria-pressed="false"><i class="bi bi-moon-stars"></i></button>
    <div class="auth-box">
      <a class="auth-back" href="<?= url('index.php') ?>"><i class="bi bi-arrow-left"></i> Back to the home page</a>
      <h1 class="h3"><?= e($authHeading) ?></h1>
      <?php if (!empty($authSub)): ?><p class="text-muted"><?= e($authSub) ?></p><?php endif; ?>
      <?= flash_render() ?>
