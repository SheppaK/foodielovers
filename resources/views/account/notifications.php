<?php \App\Core\View::partial('components/account-nav'); ?>
<div class="section-head"><h1>Notifications</h1>
    <form method="post" action="<?= e(url('/account/notifications/read-all')) ?>"><?= csrf_field() ?><button class="btn btn-dark" type="submit">Mark all read</button></form>
</div>
<?php foreach ($notifications as $note): ?>
    <article class="card" style="margin-top:10px">
        <strong><?= e($note['title']) ?></strong>
        <?php if (!$note['read_at']): ?><span class="badge">New</span><?php endif; ?>
        <p><?= e($note['body']) ?></p>
        <p class="small muted"><?= e(format_date($note['created_at'])) ?></p>
        <?php if (!$note['read_at']): ?>
            <form method="post" action="<?= e(url('/account/notifications/' . $note['id'] . '/read')) ?>"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Mark read</button></form>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
<?php if (!$notifications): ?><div class="card empty"><p>Nothing here yet.</p></div><?php endif; ?>
