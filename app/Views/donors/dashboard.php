<?php
$extraCss = <<<'CSS'
.dash-shell { grid-template-columns: minmax(0, 1fr); gap: 20px; }
.profile-bar { display: flex; align-items: center; gap: 12px; padding: 13px 18px; }
.profile-bar > div:not(.blood-badge) { min-width: 0; max-width: 560px; }
.profile-bar strong { display: block; overflow-wrap: anywhere; color: var(--bl-heading); line-height: 1.3; }
.profile-bar small { color: var(--bl-subtle); font-size: 13px; }
.dropdown { position: relative; flex-shrink: 0; margin-left: 4px; }
.dropdown summary { display: grid; place-items: center; width: 44px; height: 44px; border: 1px solid var(--bl-border-strong); border-radius: 10px; background: var(--bl-surface-2); color: var(--bl-heading); list-style: none; cursor: pointer; }
.dropdown summary::-webkit-details-marker { display: none; }
.dropdown summary:hover, .dropdown[open] summary { border-color: var(--bl-accent); color: var(--bl-accent); }
.dropdown .menu-list { position: absolute; top: calc(100% + 8px); left: 0; z-index: 30; width: 236px; padding: 8px; border: 1px solid var(--bl-border-strong); border-radius: 12px; background: var(--bl-surface); box-shadow: 0 16px 38px rgba(10, 20, 35, 0.22); animation: dropdown-in 0.16s ease-out; }
@keyframes dropdown-in { from { opacity: 0; transform: translateY(-6px); } }
@media (max-width: 960px) { .dropdown { margin-left: auto; } .dropdown .menu-list { right: 0; left: auto; } }
@media (max-width: 720px) { .profile-bar { padding: 11px 14px; } }
CSS;
require __DIR__ . '/../layouts/header.php';
$sections = [
    'overview' => ['Overview', 'dashboard'],
    'profile' => ['Edit Profile', 'edit'],
    'history' => ['Donation History', 'clock'],
    'settings' => ['Settings', 'lock'],
];
$activeRequests = count(array_filter($myRequests, [BloodRequest::class, 'isActive']));
?>

<main class="page" id="main">
    <div class="dash-shell">
        <aside class="card profile-bar" aria-label="Donor dashboard">
            <div class="blood-badge"><?php echo BaseController::e($donor['blood_group']); ?></div>
            <div>
                <strong><?php echo BaseController::e($donor['name']); ?></strong>
                <small><?php echo BaseController::e($donor['phone']); ?></small>
            </div>
            <details class="dropdown" data-dropdown>
                <summary aria-label="Dashboard menu" title="Dashboard menu"><?php echo Ui::icon('more', 20); ?></summary>
                <nav class="menu-list" aria-label="Dashboard pages">
                    <?php foreach ($sections as $key => [$label, $icon]): ?>
                        <a href="index.php?page=dashboard&amp;section=<?php echo $key; ?>"<?php echo $activeSection === $key ? ' class="active" aria-current="page"' : ''; ?>><?php echo Ui::icon($icon), $label; ?></a>
                    <?php endforeach; ?>
                    <a href="index.php?page=requests&amp;view=mine"><?php echo Ui::icon('drop'); ?>My Requests<?php echo $activeRequests ? '<span class="menu-count">' . $activeRequests . '</span>' : ''; ?></a>
                    <form method="POST" action="index.php?page=portal">
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="logout">
                        <button type="submit"><?php echo Ui::icon('logout'); ?>Logout</button>
                    </form>
                </nav>
            </details>
        </aside>

        <div class="dash-main">
            <?php echo Ui::alert($messageType, $message); ?>

            <?php if ($activeSection === 'overview'): ?>
                <section class="welcome">
                    <div>
                        <h1>Hello, <?php echo BaseController::e($donor['name']); ?></h1>
                        <p>Thank you for being a voluntary blood donor.</p>
                    </div>
                    <?php echo Ui::badge($eligibility['label'], $eligibility['tone'], $eligibility['eligible'] ? 'check' : 'clock'); ?>
                </section>

                <section class="grid-4" aria-label="Summary">
                    <div class="stat"><strong><?php echo BaseController::e($donor['blood_group']); ?></strong><span>Blood group</span></div>
                    <div class="stat"><strong><?php echo Ui::date($donor['last_donation'], 'Not recorded'); ?></strong><span>Last donation</span></div>
                    <div class="stat"><strong><?php echo count($donations); ?></strong><span>Donations recorded</span></div>
                    <div class="stat"><strong><?php echo $activeRequests; ?></strong><span>My active requests</span></div>
                </section>

                <section class="card">
                    <div class="card-head">
                        <div>
                            <h2>Requests you can help with</h2>
                            <p class="card-sub">Patients in <?php echo BaseController::e($donor['state']); ?> who can receive <?php echo BaseController::e($donor['blood_group']); ?> red cells.</p>
                        </div>
                        <a class="btn btn-white btn-sm" href="<?php echo Ui::url(['page' => 'requests', 'can_help' => '1', 'state' => $donor['state']]); ?>">See all (<?php echo $matches['total']; ?>)</a>
                    </div>
                    <?php if ($matches['rows']): ?>
                        <div class="table-wrap">
                            <table class="data-table table-stack">
                                <thead><tr><th>Group</th><th>Hospital</th><th>Needed</th><th>Urgency</th><th>Contact</th></tr></thead>
                                <tbody>
                                    <?php foreach ($matches['rows'] as $match): ?>
                                        <tr>
                                            <td data-label="Group"><span><span class="group-tag"><?php echo BaseController::e($match['blood_group']); ?></span></span></td>
                                            <td data-label="Hospital"><span><strong><?php echo BaseController::e($match['hospital_name']); ?></strong><br><small><?php echo BaseController::e($match['city']); ?></small></span></td>
                                            <td data-label="Needed"><span><?php echo (int)$match['units_needed']; ?> unit(s)<?php echo $match['required_date'] ? ' by ' . Ui::date($match['required_date']) : ''; ?></span></td>
                                            <td data-label="Urgency"><span><?php echo Ui::badge($match['urgency'], BloodRequest::URGENCIES[$match['urgency']]); ?></span></td>
                                            <td data-label="Contact"><a class="text-link nowrap" href="tel:<?php echo BaseController::e($match['contact_phone']); ?>"><?php echo BaseController::e($match['contact_phone']); ?></a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="muted">No matching requests in your state right now.</p>
                    <?php endif; ?>
                </section>

                <section class="card">
                    <div class="card-head">
                        <h2>My details</h2>
                        <a class="btn btn-white btn-sm" href="index.php?page=dashboard&amp;section=profile"><?php echo Ui::icon('edit', 15); ?> Edit</a>
                    </div>
                    <table class="info-table">
                        <tr><th>Name</th><td><?php echo BaseController::e($donor['name']); ?></td></tr>
                        <tr><th>Mobile number</th><td><?php echo BaseController::e($donor['phone']); ?></td></tr>
                        <tr><th>Email</th><td><?php echo BaseController::e($donor['email'] ?: 'Not given'); ?></td></tr>
                        <tr><th>Age</th><td><?php echo (int)$donor['age']; ?> years</td></tr>
                        <tr><th>City, State</th><td><?php echo BaseController::e($donor['city'] . ', ' . $donor['state']); ?></td></tr>
                        <tr><th>Area / Address</th><td><?php echo BaseController::e($donor['address'] ?: 'Not given'); ?></td></tr>
                    </table>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'profile'): ?>
                <section class="card">
                    <h1 style="font-size:22px;">Edit Profile</h1>
                    <p class="card-sub">Keep your mobile number and city up to date so that patients can reach you.</p>

                    <form method="POST" action="index.php?page=dashboard&amp;section=profile" data-needs-current>
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="form-grid">
                            <div class="field">
                                <label for="name">Full name *</label>
                                <input id="name" name="name" minlength="2" maxlength="100" value="<?php echo BaseController::e($form['name']); ?>" autocomplete="name" required>
                            </div>
                            <div class="field">
                                <label for="blood_group">Blood group *</label>
                                <select id="blood_group" name="blood_group" required><?php echo Ui::options($allowedGroups, $form['blood_group']); ?></select>
                            </div>
                            <div class="field">
                                <label for="age">Age (18&ndash;65) *</label>
                                <input id="age" name="age" type="number" inputmode="numeric" min="18" max="65" value="<?php echo BaseController::e($form['age']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="last_donation">Last blood donation</label>
                                <input id="last_donation" name="last_donation" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($form['last_donation']); ?>">
                            </div>
                            <div class="field">
                                <label for="city">City *</label>
                                <input id="city" name="city" maxlength="80" value="<?php echo BaseController::e($form['city']); ?>" autocomplete="address-level2" required>
                            </div>
                            <div class="field">
                                <label for="state">State *</label>
                                <select id="state" name="state" required><?php echo Ui::options($states, $form['state'], 'Select state'); ?></select>
                            </div>
                            <div class="field full">
                                <label for="address">Area / Address</label>
                                <textarea id="address" name="address" rows="2" maxlength="500"><?php echo BaseController::e($form['address']); ?></textarea>
                            </div>
                        </div>

                        <div class="form-section">
                            <h2 style="font-size:17px;">Login and recovery</h2>
                            <p class="hint">Changing any of these three needs your current PIN.</p>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="phone">Mobile number *</label>
                                <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter the 10-digit mobile number" value="<?php echo BaseController::e($form['phone']); ?>" autocomplete="tel-national" data-login-field data-saved="<?php echo BaseController::e($donor['phone']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="email">Email</label>
                                <input id="email" name="email" type="email" maxlength="120" value="<?php echo BaseController::e($form['email']); ?>" autocomplete="email" data-login-field data-saved="<?php echo BaseController::e($donor['email']); ?>">
                            </div>
                            <div class="field full">
                                <label for="new_password">New PIN / Password</label>
                                <input id="new_password" name="new_password" type="password" minlength="4" maxlength="72" autocomplete="new-password" placeholder="Leave empty to keep your current PIN" data-login-field data-saved="">
                            </div>
                            <div class="field full" data-current-box>
                                <label for="current_password">Current PIN / Password *</label>
                                <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                            </div>
                        </div>

                        <div class="form-actions"><button type="submit" class="btn btn-red">Save Profile</button></div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'history'): ?>
                <section class="card">
                    <h1 style="font-size:22px;">Donation History</h1>
                    <p class="card-sub">Dates you entered yourself. BloodLine does not check them.</p>
                    <?php if ($donations): ?>
                        <div class="table-wrap">
                            <table class="data-table table-stack">
                                <thead><tr><th>Date</th><th>Hospital / Blood bank</th><th>City</th><th>Notes</th></tr></thead>
                                <tbody>
                                    <?php foreach ($donations as $item): ?>
                                        <tr>
                                            <td data-label="Date"><strong class="nowrap"><?php echo Ui::date($item['donation_date']); ?></strong></td>
                                            <td data-label="Place"><span><?php echo BaseController::e($item['blood_bank'] ?: 'Not given'); ?></span></td>
                                            <td data-label="City"><span><?php echo BaseController::e($item['city'] ?: 'Not given'); ?></span></td>
                                            <td data-label="Notes"><span><?php echo $item['notes'] ? BaseController::e($item['notes']) : '&mdash;'; ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state"><h3>No donations recorded yet</h3><p>Add your first one below after you donate.</p></div>
                    <?php endif; ?>
                </section>

                <section class="card">
                    <h2>Add a donation</h2>
                    <p class="card-sub">Your next possible donation date is worked out from the newest one.</p>
                    <form method="POST" action="index.php?page=dashboard&amp;section=history">
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="add_donation">
                        <div class="form-grid">
                            <div class="field">
                                <label for="donation_date">Donation date *</label>
                                <input id="donation_date" name="donation_date" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($donationForm['donation_date']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="blood_bank">Hospital / Blood bank</label>
                                <input id="blood_bank" name="blood_bank" maxlength="150" value="<?php echo BaseController::e($donationForm['blood_bank']); ?>">
                            </div>
                            <div class="field">
                                <label for="donation_city">City</label>
                                <input id="donation_city" name="donation_city" maxlength="80" value="<?php echo BaseController::e($donationForm['donation_city']); ?>">
                            </div>
                            <div class="field">
                                <label for="donation_notes">Notes</label>
                                <input id="donation_notes" name="donation_notes" maxlength="255" value="<?php echo BaseController::e($donationForm['donation_notes']); ?>">
                            </div>
                        </div>
                        <div class="form-actions"><button type="submit" class="btn btn-red">Add Donation</button></div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'settings'): ?>
                <section class="card">
                    <h1 style="font-size:22px;">Settings</h1>
                    <p class="card-sub">How you log in and get back into your account.</p>
                    <?php echo empty($donor['email']) ? Ui::alert('warning', 'No email is saved, so you could not reset a forgotten PIN yourself.', '<a href="index.php?page=dashboard&amp;section=profile">Add an email</a>') : ''; ?>
                    <table class="info-table">
                        <tr><th>Login mobile number</th><td><?php echo BaseController::e($donor['phone']); ?></td></tr>
                        <tr><th>Recovery email</th><td><?php echo BaseController::e($donor['email'] ?: 'Not set'); ?></td></tr>
                        <tr><th>Account type</th><td>Voluntary blood donor</td></tr>
                    </table>
                    <div class="form-actions">
                        <a href="index.php?page=dashboard&amp;section=profile#phone" class="btn btn-red">Change Mobile, Email, or PIN</a>
                        <a href="index.php?page=forgot-password" class="btn btn-white">Forgot my current PIN</a>
                    </div>
                    <p class="hint" style="margin-top:18px;">To see how your details are used or ask for your account to be deleted, read <a class="text-link" href="index.php?page=privacy">Privacy</a>.</p>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
