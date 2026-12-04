<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Explore the world';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#102a43">
<title><?= e($pageTitle) ?> | Wayfarer</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark site-nav sticky-top">
 <div class="container">
  <a class="navbar-brand brand" href="<?= url('index.php') ?>"><span class="brand-mark"><i class="bi bi-compass-fill"></i></span> WAYFARER<span class="brand-dot">.</span></a>
  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="mainNav">
   <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
    <li class="nav-item"><a class="nav-link <?= $currentPage==='destinations.php'?'active':'' ?>" href="<?= url('destinations.php') ?>">Destinations</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage==='packages.php'?'active':'' ?>" href="<?= url('packages.php') ?>">Packages</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage==='hotels.php'?'active':'' ?>" href="<?= url('hotels.php') ?>">Hotels</a></li>
    <li class="nav-item"><a class="nav-link <?= $currentPage==='transport.php'?'active':'' ?>" href="<?= url('transport.php') ?>">Transport</a></li>
    <?php if (is_admin()): ?><li class="nav-item"><a class="nav-link" href="<?= url('admin/dashboard.php') ?>">Admin</a></li>
    <?php elseif (is_logged_in()): ?><li class="nav-item"><a class="nav-link" href="<?= url('customer/dashboard.php') ?>">My account</a></li><?php endif; ?>
    <?php if (is_logged_in()): ?>
     <li class="nav-item"><a class="btn btn-light-outline btn-sm ms-lg-2" href="<?= url('auth/logout.php') ?>">Logout <i class="bi bi-box-arrow-right ms-1"></i></a></li>
    <?php else: ?>
     <li class="nav-item"><a class="nav-link ms-lg-2" href="<?= url('auth/login.php') ?>">Sign in</a></li>
     <li class="nav-item"><a class="btn btn-coral btn-sm ms-lg-2" href="<?= url('auth/register.php') ?>">Get started <i class="bi bi-arrow-up-right ms-1"></i></a></li>
    <?php endif; ?>
   </ul>
  </div>
 </div>
</nav>
<main>
<div class="container flash-wrap"><?php show_flash(); ?></div>
