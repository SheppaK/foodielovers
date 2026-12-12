<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <?php \App\Core\View::partial('components/brand', ['href' => url('/')]); ?>
            <p style="margin-top:10px"><?= e((string) setting('about_text', '')) ?></p>
        </div>
        <div>
            <h3><?= e((string) setting('footer_visit_heading', 'Visit')) ?></h3>
            <p><?= e((string) setting('business_address', '')) ?></p>
            <?php if ($phone = setting('contact_phone')): ?><p><a href="tel:<?= e(preg_replace('/\s+/', '', (string) $phone)) ?>"><?= e((string) $phone) ?></a></p><?php endif; ?>
            <?php if ($email = setting('contact_email')): ?><p><a href="mailto:<?= e((string) $email) ?>"><?= e((string) $email) ?></a></p><?php endif; ?>
        </div>
        <div>
            <h3><?= e((string) setting('footer_explore_heading', 'Explore')) ?></h3>
            <a href="<?= e(url('/menu')) ?>">Full menu</a>
            <a href="<?= e(url('/offers')) ?>">Limited offers</a>
            <a href="<?= e(url('/track')) ?>">Track an order</a>
            <a href="<?= e(url('/account')) ?>">Your account</a>
        </div>
        <div>
            <h3><?= e((string) setting('footer_social_heading', 'Social')) ?></h3>
            <div class="socials">
                <?php foreach ([
                    'social_instagram' => ['fa-instagram', 'Instagram'],
                    'social_facebook' => ['fa-facebook-f', 'Facebook'],
                    'social_tiktok' => ['fa-tiktok', 'TikTok'],
                    'social_x' => ['fa-x-twitter', 'X'],
                ] as $key => [$icon, $label]): ?>
                    <?php if ($link = setting($key)): ?><a href="<?= e($link) ?>" aria-label="<?= e($label) ?>"><i class="fa-brands <?= e($icon) ?>"></i></a><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="container footer-copy">
        <p>© <?= e(date('Y')) ?> <?= e((string) setting('business_name', 'Foodie Lovers')) ?>. <?= e((string) setting('footer_copyright', '')) ?></p>
    </div>
</footer>
