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
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 15px; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14.5px; background: #ffffff; color: #142335; }
input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.donor-chip { background: #fdf2f4; border: 1px solid #f3cfd5; border-radius: 8px; padding: 11px 14px; margin-bottom: 18px; font-size: 13.5px; color: #1e293b; }
.footer-links { margin-top: 18px; padding-top: 14px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13.5px; }
.footer-links a { color: #c8102e; font-weight: 600; text-decoration: underline; }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Donor Account Security</span>
            <h1>Reset Donor PIN / Password</h1>
            <p>Set a new secure PIN or password for your BloodLine donor profile.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-portal.jpg" alt="Blood bank portal account security">
        </div>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <?php if ($resetComplete): ?>
            <h2>PIN / Password Updated</h2>
            <p class="card-sub">Your new Donor PIN / Password is active. You can sign in now to access your Donor Dashboard.</p>
            <a href="index.php?page=portal" class="btn btn-red" style="width:100%;text-align:center;">
                Go to Donor Sign In &rarr;
            </a>
        <?php elseif ($token !== '' && !$tokenDonor): ?>
            <h2>Reset Link Expired or Invalid</h2>
            <p class="card-sub">This reset link may have expired (15-minute limit) or already been used.</p>
            <a href="index.php?page=forgot-password" class="btn btn-red" style="width:100%;text-align:center;">
                Request a New Reset Email
            </a>
        <?php elseif ($token !== '' && $tokenDonor): ?>
            <h2>Choose Your New PIN / Password</h2>
            <div class="donor-chip">
                Resetting PIN for <strong><?php echo BaseController::e($tokenDonor['name']); ?></strong>
                (Mobile: <?php echo BaseController::e($tokenDonor['phone']); ?>)
            </div>

            <form method="POST" action="index.php?page=reset-password">
                <?php echo BaseController::csrfField(); ?>
                <input type="hidden" name="token" value="<?php echo BaseController::e($token); ?>">
                <div class="field">
                    <label for="new_password">New PIN / Password * (min 4 characters)</label>
                    <input id="new_password" name="new_password" type="password" minlength="4" placeholder="Enter new PIN or password" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm New PIN / Password *</label>
                    <input id="confirm_password" name="confirm_password" type="password" minlength="4" placeholder="Re-enter new PIN or password" required>
                </div>
                <button type="submit" class="btn btn-red" style="width:100%;padding:11px 18px;">Save New PIN / Password</button>
            </form>
        <?php else: ?>
            <h2>Verify Code &amp; Set New PIN</h2>
            <p class="card-sub">Enter your registered mobile number or email along with the 6-digit code sent to your email.</p>

            <form method="POST" action="index.php?page=reset-password">
                <?php echo BaseController::csrfField(); ?>
                <div class="field">
                    <label for="identifier">Registered Mobile Number or Email *</label>
                    <input
                        id="identifier"
                        name="identifier"
                        type="text"
                        value="<?php echo BaseController::e($identifier); ?>"
                        placeholder="10-digit mobile number or name@example.com"
                        required
                    >
                </div>
                <div class="field">
                    <label for="otp">6-Digit Reset Code *</label>
                    <input
                        id="otp"
                        name="otp"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        placeholder="Enter 6-digit code from email"
                        required
                    >
                </div>
                <div class="field">
                    <label for="new_password">New PIN / Password * (min 4 characters)</label>
                    <input id="new_password" name="new_password" type="password" minlength="4" placeholder="Enter new PIN or password" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm New PIN / Password *</label>
                    <input id="confirm_password" name="confirm_password" type="password" minlength="4" placeholder="Re-enter new PIN or password" required>
                </div>
                <button type="submit" class="btn btn-red" style="width:100%;padding:11px 18px;">Verify Code &amp; Reset PIN</button>
            </form>
        <?php endif; ?>

        <div class="footer-links">
            <a href="index.php?page=portal">&larr; Back to Donor Sign In</a>
            <a href="index.php?page=forgot-password">Request another reset email</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
