<?php
$flow = ($order['order_type'] ?? 'delivery') === 'collection'
    ? ['pending', 'confirmed', 'preparing', 'ready_for_collection', 'delivered']
    : ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered'];
if (($order['status'] ?? '') === 'cancelled') {
    $flow = ['pending', 'cancelled'];
}
$historyMap = [];
foreach ($history as $row) {
    $historyMap[$row['status']] = $row;
}
$current = $order['status'];
?>
<ol class="timeline" style="list-style:none;padding:0;margin:0">
    <?php foreach ($flow as $status):
        $done = isset($historyMap[$status]) || $status === $current;
        $class = $status === $current ? 'is-current' : ($done ? 'is-done' : '');
        ?>
        <li class="timeline-item <?= e($class) ?>">
            <i></i>
            <div>
                <strong><?= e(status_label($status)) ?></strong>
                <?php if (isset($historyMap[$status])): ?>
                    <p class="small muted"><?= e(format_date($historyMap[$status]['created_at'])) ?><?= !empty($historyMap[$status]['note']) ? ' · ' . e($historyMap[$status]['note']) : '' ?></p>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ol>
