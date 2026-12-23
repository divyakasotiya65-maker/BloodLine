<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1020px; margin: 32px auto 58px; padding: 0 16px; }
.two-col { display: grid; grid-template-columns: 1.05fr 0.95fr; gap: 22px; align-items: start; }
.card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 26px;
    box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05);
}
.card h2 { font-size: 20px; color: #142335; margin-bottom: 6px; }
.card-sub { font-size: 13.5px; color: #526075; margin-bottom: 18px; line-height: 1.5; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input, select {
    width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px;
    font: inherit; font-size: 14.5px; background: #ffffff; color: #142335;
}
input:focus, select:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
@media (max-width: 780px) { .two-col { grid-template-columns: 1fr; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Donor Self-Service Portal</span>
            <h1>Donor Login &amp; Profile Portal</h1>
            <p>Sign in with your registered 10-digit mobile number and Donor PIN / Password to access your Donor Dashboard and update your donation details.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-portal.jpg" alt="Blood bank coordinator managing donor health profiles">
        </div>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="two-col">
        <section class="card">
            <h2>Donor Sign In</h2>
            <p class="card-sub">Log in with the email address or mobile number registered to your donor account.</p>

            <form method="POST" action="index.php?page=portal">
                <?php echo BaseController::csrfField(); ?>
                <input type="hidden" name="action" value="login">
                <div class="field">
                    <label for="login_phone">Email or Mobile Number *</label>
                    <input id="login_phone" name="phone" type="text" autocomplete="username" placeholder="Email address or 10-digit mobile number" required>
                </div>
                <div class="field">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                        <label for="login_password" style="margin:0;">Donor PIN / Password *</label>
                        <a href="index.php?page=forgot-password" style="font-size:12.5px;color:#c8102e;font-weight:600;text-decoration:underline;">Forgot PIN / Password?</a>
                    </div>
                    <input id="login_password" name="password" type="password" placeholder="Enter your PIN or password" required>
                </div>
                <button type="submit" class="btn btn-red" style="width:100%;padding:11px 18px;">Login to BloodLine</button>
            </form>

            <?php if (BaseController::currentRole() === 'guest'): ?>
                <div style="margin-top:16px;padding-top:14px;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                    <span style="font-size:13.5px;color:#526075;">New to BloodLine?</span>
                    <a href="index.php?page=register" class="btn btn-white" style="padding:8px 14px;">Sign Up / Register Donor &rarr;</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="card" style="background:#f8fafc;">
            <h2>Registered Earlier Without a PIN?</h2>
            <p class="card-sub">If you registered before PIN login was added, verify your mobile number and blood group once to create your PIN.</p>

            <form method="POST" action="index.php?page=portal">
                <?php echo BaseController::csrfField(); ?>
                <input type="hidden" name="action" value="setup_pin">
                <div class="field">
                    <label for="setup_phone">Registered Mobile Number *</label>
                    <input id="setup_phone" name="setup_phone" type="tel" pattern="[0-9]{10}" maxlength="10" placeholder="10-digit mobile number" required>
                </div>
                <div class="field">
                    <label for="setup_blood_group">Registered Blood Group *</label>
                    <select id="setup_blood_group" name="setup_blood_group" required>
                        <option value="">Select blood group</option>
                        <?php foreach ($allowedGroups as $bg): ?>
                            <option value="<?php echo BaseController::e($bg); ?>"><?php echo BaseController::e($bg); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="setup_password">Create New PIN / Password *</label>
                    <input id="setup_password" name="setup_password" type="password" minlength="4" placeholder="Minimum 4 characters" required>
                </div>
                <button type="submit" class="btn btn-white" style="width:100%;padding:11px 18px;">Activate PIN &amp; Sign In</button>
            </form>
        </section>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
