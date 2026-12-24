<?php
$extraCss = <<<'CSS'
.wrap { max-width: 640px; margin: 34px auto 60px; padding: 0 16px; }
.receipt { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 30px; box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05); }
.receipt-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; padding-bottom: 16px; margin-bottom: 14px; border-bottom: 2px solid #c8102e; }
.receipt h1 { font-size: 21px; color: #142335; }
.receipt table { width: 100%; border-collapse: collapse; font-size: 14px; }
.receipt th, .receipt td { padding: 10px 4px; border-bottom: 1px solid #eef2f6; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
.receipt th { width: 42%; color: #526075; font-weight: 600; }
.receipt-total td { font-size: 19px; font-weight: 800; color: #142335; }
.receipt-foot { margin-top: 16px; font-size: 12.5px; color: #64748b; line-height: 1.6; }
.receipt-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
@media print {
    .top-bar, .site-header, .site-footer, .bl-drawer, .bl-drawer-backdrop, .receipt-actions { display: none !important; }
    body { background: #ffffff; }
    .wrap { margin: 0 auto; }
    .receipt { border: 0; box-shadow: none; }
}
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<main class="wrap">
    <section class="receipt">
        <div class="receipt-head">
            <div>
                <div class="brand-name">Blood<span>Line</span></div>
                <div class="tagline">Every Drop Connects a Life</div>
            </div>
            <h1>Contribution Receipt</h1>
        </div>
        <?php if ($payment['mode'] === 'test'): ?>
            <div class="note note-error">TEST PAYMENT &mdash; no real money was received.</div>
        <?php endif; ?>
        <table>
            <tr><th>Receipt Number</th><td><?php echo BaseController::e(Payment::receiptNumber($payment)); ?></td></tr>
            <tr><th>Date</th><td><?php echo BaseController::e(date('d M Y, h:i A', strtotime((string)$payment['paid_at']))); ?> IST</td></tr>
            <tr><th>Received From</th><td><?php echo BaseController::e($payment['payer_name']); ?></td></tr>
            <tr><th>Email</th><td><?php echo BaseController::e($payment['payer_email']); ?></td></tr>
            <tr><th>Payment Method</th><td><?php echo BaseController::e(strtoupper((string)$payment['method'])); ?></td></tr>
            <tr><th>Razorpay Payment ID</th><td><?php echo BaseController::e($payment['razorpay_payment_id']); ?></td></tr>
            <tr><th>Purpose</th><td>Voluntary contribution to BloodLine</td></tr>
            <tr class="receipt-total"><th>Amount</th><td><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></td></tr>
        </table>
        <p class="receipt-foot">
            This contribution is voluntary and is not a payment for blood, donor contacts, or any blood request. This receipt is not an 80G tax-exemption certificate.
        </p>
        <div class="receipt-actions">
            <button type="button" class="btn btn-red" onclick="window.print()">Print or Save as PDF</button>
            <a class="btn btn-white" href="index.php">Back to BloodLine</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
