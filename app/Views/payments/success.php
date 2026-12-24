<?php
$extraCss = <<<'CSS'
.wrap { max-width: 600px; margin: 40px auto 60px; padding: 0 16px; }
.card { background: #ffffff; border: 1px solid #e2e8f0; border-top: 4px solid #059669; border-radius: 12px; padding: 30px; text-align: center; box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05); }
.card h1 { font-size: 25px; color: #142335; margin-bottom: 6px; }
.card p { font-size: 14.5px; color: #526075; line-height: 1.6; }
.paid-amount { font-size: 32px; font-weight: 800; color: #047857; margin: 14px 0 4px; }
.result-actions { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; margin-top: 22px; }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<main class="wrap">
    <section class="card">
        <h1>Thank you, <?php echo BaseController::e($payment['payer_name']); ?>!</h1>
        <p>Your voluntary contribution has been confirmed by Razorpay.</p>
        <div class="paid-amount"><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></div>
        <p>Receipt <?php echo BaseController::e(Payment::receiptNumber($payment)); ?></p>
        <?php if ($payment['mode'] === 'test'): ?>
            <p><strong>Test payment: no real money was taken.</strong></p>
        <?php endif; ?>
        <div class="result-actions">
            <a class="btn btn-red" href="index.php?page=payment-receipt&amp;ref=<?php echo BaseController::e($payment['public_token']); ?>">View Receipt</a>
            <a class="btn btn-white" href="index.php">Back to BloodLine</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
