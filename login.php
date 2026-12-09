<?php
session_start();
require_once 'app.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf();
    $user = $_POST['User'] ?? null;
    $password = $_POST['Password'] ?? null;
    $role = $_POST['role'] ?? null;

    if (is_string($user) && is_string($password) && in_array($role, ['admin', 'staff'], true)) {
        require 'dbconnect.php';
        $account = $conn->execute_query(
            'SELECT User, Password, role FROM credentials WHERE User = ? AND role = ?',
            [$user, $role]
        )->fetch_assoc();

        if ($account) {
            $hash = $account['Password'];
            $legacy = preg_match('/^[a-f0-9]{32}$/i', $hash) === 1;
            $valid = $legacy
                ? hash_equals(strtolower($hash), md5($password))
                : password_verify($password, $hash);

            if ($valid) {
                if ($legacy || password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                    $conn->execute_query(
                        'UPDATE credentials SET Password = ? WHERE User = ? AND Password = ?',
                        [password_hash($password, PASSWORD_DEFAULT), $account['User'], $hash]
                    );
                }
                session_regenerate_id(true);
                $_SESSION = ['username' => $account['User'], 'role' => $role];
                redirect($role === 'admin' ? 'admin_dashboard.php' : 'staff_dashboard.php');
            }
        }
    }

    $error = 'Invalid username, password, or role.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | HealthTrack</title>
    <script src="theme.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <main class="login-shell">
        <div class="login-intro">
            <div class="brand"><span class="brand-mark" aria-hidden="true"></span> HealthTrack</div>
            <div class="login-intro__copy">
                <h1>Clinic management</h1>
                <p>Manage patient visits, appointments, and medical supplies in one place.</p>
            </div>
            <div class="clinic-pattern" aria-hidden="true"><span class="clinic-cross"></span></div>
        </div>
        <div class="login-panel">
            <div class="login-panel__header">
                <a class="back-link" href="./"><span aria-hidden="true">←</span> Clinic home</a>
                <?php require __DIR__ . '/theme_toggle.php'; ?>
            </div>
            <h2>Sign in</h2>
            <form method="post" class="login-form">
                <?= csrfField() ?>
                <?php if ($error !== ''): ?>
                    <p class="form-alert" role="alert"><?= h($error) ?></p>
                <?php endif; ?>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select name="role" id="role" required>
                        <option value="" disabled <?= !in_array($role ?? null, ['admin', 'staff'], true) ? 'selected' : '' ?>>Select your role</option>
                        <option value="admin" <?= ($role ?? null) === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="staff" <?= ($role ?? null) === 'staff' ? 'selected' : '' ?>>Staff</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="user">Username</label>
                    <input type="text" id="user" name="User" value="<?= h(is_string($user ?? null) ? $user : '') ?>" required autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="Password" required autocomplete="current-password">
                </div>
                <button class="button button--primary" type="submit">Sign in</button>
            </form>
        </div>
    </main>
</body>
</html>
