<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$error = '';
$notice = isset($_GET['created']) ? 'Your admin account is ready. Sign in to manage campus finds.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'login') {
        $admin = load_json_file(ADMIN_FILE, []);
        $username = (string) ($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if (isset($admin['username'], $admin['password_hash'])
            && hash_equals((string) $admin['username'], $username)
            && password_verify($password, (string) $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            redirect('admin.php');
        }
        $error = 'That username and password didn’t match. Please try again.';
    } elseif ($action === 'logout') {
        require_admin();
        $_SESSION = [];
        session_destroy();
        redirect('index.php');
    } elseif ($action === 'add_item') {
        require_admin();
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));
        $category = (string) ($_POST['category'] ?? '');
        $type = (string) ($_POST['type'] ?? '');
        $dateFound = (string) ($_POST['date_found'] ?? '');
        $allowedCategories = ['Electronics', 'Cards & IDs', 'Bags', 'Keys', 'Clothing', 'Books', 'Other'];
        $date = DateTime::createFromFormat('Y-m-d', $dateFound);
        $today = date('Y-m-d');

        if (strlen($title) < 2 || strlen($title) > 80) {
            $error = 'The item name must be between 2 and 80 characters.';
        } elseif (strlen($description) > 500 || $description === '') {
            $error = 'Add a short description of up to 500 characters.';
        } elseif (strlen($location) < 2 || strlen($location) > 100) {
            $error = 'The location must be between 2 and 100 characters.';
        } elseif (!in_array($category, $allowedCategories, true) || !in_array($type, ['found', 'lost'], true)) {
            $error = 'Choose a valid item category and status.';
        } elseif (!$date || $date->format('Y-m-d') !== $dateFound || $dateFound > $today) {
            $error = 'Choose a valid date that is not in the future.';
        } else {
            try {
                $imagePath = upload_item_image($_FILES['image'] ?? []);
                $items = load_json_file(ITEMS_FILE, []);
                array_unshift($items, [
                    'id' => bin2hex(random_bytes(12)),
                    'title' => $title,
                    'description' => $description,
                    'location' => $location,
                    'category' => $category,
                    'type' => $type,
                    'date_found' => $dateFound,
                    'image' => $imagePath,
                    'status' => 'open',
                    'created_at' => date(DATE_ATOM),
                ]);
                save_json_file(ITEMS_FILE, $items);
                redirect('admin.php?added=1');
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    } elseif ($action === 'resolve_item' || $action === 'delete_item') {
        require_admin();
        $id = (string) ($_POST['item_id'] ?? '');
        $items = load_json_file(ITEMS_FILE, []);
        $found = false;
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $id) {
                $found = true;
                if ($action === 'resolve_item') {
                    $item['status'] = 'claimed';
                } else {
                    remove_item_image((string) ($item['image'] ?? ''));
                    $item['status'] = 'deleted';
                }
                break;
            }
        }
        unset($item);
        if ($found) {
            $items = array_values(array_filter($items, static function (array $item): bool {
                return ($item['status'] ?? '') !== 'deleted';
            }));
            save_json_file(ITEMS_FILE, $items);
            redirect('admin.php?updated=1');
        }
        $error = 'That item could not be found. Refresh the page and try again.';
    }
}

$isAdmin = !empty($_SESSION['admin']);
$items = $isAdmin ? load_json_file(ITEMS_FILE, []) : [];
$openCount = count(array_filter($items, static function (array $item): bool {
    return ($item['status'] ?? '') === 'open';
}));
if (isset($_GET['added'])) {
    $notice = 'The item is now visible to everyone on campus.';
} elseif (isset($_GET['updated'])) {
    $notice = 'The item board has been updated.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183c35">
    <title><?= $isAdmin ? 'Manage the board' : 'Staff sign in' ?> — Found at RBU</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page admin-page">
    <a class="auth-back" href="index.php">← Back to the board</a>
    <?php if (!$isAdmin): ?>
        <main class="auth-card">
            <a class="brand auth-brand" href="index.php"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M7 22.5 16 7l9 15.5H7Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><circle cx="16" cy="21" r="2.6" fill="currentColor"/></svg></span><span>found<span class="brand-at">@</span>rbu</span></a>
            <span class="eyebrow section-eyebrow">CAMPUS STAFF</span>
            <h1>Good to see you.</h1>
            <p>Sign in to add a new find or update the community board.</p>
            <?php if (!admin_exists()): ?><div class="form-alert info-alert">First time here? <a href="setup.php">Create the admin account</a>.</div><?php endif; ?>
            <?php if ($notice !== ''): ?><div class="form-alert info-alert" role="status"><?= escape($notice) ?></div><?php endif; ?>
            <?php if ($error !== ''): ?><div class="form-alert" role="alert"><?= escape($error) ?></div><?php endif; ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                <input type="hidden" name="action" value="login">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" autocomplete="username" required>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="button button-primary auth-submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
            </form>
            <p class="auth-footnote">This space is for authorized campus staff only.</p>
        </main>
    <?php else: ?>
        <main class="admin-shell">
            <div class="admin-topbar">
                <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M7 22.5 16 7l9 15.5H7Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><circle cx="16" cy="21" r="2.6" fill="currentColor"/></svg></span><span>found<span class="brand-at">@</span>rbu</span></a>
                <div class="admin-actions"><a href="index.php">View public board <span aria-hidden="true">↗</span></a><form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="logout"><button type="submit" class="logout-button">Sign out</button></form></div>
            </div>
            <section class="admin-heading">
                <div><span class="eyebrow section-eyebrow">STAFF DASHBOARD</span><h1>The community board<span class="heading-period">.</span></h1><p>Add a campus find and help it make its way home.</p></div>
                <div class="admin-count"><strong><?= $openCount ?></strong><span>items on the board</span></div>
            </section>
            <?php if ($notice !== ''): ?><div class="form-alert success-alert" role="status"><?= escape($notice) ?></div><?php endif; ?>
            <?php if ($error !== ''): ?><div class="form-alert" role="alert"><?= escape($error) ?></div><?php endif; ?>
            <div class="admin-layout">
                <section class="admin-panel add-panel">
                    <div class="panel-heading"><span class="panel-icon" aria-hidden="true">＋</span><div><h2>Add an item</h2><p>Share the details so its owner can recognize it.</p></div></div>
                    <form method="post" enctype="multipart/form-data" class="item-form">
                        <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
                        <input type="hidden" name="action" value="add_item">
                        <div class="form-two-col">
                            <div class="form-field"><label for="title">Item name</label><input id="title" name="title" type="text" maxlength="80" placeholder="e.g. Navy blue water bottle" required></div>
                            <div class="form-field"><label for="category">Category</label><select id="category" name="category" required><option value="" disabled selected>Select category</option><?php foreach (['Electronics', 'Cards & IDs', 'Bags', 'Keys', 'Clothing', 'Books', 'Other'] as $category): ?><option value="<?= escape($category) ?>"><?= escape($category) ?></option><?php endforeach; ?></select></div>
                        </div>
                        <div class="form-two-col">
                            <div class="form-field"><label for="type">Board status</label><select id="type" name="type" required><option value="found">Found item</option><option value="lost">Reported lost</option></select></div>
                            <div class="form-field"><label for="location">Where was it found?</label><input id="location" name="location" type="text" maxlength="100" placeholder="e.g. Library, 2nd floor" required></div>
                        </div>
                        <div class="form-two-col">
                            <div class="form-field"><label for="date-found">Date found</label><input id="date-found" name="date_found" type="date" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required></div>
                            <div class="form-field"><label for="image">Item photo <span>JPG, PNG or WebP · up to 5 MB</span></label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required></div>
                        </div>
                        <div class="form-field"><label for="description">Description</label><textarea id="description" name="description" rows="3" maxlength="500" placeholder="Add details that help the owner identify it. Keep personal information private." required></textarea></div>
                        <button class="button button-primary form-submit" type="submit">Publish to campus board <span aria-hidden="true">→</span></button>
                    </form>
                </section>
                <section class="admin-panel manage-panel">
                    <div class="panel-heading"><span class="panel-icon manage-icon" aria-hidden="true">☷</span><div><h2>Manage items</h2><p>Mark claimed items or remove old posts.</p></div></div>
                    <?php if (!$items): ?>
                        <div class="manage-empty">No items have been posted yet.</div>
                    <?php else: ?>
                        <div class="manage-list">
                            <?php foreach ($items as $item): ?>
                                <?php $isOpen = ($item['status'] ?? '') === 'open'; ?>
                                <article class="manage-item<?= $isOpen ? '' : ' is-resolved' ?>">
                                    <img src="<?= escape(image_url((string) ($item['image'] ?? ''))) ?>" alt="" loading="lazy">
                                    <div class="manage-item-info"><strong><?= escape($item['title'] ?? 'Found item') ?></strong><span><?= escape($item['category'] ?? 'Other') ?> · <?= escape($item['location'] ?? '') ?></span><span class="manage-status"><?= $isOpen ? '● On board' : '✓ Claimed' ?></span></div>
                                    <div class="manage-item-actions">
                                        <?php if ($isOpen): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="resolve_item"><input type="hidden" name="item_id" value="<?= escape($item['id'] ?? '') ?>"><button class="mini-action" type="submit">Claimed</button></form><?php endif; ?>
                                        <form method="post" data-confirm="Remove this item and its photo?"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="delete_item"><input type="hidden" name="item_id" value="<?= escape($item['id'] ?? '') ?>"><button class="mini-action delete-action" type="submit" aria-label="Remove <?= escape($item['title'] ?? 'item') ?>">×</button></form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
            <p class="admin-privacy">For privacy, avoid posting names, student IDs, or identifying information in item descriptions.</p>
        </main>
    <?php endif; ?>
    <script src="assets/app.js" defer></script>
</body>
</html>
