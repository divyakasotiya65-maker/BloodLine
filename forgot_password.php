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
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input { width: 100%; padding: 11px 12px; border: 1px solid #d4dae2; border-radius: 8px; font: inherit; font-size: 14.5px; background: #ffffff; color: #17263a; }
input:focus { outline: none; border-color: #e50922; box-shadow: 0 0 0 3px rgba(229, 9, 34, 0.1); }
.footer-links { margin-top: 18px; padding-top: 14px; border-top: 1px solid #f0dfe1; display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; font-size: 13.5px; }
.footer-links a { color: #e50922; font-weight: 600; text-decoration: underline; }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Forgot Donor PIN / Password</h1>
        <p>Enter your registered mobile number or email address to receive a 6-digit verification code and reset link on your email.</p>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Reset via Email (Brevo)</h2>
        <p class="card-sub">We will send a 6-digit reset code and a one-click reset link to the email address saved on your donor profile (valid for 15 minutes).</p>

        <?php if ($sentIdentifier !== ''): ?>
            <div style="margin-bottom:18px;">
                <a href="index.php?page=reset-password&amp;identifier=<?php echo urlencode($sentIdentifier); ?>" class="btn btn-red" style="width:100%;text-align:center;">
                    Enter 6-Digit Code &amp; Set New PIN &rarr;
                </a>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=forgot-password">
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

            <button type="submit" class="btn btn-red" style="width:100%;">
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
