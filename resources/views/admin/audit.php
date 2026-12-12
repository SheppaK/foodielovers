<div class="table-wrap"><table><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Entity</th></tr></thead><tbody>
<?php foreach ($logs as $log): ?>
<tr>
    <td><?= e(format_date($log['created_at'])) ?></td>
    <td><?= e($log['email'] ?? 'system') ?></td>
    <td><?= e($log['action']) ?></td>
    <td><?= e(trim(($log['entity_type'] ?? '') . ' ' . ($log['entity_id'] ?? ''))) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
