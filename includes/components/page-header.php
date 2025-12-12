<?php
/**
 * Reusable Page Header Component
 * Usage: include with $page_title and optional $page_description
 */
if (!isset($page_title)) $page_title = 'Page';
if (!isset($page_description)) $page_description = '';
if (!isset($page_icon)) $page_icon = 'fa-circle';
?>
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h2 class="mb-1">
                <i class="fas <?php echo $page_icon; ?> me-2"></i><?php echo htmlspecialchars($page_title); ?>
                <?php if (isset($page_badge) && $page_badge): ?>
                    <span class="badge <?php echo isset($page_badge_class) ? $page_badge_class : 'bg-primary'; ?> ms-2"><?php echo htmlspecialchars($page_badge); ?></span>
                <?php endif; ?>
            </h2>
            <?php if ($page_description): ?>
                <p class="text-muted mb-0"><?php echo htmlspecialchars($page_description); ?></p>
            <?php endif; ?>
        </div>
        <?php if (isset($page_actions) && $page_actions): ?>
            <div class="mt-2 mt-md-0">
                <?php echo $page_actions; ?>
            </div>
        <?php endif; ?>
    </div>
</div>


