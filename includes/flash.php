<?php
/*
 * includes/flash.php
 * Shows the one-time message saved by another page (e.g. "Booking saved")
 * and then deletes it. "success" = green, "danger" = red.
 */

if (isset($_SESSION['flash'])):
    $flashType = $_SESSION['flash_type'] ?? "success";
?>
    <div class="alert alert-<?php echo e($flashType); ?> alert-dismissible fade show" role="alert">
        <?php echo e($_SESSION['flash']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php
    unset($_SESSION['flash'], $_SESSION['flash_type']);
endif;
?>
