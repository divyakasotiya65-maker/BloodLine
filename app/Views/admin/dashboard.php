<?php
$extraCss = <<<'CSS'
.bar-row { display: grid; grid-template-columns: 92px minmax(0, 1fr) 40px; gap: 10px; align-items: center; margin-bottom: 9px; font-size: 14px; }
.bar-row.is-group { grid-template-columns: 40px minmax(0, 1fr) 40px; }
.bar-row > :last-child { text-align: right; font-weight: 700; }
.bar-track { height: 12px; overflow: hidden; border-radius: 999px; background: var(--bl-hover); }
.bar-fill { height: 100%; border-radius: 999px; background: var(--bl-accent); }
.admin-filter { display: flex; flex-wrap: wrap; align-items: end; gap: 10px; margin-bottom: 16px; }
.admin-filter .field { flex: 1 1 170px; }
.status-form { display: flex; gap: 6px; }
.status-form select { min-height: 38px; padding: 5px 8px; border: 1px solid var(--bl-border-strong); border-radius: 8px; background: var(--bl-surface); color: var(--bl-heading); }
.admin-tables .table-stack td { overflow-wrap: anywhere; }
.admin-tables a[href^="tel:"] { white-space: nowrap; }
@media (min-width: 1025px) { .admin-tables td[data-label="Contact"], .admin-tables td[data-label="Patient"] { min-width: 132px; } }
@media (min-width: 721px) { .admin-tables .data-table { min-width: 720px; } }
CSS;
require __DIR__ . '/../layouts/header.php';

$sections = [
    'overview' => ['Overview', 'dashboard', 0],
    'donors' => ['Donors', 'users', 0],
    'requests' => ['Blood Requests', 'drop', 0],
    'hospitals' => ['Hospitals', 'hospital', 0],
    'pin-requests' => ['PIN Approvals', 'lock', count($pinRequests)],
    'payments' => ['Contributions', 'rupee', 0],
    'activity' => ['Messages', 'chat', $newInquiries],
];
$isOverview = $activeSection === 'overview';
$requestTotal = array_sum($statusCounts);
$statusColors = ['Open' => 'var(--bl-accent)', 'In Progress' => '#d97706', 'Fulfilled' => '#059669', 'Cancelled' => '#94a3b8'];
$actionUrl = 'index.php?page=admin&amp;section=';
?>

<main class="page" style="max-width:1320px;" id="main">
    <div class="dash-shell">
        <aside class="dash-sidebar" aria-label="Admin menu">
            <div class="dash-user">
                <div class="blood-badge"><?php echo Ui::icon('shield', 24); ?></div>
                <div><strong>Administrator</strong><small><?php echo BaseController::e($adminUsername); ?></small></div>
            </div>
            <nav class="menu-list">
                <?php foreach ($sections as $key => [$label, $icon, $waiting]): ?>
                    <a href="<?php echo $actionUrl . $key; ?>"<?php echo $activeSection === $key ? ' class="active" aria-current="page"' : ''; ?>><?php echo Ui::icon($icon), $label, $waiting ? '<span class="menu-count">' . $waiting . '</span>' : ''; ?></a>
                <?php endforeach; ?>
                <form method="POST" action="index.php?page=admin">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="admin_logout">
                    <button type="submit"><?php echo Ui::icon('logout'); ?>Logout</button>
                </form>
            </nav>
        </aside>

        <div class="dash-main admin-tables">
            <?php echo Ui::alert($messageType, $message); ?>

            <?php if ($isOverview): ?>
                <section class="grid-4" aria-label="Summary">
                    <div class="stat"><strong><?php echo $donorTotal; ?></strong><span>Registered donors</span></div>
                    <div class="stat"><strong><?php echo count(array_filter($groupDistribution)); ?> / 8</strong><span>Blood groups with donors</span></div>
                    <div class="stat"><strong><?php echo ($statusCounts['Open'] ?? 0) + ($statusCounts['In Progress'] ?? 0); ?></strong><span>Active requests</span></div>
                    <div class="stat"><strong><?php echo $requestTotal; ?></strong><span>All requests</span></div>
                </section>

                <div class="grid-2">
                    <section class="card">
                        <h2 style="margin-bottom:14px;">Donors by blood group</h2>
                        <?php $largestGroup = max(1, ...array_values($groupDistribution)); ?>
                        <?php foreach ($groupDistribution as $groupName => $count): ?>
                            <div class="bar-row is-group">
                                <strong><?php echo BaseController::e($groupName); ?></strong>
                                <div class="bar-track"><div class="bar-fill" style="width:<?php echo (int)round($count / $largestGroup * 100); ?>%;"></div></div>
                                <span><?php echo (int)$count; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </section>
                    <section class="card">
                        <h2 style="margin-bottom:14px;">Requests by status</h2>
                        <?php foreach ($statusColors as $status => $color): ?>
                            <?php $count = $statusCounts[$status] ?? 0; ?>
                            <div class="bar-row">
                                <span><?php echo $status; ?></span>
                                <div class="bar-track"><div class="bar-fill" style="width:<?php echo (int)round($count / max(1, $requestTotal) * 100); ?>%;background:<?php echo $color; ?>;"></div></div>
                                <span><?php echo $count; ?></span>
                            </div>
                        <?php endforeach; ?>
                        <p class="card-foot"><span>Cities with donors: <strong><?php echo $cityTotal; ?></strong></span></p>
                    </section>
                </div>
            <?php endif; ?>

            <?php if ($editDonor): ?>
                <section class="card" style="border-color:var(--bl-red-border);">
                    <div class="card-head">
                        <h2>Edit donor #<?php echo (int)$editDonor['id']; ?></h2>
                        <a href="<?php echo $actionUrl; ?>donors" class="btn btn-white btn-sm">Close</a>
                    </div>
                    <form method="POST" action="<?php echo $actionUrl; ?>donors">
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="update_donor">
                        <input type="hidden" name="donor_id" value="<?php echo (int)$editDonor['id']; ?>">
                        <div class="form-grid">
                            <div class="field">
                                <label for="ed_name">Full name *</label>
                                <input id="ed_name" name="name" maxlength="100" value="<?php echo BaseController::e($editDonor['name']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="ed_phone">Mobile number *</label>
                                <input id="ed_phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter the 10-digit mobile number" value="<?php echo BaseController::e($editDonor['phone']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="ed_group">Blood group *</label>
                                <select id="ed_group" name="blood_group" required><?php echo Ui::options($allowedGroups, (string)$editDonor['blood_group']); ?></select>
                            </div>
                            <div class="field">
                                <label for="ed_age">Age (18&ndash;65) *</label>
                                <input id="ed_age" name="age" type="number" min="18" max="65" value="<?php echo BaseController::e($editDonor['age']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="ed_city">City *</label>
                                <input id="ed_city" name="city" maxlength="80" value="<?php echo BaseController::e($editDonor['city']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="ed_state">State *</label>
                                <select id="ed_state" name="state" required><?php echo Ui::options($states, (string)$editDonor['state'], 'Select state'); ?></select>
                            </div>
                            <div class="field">
                                <label for="ed_email">Email</label>
                                <input id="ed_email" name="email" type="email" maxlength="120" value="<?php echo BaseController::e($editDonor['email']); ?>">
                            </div>
                            <div class="field">
                                <label for="ed_last">Last donation</label>
                                <input id="ed_last" name="last_donation" type="date" max="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($editDonor['last_donation']); ?>">
                            </div>
                            <div class="field full">
                                <label for="ed_address">Area / Address</label>
                                <input id="ed_address" name="address" maxlength="500" value="<?php echo BaseController::e($editDonor['address']); ?>">
                            </div>
                        </div>
                        <div class="form-actions"><button type="submit" class="btn btn-red">Save Donor</button></div>
                    </form>
                </section>
            <?php endif; ?>

            <?php if ($isOverview || $activeSection === 'donors'): ?>
                <section class="card">
                    <div class="card-head">
                        <h2><?php echo $isOverview ? 'Newest donors' : 'Donors (' . $donors['total'] . ')'; ?></h2>
                        <?php if ($isOverview): ?><a class="btn btn-white btn-sm" href="<?php echo $actionUrl; ?>donors">See all (<?php echo $donors['total']; ?>)</a><?php endif; ?>
                    </div>
                    <?php if (!$isOverview): ?>
                        <form method="GET" action="index.php" class="admin-filter">
                            <input type="hidden" name="page" value="admin">
                            <input type="hidden" name="section" value="donors">
                            <div class="field">
                                <label for="q">Name, mobile, or city</label>
                                <input id="q" name="q" type="search" maxlength="100" value="<?php echo BaseController::e($donorFilters['q']); ?>">
                            </div>
                            <div class="field">
                                <label for="filter_group">Blood group</label>
                                <select id="filter_group" name="filter_group"><?php echo Ui::options($allowedGroups, $donorFilters['filter_group'], 'All groups'); ?></select>
                            </div>
                            <div class="field">
                                <label for="filter_state">State</label>
                                <select id="filter_state" name="filter_state"><?php echo Ui::options($states, $donorFilters['filter_state'], 'All states'); ?></select>
                            </div>
                            <button type="submit" class="btn btn-red">Search</button>
                            <a href="<?php echo $actionUrl; ?>donors" class="btn btn-white">Clear</a>
                        </form>
                    <?php endif; ?>
                    <div class="table-wrap">
                        <table class="data-table table-stack">
                            <thead><tr><th>Donor</th><th>Group</th><th>Mobile</th><th>Place</th><th>Last donation</th><th>Joined</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($donors['rows'] as $row): ?>
                                    <tr>
                                        <td data-label="Donor"><span><strong><?php echo BaseController::e($row['name']); ?></strong><br><small>#<?php echo (int)$row['id']; ?>, <?php echo (int)$row['age']; ?> years</small></span></td>
                                        <td data-label="Group"><span><span class="group-tag"><?php echo BaseController::e($row['blood_group']); ?></span></span></td>
                                        <td data-label="Mobile"><a class="text-link" href="tel:<?php echo BaseController::e($row['phone']); ?>"><?php echo BaseController::e($row['phone']); ?></a></td>
                                        <td data-label="Place"><span><?php echo BaseController::e($row['city'] . ', ' . $row['state']); ?></span></td>
                                        <td data-label="Last donation"><span><?php echo Ui::date($row['last_donation'], 'Not recorded'); ?></span></td>
                                        <td data-label="Joined"><span><?php echo Ui::date($row['created_at']); ?></span></td>
                                        <td data-label="Actions">
                                            <div class="btn-row">
                                                <a class="btn btn-white btn-sm" href="<?php echo $actionUrl; ?>donors&amp;edit_donor=<?php echo (int)$row['id']; ?>">Edit</a>
                                                <form method="POST" action="<?php echo $actionUrl; ?>donors" data-confirm="Delete donor #<?php echo (int)$row['id']; ?> (<?php echo BaseController::e($row['name']); ?>)? This cannot be undone.">
                                                    <?php echo BaseController::csrfField(); ?>
                                                    <input type="hidden" name="action" value="delete_donor">
                                                    <input type="hidden" name="donor_id" value="<?php echo (int)$row['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$donors['rows']): ?><tr><td colspan="7" class="muted">No donors found.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php echo $isOverview ? '' : Ui::pagination($page, $donors['total'], $perPage, ['page' => 'admin', 'section' => 'donors'] + $donorFilters); ?>
                </section>
            <?php endif; ?>

            <?php if ($isOverview || $activeSection === 'requests'): ?>
                <section class="card">
                    <div class="card-head">
                        <h2><?php echo $isOverview ? 'Newest blood requests' : 'Blood requests (' . $requests['total'] . ')'; ?></h2>
                        <a class="btn btn-white btn-sm" href="<?php echo $isOverview ? $actionUrl . 'requests' : 'index.php?page=requests'; ?>"><?php echo $isOverview ? 'See all (' . $requests['total'] . ')' : 'Open the board'; ?></a>
                    </div>
                    <?php if (!$isOverview): ?>
                        <form method="GET" action="index.php" class="admin-filter">
                            <input type="hidden" name="page" value="admin">
                            <input type="hidden" name="section" value="requests">
                            <div class="field">
                                <label for="req_status">Status</label>
                                <select id="req_status" name="req_status"><?php echo Ui::options(array_keys(BloodRequest::STATUSES), $requestFilters['req_status'], 'All statuses'); ?></select>
                            </div>
                            <div class="field">
                                <label for="req_group">Blood group</label>
                                <select id="req_group" name="req_group"><?php echo Ui::options($allowedGroups, $requestFilters['req_group'], 'All groups'); ?></select>
                            </div>
                            <button type="submit" class="btn btn-red">Filter</button>
                            <a href="<?php echo $actionUrl; ?>requests" class="btn btn-white">Clear</a>
                        </form>
                    <?php endif; ?>
                    <div class="table-wrap">
                        <table class="data-table table-stack">
                            <thead><tr><th>Patient</th><th>Needed</th><th>Hospital</th><th>Contact</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($requests['rows'] as $row): ?>
                                    <?php $id = (int)$row['id']; ?>
                                    <tr>
                                        <td data-label="Patient"><span><strong><?php echo BaseController::e($row['patient_name']); ?></strong><br><small>#<?php echo $id; ?>, <?php echo Ui::date($row['created_at']); ?></small></span></td>
                                        <td data-label="Needed"><span><span class="group-tag"><?php echo BaseController::e($row['blood_group']); ?></span> &times; <?php echo (int)$row['units_needed']; ?> <?php echo Ui::badge($row['urgency'], BloodRequest::URGENCIES[$row['urgency']]); ?><br><small><?php echo $row['required_date'] ? 'by ' . Ui::date($row['required_date']) : 'No date given'; ?></small></span></td>
                                        <td data-label="Hospital"><span><?php echo BaseController::e($row['hospital_name']); ?><br><small><?php echo BaseController::e($row['city'] . ', ' . $row['state']); ?></small></span></td>
                                        <td data-label="Contact"><span><?php echo BaseController::e($row['contact_name']); ?><br><a class="text-link" href="tel:<?php echo BaseController::e($row['contact_phone']); ?>"><?php echo BaseController::e($row['contact_phone']); ?></a></span></td>
                                        <td data-label="Status"><span><?php echo Ui::requestStatus($row); ?></span></td>
                                        <td data-label="Actions">
                                            <div class="btn-row">
                                                <form method="POST" action="<?php echo $actionUrl; ?>requests" class="status-form">
                                                    <?php echo BaseController::csrfField(); ?>
                                                    <input type="hidden" name="action" value="set_request_status">
                                                    <input type="hidden" name="request_id" value="<?php echo $id; ?>">
                                                    <select name="new_status" aria-label="New status of request #<?php echo $id; ?>"><?php echo Ui::options(array_keys(BloodRequest::STATUSES), $row['status']); ?></select>
                                                    <button type="submit" class="btn btn-white btn-sm">Save</button>
                                                </form>
                                                <form method="POST" action="<?php echo $actionUrl; ?>requests" data-confirm="Delete blood request #<?php echo $id; ?>? This cannot be undone.">
                                                    <?php echo BaseController::csrfField(); ?>
                                                    <input type="hidden" name="action" value="delete_request">
                                                    <input type="hidden" name="request_id" value="<?php echo $id; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$requests['rows']): ?><tr><td colspan="6" class="muted">No blood requests found.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php echo $isOverview ? '' : Ui::pagination($page, $requests['total'], $perPage, ['page' => 'admin', 'section' => 'requests'] + $requestFilters); ?>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'hospitals'): ?>
                <section class="card">
                    <h2>Registered hospitals (<?php echo count($hospitals); ?>)</h2>
                    <p class="card-sub">Hospitals can log in as soon as they register. Mark one as verified only after you have checked its details, for example by calling a number from its official website. Block it if it looks fake.</p>
                    <form method="GET" action="index.php" class="admin-filter">
                        <input type="hidden" name="page" value="admin">
                        <input type="hidden" name="section" value="hospitals">
                        <div class="field">
                            <label for="hq">Name, city, email, or phone</label>
                            <input id="hq" name="hq" type="search" maxlength="150" value="<?php echo BaseController::e($hospitalFilters['hq']); ?>">
                        </div>
                        <div class="field">
                            <label for="hstatus">Show</label>
                            <select id="hstatus" name="hstatus">
                                <option value="">All hospitals</option>
                                <?php foreach (Hospital::ADMIN_FILTERS as $value => $label): ?>
                                    <option value="<?php echo $value; ?>"<?php echo $hospitalFilters['hstatus'] === $value ? ' selected' : ''; ?>><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-red">Search</button>
                        <a href="<?php echo $actionUrl; ?>hospitals" class="btn btn-white">Clear</a>
                    </form>
                    <div class="table-wrap">
                        <table class="data-table table-stack">
                            <thead><tr><th>Hospital</th><th>Contact</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($hospitals as $row): ?>
                                    <?php
                                    $name = $row['hospital_name'];
                                    // [action, new value, label, button class, question]
                                    $buttons = [
                                        $row['is_verified']
                                            ? ['set_hospital_verified', '0', 'Remove verified', 'btn-white', "Remove the Verified badge of {$name}? It can still log in."]
                                            : ['set_hospital_verified', '1', 'Mark verified', 'btn-green', "Have you checked that {$name} is a real hospital and that its details are correct?"],
                                        $row['is_blocked']
                                            ? ['set_hospital_blocked', '0', 'Unblock', 'btn-white', "Unblock {$name}? It can log in and is listed again."]
                                            : ['set_hospital_blocked', '1', 'Block', 'btn-danger', "Block {$name}? It is logged out, cannot log in, and its listing and requests are hidden."],
                                    ];
                                    ?>
                                    <tr>
                                        <td data-label="Hospital"><span><strong><?php echo BaseController::e($name); ?></strong><br><small><?php echo BaseController::e($row['address'] . ', ' . $row['city'] . ', ' . $row['state']); ?></small></span></td>
                                        <td data-label="Contact"><span><a class="text-link" href="tel:<?php echo BaseController::e($row['phone']); ?>"><?php echo BaseController::e($row['phone']); ?></a><br><small><?php echo BaseController::e($row['email']); ?></small></span></td>
                                        <td data-label="Status"><span class="badge-row"><?php echo $row['is_blocked'] ? Ui::badge('Blocked', 'red', 'ban') : ''; ?><?php echo Ui::hospitalBadge($row['is_verified']); ?></span></td>
                                        <td data-label="Registered"><span><?php echo Ui::date($row['created_at']); ?></span></td>
                                        <td data-label="Actions">
                                            <div class="btn-row">
                                                <?php foreach ($buttons as [$formAction, $value, $label, $class, $question]): ?>
                                                    <form method="POST" action="<?php echo $actionUrl; ?>hospitals" data-confirm="<?php echo BaseController::e($question); ?>">
                                                        <?php echo BaseController::csrfField(); ?>
                                                        <input type="hidden" name="action" value="<?php echo $formAction; ?>">
                                                        <input type="hidden" name="hospital_id" value="<?php echo $row['id']; ?>">
                                                        <input type="hidden" name="value" value="<?php echo $value; ?>">
                                                        <button type="submit" class="btn <?php echo $class; ?> btn-sm"><?php echo $label; ?></button>
                                                    </form>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$hospitals): ?><tr><td colspan="5" class="muted">No hospitals found.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'pin-requests'): ?>
                <section class="card">
                    <h2>PIN approvals (<?php echo count($pinRequests); ?>)</h2>
                    <p class="card-sub">These donors have no PIN and no saved email. <strong>Call the registered mobile number shown here and confirm that the donor made this request before you approve it.</strong> Approving saves the email on the donor's account and sends a one-time code to it.</p>
                    <div class="table-wrap">
                        <table class="data-table table-stack">
                            <thead><tr><th>Donor</th><th>Registered mobile</th><th>Email given</th><th>Requested</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($pinRequests as $row): ?>
                                    <tr>
                                        <td data-label="Donor"><span><strong><?php echo BaseController::e($row['name']); ?></strong> <span class="group-tag"><?php echo BaseController::e($row['blood_group']); ?></span><br><small>#<?php echo (int)$row['donor_id']; ?>, <?php echo BaseController::e($row['city'] . ', ' . $row['state']); ?></small></span></td>
                                        <td data-label="Mobile"><a class="text-link" href="tel:<?php echo BaseController::e($row['phone']); ?>"><?php echo BaseController::e($row['phone']); ?></a></td>
                                        <td data-label="Email"><span><?php echo BaseController::e($row['contact_email']); ?></span></td>
                                        <td data-label="Requested"><span><?php echo BaseController::e(date('d M Y, h:i A', strtotime($row['created_at']))); ?></span></td>
                                        <td data-label="Actions">
                                            <form method="POST" action="<?php echo $actionUrl; ?>pin-requests" class="btn-row">
                                                <?php echo BaseController::csrfField(); ?>
                                                <input type="hidden" name="pin_request_id" value="<?php echo (int)$row['id']; ?>">
                                                <button type="submit" name="action" value="approve_pin" class="btn btn-green btn-sm" data-confirm="Did you call the registered number and confirm this request?">Approve and send code</button>
                                                <button type="submit" name="action" value="reject_pin" class="btn btn-danger btn-sm" data-confirm="Reject this PIN request?">Reject</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$pinRequests): ?><tr><td colspan="5" class="muted">No PIN requests are waiting.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($activeSection === 'payments'): ?>
                <section class="card">
                    <h2>Contributions</h2>
                    <p class="card-sub">Confirmed: <strong><?php echo BaseController::e(Payment::formatAmount($paidTotals['live'])); ?></strong> live and <strong><?php echo BaseController::e(Payment::formatAmount($paidTotals['test'])); ?></strong> in test mode (not real money). Shows the latest 500 entries. Refunds are made in the Razorpay Dashboard.</p>
                    <form method="GET" action="index.php" class="admin-filter">
                        <input type="hidden" name="page" value="admin">
                        <input type="hidden" name="section" value="payments">
                        <div class="field" style="max-width:260px;">
                            <label for="pay_status">Status</label>
                            <select id="pay_status" name="pay_status"><?php echo Ui::options(Payment::STATUSES, $payStatus, 'All statuses'); ?></select>
                        </div>
                        <button type="submit" class="btn btn-red">Filter</button>
                    </form>
                    <div class="table-wrap">
                        <table class="data-table table-stack">
                            <thead><tr><th>Receipt</th><th>From</th><th>Amount</th><th>Status</th><th>Razorpay IDs</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($payments as $row): ?>
                                    <tr>
                                        <td data-label="Receipt"><span><?php echo BaseController::e(Payment::receiptNumber($row)); ?><br><small><?php echo BaseController::e(date('d M Y, h:i A', strtotime($row['created_at']))); ?></small></span></td>
                                        <td data-label="From"><span><strong><?php echo BaseController::e($row['payer_name']); ?></strong><br><small><?php echo BaseController::e($row['payer_email']); ?></small></span></td>
                                        <td data-label="Amount"><span><strong><?php echo BaseController::e(Payment::formatAmount((int)$row['amount_paise'])); ?></strong><?php echo $row['mode'] === 'test' ? ' ' . Ui::badge('Test', 'amber') : ''; ?></span></td>
                                        <td data-label="Status"><span><?php echo Ui::badge($row['status'], ['Paid' => 'green', 'Failed' => 'red', 'Created' => 'grey'][$row['status']]); ?><?php echo $row['failure_reason'] ? '<br><small>' . BaseController::e($row['failure_reason']) . '</small>' : ''; ?></span></td>
                                        <td data-label="Razorpay"><span><small><?php echo BaseController::e($row['razorpay_order_id'] ?? 'No order'); ?><br><?php echo BaseController::e($row['razorpay_payment_id'] ?? ''); ?></small></span></td>
                                        <td data-label="Action">
                                            <?php if ($row['status'] === 'Paid'): ?>
                                                <span><a class="btn btn-white btn-sm" href="<?php echo Ui::url(['page' => 'payment-receipt', 'ref' => $row['public_token']]); ?>">Receipt</a></span>
                                            <?php elseif (!empty($row['razorpay_order_id'])): ?>
                                                <form method="POST" action="<?php echo $actionUrl; ?>payments">
                                                    <?php echo BaseController::csrfField(); ?>
                                                    <input type="hidden" name="action" value="check_payment">
                                                    <input type="hidden" name="payment_id" value="<?php echo (int)$row['id']; ?>">
                                                    <button type="submit" class="btn btn-white btn-sm">Check status</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="muted">None</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$payments): ?><tr><td colspan="6" class="muted">No contributions found.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($isOverview || $activeSection === 'activity'): ?>
                <section class="card">
                    <div class="card-head">
                        <h2>Messages from the Contact page<?php echo $newInquiries ? ' ' . Ui::badge($newInquiries . ' new', 'red') : ''; ?></h2>
                        <?php if ($isOverview): ?><a class="btn btn-white btn-sm" href="<?php echo $actionUrl; ?>activity">See all</a><?php endif; ?>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table table-stack">
                            <thead><tr><th>From</th><th>Message</th><th>Received</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($contactMessages as $row): ?>
                                    <tr>
                                        <td data-label="From"><span><strong><?php echo BaseController::e($row['name']); ?></strong><br><small><a class="text-link" href="mailto:<?php echo BaseController::e($row['email']); ?>"><?php echo BaseController::e($row['email']); ?></a><?php echo $row['phone'] ? '<br>' . BaseController::e($row['phone']) : ''; ?></small></span></td>
                                        <td data-label="Message" style="max-width:480px;overflow-wrap:anywhere;"><span><strong><?php echo BaseController::e($row['subject']); ?></strong><br><?php echo nl2br(BaseController::e($row['message'])); ?></span></td>
                                        <td data-label="Received"><span><?php echo Ui::date($row['created_at']); ?></span></td>
                                        <td data-label="Status">
                                            <?php if ($row['status'] === 'New'): ?>
                                                <form method="POST" action="<?php echo $actionUrl; ?>activity">
                                                    <?php echo BaseController::csrfField(); ?>
                                                    <input type="hidden" name="action" value="mark_contact_reviewed">
                                                    <input type="hidden" name="contact_id" value="<?php echo (int)$row['id']; ?>">
                                                    <button type="submit" class="btn btn-white btn-sm">Mark reviewed</button>
                                                </form>
                                            <?php else: ?>
                                                <span><?php echo Ui::badge('Reviewed', 'green'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$contactMessages): ?><tr><td colspan="4" class="muted">No messages yet.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
