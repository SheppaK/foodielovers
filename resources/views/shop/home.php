<?php $name = $user['first_name'] ?? 'Foodie'; ?>
<section class="hero">
    <div>
        <p class="greeting">Hi, <?= e($name) ?> 👋</p>
        <h1>Good Food<br>Good <span>Mood!</span></h1>
        <p class="lead">Order the crispy, the cheesy, and the late-night plates. Made when you ask, delivered while it is still worth eating.</p>
        <form class="search-bar" method="get" action="<?= e(url('/menu')) ?>" role="search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <label class="sr-only" for="home-q" style="position:absolute;left:-999px">Search</label>
            <input id="home-q" type="search" name="q" placeholder="Search your favourite food">
        </form>
        <div class="hero-actions">
            <a class="btn btn-primary" href="<?= e(url('/menu')) ?>">Order Now</a>
            <a class="btn btn-ghost" href="<?= e(url('/offers')) ?>">See offers</a>
        </div>
    </div>
    <div class="hero-visual">
        <img src="<?= e(asset('images/food/hero-burger.jpg')) ?>" alt="A stacked burger with sesame bun, cheese, and greens">
        <?php if ($special): ?>
            <div class="float-card">
                <div>
                    <strong><?= e($special['name']) ?></strong>
                    <span class="small muted"><?= e(money($special['price'])) ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section" aria-labelledby="cats">
    <div class="section-head"><h2 id="cats">Categories</h2></div>
    <div class="category-row">
        <?php foreach ($categories as $category): ?>
            <a class="category-chip" href="<?= e(url('/menu?category=' . $category['slug'])) ?>">
                <span class="ico"><i class="<?= e($category['icon'] ?: 'fa-solid fa-utensils') ?>"></i></span>
                <span><?= e($category['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($special): ?>
<section class="section promo">
    <div>
        <p class="kicker">Limited time offer</p>
        <h2><?= e($special['name']) ?></h2>
        <p class="lead"><?= e($special['short_description']) ?></p>
        <?php if ((int) $special['discount_percent'] > 0): ?><p style="margin:10px 0"><span class="off-badge"><?= e((string) $special['discount_percent']) ?>% OFF</span></p><?php endif; ?>
        <a class="btn btn-primary" href="<?= e(url('/product/' . $special['slug'])) ?>">Order Now</a>
    </div>
    <img src="<?= e($special['image_url']) ?>" alt="<?= e($special['name']) ?>">
</section>
<?php endif; ?>

<?php
$blocks = [
    'Popular Now' => $popular,
    'Best Sellers' => $bestsellers,
    'New Arrivals' => $arrivals,
];
foreach ($blocks as $heading => $items): if (!$items) continue; ?>
<section class="section">
    <div class="section-head">
        <h2><?= e($heading) ?></h2>
        <a href="<?= e(url('/menu')) ?>">View all</a>
    </div>
    <div class="product-grid">
        <?php foreach ($items as $product): \App\Core\View::partial('components/product-card', ['product' => $product]); endforeach; ?>
    </div>
</section>
<?php endforeach; ?>

<section class="section">
    <div class="section-head"><h2>What people say</h2></div>
    <?php if (!$reviews): ?><div class="card empty"><p>Reviews show up after the first delivered orders.</p></div>
    <?php else: ?>
        <div class="review-grid">
            <?php foreach ($reviews as $review): ?>
                <article class="review-card">
                    <strong><?= e($review['first_name']) ?></strong>
                    <div class="stars">★ <?= e((string) $review['rating']) ?> · <?= e($review['product_name']) ?></div>
                    <p><?= e($review['comment']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="newsletter">
    <h2>Get the Friday special</h2>
    <p class="muted">One email when something good is on for a short time. No daily noise.</p>
    <form method="post" action="<?= e(url('/newsletter')) ?>">
        <?= csrf_field() ?>
        <input type="email" name="email" required placeholder="Email address" aria-label="Email address">
        <button class="btn btn-primary" type="submit">Subscribe</button>
    </form>
</section>
