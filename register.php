<?php
require_once __DIR__ . '/config/config.php';
if (current_user()) {
    redirect('dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
 $error = 'Invalid security token. Please try again.';
    }
 else {
$email = trim((string) ($_POST['email'] ?? ''));
if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
 $error = 'Please enter a valid email address (e.g., user@example.com).';
 } else {
$password = (string) ($_POST['password'] ?? '');
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password)) {
        $error = 'Password must be at least 8 characters and include an uppercase letter, lowercase letter, number, and special character.';
    } else {
        $result = register_user(
            trim((string) ($_POST['full_name'] ?? '')),
            $email,
            trim((string) ($_POST['username'] ?? '')),
            $password,
            trim((string) ($_POST['organization'] ?? '')) ?: null
        );

        if ($result['ok']) {
            flash('success', 'Account created. Please sign in.');
            redirect('login.php');
        } else {
            $error = $result['error'] ?? 'Registration failed.';
        }
    }
}
}
}
require __DIR__ . '/includes/header.php';
?>
<div class="container">
    <div class="auth-shell panel" style="max-width:540px">
        <div class="panel-body p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="<?= asset('img/logo.jpg') ?>" alt="" class="brand-logo mb-2">
                <div class="page-kicker justify-content-center"><i class="bi bi-person-plus"></i> New Investigator</div>
                <h1 class="h3 mb-1">Create Investigator Account</h1>
                <p class="text-muted-ms mb-0">Register to upload CSV samples and run analysis.</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-memsight alert-danger"><i class="bi bi-x-circle-fill"></i><div><?= e($error) ?></div></div>
            <?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="full_name"><i class="bi bi-person-badge"></i> Full Name</label>
                    <input class="form-control" id="full_name" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email"><i class="bi bi-envelope"></i> Email</label>
                    <input class="form-control" type="email" id="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username"><i class="bi bi-at"></i> Username</label>
                    <input class="form-control" id="username" name="username" required value="<?= e($_POST['username'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="organization"><i class="bi bi-building"></i> Organization (optional)</label>
                    <input class="form-control" id="organization" name="organization" value="<?= e($_POST['organization'] ?? '') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password"><i class="bi bi-key"></i> Password</label>
                    <input class="form-control" type="password" id="password" name="password" required minlength="8">
                    <div class="form-text"><i class="bi bi-shield-lock"></i> Must be 8+ chars with uppercase, lowercase, number, and symbol.</div>
                <button class="btn btn-cyan w-100" type="submit"><i class="bi bi-person-check"></i> Register</button>
            </form>
            <p class="text-center text-muted-ms mt-3 mb-0 small">
                Already registered? <a href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-inright"></i> Sign in</a></p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
