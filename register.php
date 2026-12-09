<?php
$bodyStyle = 'background:#fff6f7;';
$extraCss = <<<'CSS'
.wrap { max-width: 880px; margin: 36px auto 54px; padding: 0 16px; }
.intro { text-align: center; margin-bottom: 24px; }
.drop-badge {
    width: 52px; height: 52px; border-radius: 50%; background: #ffe6e9; color: #e50922;
    display: inline-flex; align-items: center; justify-content: center; margin-bottom: 8px;
    animation: blPopIn 0.7s cubic-bezier(0.22, 1, 0.36, 1) both, blGentleFloat 3.8s ease-in-out 0.7s infinite;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.drop-badge:hover { box-shadow: 0 8px 20px rgba(229, 9, 34, 0.2); }
.intro h1 { font-size: 31px; margin: 4px 0 6px; }
.intro p { color: #566375; margin: 0; }
.card {
    background: #ffffff; border-radius: 14px; padding: 28px;
    box-shadow: 0 10px 28px rgba(23, 38, 58, 0.06); border: 1px solid #f0d7db;
    animation: blPopIn 0.75s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both;
}
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
.field { display: flex; flex-direction: column; gap: 6px; }
.full { grid-column: 1 / -1; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input, select, textarea { width: 100%; padding: 11px 12px; border: 1px solid #d4dae2; border-radius: 8px; font: inherit; font-size: 14.5px; background: #ffffff; color: #17263a; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #e50922; box-shadow: 0 0 0 3px rgba(229, 9, 34, 0.1); }
.submit-btn { background: #e50922; color: #ffffff; border: 0; border-radius: 9px; padding: 12px 22px; font-weight: 700; font-size: 15px; cursor: pointer; }
.submit-btn:hover { background: #c7071d; }
.actions { margin-top: 22px; display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
.small { font-size: 12.5px; color: #647183; }
.portal-hint { margin-top: 16px; padding-top: 14px; border-top: 1px solid #f0dfe1; font-size: 13.5px; color: #4b5a6e; }
.portal-hint a { color: #e50922; font-weight: 700; text-decoration: underline; }
@media (max-width: 620px) { .grid { grid-template-columns: 1fr; } .full { grid-column: auto; } .card { padding: 20px; } .intro h1 { font-size: 25px; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<main class="wrap">
    <div class="intro">
        <div class="drop-badge" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2.25c-.4 0-.77.18-1.02.49C8.2 6.2 5 10.65 5 14.5a7 7 0 0 0 14 0c0-3.85-3.2-8.3-5.98-11.76a1.3 1.3 0 0 0-1.02-.49Z"/>
            </svg>
        </div>
        <h1>Become a Blood Donor</h1>
        <p>Register as a voluntary donor so patients in your city can reach you directly.</p>
    </div>

    <section class="card">
        <?php if ($message !== ''): ?>
            <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
                <?php echo BaseController::e($message); ?>
                <?php if ($messageType === 'success'): ?>
                    <a href="index.php?page=search" style="color:#065f46;text-decoration:underline;margin-left:6px;font-weight:700;">View Directory &rarr;</a>
                <?php elseif ($alreadyExistsPhone): ?>
                    <a href="index.php?page=portal" style="color:#8f1423;text-decoration:underline;margin-left:6px;font-weight:700;">Login &amp; Update Your Details &rarr;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=register">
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
                    <label for="email">Email Address</label>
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
                    <label for="last">Last Blood Donation (optional)</label>
                    <input id="last" name="last_donation" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($form['last_donation']); ?>">
                </div>

                <div class="field full">
                    <label for="password">Donor PIN / Password * (min 4 characters)</label>
                    <input id="password" name="password" type="password" minlength="4" placeholder="Create a PIN or password to update your last donation date or city later" required>
                </div>

                <div class="field full">
                    <label for="address">Area / Address (optional)</label>
                    <textarea id="address" name="address" rows="3" placeholder="Enter locality or area"><?php echo BaseController::e($form['address']); ?></textarea>
                </div>
            </div>

            <div class="actions">
                <button class="submit-btn" type="submit">Submit Registration</button>
                <span class="small">* Required fields &middot; 90 days minimum gap between donations.</span>
            </div>
        </form>

        <div class="portal-hint">
            Already registered on BloodLine? <a href="index.php?page=portal">Login to update your city or last donation date &rarr;</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
