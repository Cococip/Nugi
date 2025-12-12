<?php
/**
 * Reusable Alert Messages Component
 * Usage: include after page-header, handles session messages
 */
$success = isset($_SESSION['success']) ? $_SESSION['success'] : (isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '');
$error = isset($_SESSION['error']) ? $_SESSION['error'] : (isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '');

// Clear messages after displaying
unset($_SESSION['success']);
unset($_SESSION['success_message']);
unset($_SESSION['error']);
unset($_SESSION['error_message']);
?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>


