<?php
$extraCss = <<<'CSS'
.wrap { max-width: 600px; margin: 40px auto 60px; padding: 0 16px; }
.card { background: #ffffff; border: 1px solid #e2e8f0; border-top: 4px solid #c8102e; border-radius: 12px; padding: 30px; text-align: center; box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05); }
.card.is-pending { border-top-color: #d97706; }
.card h1 { font-size: 25px; color: #142335; margin-bottom: 8px; }
.card p { font-size: 14.5px; color: #526075; line-height: 1.6; margin-bottom: 8px; }
.card .check-note { background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; color: #142335; font-weight: 600; padding: 10px 14px; margin: 14px 0 0; }
.result-actions { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
CSS;

$isFailed = $payment['status'] === 'Failed';
// Razorpay accepted the payment, but its final status is not available yet.
$isPending = !$isFailed && !empty($payment['signature_verified_at']);
$checkUrl = 'index.php?page=payment-result&ref=' . $payment['public_token'] . '&checked=1';

require __DIR__ . '/../layouts/header.php';
?>

<main class="wrap">
    <section class="card <?php echo $isPending ? 'is-pending' : ''; ?>">
        <?php if ($isPending): ?>
            <h1>Confirming Your Payment</h1>
            <p>Razorpay received your payment of <strong><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></strong>, but has not confirmed it yet. <strong>Please do not pay again.</strong> Check again in a minute.</p>
        <?php elseif ($isFailed): ?>
            <h1>Payment Failed</h1>
            <p>Your contribution of <strong><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></strong> did not go through.</p>
            <p>Reason: <?php echo BaseController::e($payment['failure_reason']); ?></p>
        <?php else: ?>
            <h1>Payment Not Completed</h1>
            <p>The payment window was closed before a payment of <strong><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></strong> was made.</p>
        <?php endif; ?>
        <p>If money left your account, choose &ldquo;Check Again&rdquo;. Banks normally return failed payments automatically within a few working days.</p>
        <p style="font-size:12.5px;">Reference: <?php echo BaseController::e(Payment::receiptNumber($payment)); ?></p>

        <?php if ($checkNote !== ''): ?>
            <p class="check-note" role="status"><?php echo BaseController::e($checkNote); ?></p>
        <?php endif; ?>

        <div class="result-actions">
            <a class="btn <?php echo $isPending ? 'btn-red' : 'btn-white'; ?>" href="<?php echo BaseController::e($checkUrl); ?>">Check Again</a>
            <?php if (!$isPending): ?>
                <a class="btn btn-red" href="index.php?page=support">Try Again</a>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
