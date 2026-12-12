<?php
$name = trim((string) setting('business_name', 'Foodie Lovers'));
$logo = trim((string) setting('logo_path', ''));
$href = $href ?? url('/');
$words = preg_split('/\s+/', $name) ?: [$name];
$mark = count($words) > 1
    ? strtoupper(substr((string) $words[0], 0, 1) . substr((string) $words[count($words) - 1], 0, 1))
    : strtoupper(substr($name, 0, 2));
$last = (string) array_pop($words);
$first = implode(' ', $words);
?>
<a class="logo" href="<?= e($href) ?>">
    <?php if ($logo !== ''): ?>
        <img class="logo-image" src="<?= e(asset($logo)) ?>" alt="">
    <?php else: ?>
        <span class="logo-mark"><?= e($mark) ?></span>
    <?php endif; ?>
    <span><?php if ($first !== ''): ?><?= e($first) ?> <?php endif; ?><em><?= e($last !== '' ? $last : $name) ?></em></span>
</a>
