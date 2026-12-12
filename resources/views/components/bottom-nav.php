<nav class="bottom-nav" aria-label="Mobile">
    <a class="<?= e(active_nav('/')) ?>" href="<?= e(url('/')) ?>"><i class="fa-solid fa-house"></i>Home</a>
    <a class="<?= e(active_nav('/offers')) ?>" href="<?= e(url('/offers')) ?>"><i class="fa-solid fa-tag"></i>Offers</a>
    <a class="<?= e(active_nav('/account/orders')) ?>" href="<?= e(url('/account/orders')) ?>"><i class="fa-solid fa-bag-shopping"></i>Orders</a>
    <a class="<?= e(active_nav('/account/favourites')) ?>" href="<?= e(url('/account/favourites')) ?>"><i class="fa-regular fa-heart"></i>Favorite</a>
</nav>
