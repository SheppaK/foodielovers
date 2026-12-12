<header class="site-header">
    <div class="container header-bar">
        <button class="icon-btn menu-toggle" type="button" data-menu aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
        <?php \App\Core\View::partial('components/brand', ['href' => url('/')]); ?>
        <nav class="nav-links" aria-label="Primary">
            <a class="nav-btn <?= e(active_nav('/menu')) ?>" href="<?= e(url('/menu')) ?>"><i class="fa-solid fa-utensils" aria-hidden="true"></i><span>Menu</span></a>
            <a class="nav-btn <?= e(active_nav('/offers')) ?>" href="<?= e(url('/offers')) ?>"><i class="fa-solid fa-tag" aria-hidden="true"></i><span>Offers</span></a>
            <a class="nav-btn <?= e(active_nav('/track')) ?>" href="<?= e(url('/track')) ?>"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>Track</span></a>
            <?php if ($user && is_staff($user)): ?><a class="nav-btn <?= e(active_nav('/admin')) ?>" href="<?= e(url('/admin')) ?>"><i class="fa-solid fa-gauge-high" aria-hidden="true"></i><span>Admin</span></a><?php endif; ?>
        </nav>
        <form class="header-search" method="get" action="<?= e(url('/menu')) ?>" role="search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <label class="sr-only" for="header-q" style="position:absolute;left:-999px">Search food</label>
            <input id="header-q" name="q" type="search" placeholder="Search food" value="<?= e((string) ($_GET['q'] ?? '')) ?>">
        </form>
        <div class="header-actions">
            <?php if ($user): ?>
                <div class="bell">
                    <button class="icon-btn" type="button" data-bell aria-label="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <?php if ($ctx['unreadCount'] > 0): ?><span class="cart-count"><?= e((string) $ctx['unreadCount']) ?></span><?php endif; ?>
                    </button>
                    <div class="bell-panel">
                        <?php foreach ($ctx['notifications'] as $note): ?>
                            <a href="<?= e(url('/account/notifications')) ?>"><strong><?= e($note['title']) ?></strong><br><?= e($note['body']) ?></a>
                        <?php endforeach; ?>
                        <?php if (!$ctx['notifications']): ?><p class="small muted">No notifications yet.</p><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            <a class="icon-btn" href="<?= e(url('/cart')) ?>" aria-label="Cart">
                <i class="fa-solid fa-bag-shopping"></i>
                <span class="cart-count" data-cart-count <?= (int) $ctx['cartCount'] < 1 ? 'hidden' : '' ?>><?= e((string) $ctx['cartCount']) ?></span>
            </a>
            <?php if ($user): ?>
                <a class="avatar-link" href="<?= e(url('/account')) ?>" aria-label="Account">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?= e(asset($user['avatar'])) ?>" alt="">
                    <?php else: ?>
                        <span class="avatar-fallback"><?= e(initials($user['first_name'], $user['last_name'])) ?></span>
                    <?php endif; ?>
                </a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= e(url('/login')) ?>">Sign in</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="drawer" id="drawer">
        <a class="nav-btn <?= e(active_nav('/menu')) ?>" href="<?= e(url('/menu')) ?>"><i class="fa-solid fa-utensils" aria-hidden="true"></i><span>Menu</span></a>
        <a class="nav-btn <?= e(active_nav('/offers')) ?>" href="<?= e(url('/offers')) ?>"><i class="fa-solid fa-tag" aria-hidden="true"></i><span>Offers</span></a>
        <a class="nav-btn <?= e(active_nav('/track')) ?>" href="<?= e(url('/track')) ?>"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>Track order</span></a>
        <a class="nav-btn <?= e(active_nav('/account/orders')) ?>" href="<?= e(url('/account/orders')) ?>"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i><span>Orders</span></a>
        <a class="nav-btn <?= e(active_nav('/account/favourites')) ?>" href="<?= e(url('/account/favourites')) ?>"><i class="fa-regular fa-heart" aria-hidden="true"></i><span>Favourites</span></a>
    </div>
</header>
