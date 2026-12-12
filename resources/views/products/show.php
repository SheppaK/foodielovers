<?php $symbol = (string) setting('currency_symbol', 'K'); ?>
<article class="detail">
    <div class="detail-hero">
        <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>">
        <div class="detail-nav">
            <a class="icon-btn" href="<?= e(url('/menu?category=' . $product['category_slug'])) ?>" aria-label="Back to menu"><i class="fa-solid fa-arrow-left"></i></a>
            <form method="post" action="<?= e(url('/favourites/toggle')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= e((string) $product['id']) ?>">
                <button class="icon-btn <?= !empty($product['is_favourite']) ? 'fav-btn is-on' : '' ?>" type="submit" aria-label="Favourite"><i class="<?= !empty($product['is_favourite']) ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i></button>
            </form>
        </div>
    </div>
    <div class="card">
        <p class="kicker"><?= e($product['category_name']) ?></p>
        <div style="display:flex;justify-content:space-between;gap:12px;align-items:start">
            <h1><?= e($product['name']) ?></h1>
            <strong data-unit><?= e(money($product['price'])) ?></strong>
        </div>
        <p class="muted" style="margin:8px 0 12px"><?= nl2br(e($product['description'])) ?></p>
        <div class="actions" style="margin-bottom:8px">
            <?php if ((int) $product['spice_level'] > 0): ?><span class="pill">Spicy</span><?php endif; ?>
            <?php if ((int) $product['rating_count'] > 0): ?><span class="stars">★ <?= e(number_format((float) $product['rating_avg'], 1)) ?> (<?= e((string) $product['rating_count']) ?>)</span><?php endif; ?>
            <span class="badge <?= (int) $product['is_available'] === 1 ? 'green' : 'red' ?>"><?= (int) $product['is_available'] === 1 ? 'Available' : 'Sold out' ?></span>
            <span class="badge gray"><?= e((string) $product['prep_time_minutes']) ?> min</span>
        </div>
        <?php if ((int) $product['is_available'] !== 1): ?>
            <p>This one is off the menu tonight.</p>
        <?php else: ?>
            <form method="post" action="<?= e(url('/cart/add')) ?>" data-product-form data-base="<?= e((string) $product['price']) ?>" data-symbol="<?= e($symbol) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= e((string) $product['id']) ?>">
                <h2 style="margin-top:8px">Customize</h2>
                <?php foreach ($product['options'] as $option): ?>
                    <div class="option-block">
                        <h3><?= e($option['name']) ?><?php if ((int) $option['is_required']): ?> <span class="small muted">Required</span><?php endif; ?></h3>
                        <?php if ($option['type'] === 'select'): ?>
                            <div class="size-pills">
                                <?php foreach ($option['values'] as $value): if ((int) $value['is_available'] !== 1) continue; ?>
                                    <label>
                                        <input type="radio" name="option_select[<?= e((string) $option['id']) ?>]" value="<?= e((string) $value['id']) ?>" data-price="<?= e((string) $value['price_delta']) ?>" <?= (int) $value['is_default'] === 1 ? 'checked' : '' ?>>
                                        <span><?= e($value['name']) ?><?= (float) $value['price_delta'] > 0 ? ' +' . e(money($value['price_delta'])) : '' ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($option['type'] === 'multi'): ?>
                            <?php foreach ($option['values'] as $value): ?>
                                <label class="choice"><input type="checkbox" name="option_multi[<?= e((string) $option['id']) ?>][]" value="<?= e((string) $value['id']) ?>" data-price="<?= e((string) $value['price_delta']) ?>"><span><?= e($value['name']) ?></span></label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php $value = $option['values'][0] ?? null; if ($value): ?>
                                <label class="toggle-row">
                                    <span><?= e($option['name']) ?> <span class="small muted">+<?= e(money($value['price_delta'])) ?></span></span>
                                    <span class="switch">
                                        <input type="checkbox" name="option_toggle[<?= e((string) $option['id']) ?>]" value="1" data-price="<?= e((string) $value['price_delta']) ?>">
                                        <i></i>
                                    </span>
                                </label>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <div class="field" style="margin-top:12px">
                    <label for="notes">Special instructions</label>
                    <textarea id="notes" name="instructions" maxlength="300" placeholder="No onion, extra napkins, leave at the door"></textarea>
                </div>
                <div class="buybar">
                    <div class="qty" data-qty>
                        <button type="button" data-dir="-1" aria-label="Decrease quantity">−</button>
                        <input name="quantity" type="number" min="1" max="20" value="1" aria-label="Quantity">
                        <button type="button" data-dir="1" aria-label="Increase quantity">+</button>
                    </div>
                    <button class="btn btn-primary" type="submit">Add to Cart <span data-total><?= e(money($product['price'])) ?></span></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</article>
<?php if ($related): ?>
<section class="section">
    <div class="section-head"><h2>You may also like</h2></div>
    <div class="product-grid">
        <?php foreach ($related as $item): \App\Core\View::partial('components/product-card', ['product' => $item]); endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php if ($product['reviews']): ?>
<section class="section">
    <h2>Reviews</h2>
    <div class="review-grid" style="margin-top:12px">
        <?php foreach ($product['reviews'] as $review): ?>
            <article class="review-card">
                <strong><?= e($review['first_name']) ?></strong>
                <div class="stars">★ <?= e((string) $review['rating']) ?></div>
                <p><?= e($review['comment']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
