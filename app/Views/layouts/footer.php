<?php if ($isPlainLayout): ?>
<footer class="plain-footer">
    <nav aria-label="Public pages">
        <a href="index.php?page=hospitals">Registered Hospitals</a>
        <a href="index.php?page=compatibility">Blood Compatibility</a>
        <a href="index.php?page=about">About</a>
        <a href="index.php?page=contact">Contact</a>
        <a href="index.php?page=support">Support BloodLine</a>
        <a href="index.php?page=privacy">Privacy</a>
    </nav>
    Blood helpline: 104 / 1910
</footer>
<?php else: ?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <div class="footer-brand">
                <span class="logo-drop is-small" aria-hidden="true"><?php echo Ui::icon('heart', 14); ?></span>
                <span class="brand-name">Blood<span>Line</span></span>
            </div>
            <p>Every Drop Connects a Life. A free directory of voluntary blood donors and a board for urgent blood requests.</p>
        </div>
        <div>
            <h2>Services</h2>
            <a href="index.php">Home</a>
            <?php if ($currentRole === 'guest'): ?>
                <a href="index.php?page=register">Register as Donor</a>
            <?php endif; ?>
            <a href="index.php?page=search">Find Blood Donors</a>
            <a href="index.php?page=requests">Urgent Blood Requests</a>
            <a href="index.php?page=compatibility">Blood Compatibility</a>
            <a href="index.php?page=hospitals">Registered Hospitals</a>
        </div>
        <div>
            <h2>Information &amp; Account</h2>
            <a href="<?php echo $currentRole === 'guest' ? 'index.php' : $dashboardUrl; ?>"><?php echo $currentRole === 'guest' ? 'Login' : 'My Dashboard'; ?></a>
            <a href="index.php?page=about">About BloodLine</a>
            <a href="index.php?page=privacy">Privacy</a>
            <a href="index.php?page=support">Support BloodLine</a>
            <?php if (in_array($currentRole, ['guest', 'admin'], true)): ?>
                <a href="index.php?page=admin">Admin Portal</a>
            <?php endif; ?>
        </div>
        <div>
            <h2>Help</h2>
            <a href="index.php?page=contact">Contact form</a>
            <a href="mailto:<?php echo Ui::SUPPORT_EMAIL; ?>"><?php echo Ui::SUPPORT_EMAIL; ?></a>
            <a href="tel:104">Blood helpline: 104 / 1910</a>
        </div>
    </div>
    <div class="container copyright">&copy; <?php echo date('Y'); ?> BloodLine</div>
</footer>
<?php endif; ?>
<script src="assets/js/app.js?v=<?php echo $assetVersion('js/app.js'); ?>"></script>
<script src="assets/js/password-toggle.js?v=<?php echo $assetVersion('js/password-toggle.js'); ?>"></script>
<?php echo $extraScripts ?? ''; ?>
</body>
</html>
