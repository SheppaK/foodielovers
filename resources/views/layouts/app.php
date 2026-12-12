<?php
$ctx = app_context();
$user = $ctx['user'];
$title = $title ?? ($ctx['businessName'] . ' · Good Food, Good Mood');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Order burgers, pizza, chicken, and more from Foodie Lovers.">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <title><?= e($title) ?></title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?= theme_style() ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<?php \App\Core\View::partial('components/header', compact('ctx', 'user')); ?>
<main id="main" class="container page">
    <?php if ($dev = \App\Core\View::shared('_dev_link')): ?>
        <div class="dev-banner">Mail is being written to the log on this machine. Use this link: <a href="<?= e($dev) ?>"><?= e($dev) ?></a></div>
    <?php endif; ?>
    <?= $content ?>
</main>
<?php \App\Core\View::partial('components/footer', compact('ctx')); ?>
<?php \App\Core\View::partial('components/bottom-nav'); ?>
<div id="toasts" data-success="<?= e((string) \App\Core\View::shared('_success', '')) ?>" data-error="<?= e((string) \App\Core\View::shared('_error', '')) ?>" data-warning="<?= e((string) \App\Core\View::shared('_warning', '')) ?>"></div>
<div class="modal" id="confirm-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
    <div class="card">
        <h2 id="confirm-title">Please confirm</h2>
        <p class="muted" style="margin:8px 0 16px"></p>
        <div class="actions">
            <button class="btn btn-ghost" type="button" data-no>Cancel</button>
            <button class="btn btn-primary" type="button" data-yes>Confirm</button>
        </div>
    </div>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
