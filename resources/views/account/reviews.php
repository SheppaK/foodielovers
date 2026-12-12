<?php \App\Core\View::partial('components/account-nav'); ?>
<h1>Your reviews</h1>
<?php if (!$reviews): ?><div class="card empty"><p>Reviews appear after a delivered order.</p></div><?php endif; ?>
<?php foreach ($reviews as $review): ?>
    <article class="review-card" style="margin-top:10px">
        <strong><a href="<?= e(url('/product/' . $review['slug'])) ?>"><?= e($review['product_name']) ?></a></strong>
        <div class="stars">★ <?= e((string) $review['rating']) ?></div>
        <p><?= e($review['comment']) ?></p>
    </article>
<?php endforeach; ?>
