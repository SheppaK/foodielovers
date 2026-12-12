<?php foreach ($reviews as $review): ?>
<article class="card" style="margin-bottom:10px">
    <strong><?= e($review['product_name']) ?></strong> · <?= e($review['first_name'] . ' ' . $review['last_name']) ?> · ★ <?= e((string) $review['rating']) ?>
    <p><?= e($review['comment']) ?></p>
    <form method="post" action="<?= e(url('/admin/reviews/' . $review['id'] . '/delete')) ?>" data-confirm="Remove this review?"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Remove</button></form>
</article>
<?php endforeach; ?>
