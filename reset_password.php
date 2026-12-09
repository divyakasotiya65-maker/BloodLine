<?php
$bodyStyle = 'background:#fff6f7;';
$extraCss = <<<'CSS'
.page-banner { background: linear-gradient(120deg, #b80d22, #e50922); color: #ffffff; padding: 38px 20px; }
.page-banner h1 { font-size: clamp(24px, 4vw, 34px); margin: 6px 0 6px; }
.page-banner p { color: #ffe8eb; max-width: 620px; font-size: 15px; }
.wrap { max-width: 560px; margin: 34px auto 58px; padding: 0 16px; }
.card { background: #ffffff; border: 1px solid #f0d7db; border-radius: 14px; padding: 28px; box-shadow: 0 10px 26px rgba(23, 38, 58, 0.06); animation: blPopIn 0.65s cubic-bezier(0.22, 1, 0.36, 1) both; }
.card h2 { font-size: 20px; margin-bottom: 6px; }
.card-sub { font-size: 13.5px; color: #5b687b; margin-bottom: 18px; line-height: 1.5; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 15px; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input { width: 100%; padding: 11px 12px; border: 1px solid #d4dae2; border-radius: 8px; font: inherit; font-size: 14.5px; background: #ffffff; color: #17263a; }
input:focus { outline: none; border-color: #e50922; box-shadow: 0 0 0 3px rgba(229, 9, 34, 0.1); }
.donor-chip { background: #fff2f3; border: 1px solid #f6cdd2; border-radius: 10px; padding: 12px 14px; margin-bottom: 18px; font-size: 13.5px; color: #3c4a5e; }
.footer-links { margin-top: 18px; padding-top: 14px; border-top: 1px solid #f0dfe1; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13.5px; }
.footer-links a { color: #e50922; font-weight: 600; text-decoration: underline; }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Reset Donor PIN / Password</h1>
        <p>Set a new PIN or password for your BloodLine donor profile.</p>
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
            <p class="card-sub">Your new Donor PIN / Password is active. You can sign in now to update your last donation date or city.</p>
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
                <input type="hidden" name="token" value="<?php echo BaseController::e($token); ?>">
                <div class="field">
                    <label for="new_password">New PIN / Password * (min 4 characters)</label>
                    <input id="new_password" name="new_password" type="password" minlength="4" placeholder="Enter new PIN or password" required>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm New PIN / Password *</label>
                    <input id="confirm_password" name="confirm_password" type="password" minlength="4" placeholder="Re-enter new PIN or password" required>
                </div>
                <button type="submit" class="btn btn-red" style="width:100%;">Save New PIN / Password</button>
            </form>
        <?php else: ?>
            <h2>Verify Code &amp; Set New PIN</h2>
            <p class="card-sub">Enter your registered mobile number or email along with the 6-digit code sent to your email.</p>

            <form method="POST" action="index.php?page=reset-password">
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
                <button type="submit" class="btn btn-red" style="width:100%;">Verify Code &amp; Reset PIN</button>
            </form>
        <?php endif; ?>

        <div class="footer-links">
            <a href="index.php?page=portal">&larr; Back to Donor Sign In</a>
            <a href="index.php?page=forgot-password">Request another reset email</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
