<?php
$ctx = app_context();
$user = $ctx['user'];
$nav = [
    ['/admin', 'Overview', 'fa-chart-pie', true],
    ['/admin/kitchen', 'Kitchen', 'fa-fire', hasPermission('kitchen.update')],
    ['/admin/deliveries', 'Deliveries', 'fa-motorcycle', hasPermission('delivery.view_assigned')],
    ['/admin/orders', 'Orders', 'fa-receipt', hasPermission('orders.view') || hasPermission('orders.create')],
    ['/admin/products', 'Products', 'fa-burger', hasPermission('products.view')],
    ['/admin/categories', 'Categories', 'fa-layer-group', hasPermission('categories.manage')],
    ['/admin/customers', 'Customers', 'fa-user-group', hasPermission('customers.view')],
    ['/admin/staff', 'Staff', 'fa-id-badge', hasPermission('users.view')],
    ['/admin/roles', 'Roles', 'fa-user-shield', hasPermission('roles.view') || hasPermission('roles.manage')],
    ['/admin/promotions', 'Promotions', 'fa-tag', hasPermission('promotions.manage')],
    ['/admin/reviews', 'Reviews', 'fa-star', hasPermission('products.update')],
    ['/admin/reports', 'Reports', 'fa-chart-line', hasPermission('reports.view')],
    ['/admin/settings', 'Settings', 'fa-gear', hasPermission('settings.manage') || hasPermission('settings.system')],
    ['/admin/audit', 'Audit log', 'fa-clipboard-list', hasPermission('audit.view')],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <meta name="robots" content="noindex">
    <title><?= e($title ?? 'Admin') ?> · <?= e((string) setting('business_name', 'Foodie Lovers')) ?></title>
    <?= theme_style() ?>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="admin-side">
        <?php \App\Core\View::partial('components/brand', ['href' => url('/admin')]); ?>
        <nav style="margin-top:18px" aria-label="Admin">
            <?php foreach ($nav as $item): if (!$item[3]) continue; ?>
                <a class="<?= e(active_nav($item[0] === '/admin' ? '/admin' : $item[0])) ?>" href="<?= e(url($item[0])) ?>"><i class="fa-solid <?= e($item[2]) ?>"></i><?= e($item[1]) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('/')) ?>"><i class="fa-solid fa-store"></i>View store</a>
            <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-ghost" style="width:100%;margin-top:8px" type="submit">Sign out</button></form>
        </nav>
    </aside>
    <section class="admin-main">
        <div class="section-head">
            <div>
                <p class="small muted"><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></p>
                <h1><?= e($title ?? 'Dashboard') ?></h1>
            </div>
        </div>
        <?php if ($message = \App\Core\View::shared('_error')): ?><div class="notice error"><?= e($message) ?></div><?php endif; ?>
        <?php if ($message = \App\Core\View::shared('_success')): ?><div class="notice success"><?= e($message) ?></div><?php endif; ?>
        <?= $content ?>
    </section>
</div>
<div class="modal" id="confirm-modal"><div class="card"><h2>Please confirm</h2><p class="muted" style="margin:8px 0 16px"></p><div class="actions"><button class="btn btn-ghost" type="button" data-no>Cancel</button><button class="btn btn-primary" type="button" data-yes>Confirm</button></div></div></div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
