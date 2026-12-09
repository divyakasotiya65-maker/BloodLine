<footer class="site-footer" id="contact">
    <div class="container footer-grid">
        <div>
            <div class="footer-brand">
                <div class="logo-drop" style="width:36px;height:42px;" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                </div>
                <div class="brand-name">Blood<span style="color:#ff5264;">Line</span></div>
            </div>
            <p>Every Drop Connects a Life.</p>
        </div>
        <div>
            <h3>Quick Links</h3>
            <a href="index.php">Home</a>
            <a href="index.php?page=register">Register Donor</a>
            <a href="index.php?page=search">Search Donor</a>
            <a href="index.php?page=requests">Urgent Blood Requests</a>
        </div>
        <div>
            <h3>Account &amp; Admin</h3>
            <a href="index.php?page=portal">Donor Login &amp; Update</a>
            <a href="index.php?page=admin">Admin Dashboard</a>
            <a href="index.php#about">About BloodLine</a>
        </div>
        <div>
            <h3>Contact &amp; Helpline</h3>
            <p>Email: support@bloodline.in</p>
            <p>National Blood Helpline: 104 / 1910</p>
            <p>Region: Gujarat, India</p>
        </div>
    </div>
    <div class="container copyright">&copy; <?php echo date('Y'); ?> BloodLine. Voluntary Blood Donor Directory.</div>
</footer>
<?php $jsVersion = @filemtime(__DIR__ . '/../../../assets/js/bg-particles.js') ?: '1'; ?>
<script src="assets/js/bg-particles.js?v=<?php echo $jsVersion; ?>" defer></script>
<?php if (!empty($extraScripts)): echo $extraScripts; endif; ?>
</body>
</html>
