<?php require __DIR__ . '/../layouts/header.php'; ?>

<main class="page page-narrow" id="main">
    <section class="card" style="border-top:4px solid #059669;text-align:center;">
        <h1 style="font-size:25px;">Thank you, <?php echo BaseController::e($payment['payer_name']); ?>!</h1>
        <p class="muted">Razorpay confirmed your voluntary contribution.</p>
        <div style="margin:14px 0 4px;color:var(--bl-ok-strong);font-size:32px;font-weight:800;"><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></div>
        <p class="muted">Receipt <?php echo BaseController::e(Payment::receiptNumber($payment)); ?></p>
        <?php if ($payment['mode'] === 'test'): ?>
            <div style="margin-top:16px;text-align:left;"><?php echo Ui::alert('warning', 'Test payment: no real money was taken.'); ?></div>
        <?php endif; ?>
        <div class="form-actions" style="justify-content:center;">
            <a class="btn btn-red" href="<?php echo Ui::url(['page' => 'payment-receipt', 'ref' => $payment['public_token']]); ?>">View Receipt</a>
            <a class="btn btn-white" href="index.php">Back to BloodLine</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
