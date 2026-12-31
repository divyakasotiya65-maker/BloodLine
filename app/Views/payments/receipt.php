<?php
$extraCss = '@media print { .page { margin: 0 auto; } .card { border: 0; box-shadow: none; } }';
require __DIR__ . '/../layouts/header.php';
?>

<main class="page" style="max-width:700px;" id="main">
    <section class="card">
        <div class="card-head" style="padding-bottom:16px;border-bottom:2px solid var(--bl-red);">
            <div>
                <span class="brand-name">Blood<span>Line</span></span>
                <span class="tagline">Every Drop Connects a Life</span>
            </div>
            <h1 style="font-size:21px;">Contribution Receipt</h1>
        </div>
        <?php echo $payment['mode'] === 'test' ? Ui::alert('warning', 'TEST PAYMENT: no real money was received.') : ''; ?>
        <table class="info-table">
            <tr><th>Receipt number</th><td><?php echo BaseController::e(Payment::receiptNumber($payment)); ?></td></tr>
            <tr><th>Date</th><td><?php echo BaseController::e(date('d M Y, h:i A', strtotime((string)$payment['paid_at']))); ?> IST</td></tr>
            <tr><th>Received from</th><td><?php echo BaseController::e($payment['payer_name']); ?></td></tr>
            <tr><th>Email</th><td><?php echo BaseController::e($payment['payer_email']); ?></td></tr>
            <tr><th>Payment method</th><td><?php echo BaseController::e(strtoupper((string)$payment['method'])); ?></td></tr>
            <tr><th>Razorpay payment ID</th><td><?php echo BaseController::e($payment['razorpay_payment_id']); ?></td></tr>
            <tr><th>Purpose</th><td>Voluntary contribution to BloodLine</td></tr>
            <tr><th>Amount</th><td style="font-size:19px;font-weight:800;"><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></td></tr>
        </table>
        <p class="hint" style="margin-top:16px;">This contribution is voluntary and is not a payment for blood, donor contacts, or any blood request. This receipt is not an 80G tax-exemption certificate.</p>
        <div class="form-actions no-print">
            <button type="button" class="btn btn-red" onclick="window.print()">Print or Save as PDF</button>
            <a class="btn btn-white" href="index.php">Back to BloodLine</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
