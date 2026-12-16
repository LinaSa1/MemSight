<?php
require_once __DIR__ . '/config/config.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($identity === '' || $password === '') {
            $error = 'Username/email and password are required.';
        } elseif (attempt_login($identity, $password)) {
            flash('success', 'Welcome back to MemSight.');
            redirect('dashboard.php');
        } else {
            $error = 'Invalid credentials or inactive account.';
            log_action(null, 'login_failed', 'Failed login for: ' . $identity);
        }
    }
}

$pageTitle = 'Sign In';
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="auth-shell panel">
        <div class="panel-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="<?= asset('img/logo.jpg') ?>" alt="" class="brand-logo mb-2">
                <div class="page-kicker justify-content-center"> Secure access</div>
                <h1 class="h3 mb-1">Investigator Sign In</h1>
                <p class="text-muted-ms mb-0">Access MemSight analysis functions securely.</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-memsight alert-danger"><i class="bi bi-x-circle-fill"></i><div><?= e($error) ?></div></div>
            <?php endif; ?>
            <form method="post" autocomplete="on">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="identity"><i class="bi bi-person"></i> Username or Email</label>
                    <input class="form-control" type="text" id="identity" name="identity" required
                           value="<?= e($_POST['identity'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password"><i class="bi bi-key"></i> Password</label>
                    <input class="form-control" type="password" id="password" name="password" required>
                </div>
                <button class="btn btn-cyan w-100" type="submit"><i class="bi bi-box-arrow-in-right"></i> Sign In</button>
            </form>
            <p class="text-center text-muted-ms mt-3 mb-0 small">
                No account? <a href="<?= url('register.php') ?>"><i class="bi bi-person-plus"></i> Register as investigator</a>
            </p>

        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
