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
            <a href="index.php?page=register">Register Donor</a>
            <a href="index.php?page=search">Search Blood Donors</a>
            <a href="index.php?page=requests">Urgent Blood Requests</a>
        </div>
        <div>
            <h3>Information &amp; Account</h3>
            <a href="index.php?page=portal">Donor Login &amp; Updates</a>
            <a href="index.php?page=about">About BloodLine</a>
            <a href="index.php?page=contact">Contact &amp; Helpline</a>
            <a href="index.php?page=admin">Admin Portal</a>
        </div>
        <div>
            <h3>Helpline &amp; Support</h3>
            <p>Email: support@bloodline.in</p>
            <p>National Blood Helpline: 104 / 1910</p>
            <p>Service Region: India</p>
        </div>
    </div>
    <div class="container copyright">&copy; <?php echo date('Y'); ?> BloodLine. Voluntary Blood Donor &amp; Emergency Support Portal.</div>
</footer>
<?php if (!empty($extraScripts)): echo $extraScripts; endif; ?>
</body>
</html>
