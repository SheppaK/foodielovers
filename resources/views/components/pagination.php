<?php if (($pages ?? 1) > 1): ?>
<nav class="pagination" aria-label="Pages">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php if ($i === (int) $page): ?><span class="is-current"><?= e((string) $i) ?></span>
        <?php else: ?><a href="<?= e(url('/menu' . query_with(['page' => $i]))) ?>"><?= e((string) $i) ?></a><?php endif; ?>
    <?php endfor; ?>
</nav>
<?php endif; ?>
