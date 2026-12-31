<?php
$isFailed = $payment['status'] === 'Failed';
// Razorpay accepted the payment, but its final status is not available yet.
$isPending = !$isFailed && !empty($payment['signature_verified_at']);
$amount = '<strong>' . BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])) . '</strong>';

require __DIR__ . '/../layouts/header.php';
?>

<main class="page page-narrow" id="main">
    <section class="card" style="border-top:4px solid <?php echo $isPending ? '#d97706' : 'var(--bl-red)'; ?>;text-align:center;">
        <?php if ($isPending): ?>
            <h1 style="font-size:25px;">Confirming Your Payment</h1>
            <p style="margin-top:8px;">Razorpay received your payment of <?php echo $amount; ?>, but has not confirmed it yet. <strong>Please do not pay again.</strong> Check again in a minute.</p>
        <?php elseif ($isFailed): ?>
            <h1 style="font-size:25px;">Payment Failed</h1>
            <p style="margin-top:8px;">Your contribution of <?php echo $amount; ?> did not go through.</p>
            <p>Reason: <?php echo BaseController::e($payment['failure_reason']); ?></p>
        <?php else: ?>
            <h1 style="font-size:25px;">Payment Not Completed</h1>
            <p style="margin-top:8px;">The payment window was closed before a payment of <?php echo $amount; ?> was made.</p>
        <?php endif; ?>
        <p class="muted" style="margin-top:8px;">If money left your account, choose &ldquo;Check Again&rdquo;. Banks normally return failed payments automatically within a few working days.</p>
        <p class="hint" style="margin-top:8px;">Reference: <?php echo BaseController::e(Payment::receiptNumber($payment)); ?></p>

        <?php if ($checkNote !== ''): ?>
            <div style="margin-top:14px;text-align:left;"><?php echo Ui::alert('info', $checkNote); ?></div>
        <?php endif; ?>

        <div class="form-actions" style="justify-content:center;">
            <a class="btn <?php echo $isPending ? 'btn-red' : 'btn-white'; ?>" href="<?php echo Ui::url(['page' => 'payment-result', 'ref' => $payment['public_token'], 'checked' => '1']); ?>">Check Again</a>
            <?php if (!$isPending): ?>
                <a class="btn btn-red" href="index.php?page=support">Try Again</a>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
