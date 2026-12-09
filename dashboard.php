<?php
$bodyStyle = 'background:#f5f7fa;';
$extraCss = <<<'CSS'
.admin-banner { background: #142335; color: #ffffff; padding: 30px 20px; }
.admin-banner-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.admin-banner h1 { font-size: 28px; margin-bottom: 4px; }
.admin-banner p { color: #cbd5e1; font-size: 14.5px; }
.wrap { max-width: 1180px; margin: 28px auto 60px; padding: 0 16px; }
.stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
.stat-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 18px 20px; }
.stat-card strong { display: block; font-size: 28px; color: #e50922; }
.stat-card span { font-size: 13.5px; color: #5b687b; }
.panel { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 22px; margin-bottom: 24px; box-shadow: 0 4px 14px rgba(23, 38, 58, 0.03); }
.panel-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 16px; flex-wrap: wrap; }
.panel-head h2 { font-size: 19px; }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 13px; }
.grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input, select { width: 100%; padding: 10px 11px; border: 1px solid #d4dae2; border-radius: 8px; font: inherit; font-size: 14px; background: #ffffff; color: #17263a; }
input:focus, select:focus { outline: none; border-color: #e50922; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
th, td { padding: 11px 12px; border-bottom: 1px solid #edf0f4; text-align: left; white-space: nowrap; }
th { background: #f8fafc; font-weight: 700; color: #364152; }
.group-tag { display: inline-block; padding: 3px 9px; border-radius: 6px; background: #fff2f3; color: #e50922; font-weight: 800; }
.act-row { display: inline-flex; gap: 6px; align-items: center; }
.mini-btn { padding: 5px 10px; border-radius: 6px; font-size: 12.5px; font-weight: 600; border: 1px solid #d4dae2; background: #ffffff; color: #17263a; cursor: pointer; }
.mini-btn:hover { background: #f3f4f6; }
.mini-del { border-color: #fecaca; color: #b91c1c; background: #fef2f2; }
.mini-del:hover { background: #fee2e2; }
@media (max-width: 780px) { .stats-row, .grid-3 { grid-template-columns: 1fr; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="admin-banner">
    <div class="container admin-banner-row">
        <div>
            <h1>BloodLine Admin Dashboard</h1>
            <p>View, edit, and manage registered blood donors and urgent hospital requests.</p>
        </div>
        <form method="POST" action="index.php?page=admin">
            <input type="hidden" name="action" value="admin_logout">
            <button type="submit" class="btn btn-white">Logout (<?php echo BaseController::e($adminUsername); ?>)</button>
        </form>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="stats-row">
        <div class="stat-card">
            <strong><?php echo (int)$stats['donors']; ?></strong>
            <span>Registered Donors</span>
        </div>
        <div class="stat-card">
            <strong><?php echo (int)$stats['cities']; ?></strong>
            <span>Cities Covered</span>
        </div>
        <div class="stat-card">
            <strong><?php echo (int)$stats['open_requests']; ?></strong>
            <span>Open Blood Requests</span>
        </div>
    </div>

    <?php if ($editDonor): ?>
        <section class="panel" style="border-color:#f4c5cb;">
            <div class="panel-head">
                <h2>Edit Donor #<?php echo (int)$editDonor['id']; ?> &mdash; <?php echo BaseController::e($editDonor['name']); ?></h2>
                <a href="index.php?page=admin" class="mini-btn">Cancel Edit</a>
            </div>

            <form method="POST" action="index.php?page=admin">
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

    <section class="panel">
        <div class="panel-head">
            <h2>Registered Donors (<?php echo count($donors); ?>)</h2>
            <form method="GET" action="index.php" style="display:flex;gap:8px;align-items:center;">
                <input type="hidden" name="page" value="admin">
                <input type="text" name="q" value="<?php echo BaseController::e($searchQ); ?>" placeholder="Search name, phone, city..." style="width:230px;padding:8px 11px;">
                <button type="submit" class="mini-btn" style="padding:9px 14px;">Filter</button>
                <?php if ($searchQ !== ''): ?>
                    <a href="index.php?page=admin" class="mini-btn" style="padding:9px 12px;">Reset</a>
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
                                        <a class="mini-btn" href="index.php?page=admin&edit_donor=<?php echo (int)$d['id']; ?>">Edit</a>
                                        <form method="POST" action="index.php?page=admin" onsubmit="return confirm('Delete donor <?php echo BaseController::e($d['name']); ?>?');">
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
                            <td colspan="8" style="text-align:center;color:#647183;padding:20px;">No donors found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Urgent Blood Requests (<?php echo count($requests); ?>)</h2>
            <a href="index.php?page=requests" class="mini-btn">Open Public Requests Page</a>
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
                                <td><?php echo BaseController::e($r['contact_phone']); ?></td>
                                <td><?php echo BaseController::e($r['urgency']); ?></td>
                                <td><strong><?php echo BaseController::e($r['status']); ?></strong></td>
                                <td>
                                    <div class="act-row">
                                        <form method="POST" action="index.php?page=admin">
                                            <input type="hidden" name="action" value="toggle_request">
                                            <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                                            <input type="hidden" name="new_status" value="<?php echo $r['status'] === 'Open' ? 'Fulfilled' : 'Open'; ?>">
                                            <button type="submit" class="mini-btn">
                                                <?php echo $r['status'] === 'Open' ? 'Mark Fulfilled' : 'Reopen'; ?>
                                            </button>
                                        </form>
                                        <form method="POST" action="index.php?page=admin" onsubmit="return confirm('Delete this blood request?');">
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
                            <td colspan="9" style="text-align:center;color:#647183;padding:20px;">No blood requests posted yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
