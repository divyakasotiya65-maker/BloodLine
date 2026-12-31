<?php
$extraCss = <<<'CSS'
.form-group { min-width: 0; margin-bottom: 24px; border: 0; }
.form-group legend { margin-bottom: 10px; color: var(--bl-heading); font-size: 16px; font-weight: 700; }
.amount-options { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 14px; }
.amount-option { min-height: 48px; border: 1px solid var(--bl-border-strong); border-radius: 9px; background: var(--bl-surface); color: var(--bl-heading); font-size: 15px; font-weight: 700; cursor: pointer; }
.amount-option:hover, .method-option:hover { border-color: var(--bl-accent); }
.amount-option[aria-pressed="true"], .method-option:has(input:checked) { border-color: var(--bl-accent); box-shadow: inset 0 0 0 1px var(--bl-accent); background: var(--bl-red-soft); color: var(--bl-accent-strong); }
.amount-field { position: relative; }
.amount-field span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--bl-soft); font-size: 18px; font-weight: 700; pointer-events: none; }
.amount-field input { padding-left: 34px; font-size: 18px; font-weight: 700; appearance: textfield; -moz-appearance: textfield; }
.amount-field input::placeholder { font-size: 15px; font-weight: 400; }
.amount-field input::-webkit-inner-spin-button, .amount-field input::-webkit-outer-spin-button { margin: 0; -webkit-appearance: none; }
.method-options { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 8px; }
.method-option { position: relative; display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 13px 4px 11px; border: 1px solid var(--bl-border-strong); border-radius: 9px; background: var(--bl-surface); text-align: center; cursor: pointer; }
.method-option input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
.method-option:has(input:focus-visible) { outline: 3px solid var(--bl-focus); outline-offset: 2px; }
.method-option strong { font-size: 14.5px; line-height: 1.3; }
.method-option small { color: var(--bl-subtle); font-size: 12.5px; font-weight: 400; line-height: 1.3; }
.support-list { padding-left: 20px; color: var(--bl-soft); }
.support-list li + li { margin-top: 6px; }
CSS;
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Voluntary contribution', 'Support BloodLine', 'Help us keep the website running. This is optional and never changes how you can use BloodLine.');
$methods = [
    'upi' => ['UPI', 'Any UPI app', '<rect width="12" height="20" x="6" y="2" rx="2"/><path d="M11 18h2"/>'],
    'card' => ['Card', 'Debit or credit', '<rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/>'],
    'netbanking' => ['Net banking', 'Your bank', '<path d="M3 21h18M4 10h16M12 3l8 7H4zM6 10v8M10 10v8M14 10v8M18 10v8M4 18h16"/>'],
];
?>

<main class="page" id="main">
    <?php echo Ui::alert($messageType, $message); ?>

    <div class="split">
        <section class="card">
            <h2>Make a contribution</h2>
            <p class="card-sub">Every amount helps with hosting and email costs. The payment is handled by Razorpay.</p>

            <?php if (!$isAvailable): ?>
                <?php echo Ui::alert('info', 'Contributions are not available right now. Please check back later.'); ?>
            <?php else: ?>
                <?php echo $isTestMode ? Ui::alert('warning', 'Test mode: no real money is taken.') : ''; ?>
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
                        <div class="form-grid">
                            <div class="field full">
                                <label for="payer_name">Full name</label>
                                <input id="payer_name" name="payer_name" minlength="2" maxlength="100" value="<?php echo BaseController::e($payer['name']); ?>" autocomplete="name" required>
                            </div>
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
                            <?php foreach ($methods as $value => [$label, $detail, $icon]): ?>
                                <label class="method-option">
                                    <input type="radio" name="method" value="<?php echo $value; ?>"<?php echo $value === 'upi' ? ' checked' : ''; ?>>
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $icon; ?></svg>
                                    <strong><?php echo $label; ?></strong><small><?php echo $detail; ?></small>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="hint">You can still change this in the Razorpay window.</span>
                    </fieldset>

                    <button type="submit" class="btn btn-red btn-block" id="support-submit" style="min-height:52px;font-size:16px;">Continue to Secure Payment</button>
                    <p class="hint" style="margin-top:12px;text-align:center;">Card and UPI details are entered only in Razorpay's window. BloodLine never sees or stores them.</p>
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
            <h2 style="margin-bottom:14px;">BloodLine is always free</h2>
            <?php echo Ui::alert('success', 'Blood is never sold here. Finding donors, seeing their numbers, and posting requests cost nothing, whether or not you contribute.'); ?>
            <ul class="support-list">
                <li>Never pay anyone for blood or for a donor's number.</li>
                <li>Contributions pay only for the website, such as hosting and email.</li>
                <li>You get a receipt as soon as the payment is confirmed.</li>
            </ul>
        </aside>
    </div>
</main>

<?php
if ($isAvailable) {
    $extraScripts = '<script src="https://checkout.razorpay.com/v1/checkout.js"></script>'
        . '<script src="assets/js/support-payment.js?v=' . $assetVersion('js/support-payment.js') . '"></script>';
}
require __DIR__ . '/../layouts/footer.php';
