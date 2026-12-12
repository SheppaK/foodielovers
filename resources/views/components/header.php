<header class="site-header">
    <div class="container header-bar">
        <button class="icon-btn menu-toggle" type="button" data-menu aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
        <?php \App\Core\View::partial('components/brand', ['href' => url('/')]); ?>
        <nav class="nav-links" aria-label="Primary">
            <a class="<?= e(active_nav('/menu')) ?>" href="<?= e(url('/menu')) ?>">Menu</a>
            <a class="<?= e(active_nav('/offers')) ?>" href="<?= e(url('/offers')) ?>">Offers</a>
            <a class="<?= e(active_nav('/track')) ?>" href="<?= e(url('/track')) ?>">Track</a>
            <?php if ($user && is_staff($user)): ?><a href="<?= e(url('/admin')) ?>">Admin</a><?php endif; ?>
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
        <a href="<?= e(url('/menu')) ?>">Menu</a>
        <a href="<?= e(url('/offers')) ?>">Offers</a>
        <a href="<?= e(url('/track')) ?>">Track order</a>
        <a href="<?= e(url('/account/orders')) ?>">Orders</a>
        <a href="<?= e(url('/account/favourites')) ?>">Favourites</a>
    </div>
</header>
