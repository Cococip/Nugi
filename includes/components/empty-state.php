<?php
/**
 * Reusable Empty State Component
 * Usage: include with $empty_icon, $empty_title, $empty_message, $empty_action
 */
if (!isset($empty_icon)) $empty_icon = 'fa-inbox';
if (!isset($empty_title)) $empty_title = 'Tidak ada data';
if (!isset($empty_message)) $empty_message = 'Belum ada data untuk ditampilkan.';
if (!isset($empty_action)) $empty_action = null;
?>
<div class="empty-state">
    <i class="fas <?php echo $empty_icon; ?>"></i>
    <h4><?php echo htmlspecialchars($empty_title); ?></h4>
    <p><?php echo htmlspecialchars($empty_message); ?></p>
    <?php if ($empty_action): ?>
        <?php echo $empty_action; ?>
    <?php endif; ?>
</div>


