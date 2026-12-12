<article class="product-card">
    <div style="position:relative">
        <a class="product-media" href="<?= e(url('/product/' . $product['slug'])) ?>" aria-label="<?= e($product['name']) ?>">
            <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>">
            <?php if ((int) $product['spice_level'] > 0): ?><span class="pill media-badge">Spicy</span><?php elseif ((int) $product['discount_percent'] > 0): ?><span class="pill media-badge"><?= e((string) $product['discount_percent']) ?>% off</span><?php endif; ?>
        </a>
        <form method="post" action="<?= e(url('/favourites/toggle')) ?>" data-ajax data-fav="1" style="position:absolute;top:10px;right:10px;z-index:2">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= e((string) $product['id']) ?>">
            <button class="fav-btn <?= !empty($product['is_favourite']) ? 'is-on' : '' ?>" type="submit" aria-label="Save <?= e($product['name']) ?>">
                <i class="<?= !empty($product['is_favourite']) ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
            </button>
        </form>
    </div>
    <div class="product-body">
        <h3><a href="<?= e(url('/product/' . $product['slug'])) ?>"><?= e($product['name']) ?></a></h3>
        <p><?= e($product['short_description']) ?></p>
        <?php if ((int) $product['rating_count'] > 0): ?>
            <div class="stars" aria-label="Rated <?= e(number_format((float) $product['rating_avg'], 1)) ?>">★<span><?= e(number_format((float) $product['rating_avg'], 1)) ?> (<?= e((string) $product['rating_count']) ?>)</span></div>
        <?php else: ?>
            <div class="small muted">New on the menu</div>
        <?php endif; ?>
        <div class="product-row">
            <div class="price"><?= e(money($product['price'])) ?><?php if (!empty($product['compare_price'])): ?><s><?= e(money($product['compare_price'])) ?></s><?php endif; ?></div>
            <?php if ((int) $product['is_available'] !== 1): ?>
                <span class="badge gray">Sold out</span>
            <?php else: ?>
                <form method="post" action="<?= e(url('/cart/add')) ?>" data-ajax>
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= e((string) $product['id']) ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button class="plus-btn" type="submit" aria-label="Add <?= e($product['name']) ?> to cart"><i class="fa-solid fa-plus"></i></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
