<?php if (!empty($minimalAuthHeader)): ?>
    <div class="copyright" style="padding:18px 12px;color:#94a3b8;font-size:11px;text-align:center;">
        BloodLine &middot; Every Drop Connects a Life
    </div>
<?php else: ?>
<footer class="site-footer" id="contact">
    <div class="container footer-grid">
        <div>
            <div class="footer-brand">
                <div class="logo-drop" style="width:36px;height:42px;" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                </div>
                <div class="brand-name">Blood<span style="color:#fda4af;">Line</span></div>
            </div>
            <p>Every Drop Connects a Life. A voluntary blood donor registry and hospital blood request portal.</p>
        </div>
        <div>
            <h3>Portal Services</h3>
            <a href="index.php">Home</a>
            <?php if (BaseController::currentRole() === 'guest'): ?>
                <a href="index.php?page=register">Register Donor</a>
            <?php endif; ?>
            <a href="index.php?page=search">Search Blood Donors</a>
            <a href="index.php?page=requests">Urgent Blood Requests</a>
            <a href="index.php?page=hospitals">Verified Hospitals</a>
        </div>
        <div>
            <h3>Information &amp; Account</h3>
            <a href="index.php?page=portal">Donor Login &amp; Updates</a>
            <a href="index.php?page=about">About BloodLine</a>
            <a href="index.php?page=contact">Contact &amp; Helpline</a>
            <a href="index.php?page=support">Support BloodLine</a>
            <a href="index.php?page=admin">Admin Portal</a>
        </div>
        <div>
            <h3>Helpline &amp; Support</h3>
            <p>Email: divyakasotiya65@gmail.com</p>
            <p>Blood Helpline: 104 / 1910</p>
            <p>Service Region: India</p>
        </div>
    </div>
    <div class="container copyright">&copy; <?php echo date('Y'); ?> BloodLine. Voluntary Blood Donor &amp; Emergency Support Portal.</div>
</footer>
<?php endif; ?>
<?php if (!empty($extraScripts)): echo $extraScripts; endif; ?>
<script src="assets/js/password-toggle.js?v=<?php echo !empty($passwordToggleVersion) ? BaseController::e($passwordToggleVersion) : '1'; ?>"></script>
</body>
</html>
