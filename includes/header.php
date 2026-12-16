<?php
declare(strict_types=1);
$user = current_user();
$pageTitle = $pageTitle ?? 'MemSight';
$pageDescription = $pageDescription ?? APP_TAGLINE;
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | MemSight</title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <link rel="icon" type="image/jpeg" href="<?= asset('img/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/memsight.css') ?>" rel="stylesheet">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="bg-atmosphere" aria-hidden="true"></div>
<nav class="navbar navbar-expand-lg memsight-nav sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('index.php') ?>">
            <img src="<?= asset('img/logo.jpg') ?>" alt="MemSight logo" class="brand-logo">
            <span class="brand-text">MemSight</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link" href="<?= url('index.php') ?>"><i class="bi bi-house-door"></i>Home</a></li>
                <?php if ($user): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('dashboard.php') ?>"><i class="bi bi-speedometer2"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('analyze.php') ?>"><i class="bi bi-cpu"></i>Analyze</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= url('history.php') ?>"><i class="bi bi-clock-history"></i>History</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="<?= url('about.php') ?>"><i class="bi bi-info-circle"></i>About</a></li>
                <?php if ($user): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle user-chip" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-badge"></i> <?= e($user['username']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end memsight-dropdown">
                            <li><span class="dropdown-item-text small text-secondary"><i class="bi bi-person"></i> <?= e($user['full_name']) ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i> Sign out</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right"></i>Sign in</a></li>
                    <li class="nav-item"><a class="btn btn-cyan ms-lg-2" href="<?= url('register.php') ?>"><i class="bi bi-person-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="memsight-main">
<?php foreach (get_flashes() as $flash):
    $icon = match ($flash['type']) {
        'success' => 'bi-check-circle-fill',
        'danger', 'error' => 'bi-x-circle-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        default => 'bi-info-circle-fill',
    };
?>
    <div class="container pt-3">
        <div class="alert alert-memsight alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <i class="bi <?= $icon ?>"></i>
            <div class="flex-grow-1"><?= e($flash['message']) ?></div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
<?php endforeach; ?>
