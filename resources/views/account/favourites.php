<?php \App\Core\View::partial('components/account-nav'); ?>
<h1>Favourites</h1>
<?php if (!$products): ?><div class="card empty"><p>Tap the heart on a dish to keep it here.</p></div>
<?php else: ?><div class="product-grid"><?php foreach ($products as $product): \App\Core\View::partial('components/product-card', ['product' => $product]); endforeach; ?></div><?php endif; ?>
