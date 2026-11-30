<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$items = public_items();
usort($items, static function (array $first, array $second): int {
    return strcmp($second['created_at'] ?? '', $first['created_at'] ?? '');
});
$categories = ['All items', 'Electronics', 'Cards & IDs', 'Bags', 'Keys', 'Clothing', 'Books', 'Other'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183c35">
    <meta name="description" content="A shared campus space to reconnect lost belongings with their owners at RBU.">
    <title>Found at RBU — Campus lost &amp; found</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php" aria-label="Found at RBU home">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none"><path d="M7 22.5 16 7l9 15.5H7Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><circle cx="16" cy="21" r="2.6" fill="currentColor"/></svg>
            </span>
            <span>found<span class="brand-at">@</span>rbu</span>
        </a>
        <nav class="header-nav" aria-label="Main navigation">
            <a class="nav-link" href="#browse">Browse items</a>
            <a class="admin-link" href="admin.php">Staff sign in <span aria-hidden="true">↗</span></a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-copy">
                <span class="eyebrow"><span class="status-dot"></span> RBU CAMPUS COMMUNITY</span>
                <h1>Lost something?<br><span>Let’s find it.</span></h1>
                <p class="hero-description">A little corner of campus where lost things find their way home. Browse recent finds or check back soon.</p>
                <a class="hero-cta" href="#browse">Explore found items <span aria-hidden="true">↓</span></a>
                <div class="community-proof">
                    <span class="proof-icon" aria-hidden="true">✳</span>
                    <span>Good things find their way back.</span>
                </div>
            </div>
            <div class="hero-art" aria-label="Illustration of a found item">
                <div class="art-sun"></div>
                <div class="art-orbit orbit-one"></div>
                <div class="art-orbit orbit-two"></div>
                <div class="art-spark spark-one">✳</div>
                <div class="art-spark spark-two">✦</div>
                <div class="art-card">
                    <div class="art-card-top"><span>FOUND</span><span class="art-card-dot"></span></div>
                    <div class="art-bag" aria-hidden="true">
                        <svg viewBox="0 0 150 160" fill="none"><path d="M37 53h76l9 89H28l9-89Z" fill="#D6F278"/><path d="M51 58V42a24 24 0 0 1 48 0v16" stroke="#183C35" stroke-width="7" stroke-linecap="round"/><path d="M48 77c0 11 12 20 27 20s27-9 27-20" stroke="#183C35" stroke-width="4" stroke-linecap="round"/><path d="m52 122 13-13 9 8 21-20" stroke="#183C35" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <div class="art-card-bottom"><span>A second chance<br>starts here.</span><span class="art-arrow">↗</span></div>
                </div>
                <div class="art-caption"><span class="caption-line"></span> LOST &amp; FOUND · SINCE ALWAYS</div>
            </div>
            <div class="hero-stats">
                <div><strong><?= count($items) ?></strong><span>items waiting</span></div>
                <span class="stats-divider"></span>
                <div><strong>One</strong><span>campus community</span></div>
                <span class="stats-note">Small finds, big relief.</span>
            </div>
        </section>

        <section class="browse-section" id="browse">
            <div class="section-heading">
                <div>
                    <span class="eyebrow section-eyebrow">THE COMMUNITY BOARD</span>
                    <h2>Recently found <span class="heading-period">.</span></h2>
                    <p class="section-description">Spotted something familiar? Reach out to the campus office to claim it.</p>
                </div>
                <div class="search-wrap">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <label class="sr-only" for="item-search">Search items</label>
                    <input type="search" id="item-search" placeholder="Search items..." autocomplete="off">
                    <kbd>/</kbd>
                </div>
            </div>

            <div class="filter-row" role="group" aria-label="Filter by category">
                <?php foreach ($categories as $index => $category): ?>
                    <button class="filter-chip<?= $index === 0 ? ' is-active' : '' ?>" type="button" data-category="<?= escape($category) ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"><?= escape($category) ?></button>
                <?php endforeach; ?>
                <span class="results-count" id="results-count"><?= count($items) ?> <?= count($items) === 1 ? 'item' : 'items' ?></span>
            </div>

            <?php if ($items): ?>
                <div class="items-grid" id="items-grid">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $searchText = strtolower(implode(' ', [
                            $item['title'] ?? '',
                            $item['category'] ?? '',
                            $item['location'] ?? '',
                            $item['description'] ?? '',
                        ]));
                        ?>
                        <article class="item-card" data-category="<?= escape($item['category'] ?? 'Other') ?>" data-search="<?= escape($searchText) ?>">
                            <div class="item-image-wrap">
                                <img src="<?= escape(image_url((string) ($item['image'] ?? ''))) ?>" alt="<?= escape($item['title'] ?? 'Found item') ?>" loading="lazy" decoding="async">
                                <span class="item-type"><?= escape(ucfirst($item['type'] ?? 'found')) ?></span>
                            </div>
                            <div class="item-content">
                                <div class="item-category"><?= escape($item['category'] ?? 'Other') ?> <span>·</span> <?= escape(date('M j', strtotime($item['date_found'] ?? 'now'))) ?></div>
                                <h3><?= escape($item['title'] ?? 'Found item') ?></h3>
                                <p><?= escape($item['description'] ?? '') ?></p>
                                <div class="item-location"><span aria-hidden="true">⌖</span> <?= escape($item['location'] ?? 'RBU campus') ?></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="empty-state" id="no-results" hidden>
                    <span class="empty-icon" aria-hidden="true">⌕</span>
                    <h3>No matching finds</h3>
                    <p>Try a different search or category.</p>
                </div>
            <?php else: ?>
                <div class="empty-board">
                    <div class="empty-board-icon" aria-hidden="true">
                        <svg viewBox="0 0 80 80" fill="none"><path d="M19 30h42l5 39H14l5-39Z" fill="#D6F278"/><path d="M27 33V24a13 13 0 0 1 26 0v9" stroke="#183C35" stroke-width="4" stroke-linecap="round"/><path d="m30 50 7 7 14-14" stroke="#183C35" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <span class="eyebrow section-eyebrow">A FRESH START</span>
                    <h3>Nothing on the board just yet.</h3>
                    <p>When campus staff add a found item, it’ll show up right here. Check back soon.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="site-footer">
        <a class="brand footer-brand" href="index.php"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M7 22.5 16 7l9 15.5H7Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/><circle cx="16" cy="21" r="2.6" fill="currentColor"/></svg></span><span>found<span class="brand-at">@</span>rbu</span></a>
        <span>Made for the things that matter. © <?= date('Y') ?> RBU Campus Community</span>
        <a href="admin.php">Campus staff <span aria-hidden="true">↗</span></a>
    </footer>
    <script src="assets/app.js" defer></script>
</body>
</html>
