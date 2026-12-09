<?php
$bodyStyle = 'background:#fff6f7;';
$extraCss = <<<'CSS'
.page-banner { background: linear-gradient(120deg, #b80d22, #e50922); color: #ffffff; padding: 40px 20px; }
.page-banner h1 { font-size: clamp(26px, 4vw, 36px); margin: 6px 0 6px; }
.page-banner p { color: #ffe8eb; max-width: 640px; font-size: 15px; }
.wrap { max-width: 1020px; margin: 32px auto 56px; padding: 0 16px; }
.two-col { display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 22px; align-items: start; }
.card { background: #ffffff; border: 1px solid #f0d7db; border-radius: 14px; padding: 26px; box-shadow: 0 10px 26px rgba(23, 38, 58, 0.06); animation: blPopIn 0.65s cubic-bezier(0.22, 1, 0.36, 1) both; }
.card h2 { font-size: 20px; margin-bottom: 6px; }
.card-sub { font-size: 13.5px; color: #5b687b; margin-bottom: 18px; }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
.grid .field { margin-bottom: 0; }
.full { grid-column: 1 / -1; }
label { font-weight: 600; font-size: 13.5px; color: #2b3a4f; }
input, select, textarea { width: 100%; padding: 11px 12px; border: 1px solid #d4dae2; border-radius: 8px; font: inherit; font-size: 14.5px; background: #ffffff; color: #17263a; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #e50922; box-shadow: 0 0 0 3px rgba(229, 9, 34, 0.1); }
.profile-bar { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; padding-bottom: 18px; margin-bottom: 20px; border-bottom: 1px solid #f0dfe1; }
.profile-summary { display: flex; align-items: center; gap: 14px; }
.blood-badge { width: 52px; height: 52px; border-radius: 12px; background: #fff2f3; color: #e50922; border: 1px solid #f6cdd2; display: grid; place-items: center; font-weight: 800; font-size: 18px; }
.elig-pill { display: inline-block; margin-top: 4px; font-size: 12.5px; font-weight: 700; padding: 3px 10px; border-radius: 999px; }
@media (max-width: 780px) { .two-col, .grid { grid-template-columns: 1fr; } .full { grid-column: auto; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1>Donor Login &amp; Profile Update</h1>
        <p>Already registered? Sign in with your mobile number to update your last donation date, city, or contact address anytime.</p>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($donor): ?>
        <section class="card">
            <div class="profile-bar">
                <div class="profile-summary">
                    <div class="blood-badge"><?php echo BaseController::e($donor['blood_group']); ?></div>
                    <div>
                        <h2 style="margin:0;"><?php echo BaseController::e($donor['name']); ?></h2>
                        <div style="font-size:13.5px;color:#526075;">Mobile: <?php echo BaseController::e($donor['phone']); ?></div>
                        <span class="elig-pill" style="background:<?php echo $eligibility['bg']; ?>;color:<?php echo $eligibility['color']; ?>;">
                            <?php echo BaseController::e($eligibility['label']); ?>
                        </span>
                    </div>
                </div>

                <form method="POST" action="index.php?page=portal">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="btn btn-white">Logout</button>
                </form>
            </div>

            <form method="POST" action="index.php?page=portal">
                <input type="hidden" name="action" value="update_profile">
                <div class="grid">
                    <div class="field">
                        <label for="name">Full Name *</label>
                        <input id="name" name="name" value="<?php echo BaseController::e($donor['name']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="email">Email Address</label>
                        <input id="email" name="email" type="email" value="<?php echo BaseController::e($donor['email']); ?>" placeholder="name@example.com">
                    </div>

                    <div class="field">
                        <label for="city">City *</label>
                        <input id="city" name="city" value="<?php echo BaseController::e($donor['city']); ?>" required>
                    </div>

                    <div class="field">
                        <label for="state">State *</label>
                        <input id="state" name="state" list="state-list" value="<?php echo BaseController::e($donor['state']); ?>" required>
                        <datalist id="state-list">
                            <?php foreach ($states as $st): ?>
                                <option value="<?php echo BaseController::e($st); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="field">
                        <label for="age">Age (18&ndash;65) *</label>
                        <input id="age" name="age" type="number" min="18" max="65" value="<?php echo (int)$donor['age']; ?>" required>
                    </div>

                    <div class="field">
                        <label for="last_donation">Last Blood Donation Date</label>
                        <input id="last_donation" name="last_donation" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($donor['last_donation']); ?>">
                    </div>

                    <div class="field full">
                        <label for="address">Area / Address</label>
                        <textarea id="address" name="address" rows="2"><?php echo BaseController::e($donor['address']); ?></textarea>
                    </div>

                    <div class="field full">
                        <label for="new_password">Change PIN / Password (optional)</label>
                        <input id="new_password" name="new_password" type="password" minlength="4" placeholder="Leave blank to keep your existing PIN">
                    </div>
                </div>

                <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                    <button type="submit" class="btn btn-red">Save Profile Updates</button>
                    <a href="index.php?page=search" class="btn btn-white">View in Directory</a>
                </div>
            </form>
        </section>
    <?php else: ?>
        <div class="two-col">
            <section class="card">
                <h2>Donor Sign In</h2>
                <p class="card-sub">Log in with your registered 10-digit mobile number and Donor PIN / Password.</p>

                <form method="POST" action="index.php?page=portal">
                    <input type="hidden" name="action" value="login">
                    <div class="field">
                        <label for="login_phone">Registered Mobile Number *</label>
                        <input id="login_phone" name="phone" type="tel" pattern="[0-9]{10}" maxlength="10" placeholder="10-digit mobile number" required>
                    </div>
                    <div class="field">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                            <label for="login_password" style="margin:0;">Donor PIN / Password *</label>
                            <a href="index.php?page=forgot-password" style="font-size:12.5px;color:#e50922;font-weight:600;text-decoration:underline;">Forgot PIN / Password?</a>
                        </div>
                        <input id="login_password" name="password" type="password" placeholder="Enter your PIN or password" required>
                    </div>
                    <button type="submit" class="btn btn-red" style="width:100%;">Login to Update Profile</button>
                </form>

                <p style="margin-top:16px;font-size:13.5px;color:#526075;">
                    Not registered yet? <a href="index.php?page=register" style="color:#e50922;font-weight:700;text-decoration:underline;">Become a Blood Donor &rarr;</a>
                </p>
            </section>

            <section class="card" style="background:#fffafa;">
                <h2>Registered Earlier Without a PIN?</h2>
                <p class="card-sub">If you registered before PIN login was added, verify your mobile number and blood group once to create your PIN.</p>

                <form method="POST" action="index.php?page=portal">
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
                    <button type="submit" class="btn btn-white" style="width:100%;">Activate PIN &amp; Sign In</button>
                </form>
            </section>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
