<?php
$extraCss = <<<'CSS'
.admin-wrap { max-width: 1240px; margin: 26px auto 60px; padding: 0 16px; }
.admin-shell { display: grid; grid-template-columns: 250px 1fr; gap: 22px; align-items: start; }
.admin-sidebar {
    background: #142335;
    color: #ffffff;
    border-radius: 12px;
    padding: 18px;
    position: sticky;
    top: 84px;
}
.admin-id {
    padding-bottom: 14px;
    margin-bottom: 14px;
    border-bottom: 1px solid #2b3c52;
}
.admin-id strong { display: block; font-size: 16px; color: #ffffff; }
.admin-id span { font-size: 12px; color: #cbd5e1; }
.admin-nav { display: flex; flex-direction: column; gap: 4px; }
.admin-nav a,
.admin-nav button {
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
    color: #e2e8f0;
    cursor: pointer;
}
.admin-nav a:hover,
.admin-nav a.active {
    background: #c8102e;
    color: #ffffff;
}
.admin-nav button:hover {
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
}
.admin-main { min-width: 0; }
.charts-grid > * { min-width: 0; }
.stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; }
.stat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 3px solid #c8102e;
    border-radius: 10px;
    padding: 18px;
}
.stat-card strong { display: block; font-size: 27px; color: #142335; line-height: 1.15; }
.stat-card span { font-size: 13px; color: #526075; font-weight: 600; }
.charts-grid { display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 18px; margin-bottom: 20px; }
.panel {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 20px;
    box-shadow: 0 4px 12px rgba(20, 35, 53, 0.04);
}
.panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
    flex-wrap: wrap;
}
.panel-head h2 { font-size: 18.5px; color: #142335; }
.bar-row { display: grid; grid-template-columns: 44px 1fr 34px; gap: 10px; align-items: center; margin-bottom: 9px; font-size: 13px; }
.bar-track { height: 12px; background: #f1f5f9; border-radius: 999px; overflow: hidden; }
.bar-fill { height: 100%; background: #c8102e; border-radius: 999px; }
.filter-bar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
.filter-bar input, .filter-bar select { width: auto; min-width: 150px; padding: 8px 10px; font-size: 13.5px; }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 13px; }
.grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input, select { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; background: #ffffff; color: #142335; }
input:focus, select:focus { outline: none; border-color: #c8102e; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
th, td { padding: 10px 12px; border-bottom: 1px solid #eef2f6; text-align: left; white-space: nowrap; }
th { background: #f8fafc; font-weight: 700; color: #334155; }
.group-tag { display: inline-block; padding: 3px 9px; border-radius: 6px; background: #fdf2f4; color: #c8102e; font-weight: 800; }
.act-row { display: inline-flex; gap: 6px; align-items: center; }
.mini-btn { padding: 5px 10px; border-radius: 6px; font-size: 12.5px; font-weight: 600; border: 1px solid #cbd5e1; background: #ffffff; color: #142335; cursor: pointer; }
.mini-btn:hover { background: #f1f5f9; }
.mini-del { border-color: #fecaca; color: #b91c1c; background: #fef2f2; }
.mini-del:hover { background: #fee2e2; }
@media (max-width: 1020px) {
    .admin-shell, .charts-grid { grid-template-columns: 1fr; }
    .admin-sidebar { position: static; }
    .admin-nav { flex-direction: row; flex-wrap: wrap; }
    .admin-nav a, .admin-nav button { width: auto; }
    .stats-row { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
    .stats-row, .grid-3 { grid-template-columns: 1fr; }
}
CSS;

require __DIR__ . '/../layouts/header.php';

$maxGroupCount = max(1, max($groupDistribution));
$totalReqForChart = max(1, (int)$stats['total_requests']);
$openPct = (int)round(((int)$stats['open_requests'] / $totalReqForChart) * 100);
$fulfilledPct = 100 - $openPct;
?>

<main class="admin-wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Admin Navigation">
            <div class="admin-id">
                <strong>Admin Console</strong>
                <span>Signed in: <?php echo BaseController::e($adminUsername); ?></span>
            </div>

            <nav class="admin-nav">
                <a class="<?php echo $activeSection === 'overview' ? 'active' : ''; ?>" href="index.php?page=admin&amp;section=overview">
                    Overview &amp; Charts
                </a>
                <a class="<?php echo $activeSection === 'donors' ? 'active' : ''; ?>" href="index.php?page=admin&amp;section=donors">
                    Donor Management
                </a>
                <a class="<?php echo $activeSection === 'requests' ? 'active' : ''; ?>" href="index.php?page=admin&amp;section=requests">
                    Blood Requests
                </a>
                <a class="<?php echo $activeSection === 'hospitals' ? 'active' : ''; ?>" href="index.php?page=admin&amp;section=hospitals">
                    Hospital Verification
                </a>
                <a class="<?php echo $activeSection === 'pin-requests' ? 'active' : ''; ?>" href="index.php?page=admin&amp;section=pin-requests">
                    PIN Approvals<?php echo $pinRequests ? ' (' . count($pinRequests) . ')' : ''; ?>
                </a>
                <a class="<?php echo $activeSection === 'payments' ? 'active' : ''; ?>" href="index.php?page=admin&amp;section=payments">
                    Contributions
                </a>
                <a class="<?php echo $activeSection === 'activity' ? 'active' : ''; ?>" href="index.php?page=admin&amp;section=activity">
                    Activity &amp; Inquiries
                </a>
                <form method="POST" action="index.php?page=admin">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="admin_logout">
                    <button type="submit">Logout</button>
                </form>
            </nav>
        </aside>

        <div class="admin-main">
            <div class="stats-row">
                <div class="stat-card">
                    <strong><?php echo (int)$stats['donors']; ?></strong>
                    <span>Total Registered Donors</span>
                </div>
                <div class="stat-card">
                    <strong><?php echo (int)$stats['blood_groups_active']; ?> / 8</strong>
                    <span>Total Blood Groups Active</span>
                </div>
                <div class="stat-card">
                    <strong><?php echo (int)$stats['total_requests']; ?></strong>
                    <span>Total Blood Requests</span>
                </div>
                <div class="stat-card">
                    <strong><?php echo (int)$stats['open_requests']; ?></strong>
                    <span>Pending Requests</span>
                </div>
            </div>

            <?php if ($activeSection === 'overview'): ?>
                <div class="charts-grid">
                    <section class="panel" style="margin-bottom:0;">
                        <div class="panel-head">
                            <h2>Donors by Blood Group</h2>
                            <span style="font-size:12.5px;color:#64748b;">Live MySQL counts</span>
                        </div>
                        <?php foreach ($groupDistribution as $bg => $cnt): ?>
                            <?php $pct = (int)round(($cnt / $maxGroupCount) * 100); ?>
                            <div class="bar-row">
                                <strong><?php echo BaseController::e($bg); ?></strong>
                                <div class="bar-track">
                                    <div class="bar-fill" style="width:<?php echo $cnt > 0 ? max(4, $pct) : 0; ?>%;"></div>
                                </div>
                                <span style="text-align:right;font-weight:700;color:#142335;"><?php echo (int)$cnt; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </section>

                    <section class="panel" style="margin-bottom:0;">
                        <div class="panel-head">
                            <h2>Request Status</h2>
                            <span style="font-size:12.5px;color:#64748b;"><?php echo (int)$stats['total_requests']; ?> total</span>
                        </div>
                        <div style="margin-bottom:16px;">
                            <div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:5px;">
                                <span>Pending (Open)</span>
                                <strong><?php echo (int)$stats['open_requests']; ?></strong>
                            </div>
                            <div class="bar-track"><div class="bar-fill" style="width:<?php echo $stats['total_requests'] > 0 ? $openPct : 0; ?>%;"></div></div>
                        </div>
                        <div style="margin-bottom:18px;">
                            <div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:5px;">
                                <span>Fulfilled</span>
                                <strong><?php echo (int)$stats['fulfilled_requests']; ?></strong>
                            </div>
                            <div class="bar-track"><div class="bar-fill" style="width:<?php echo $stats['total_requests'] > 0 ? $fulfilledPct : 0; ?>%;background:#059669;"></div></div>
                        </div>
                        <div style="font-size:13px;color:#526075;border-top:1px solid #eef2f6;padding-top:12px;">
                            Cities covered in directory: <strong><?php echo (int)$stats['cities']; ?></strong>
                        </div>
                    </section>
                </div>
            <?php endif; ?>

            <?php if ($editDonor): ?>
                <section class="panel" style="border-color:#f3cfd5;">
                    <div class="panel-head">
                        <h2>Edit Donor #<?php echo (int)$editDonor['id']; ?> &mdash; <?php echo BaseController::e($editDonor['name']); ?></h2>
                        <a href="index.php?page=admin&amp;section=donors" class="mini-btn">Cancel Edit</a>
                    </div>

                    <form method="POST" action="index.php?page=admin&amp;section=donors">
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="update_donor">
                        <input type="hidden" name="donor_id" value="<?php echo (int)$editDonor['id']; ?>">

                        <div class="grid-3">
                            <div class="field">
                                <label>Full Name *</label>
                                <input name="name" value="<?php echo BaseController::e($editDonor['name']); ?>" required>
                            </div>
                            <div class="field">
                                <label>Mobile Number *</label>
                                <input name="phone" pattern="[0-9]{10}" maxlength="10" value="<?php echo BaseController::e($editDonor['phone']); ?>" required>
                            </div>
                            <div class="field">
                                <label>Blood Group *</label>
                                <select name="blood_group" required>
                                    <?php foreach ($allowedGroups as $bg): ?>
                                        <option value="<?php echo BaseController::e($bg); ?>" <?php echo $editDonor['blood_group'] === $bg ? 'selected' : ''; ?>><?php echo BaseController::e($bg); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label>City *</label>
                                <input name="city" value="<?php echo BaseController::e($editDonor['city']); ?>" required>
                            </div>
                            <div class="field">
                                <label>State *</label>
                                <input name="state" value="<?php echo BaseController::e($editDonor['state']); ?>" required>
                            </div>
                            <div class="field">
                                <label>Age (18&ndash;65) *</label>
                                <input name="age" type="number" min="18" max="65" value="<?php echo (int)$editDonor['age']; ?>" required>
                            </div>
                            <div class="field">
                                <label>Email</label>
                                <input name="email" type="email" value="<?php echo BaseController::e($editDonor['email']); ?>">
                            </div>
                            <div class="field">
                                <label>Last Donation</label>
                                <input name="last_donation" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($editDonor['last_donation']); ?>">
                            </div>
                            <div class="field">
                                <label>Area / Address</label>
                                <input name="address" value="<?php echo BaseController::e($editDonor['address']); ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-red">Save Donor Changes</button>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'donors' || $activeSection === 'overview'): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Registered Donors (<?php echo count($donors); ?>)</h2>
                        <form method="GET" action="index.php" class="filter-bar">
                            <input type="hidden" name="page" value="admin">
                            <input type="hidden" name="section" value="donors">
                            <input type="text" name="q" value="<?php echo BaseController::e($searchQ); ?>" placeholder="Name, phone, city...">
                            <select name="filter_group">
                                <option value="">All Groups</option>
                                <?php foreach ($allowedGroups as $bg): ?>
                                    <option value="<?php echo BaseController::e($bg); ?>" <?php echo $filterGroup === $bg ? 'selected' : ''; ?>><?php echo BaseController::e($bg); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="filter_state">
                                <option value="">All States</option>
                                <?php foreach ($states as $st): ?>
                                    <option value="<?php echo BaseController::e($st); ?>" <?php echo strcasecmp($filterState, $st) === 0 ? 'selected' : ''; ?>><?php echo BaseController::e($st); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="mini-btn" style="padding:8px 14px;">Filter</button>
                            <?php if ($searchQ !== '' || $filterGroup !== '' || $filterState !== ''): ?>
                                <a href="index.php?page=admin&amp;section=donors" class="mini-btn" style="padding:8px 12px;">Reset</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Group</th>
                                    <th>Mobile</th>
                                    <th>City, State</th>
                                    <th>Age</th>
                                    <th>Last Donation</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($donors)): ?>
                                    <?php foreach ($donors as $d): ?>
                                        <tr>
                                            <td>#<?php echo (int)$d['id']; ?></td>
                                            <td><strong><?php echo BaseController::e($d['name']); ?></strong></td>
                                            <td><span class="group-tag"><?php echo BaseController::e($d['blood_group']); ?></span></td>
                                            <td><?php echo BaseController::e($d['phone']); ?></td>
                                            <td><?php echo BaseController::e($d['city']); ?>, <?php echo BaseController::e($d['state']); ?></td>
                                            <td><?php echo (int)$d['age']; ?></td>
                                            <td><?php echo $d['last_donation'] ? BaseController::e($d['last_donation']) : 'Not recorded'; ?></td>
                                            <td>
                                                <div class="act-row">
                                                    <a class="mini-btn" href="index.php?page=admin&amp;section=donors&amp;edit_donor=<?php echo (int)$d['id']; ?>">Edit</a>
                                                    <form method="POST" action="index.php?page=admin&amp;section=donors" onsubmit="return confirm('Delete donor #<?php echo (int)$d['id']; ?>? This cannot be undone.');">
                                                        <?php echo BaseController::csrfField(); ?>
                                                        <input type="hidden" name="action" value="delete_donor">
                                                        <input type="hidden" name="donor_id" value="<?php echo (int)$d['id']; ?>">
                                                        <button type="submit" class="mini-btn mini-del">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" style="text-align:center;color:#64748b;padding:20px;">No donors matched the filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'requests' || $activeSection === 'overview'): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Urgent Blood Requests (<?php echo count($requests); ?>)</h2>
                        <form method="GET" action="index.php" class="filter-bar">
                            <input type="hidden" name="page" value="admin">
                            <input type="hidden" name="section" value="requests">
                            <select name="req_status">
                                <option value="">All Status</option>
                                <option value="Open" <?php echo $reqStatus === 'Open' ? 'selected' : ''; ?>>Open</option>
                                <option value="Fulfilled" <?php echo $reqStatus === 'Fulfilled' ? 'selected' : ''; ?>>Fulfilled</option>
                            </select>
                            <select name="req_group">
                                <option value="">All Groups</option>
                                <?php foreach ($allowedGroups as $bg): ?>
                                    <option value="<?php echo BaseController::e($bg); ?>" <?php echo $reqGroup === $bg ? 'selected' : ''; ?>><?php echo BaseController::e($bg); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="mini-btn" style="padding:8px 14px;">Filter</button>
                            <a href="index.php?page=requests" class="mini-btn" style="padding:8px 12px;">Public Board</a>
                        </form>
                    </div>

                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Group</th>
                                    <th>Units</th>
                                    <th>Hospital &amp; City</th>
                                    <th>Required Date</th>
                                    <th>Phone</th>
                                    <th>Urgency</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($requests)): ?>
                                    <?php foreach ($requests as $r): ?>
                                        <tr>
                                            <td>#<?php echo (int)$r['id']; ?></td>
                                            <td><strong><?php echo BaseController::e($r['patient_name']); ?></strong></td>
                                            <td><span class="group-tag"><?php echo BaseController::e($r['blood_group']); ?></span></td>
                                            <td><?php echo (int)$r['units_needed']; ?></td>
                                            <td><?php echo BaseController::e($r['hospital_name']); ?> (<?php echo BaseController::e($r['city']); ?>)</td>
                                            <td><?php echo !empty($r['required_date']) ? BaseController::e($r['required_date']) : '&mdash;'; ?></td>
                                            <td><?php echo BaseController::e($r['contact_phone']); ?></td>
                                            <td><?php echo BaseController::e($r['urgency']); ?></td>
                                            <td><strong><?php echo BaseController::e($r['status']); ?></strong></td>
                                            <td>
                                                <div class="act-row">
                                                    <form method="POST" action="index.php?page=admin&amp;section=requests">
                                                        <?php echo BaseController::csrfField(); ?>
                                                        <input type="hidden" name="action" value="toggle_request">
                                                        <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                                                        <input type="hidden" name="new_status" value="<?php echo $r['status'] === 'Open' ? 'Fulfilled' : 'Open'; ?>">
                                                        <button type="submit" class="mini-btn">
                                                            <?php echo $r['status'] === 'Open' ? 'Mark Fulfilled' : 'Reopen'; ?>
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="index.php?page=admin&amp;section=requests" onsubmit="return confirm('Delete this blood request?');">
                                                        <?php echo BaseController::csrfField(); ?>
                                                        <input type="hidden" name="action" value="delete_request">
                                                        <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                                                        <button type="submit" class="mini-btn mini-del">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" style="text-align:center;color:#64748b;padding:20px;">No blood requests found.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'hospitals'): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Hospital Registrations</h2>
                        <span style="font-size:12.5px;color:#64748b;"><?php echo count($hospitals); ?> registration(s)</span>
                    </div>
                    <p style="font-size:13px;color:#526075;margin-bottom:16px;">
                        Only verified hospitals can sign in and submit requests. Existing blood request records are not changed by verification.
                    </p>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Hospital</th>
                                    <th>Contact</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($hospitals)): ?>
                                    <?php foreach ($hospitals as $hospital): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo BaseController::e($hospital['hospital_name']); ?></strong><br>
                                                <small style="color:#64748b;"><?php echo BaseController::e($hospital['address']); ?></small>
                                            </td>
                                            <td>
                                                <?php echo BaseController::e($hospital['email']); ?><br>
                                                <small style="color:#64748b;"><?php echo BaseController::e($hospital['phone']); ?></small>
                                            </td>
                                            <td><?php echo BaseController::e($hospital['city']); ?>, <?php echo BaseController::e($hospital['state']); ?></td>
                                            <td><?php echo BaseController::e($hospital['verification_status']); ?></td>
                                            <td><?php echo BaseController::e(date('d M Y', strtotime($hospital['created_at']))); ?></td>
                                            <td>
                                                <form method="POST" action="index.php?page=admin&amp;section=hospitals" class="act-row">
                                                    <?php echo BaseController::csrfField(); ?>
                                                    <input type="hidden" name="action" value="set_hospital_status">
                                                    <input type="hidden" name="hospital_id" value="<?php echo (int)$hospital['id']; ?>">
                                                    <?php if ($hospital['verification_status'] !== 'Verified'): ?>
                                                        <button type="submit" name="verification_status" value="Verified" class="mini-btn">Verify</button>
                                                    <?php else: ?>
                                                        <button type="submit" name="verification_status" value="Pending" class="mini-btn">Revoke</button>
                                                    <?php endif; ?>
                                                    <?php if ($hospital['verification_status'] !== 'Rejected'): ?>
                                                        <button type="submit" name="verification_status" value="Rejected" class="mini-btn mini-del">Reject</button>
                                                    <?php endif; ?>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center;color:#64748b;padding:20px;">No hospital registrations yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'pin-requests'): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2>PIN Approvals</h2>
                        <span style="font-size:12.5px;color:#64748b;"><?php echo count($pinRequests); ?> waiting</span>
                    </div>
                    <p style="font-size:13px;color:#526075;margin-bottom:16px;">
                        These donors have no PIN and no saved email. <strong>Call the registered mobile number shown here and confirm the donor made this request before approving.</strong>
                        Approving saves the email on the donor's record and sends a one-time code to it.
                    </p>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Donor</th>
                                    <th>Registered Mobile</th>
                                    <th>Email Given</th>
                                    <th>Requested</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pinRequests as $pinRequest): ?>
                                    <tr>
                                        <td>
                                            <strong>#<?php echo (int)$pinRequest['donor_id']; ?> <?php echo BaseController::e($pinRequest['name']); ?></strong>
                                            <span class="group-tag"><?php echo BaseController::e($pinRequest['blood_group']); ?></span><br>
                                            <small style="color:#64748b;"><?php echo BaseController::e($pinRequest['city']); ?>, <?php echo BaseController::e($pinRequest['state']); ?></small>
                                        </td>
                                        <td><a href="tel:<?php echo BaseController::e($pinRequest['phone']); ?>"><?php echo BaseController::e($pinRequest['phone']); ?></a></td>
                                        <td><?php echo BaseController::e($pinRequest['contact_email']); ?></td>
                                        <td><?php echo BaseController::e(date('d M Y, h:i A', strtotime($pinRequest['created_at']))); ?></td>
                                        <td>
                                            <form method="POST" action="index.php?page=admin&amp;section=pin-requests" class="act-row">
                                                <?php echo BaseController::csrfField(); ?>
                                                <input type="hidden" name="pin_request_id" value="<?php echo (int)$pinRequest['id']; ?>">
                                                <button type="submit" name="action" value="approve_pin" class="mini-btn" onclick="return confirm('Have you confirmed this request by calling the registered number?');">Approve &amp; Send Code</button>
                                                <button type="submit" name="action" value="reject_pin" class="mini-btn mini-del">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$pinRequests): ?>
                                    <tr><td colspan="5" style="text-align:center;color:#64748b;padding:20px;">No PIN requests are waiting.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'payments'): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Contributions</h2>
                        <form method="GET" action="index.php" class="filter-bar">
                            <input type="hidden" name="page" value="admin">
                            <input type="hidden" name="section" value="payments">
                            <select name="pay_status" aria-label="Payment status">
                                <option value="">All Status</option>
                                <?php foreach (Payment::STATUSES as $status): ?>
                                    <option value="<?php echo BaseController::e($status); ?>" <?php echo $payStatus === $status ? 'selected' : ''; ?>><?php echo BaseController::e($status); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="mini-btn" style="padding:8px 14px;">Filter</button>
                        </form>
                    </div>
                    <p style="font-size:13px;color:#526075;margin-bottom:16px;">
                        Confirmed: <strong><?php echo BaseController::e(Payment::formatAmount($paidTotals['live'])); ?></strong> live,
                        <strong><?php echo BaseController::e(Payment::formatAmount($paidTotals['test'])); ?></strong> in test mode (not real money).
                        Shows the latest 500 entries. Refunds are made and tracked in the Razorpay Dashboard.
                    </p>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Receipt</th>
                                    <th>From</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Razorpay IDs</th>
                                    <th>Started</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td><?php echo BaseController::e(Payment::receiptNumber($payment)); ?></td>
                                        <td>
                                            <strong><?php echo BaseController::e($payment['payer_name']); ?></strong><br>
                                            <small style="color:#64748b;"><?php echo BaseController::e($payment['payer_email']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo BaseController::e(Payment::formatAmount((int)$payment['amount_paise'])); ?></strong>
                                            <?php if ($payment['mode'] === 'test'): ?><br><small style="color:#b45309;">Test</small><?php endif; ?>
                                        </td>
                                        <td style="white-space:normal;min-width:170px;">
                                            <strong><?php echo BaseController::e($payment['status']); ?></strong>
                                            <?php if (!empty($payment['failure_reason'])): ?>
                                                <br><small style="color:#64748b;"><?php echo BaseController::e($payment['failure_reason']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo BaseController::e($payment['razorpay_order_id'] ?? 'No order'); ?></small><br>
                                            <small style="color:#64748b;"><?php echo BaseController::e($payment['razorpay_payment_id'] ?? ''); ?></small>
                                        </td>
                                        <td><?php echo BaseController::e(date('d M Y, h:i A', strtotime($payment['created_at']))); ?></td>
                                        <td>
                                            <?php if ($payment['status'] === 'Paid'): ?>
                                                <a class="mini-btn" href="index.php?page=payment-receipt&amp;ref=<?php echo BaseController::e($payment['public_token']); ?>">Receipt</a>
                                            <?php elseif (!empty($payment['razorpay_order_id'])): ?>
                                                <form method="POST" action="index.php?page=admin&amp;section=payments">
                                                    <?php echo BaseController::csrfField(); ?>
                                                    <input type="hidden" name="action" value="check_payment">
                                                    <input type="hidden" name="payment_id" value="<?php echo (int)$payment['id']; ?>">
                                                    <button type="submit" class="mini-btn">Check Status</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$payments): ?>
                                    <tr><td colspan="7" style="text-align:center;color:#64748b;padding:20px;">No contributions found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'activity' || $activeSection === 'overview'): ?>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Recent Website Activity &amp; Contact Inquiries</h2>
                    </div>

                    <div class="charts-grid" style="margin-bottom:0;">
                        <div>
                            <h3 style="font-size:15px;color:#142335;margin-bottom:10px;">Latest Registered Donors</h3>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Group</th>
                                            <th>City, State</th>
                                            <th>Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($recentDonors)): ?>
                                            <?php foreach ($recentDonors as $rd): ?>
                                                <tr>
                                                    <td><strong><?php echo BaseController::e($rd['name']); ?></strong></td>
                                                    <td><span class="group-tag"><?php echo BaseController::e($rd['blood_group']); ?></span></td>
                                                    <td><?php echo BaseController::e($rd['city']); ?>, <?php echo BaseController::e($rd['state']); ?></td>
                                                    <td><?php echo BaseController::e(date('d M Y', strtotime($rd['created_at']))); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" style="color:#64748b;">No recent donor registrations.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div>
                            <h3 style="font-size:15px;color:#142335;margin-bottom:10px;">Contact Inquiries (<?php echo count($contactMessages); ?>)</h3>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>From</th>
                                            <th>Subject</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($contactMessages)): ?>
                                            <?php foreach ($contactMessages as $cm): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo BaseController::e($cm['name']); ?></strong><br>
                                                        <small style="color:#64748b;"><?php echo BaseController::e($cm['email']); ?></small>
                                                    </td>
                                                    <td style="white-space:normal;min-width:160px;">
                                                        <strong><?php echo BaseController::e($cm['subject']); ?></strong><br>
                                                        <small style="color:#526075;"><?php echo BaseController::e($cm['message']); ?></small>
                                                    </td>
                                                    <td><?php echo BaseController::e($cm['status']); ?></td>
                                                    <td>
                                                        <?php if ($cm['status'] === 'New'): ?>
                                                            <form method="POST" action="index.php?page=admin&amp;section=activity">
                                                                <?php echo BaseController::csrfField(); ?>
                                                                <input type="hidden" name="action" value="mark_contact_reviewed">
                                                                <input type="hidden" name="contact_id" value="<?php echo (int)$cm['id']; ?>">
                                                                <button type="submit" class="mini-btn">Mark Reviewed</button>
                                                            </form>
                                                        <?php else: ?>
                                                            <span style="font-size:12px;color:#059669;font-weight:700;">Reviewed</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" style="color:#64748b;">No contact messages submitted yet.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
