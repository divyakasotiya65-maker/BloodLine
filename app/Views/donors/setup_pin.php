<?php
$extraCss = <<<'CSS'
.wrap { max-width: 580px; margin: 34px auto 60px; padding: 0 16px; }
.card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 28px;
    box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05);
}
.card h2 { font-size: 20px; color: #142335; margin-bottom: 6px; }
.card-sub { font-size: 13.5px; color: #526075; margin-bottom: 18px; line-height: 1.5; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
.field small { font-size: 12.5px; color: #64748b; line-height: 1.5; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input, select { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14.5px; background: #ffffff; color: #142335; }
input:focus, select:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.footer-links { margin-top: 18px; padding-top: 14px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13.5px; }
.footer-links a { color: #c8102e; font-weight: 600; text-decoration: underline; }
@media (max-width: 480px) { .card { padding: 20px; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>" role="status">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h1 style="font-size:22px;color:#142335;margin-bottom:6px;">Set Up Your Donor PIN</h1>
        <p class="card-sub">For donors who registered before PINs were introduced. We confirm it is really you before a PIN can be created.</p>

        <?php if ($messageType === 'success'): ?>
            <a href="index.php?page=reset-password&amp;identifier=<?php echo urlencode($form['phone']); ?>" class="btn btn-red" style="width:100%;">
                Enter 6-Digit Code &amp; Set PIN &rarr;
            </a>
            <p class="card-sub" style="margin:14px 0 0;">
                Codes expire after 15 minutes. If yours has expired, use <a href="index.php?page=forgot-password" style="color:#c8102e;font-weight:600;text-decoration:underline;">Forgot PIN</a> to get a new one.
            </p>
        <?php else: ?>
            <form method="POST" action="index.php?page=setup-pin">
                <?php echo BaseController::csrfField(); ?>
                <div class="field">
                    <label for="phone">Registered Mobile Number *</label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter the 10-digit mobile number" value="<?php echo BaseController::e($form['phone']); ?>" placeholder="10-digit mobile number" autocomplete="tel-national" required>
                </div>
                <div class="field">
                    <label for="blood_group">Registered Blood Group *</label>
                    <select id="blood_group" name="blood_group" required>
                        <option value="">Select blood group</option>
                        <?php foreach ($allowedGroups as $bg): ?>
                            <option value="<?php echo BaseController::e($bg); ?>" <?php echo $form['blood_group'] === $bg ? 'selected' : ''; ?>><?php echo BaseController::e($bg); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="email">Your Email Address *</label>
                    <input id="email" name="email" type="email" maxlength="120" value="<?php echo BaseController::e($form['email']); ?>" placeholder="name@example.com" autocomplete="email" required>
                    <small>If your record already has an email, the code goes to that one. Otherwise an administrator calls your registered number and then sends the code to this address.</small>
                </div>
                <button type="submit" class="btn btn-red" style="width:100%;padding:11px 18px;">Verify My Account</button>
            </form>
        <?php endif; ?>

        <div class="footer-links">
            <a href="index.php?page=portal">&larr; Back to Sign In</a>
            <a href="index.php?page=register">Register as a New Donor</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
