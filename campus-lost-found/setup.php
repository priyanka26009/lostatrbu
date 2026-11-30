<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (admin_exists()) {
    redirect('admin.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (strlen($username) < 3 || strlen($username) > 40 || preg_match('/\A[a-zA-Z0-9._-]+\z/', $username) !== 1) {
        $error = 'Choose a username between 3 and 40 characters using letters, numbers, dots, dashes, or underscores.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a password with at least 12 characters.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = 'The passwords do not match.';
    } else {
        save_json_file(ADMIN_FILE, [
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        redirect('admin.php?created=1');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183c35">
    <title>Set up staff access — Found at RBU</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
    <a class="auth-back" href="index.php">← Back to the board</a>
    <main class="auth-card">
        <a class="brand auth-brand" href="index.php"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M7 22.5 16 7l9 15.5H7Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><circle cx="16" cy="21" r="2.6" fill="currentColor"/></svg></span><span>found<span class="brand-at">@</span>rbu</span></a>
        <span class="eyebrow section-eyebrow">FIRST-TIME SETUP</span>
        <h1>Set up staff access</h1>
        <p>Create your administrator login. The password is stored as a secure hash on this server.</p>
        <?php if ($error !== ''): ?><div class="form-alert" role="alert"><?= escape($error) ?></div><?php endif; ?>
        <form method="post" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
            <label for="username">Admin username</label>
            <input id="username" name="username" type="text" minlength="3" maxlength="40" autocomplete="username" required value="<?= escape((string) ($_POST['username'] ?? '')) ?>">
            <label for="password">Password <span>12+ characters</span></label>
            <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
            <label for="confirm-password">Confirm password</label>
            <input id="confirm-password" name="confirm_password" type="password" minlength="12" autocomplete="new-password" required>
            <button class="button button-primary auth-submit" type="submit">Create admin account <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-footnote">Setup is available only until the first administrator account is created.</p>
    </main>
</body>
</html>
