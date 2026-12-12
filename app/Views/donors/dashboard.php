<?php
$extraCss = <<<'CSS'
.dash-wrap { max-width: 1200px; margin: 26px auto 58px; padding: 0 16px; }
.dash-shell { display: grid; grid-template-columns: 260px 1fr; gap: 22px; align-items: start; }
.dash-sidebar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px;
    box-shadow: 0 4px 14px rgba(20, 35, 53, 0.04);
    position: sticky;
    top: 84px;
}
.dash-user {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 14px;
    margin-bottom: 14px;
    border-bottom: 1px solid #e2e8f0;
}
.dash-group {
    width: 46px;
    height: 46px;
    border-radius: 10px;
    background: #fdf2f4;
    border: 1px solid #f3cfd5;
    color: #c8102e;
    font-weight: 800;
    font-size: 16px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
}
.dash-user strong { display: block; font-size: 15px; color: #142335; line-height: 1.25; }
.dash-user small { font-size: 12.5px; color: #64748b; }
.dash-nav { display: flex; flex-direction: column; gap: 4px; }
.dash-nav a,
.dash-nav button {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    text-align: left;
    padding: 10px 12px;
    border-radius: 8px;
    border: 0;
    background: transparent;
    font: inherit;
    font-size: 13.5px;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.dash-nav a:hover,
.dash-nav a.active {
    background: #fdf2f4;
    color: #c8102e;
}
.dash-nav button:hover {
    background: #fef2f2;
    color: #b91c1c;
}
.dash-main { min-width: 0; }
.welcome-card {
    background: linear-gradient(120deg, #9e0b22 0%, #c8102e 100%);
    color: #ffffff;
    border-radius: 12px;
    padding: 24px 26px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}
.welcome-card h1 { font-size: 24px; margin-bottom: 4px; color: #ffffff; }
.welcome-card p { font-size: 14px; color: #ffe4e8; }
.elig-badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
}
.kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; }
.kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #c8102e;
    border-radius: 10px;
    padding: 16px;
}
.kpi-card span { display: block; font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 4px; }
.kpi-card strong { font-size: 19px; color: #142335; }
.panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 20px;
    box-shadow: 0 4px 12px rgba(20, 35, 53, 0.04);
}
.panel h2 { font-size: 19px; color: #142335; margin-bottom: 4px; }
.panel-sub { font-size: 13.5px; color: #526075; margin-bottom: 18px; }
.profile-table { width: 100%; border-collapse: collapse; font-size: 14px; }
.profile-table th, .profile-table td { padding: 10px 12px; border-bottom: 1px solid #eef2f6; text-align: left; }
.profile-table th { width: 210px; color: #475569; font-weight: 600; background: #f8fafc; }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 12px; }
.grid .field { margin-bottom: 0; }
.full { grid-column: 1 / -1; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input, select, textarea { width: 100%; padding: 10px 11px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; background: #ffffff; color: #142335; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.table-wrap { overflow-x: auto; }
table.data-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
table.data-table th, table.data-table td { padding: 10px 12px; border-bottom: 1px solid #eef2f6; text-align: left; }
table.data-table th { background: #f8fafc; font-weight: 700; color: #334155; }
.empty-state { background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 9px; padding: 20px; text-align: center; color: #526075; font-size: 14px; }
@media (max-width: 960px) {
    .dash-shell { grid-template-columns: 1fr; }
    .dash-sidebar { position: static; }
    .dash-nav { flex-direction: row; flex-wrap: wrap; }
    .dash-nav a, .dash-nav button { width: auto; }
    .kpi-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 600px) {
    .kpi-grid, .grid { grid-template-columns: 1fr; }
    .full { grid-column: auto; }
    .profile-table th { width: 130px; }
}
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<main class="dash-wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="dash-shell">
        <aside class="dash-sidebar" aria-label="Donor Dashboard Menu">
            <div class="dash-user">
                <div class="dash-group"><?php echo BaseController::e($donor['blood_group']); ?></div>
                <div>
                    <strong><?php echo BaseController::e($donor['name']); ?></strong>
                    <small><?php echo BaseController::e($donor['phone']); ?></small>
                </div>
            </div>

            <nav class="dash-nav">
                <a class="<?php echo $activeSection === 'overview' ? 'active' : ''; ?>" href="index.php?page=dashboard&amp;section=overview">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                    Dashboard Overview
                </a>
                <a class="<?php echo $activeSection === 'profile' ? 'active' : ''; ?>" href="index.php?page=dashboard&amp;section=profile">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    Update Profile
                </a>
                <a class="<?php echo $activeSection === 'history' ? 'active' : ''; ?>" href="index.php?page=dashboard&amp;section=history">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    Donation History
                </a>
                <a class="<?php echo $activeSection === 'settings' ? 'active' : ''; ?>" href="index.php?page=dashboard&amp;section=settings">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    Profile Settings
                </a>
                <form method="POST" action="index.php?page=portal">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="logout">
                    <button type="submit">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
                        Logout
                    </button>
                </form>
            </nav>
        </aside>

        <div class="dash-main">
            <section class="welcome-card">
                <div>
                    <h1>Welcome, <?php echo BaseController::e($donor['name']); ?></h1>
                    <p>Thank you for supporting voluntary blood donation through BloodLine.</p>
                </div>
                <span class="elig-badge" style="background:<?php echo $eligibility['bg']; ?>;color:<?php echo $eligibility['color']; ?>;">
                    <?php echo BaseController::e($eligibility['label']); ?>
                </span>
            </section>

            <section class="kpi-grid" aria-label="Donor Profile Summary">
                <div class="kpi-card">
                    <span>Blood Group</span>
                    <strong><?php echo BaseController::e($donor['blood_group']); ?></strong>
                </div>
                <div class="kpi-card">
                    <span>City &amp; State</span>
                    <strong><?php echo BaseController::e($donor['city']); ?>, <?php echo BaseController::e($donor['state']); ?></strong>
                </div>
                <div class="kpi-card">
                    <span>Last Donation Date</span>
                    <strong><?php echo !empty($donor['last_donation']) ? BaseController::e(date('d M Y', strtotime($donor['last_donation']))) : 'Not recorded'; ?></strong>
                </div>
                <div class="kpi-card">
                    <span>Recorded Donations</span>
                    <strong><?php echo count($donations); ?></strong>
                </div>
            </section>

            <?php if ($activeSection === 'overview'): ?>
                <section class="panel">
                    <h2>Donor Profile Information</h2>
                    <p class="panel-sub">Your current registered donor details stored in BloodLine.</p>

                    <table class="profile-table">
                        <tr><th>Full Name</th><td><?php echo BaseController::e($donor['name']); ?></td></tr>
                        <tr><th>Mobile Number</th><td><?php echo BaseController::e($donor['phone']); ?></td></tr>
                        <tr><th>Email Address</th><td><?php echo !empty($donor['email']) ? BaseController::e($donor['email']) : 'Not provided'; ?></td></tr>
                        <tr><th>Blood Group</th><td><strong><?php echo BaseController::e($donor['blood_group']); ?></strong></td></tr>
                        <tr><th>Age</th><td><?php echo (int)$donor['age']; ?> years</td></tr>
                        <tr><th>City &amp; State</th><td><?php echo BaseController::e($donor['city']); ?>, <?php echo BaseController::e($donor['state']); ?></td></tr>
                        <tr><th>Area / Address</th><td><?php echo !empty($donor['address']) ? BaseController::e($donor['address']) : 'Not provided'; ?></td></tr>
                        <tr><th>Last Donation Date</th><td><?php echo !empty($donor['last_donation']) ? BaseController::e($donor['last_donation']) : 'No donation date recorded'; ?></td></tr>
                    </table>

                    <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
                        <a href="index.php?page=dashboard&amp;section=profile" class="btn btn-red">Edit Profile &amp; Donation Date</a>
                        <a href="index.php?page=requests" class="btn btn-white">View Urgent Requests</a>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'profile' || $activeSection === 'overview'): ?>
                <section class="panel" id="profile-update">
                    <h2>Update Profile &amp; Contact Information</h2>
                    <p class="panel-sub">Keep your city, last donation date, email, and address up to date so patients can reach you accurately.</p>

                    <form method="POST" action="index.php?page=dashboard&amp;section=profile">
                        <?php echo BaseController::csrfField(); ?>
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
                                <input id="new_password" name="new_password" type="password" minlength="4" placeholder="Leave blank to keep your existing PIN / Password">
                            </div>
                        </div>

                        <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
                            <button type="submit" class="btn btn-red">Save Profile Updates</button>
                            <a href="index.php?page=search" class="btn btn-white">View Donor Directory</a>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'history' || $activeSection === 'overview'): ?>
                <section class="panel" id="donation-history">
                    <h2>Donation History</h2>
                    <p class="panel-sub">Verified blood donation dates recorded on your BloodLine donor profile.</p>

                    <?php if (!empty($donations)): ?>
                        <div class="table-wrap" style="margin-bottom:20px;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Donation Date</th>
                                        <th>Blood Bank / Center</th>
                                        <th>City</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($donations as $item): ?>
                                        <tr>
                                            <td><strong><?php echo BaseController::e(date('d M Y', strtotime($item['donation_date']))); ?></strong></td>
                                            <td><?php echo !empty($item['blood_bank']) ? BaseController::e($item['blood_bank']) : 'Not specified'; ?></td>
                                            <td><?php echo !empty($item['city']) ? BaseController::e($item['city']) : BaseController::e($donor['city']); ?></td>
                                            <td><?php echo !empty($item['notes']) ? BaseController::e($item['notes']) : '&mdash;'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state" style="margin-bottom:18px;">
                            No donation history records exist yet for your account. Add a verified donation below after donating.
                        </div>
                    <?php endif; ?>

                    <h3 style="font-size:15.5px;color:#142335;margin-bottom:10px;">Record a Completed Blood Donation</h3>
                    <form method="POST" action="index.php?page=dashboard&amp;section=history">
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="add_donation">
                        <div class="grid">
                            <div class="field">
                                <label for="donation_date">Donation Date *</label>
                                <input id="donation_date" name="donation_date" type="date" max="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="field">
                                <label for="blood_bank">Hospital / Blood Bank (optional)</label>
                                <input id="blood_bank" name="blood_bank" placeholder="e.g. Red Cross Blood Center">
                            </div>
                            <div class="field">
                                <label for="donation_city">City (optional)</label>
                                <input id="donation_city" name="donation_city" value="<?php echo BaseController::e($donor['city']); ?>">
                            </div>
                            <div class="field">
                                <label for="donation_notes">Notes (optional)</label>
                                <input id="donation_notes" name="donation_notes" placeholder="e.g. Whole blood donation">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-white" style="margin-top:14px;">Add Donation Record</button>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'settings'): ?>
                <section class="panel">
                    <h2>Profile Settings &amp; Account Security</h2>
                    <p class="panel-sub">Manage your account access and security options.</p>

                    <table class="profile-table" style="margin-bottom:18px;">
                        <tr><th>Registered Mobile (Login ID)</th><td><?php echo BaseController::e($donor['phone']); ?></td></tr>
                        <tr><th>Password Recovery Email</th><td><?php echo !empty($donor['email']) ? BaseController::e($donor['email']) : 'Not set — add your email in Update Profile to enable email password recovery'; ?></td></tr>
                        <tr><th>Account Role</th><td>Voluntary Blood Donor</td></tr>
                    </table>

                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <a href="index.php?page=dashboard&amp;section=profile" class="btn btn-red">Change PIN / Email</a>
                        <a href="index.php?page=forgot-password" class="btn btn-white">Reset PIN via Email</a>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
