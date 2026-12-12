<?php
$extraCss = <<<'CSS'
.wrap { max-width: 960px; margin: 32px auto 58px; padding: 0 16px; }
.card {
    background: #ffffff;
    border-radius: 12px;
    padding: 28px;
    box-shadow: 0 4px 16px rgba(20, 35, 53, 0.05);
    border: 1px solid #e2e8f0;
}
.card-head {
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 1px solid #e2e8f0;
}
.card-head h2 { font-size: 20px; color: #142335; margin-bottom: 4px; }
.card-head p { font-size: 13.5px; color: #526075; }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.field { display: flex; flex-direction: column; gap: 6px; }
.full { grid-column: 1 / -1; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input, select, textarea {
    width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px;
    font: inherit; font-size: 14.5px; background: #ffffff; color: #142335;
}
input:focus, select:focus, textarea:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.actions { margin-top: 22px; display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
.small { font-size: 12.5px; color: #64748b; }
.portal-hint { margin-top: 18px; padding-top: 14px; border-top: 1px solid #e2e8f0; font-size: 13.5px; color: #475569; }
.portal-hint a { color: #c8102e; font-weight: 700; text-decoration: underline; }
@media (max-width: 640px) { .grid { grid-template-columns: 1fr; } .full { grid-column: auto; } .card { padding: 20px; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Voluntary Donor Enrollment</span>
            <h1>Become a Blood Donor</h1>
            <p>Register as a voluntary donor on BloodLine so hospitals and patients in your state and city can reach you during urgent blood needs.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-register.jpg" alt="Healthcare coordinator assisting a blood donor with registration">
        </div>
    </div>
</section>

<main class="wrap">
    <section class="card">
        <div class="card-head">
            <h2>Donor Registration Form</h2>
            <p>All fields marked with * are mandatory. Your contact details are protected and used strictly for blood donation coordination.</p>
        </div>

        <?php if ($message !== ''): ?>
            <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
                <?php echo BaseController::e($message); ?>
                <?php if ($messageType === 'success'): ?>
                    <a href="index.php?page=search" style="color:#065f46;text-decoration:underline;margin-left:6px;font-weight:700;">View Donor Directory &rarr;</a>
                <?php elseif ($alreadyExistsPhone): ?>
                    <a href="index.php?page=portal" style="color:#991b1b;text-decoration:underline;margin-left:6px;font-weight:700;">Login &amp; Update Your Details &rarr;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=register">
            <?php echo BaseController::csrfField(); ?>
            <div class="grid">
                <div class="field">
                    <label for="name">Full Name *</label>
                    <input id="name" name="name" value="<?php echo BaseController::e($form['name']); ?>" placeholder="Enter your full name" required>
                </div>

                <div class="field">
                    <label for="phone">Mobile Number *</label>
                    <input id="phone" name="phone" type="tel" value="<?php echo BaseController::e($form['phone']); ?>" placeholder="10-digit mobile number" pattern="[0-9]{10}" maxlength="10" required>
                </div>

                <div class="field">
                    <label for="email">Email Address (recommended for password recovery)</label>
                    <input id="email" name="email" type="email" value="<?php echo BaseController::e($form['email']); ?>" placeholder="name@example.com">
                </div>

                <div class="field">
                    <label for="blood">Blood Group *</label>
                    <select id="blood" name="blood_group" required>
                        <option value="">Select blood group</option>
                        <?php foreach ($allowedGroups as $bg): ?>
                            <option value="<?php echo BaseController::e($bg); ?>" <?php echo $form['blood_group'] === $bg ? 'selected' : ''; ?>>
                                <?php echo BaseController::e($bg); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="city">City *</label>
                    <input id="city" name="city" value="<?php echo BaseController::e($form['city']); ?>" placeholder="e.g. Bhavnagar" required>
                </div>

                <div class="field">
                    <label for="state">State *</label>
                    <input id="state" name="state" list="state-list" value="<?php echo BaseController::e($form['state']); ?>" placeholder="e.g. Gujarat" required>
                    <datalist id="state-list">
                        <?php foreach ($states as $st): ?>
                            <option value="<?php echo BaseController::e($st); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="field">
                    <label for="age">Age (18&ndash;65) *</label>
                    <input id="age" name="age" type="number" min="18" max="65" value="<?php echo BaseController::e($form['age']); ?>" placeholder="18 to 65 years" required>
                </div>

                <div class="field">
                    <label for="last">Last Blood Donation Date (optional)</label>
                    <input id="last" name="last_donation" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($form['last_donation']); ?>">
                </div>

                <div class="field full">
                    <label for="password">Donor PIN / Password * (min 4 characters)</label>
                    <input id="password" name="password" type="password" minlength="4" placeholder="Create a PIN or password to sign in and update your profile later" required>
                </div>

                <div class="field full">
                    <label for="address">Area / Address (optional)</label>
                    <textarea id="address" name="address" rows="3" placeholder="Enter locality or area"><?php echo BaseController::e($form['address']); ?></textarea>
                </div>
            </div>

            <div class="actions">
                <button class="btn btn-red" type="submit" style="padding:11px 22px;">Submit Registration</button>
                <span class="small">Minimum 90-day recovery interval recommended between donations.</span>
            </div>
        </form>

        <div class="portal-hint">
            Already registered on BloodLine? <a href="index.php?page=portal">Sign in to your Donor Dashboard &rarr;</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
