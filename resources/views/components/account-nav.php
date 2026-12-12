<nav class="account-nav" aria-label="Account">
    <?php foreach ([
        '/account' => 'Overview',
        '/account/orders' => 'Orders',
        '/account/profile' => 'Profile',
        '/account/addresses' => 'Addresses',
        '/account/favourites' => 'Favourites',
        '/account/reviews' => 'Reviews',
        '/account/notifications' => 'Notifications',
        '/account/settings' => 'Settings',
    ] as $path => $label): ?>
        <a class="<?= e(active_nav($path)) ?>" href="<?= e(url($path)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
