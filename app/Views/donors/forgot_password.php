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
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14.5px; background: #ffffff; color: #142335; }
input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.footer-links { margin-top: 18px; padding-top: 14px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13.5px; }
.footer-links a { color: #c8102e; font-weight: 600; text-decoration: underline; }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Donor Account Recovery</span>
            <h1>Forgot Donor PIN / Password</h1>
            <p>Enter your registered mobile number or email address to receive a 6-digit verification code and reset link on your registered email.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-portal.jpg" alt="Medical records support for donor account recovery">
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
        <h2>Reset via Verified Email</h2>
        <p class="card-sub">We will send a 6-digit reset code and a one-click reset link to the email address saved on your donor profile (valid for 15 minutes).</p>

        <?php if ($sentIdentifier !== ''): ?>
            <div style="margin-bottom:18px;">
                <a href="index.php?page=reset-password&amp;identifier=<?php echo urlencode($sentIdentifier); ?>" class="btn btn-red" style="width:100%;text-align:center;">
                    Enter 6-Digit Code &amp; Set New PIN &rarr;
                </a>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=forgot-password">
            <?php echo BaseController::csrfField(); ?>
            <div class="field">
                <label for="identifier">Registered Mobile Number or Email Address *</label>
                <input
                    id="identifier"
                    name="identifier"
                    type="text"
                    value="<?php echo BaseController::e($identifier); ?>"
                    placeholder="10-digit mobile number or name@example.com"
                    required
                >
            </div>

            <button type="submit" class="btn btn-red" style="width:100%;padding:11px 18px;">
                <?php echo $sentIdentifier !== '' ? 'Resend Reset Email' : 'Send Reset Code &amp; Link'; ?>
            </button>
        </form>

        <div class="footer-links">
            <a href="index.php?page=portal">&larr; Back to Donor Sign In</a>
            <a href="index.php?page=reset-password">Already have a 6-digit code? &rarr;</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
