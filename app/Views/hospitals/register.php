<?php
$extraCss = <<<'CSS'
.hospital-auth-wrap { max-width: 760px; margin: 30px auto 60px; padding: 0 16px; }
.hospital-auth-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 26px; box-shadow: 0 6px 20px rgba(20,35,53,.05); }
.hospital-auth-card h1 { color: #142335; font-size: 25px; margin-bottom: 5px; }
.hospital-auth-card > p { color: #526075; font-size: 13.5px; line-height: 1.6; margin-bottom: 20px; }
.hospital-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; }
.hospital-field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 5px; }
.hospital-field.full { grid-column: 1 / -1; }
.hospital-field label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
.hospital-field input { width: 100%; padding: 10px 11px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; color: #142335; }
.hospital-field input:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200,16,46,.1); }
.hospital-auth-foot { margin-top: 16px; color: #526075; font-size: 13.5px; }
@media (max-width: 600px) { .hospital-fields { grid-template-columns: 1fr; } .hospital-field.full { grid-column: auto; } .hospital-auth-card { padding: 20px; } }
CSS;
require __DIR__ . '/../layouts/header.php';
?>

<main class="hospital-auth-wrap">
    <?php if ($messageType === 'success'): ?>
    <section class="hospital-auth-card">
        <h1>Registration Received</h1>
        <div class="note note-success" role="status" style="margin:14px 0 18px;"><?php echo BaseController::e($message); ?></div>
        <p>You cannot log in until then. If you try earlier, the login page will tell you that verification is still pending.</p>
        <a class="btn btn-red" href="index.php?page=hospital-login">Go to Hospital Login</a>
    </section>
    <?php else: ?>
    <?php if ($message !== ''): ?>
        <div class="note note-error" role="alert"><?php echo BaseController::e($message); ?></div>
    <?php endif; ?>

    <section class="hospital-auth-card">
        <h1>Register Your Hospital</h1>
        <p>Create an independent hospital account. After registration, an administrator will verify your details before dashboard access is enabled.</p>

        <form method="POST" action="index.php?page=hospital-register">
            <?php echo BaseController::csrfField(); ?>
            <input type="hidden" name="action" value="hospital_register">
            <div class="hospital-fields">
                <div class="hospital-field full">
                    <label for="hospital_name">Hospital Name *</label>
                    <input id="hospital_name" name="hospital_name" maxlength="150" value="<?php echo BaseController::e($old['hospital_name']); ?>" autocomplete="organization" required>
                </div>
                <div class="hospital-field">
                    <label for="email">Email *</label>
                    <input id="email" name="email" type="email" maxlength="190" value="<?php echo BaseController::e($old['email']); ?>" autocomplete="email" required>
                </div>
                <div class="hospital-field">
                    <label for="phone">Mobile Phone *</label>
                    <input id="phone" name="phone" type="tel" inputmode="numeric" title="Enter a 10-digit mobile number" pattern="[0-9]{10}" maxlength="10" value="<?php echo BaseController::e($old['phone']); ?>" placeholder="10-digit mobile number" autocomplete="tel" required>
                </div>
                <div class="hospital-field full">
                    <label for="address">Address *</label>
                    <input id="address" name="address" maxlength="255" value="<?php echo BaseController::e($old['address']); ?>" autocomplete="street-address" required>
                </div>
                <div class="hospital-field">
                    <label for="city">City *</label>
                    <input id="city" name="city" maxlength="80" value="<?php echo BaseController::e($old['city']); ?>" autocomplete="address-level2" required>
                </div>
                <div class="hospital-field">
                    <label for="state">State *</label>
                    <input id="state" name="state" list="state-list" maxlength="80" value="<?php echo BaseController::e($old['state']); ?>" autocomplete="address-level1" required>
                    <datalist id="state-list">
                        <?php foreach ($states as $st): ?>
                            <option value="<?php echo BaseController::e($st); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="hospital-field full">
                    <label for="password">Password *</label>
                    <input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required>
                    <small style="color:#64748b;">Use at least 10 characters.</small>
                </div>
            </div>
            <button type="submit" class="btn btn-red" style="width:100%;margin-top:12px;">Submit for Verification</button>
        </form>

        <div class="hospital-auth-foot">
            Already verified? <a href="index.php?page=hospital-login">Hospital Login</a>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
