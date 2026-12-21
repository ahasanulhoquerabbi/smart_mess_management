<?php
/**
 * Common Footer Component
 * Smart House & Mess Management System
 */
?>
</div> <!-- End of app-wrapper opened in header.php -->

<?php require_once ROOT_PATH . '/includes/ad_modal.php'; ?>

<!-- JavaScript Assets -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
<script>
if (window.AndroidAdBridge && typeof window.AndroidAdBridge.setUserContext === 'function') {
    <?php
        $adRole = class_exists('App\\Helpers\\AuthHelper') ? \App\Helpers\AuthHelper::getUserRole() : 0;
        $isImpersonating = !empty($_SESSION['super_admin_impersonator']);
        $isAdEligible = !$isImpersonating && in_array($adRole, [ROLE_HOUSE_ADMIN, ROLE_MANAGER, ROLE_MEMBER], true);
    ?>
    window.AndroidAdBridge.setUserContext(<?php echo (int)$adRole; ?>, <?php echo $isAdEligible ? 'true' : 'false'; ?>);
}
</script>
</body>
</html>
