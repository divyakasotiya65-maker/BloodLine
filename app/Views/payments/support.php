<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1020px; margin: 28px auto 60px; padding: 0 16px; }
.support-layout { display: grid; grid-template-columns: 1.15fr 0.85fr; gap: 22px; align-items: start; }
.card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05); }
.card h2 { font-size: 20px; line-height: 1.3; color: #142335; margin-bottom: 6px; }
.card-sub { font-size: 14px; color: #526075; margin-bottom: 20px; line-height: 1.6; }
.card ul { padding-left: 18px; font-size: 14px; color: #475569; line-height: 1.75; }
.form-group { border: 0; min-width: 0; margin-bottom: 22px; }
.form-group legend { font-size: 15.5px; font-weight: 700; color: #142335; margin-bottom: 10px; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
.two .field, .form-group > .field:last-child { margin-bottom: 0; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
.optional { font-weight: 400; color: #64748b; }
input { width: 100%; min-height: 48px; padding: 10px 13px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; font-size: 16px; background: #ffffff; color: #142335; }
input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.14); }
.amount-options { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 12px; }
.amount-option { min-height: 48px; padding: 8px 2px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; color: #142335; font: inherit; font-size: 15px; font-weight: 700; cursor: pointer; }
.amount-option:hover { border-color: #c8102e; }
.amount-option[aria-pressed="true"] { border-color: #c8102e; box-shadow: inset 0 0 0 1px #c8102e; background: #fff5f6; color: #a50d27; }
.amount-option:focus-visible, .pay-button:focus-visible { outline: 3px solid rgba(200, 16, 46, 0.35); outline-offset: 2px; }
.amount-field { position: relative; }
.amount-field span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 18px; font-weight: 700; color: #475569; pointer-events: none; }
.amount-field input { padding-left: 34px; font-size: 18px; font-weight: 700; appearance: textfield; -moz-appearance: textfield; }
.amount-field input::placeholder { font-size: 15px; font-weight: 400; color: #64748b; }
.amount-field input::-webkit-inner-spin-button, .amount-field input::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
.hint { font-size: 12.5px; color: #64748b; }
.method-options { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 8px; }
.method-option { position: relative; display: flex; flex-direction: column; align-items: center; gap: 4px; min-height: 86px; padding: 13px 4px 11px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; color: #142335; text-align: center; cursor: pointer; }
.method-option:hover { border-color: #c8102e; }
.method-option input { position: absolute; inset: 0; width: 100%; height: 100%; min-height: 0; margin: 0; opacity: 0; cursor: pointer; }
.method-option svg { color: #526075; }
.method-option strong { font-size: 14px; line-height: 1.3; }
.method-option small { font-size: 12px; line-height: 1.3; font-weight: 400; color: #64748b; }
.method-option:has(input:checked) { border-color: #c8102e; box-shadow: inset 0 0 0 1px #c8102e; background: #fff5f6; }
.method-option:has(input:checked) svg, .method-option:has(input:checked) strong { color: #a50d27; }
.method-option:has(input:focus-visible) { outline: 3px solid rgba(200, 16, 46, 0.35); outline-offset: 2px; }.pay-button { width: 100%; min-height: 52px; padding: 12px 18px; font-size: 16px; border-radius: 8px; }
.pay-button:disabled { opacity: 0.7; cursor: wait; }
.secure-note { font-size: 12.5px; line-height: 1.55; color: #64748b; text-align: center; margin-top: 12px; }
.free-note { background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; color: #065f46; padding: 12px 14px; font-size: 13.5px; line-height: 1.6; margin-bottom: 16px; }
.test-note { background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; color: #92400e; padding: 10px 13px; font-size: 13px; margin-bottom: 18px; }
@media (max-width: 860px) { .support-layout { grid-template-columns: 1fr; } }
@media (max-width: 560px) {
    .wrap { margin-top: 18px; padding: 0 12px; }
    .card { padding: 20px 16px; }
    .two { grid-template-columns: 1fr; gap: 14px 0; }
}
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
            <p class="card-sub">Every amount helps with hosting and email costs. The payment is handled by Razorpay.</p>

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
                    <fieldset class="form-group">
                        <legend>Choose an amount</legend>
                        <div class="amount-options" role="group" aria-label="Suggested amounts">
                            <?php foreach ([100, 250, 500, 1000] as $option): ?>
                                <button type="button" class="amount-option" data-amount="<?php echo $option; ?>" aria-pressed="false">₹<?php echo number_format($option); ?></button>
                            <?php endforeach; ?>
                        </div>
                        <div class="field">
                            <label for="amount">Amount in rupees</label>
                            <div class="amount-field">
                                <span aria-hidden="true">₹</span>
                                <input id="amount" name="amount" type="number" inputmode="numeric" min="<?php echo Payment::MIN_RUPEES; ?>" max="<?php echo Payment::MAX_RUPEES; ?>" step="1" placeholder="Enter another amount" aria-describedby="amount-hint" required>
                            </div>
                            <span class="hint" id="amount-hint">Whole rupees, from ₹<?php echo Payment::MIN_RUPEES; ?> to ₹<?php echo number_format(Payment::MAX_RUPEES); ?>.</span>
                        </div>
                    </fieldset>
                    <fieldset class="form-group">
                        <legend>Your details for the receipt</legend>
                        <div class="field">
                            <label for="payer_name">Full name</label>
                            <input id="payer_name" name="payer_name" minlength="2" maxlength="100" value="<?php echo BaseController::e($payer['name']); ?>" autocomplete="name" required>
                        </div>
                        <div class="two">
                            <div class="field">
                                <label for="payer_email">Email</label>
                                <input id="payer_email" name="payer_email" type="email" maxlength="120" value="<?php echo BaseController::e($payer['email']); ?>" autocomplete="email" required>
                            </div>
                            <div class="field">
                                <label for="payer_phone">Mobile <span class="optional">(optional)</span></label>
                                <input id="payer_phone" name="payer_phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter a 10-digit mobile number" value="<?php echo BaseController::e($payer['phone']); ?>" autocomplete="tel-national">
                            </div>
                        </div>
                    </fieldset>
                    <fieldset class="form-group">
                        <legend>How would you like to pay?</legend>
                        <div class="method-options">
                            <label class="method-option">
                                <input type="radio" name="method" value="upi" checked>
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="12" height="20" x="6" y="2" rx="2"/><path d="M11 18h2"/></svg>
                                <strong>UPI</strong><small>Any UPI app</small>
                            </label>
                            <label class="method-option">
                                <input type="radio" name="method" value="card">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg>
                                <strong>Card</strong><small>Debit or credit</small>
                            </label>
                            <label class="method-option">
                                <input type="radio" name="method" value="netbanking">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M4 10h16M12 3l8 7H4zM6 10v8M10 10v8M14 10v8M18 10v8M4 18h16"/></svg>
                                <strong>Net banking</strong><small>Your bank</small>
                            </label>
                        </div>
                        <span class="hint">You can still change this in the Razorpay window.</span>
                    </fieldset>                    <button type="submit" class="btn btn-red pay-button" id="support-submit">Continue to Secure Payment</button>
                    <p class="secure-note">Card and UPI details are entered only in Razorpay's window. BloodLine never sees or stores them.</p>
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
