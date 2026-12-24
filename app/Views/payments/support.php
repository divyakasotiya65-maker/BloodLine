<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1020px; margin: 28px auto 60px; padding: 0 16px; }
.support-layout { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 22px; align-items: start; }
.card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 26px; box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05); }
.card h2 { font-size: 20px; color: #142335; margin-bottom: 6px; }
.card-sub { font-size: 13.5px; color: #526075; margin-bottom: 18px; line-height: 1.6; }
.card ul { padding-left: 18px; font-size: 14px; color: #475569; line-height: 1.75; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14.5px; background: #ffffff; color: #142335; }
input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.amount-options { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.amount-option { padding: 10px 4px; border: 1px solid #cbd5e1; border-radius: 7px; background: #ffffff; color: #142335; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; }
.amount-option:hover, .amount-option[aria-pressed="true"] { border-color: #c8102e; background: #fff5f6; color: #a50d27; }
.free-note { background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; color: #065f46; padding: 12px 14px; font-size: 13.5px; line-height: 1.6; margin-bottom: 16px; }
.test-note { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; color: #92400e; padding: 10px 13px; font-size: 13px; margin-bottom: 16px; }
@media (max-width: 860px) { .support-layout { grid-template-columns: 1fr; } }
@media (max-width: 480px) { .two { grid-template-columns: 1fr; gap: 0; } .amount-options { grid-template-columns: repeat(2, 1fr); } .card { padding: 20px; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container" style="padding:32px 0;">
        <span class="portal-banner-eyebrow">Voluntary Contribution</span>
        <h1>Support BloodLine</h1>
        <p>Help us keep the portal running. Contributing is entirely optional and never affects how you use BloodLine.</p>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>" role="status">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="support-layout">
        <section class="card">
            <h2>Make a Contribution</h2>
            <p class="card-sub">Pay securely through Razorpay by UPI, card, or net banking. BloodLine never sees your card or UPI PIN.</p>

            <?php if (!$isAvailable): ?>
                <div class="note note-error" style="margin-bottom:0;">Contributions are not available right now. Please check back later.</div>
            <?php else: ?>
                <?php if ($isTestMode): ?>
                    <div class="test-note"><strong>Test mode:</strong> no real money is taken.</div>
                <?php endif; ?>
                <noscript><div class="note note-error">Please turn on JavaScript to use the secure Razorpay payment window.</div></noscript>
                <div class="note note-error" id="payment-error" role="alert" hidden></div>

                <form id="support-form" method="POST" action="index.php?page=payment-order">
                    <?php echo BaseController::csrfField(); ?>
                    <div class="field">
                        <label for="amount">Amount in Rupees (₹) *</label>
                        <div class="amount-options" role="group" aria-label="Suggested amounts">
                            <?php foreach ([100, 250, 500, 1000] as $option): ?>
                                <button type="button" class="amount-option" data-amount="<?php echo $option; ?>" aria-pressed="false">₹<?php echo number_format($option); ?></button>
                            <?php endforeach; ?>
                        </div>
                        <input id="amount" name="amount" type="number" inputmode="numeric" min="<?php echo Payment::MIN_RUPEES; ?>" max="<?php echo Payment::MAX_RUPEES; ?>" step="1" placeholder="Or enter another amount" required>
                    </div>
                    <div class="field">
                        <label for="payer_name">Your Name *</label>
                        <input id="payer_name" name="payer_name" minlength="2" maxlength="100" value="<?php echo BaseController::e($payer['name']); ?>" autocomplete="name" required>
                    </div>
                    <div class="two">
                        <div class="field">
                            <label for="payer_email">Email *</label>
                            <input id="payer_email" name="payer_email" type="email" maxlength="120" value="<?php echo BaseController::e($payer['email']); ?>" autocomplete="email" required>
                        </div>
                        <div class="field">
                            <label for="payer_phone">Mobile (optional)</label>
                            <input id="payer_phone" name="payer_phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter a 10-digit mobile number" value="<?php echo BaseController::e($payer['phone']); ?>" autocomplete="tel-national">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-red" id="support-submit" style="width:100%;padding:11px 18px;">Continue to Secure Payment</button>
                </form>

                <form id="verify-form" method="POST" action="index.php?page=payment-verify" hidden>
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="reference">
                    <input type="hidden" name="razorpay_payment_id">
                    <input type="hidden" name="razorpay_signature">
                </form>
            <?php endif; ?>
        </section>

        <aside class="card">
            <h2>BloodLine Is Always Free</h2>
            <div class="free-note" style="margin-top:12px;">
                Blood is never sold here. Searching for donors, seeing donor contacts, and posting blood requests cost nothing, whether or not you contribute.
            </div>
            <ul>
                <li>Never pay anyone for blood or for a donor's number.</li>
                <li>Contributions support the website only, such as hosting and email.</li>
                <li>You get a receipt as soon as the payment is confirmed.</li>
            </ul>
        </aside>
    </div>
</main>

<?php
if ($isAvailable) {
    $supportJsVersion = @filemtime(__DIR__ . '/../../../assets/js/support-payment.js') ?: '1';
    $extraScripts = '<script src="https://checkout.razorpay.com/v1/checkout.js"></script>'
        . '<script src="assets/js/support-payment.js?v=' . $supportJsVersion . '"></script>';
}
require __DIR__ . '/../layouts/footer.php';
?>
