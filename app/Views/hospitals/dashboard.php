<?php
require __DIR__ . '/../layouts/header.php';
$activeCount = ($statusCounts['Open'] ?? 0) + ($statusCounts['In Progress'] ?? 0);
?>

<main class="page" id="main">
    <div class="dash-shell">
        <aside class="dash-sidebar" aria-label="Hospital dashboard">
            <div class="dash-user">
                <div class="blood-badge"><?php echo Ui::icon('hospital', 24); ?></div>
                <div>
                    <strong><?php echo BaseController::e($hospital['hospital_name']); ?></strong>
                    <small><?php echo BaseController::e($hospital['city']); ?></small>
                </div>
            </div>
            <nav class="menu-list">
                <a href="index.php?page=hospital-dashboard"<?php echo $activeSection === 'requests' ? ' class="active" aria-current="page"' : ''; ?>><?php echo Ui::icon('drop'); ?>Blood Requests</a>
                <a href="index.php?page=hospital-dashboard&amp;section=profile"<?php echo $activeSection === 'profile' ? ' class="active" aria-current="page"' : ''; ?>><?php echo Ui::icon('edit'); ?>Edit Profile</a>
                <a href="index.php?page=search"><?php echo Ui::icon('search'); ?>Find Donors</a>
                <form method="POST" action="index.php?page=hospital-login">
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="hospital_logout">
                    <button type="submit"><?php echo Ui::icon('logout'); ?>Logout</button>
                </form>
            </nav>
        </aside>

        <div class="dash-main">
            <?php echo Ui::alert($messageType, $message); ?>

            <?php if ($activeSection === 'profile'): ?>
                <section class="card">
                    <div class="card-head">
                        <div>
                            <h1 style="font-size:22px;">Edit Hospital Profile</h1>
                            <p class="card-sub">These details are used on every new blood request.</p>
                        </div>
                        <?php echo Ui::hospitalBadge($hospital['is_verified']); ?>
                    </div>
                    <?php echo $hospital['is_verified'] ? Ui::alert('warning', 'An administrator checked your current details. If you change them, the Verified badge is removed until they are checked again.') : ''; ?>
                    <form method="POST" action="index.php?page=hospital-dashboard&amp;section=profile" data-needs-current>
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="hospital_update_profile">
                        <div class="form-grid">
                            <div class="field full">
                                <label for="hospital_name">Hospital name *</label>
                                <input id="hospital_name" name="hospital_name" minlength="2" maxlength="150" value="<?php echo BaseController::e($form['hospital_name']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="phone">Phone number for donors *</label>
                                <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" title="Enter a 10-digit phone number" value="<?php echo BaseController::e($form['phone']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="city">City *</label>
                                <input id="city" name="city" maxlength="80" value="<?php echo BaseController::e($form['city']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="state">State *</label>
                                <select id="state" name="state" required><?php echo Ui::options($states, $form['state'], 'Select state'); ?></select>
                            </div>
                            <div class="field">
                                <label for="address">Address *</label>
                                <input id="address" name="address" maxlength="255" value="<?php echo BaseController::e($form['address']); ?>" required>
                            </div>
                        </div>
                        <div class="form-section">
                            <h2 style="font-size:17px;">Login</h2>
                            <p class="hint">Changing the email or password needs your current password.</p>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="email">Login email *</label>
                                <input id="email" name="email" type="email" maxlength="190" value="<?php echo BaseController::e($form['email']); ?>" autocomplete="username" data-login-field data-saved="<?php echo BaseController::e($hospital['email']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="password">New password</label>
                                <input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" placeholder="Leave empty to keep it" data-login-field data-saved="">
                            </div>
                            <div class="field full" data-current-box>
                                <label for="current_password">Current password *</label>
                                <input id="current_password" name="current_password" type="password" autocomplete="current-password">
                                <span class="hint"><a class="text-link" href="index.php?page=hospital-forgot-password">Forgot your current password?</a></span>
                            </div>
                        </div>
                        <div class="form-actions"><button type="submit" class="btn btn-red">Save Profile</button></div>
                    </form>
                </section>
            <?php else: ?>
                <section class="welcome">
                    <div>
                        <h1><?php echo BaseController::e($hospital['hospital_name']); ?></h1>
                        <p><?php echo BaseController::e($hospital['city'] . ', ' . $hospital['state']); ?></p>
                    </div>
                    <?php echo Ui::hospitalBadge($hospital['is_verified']); ?>
                </section>

                <section class="grid-3" aria-label="Summary">
                    <div class="stat"><strong><?php echo $activeCount; ?></strong><span>Active requests</span></div>
                    <div class="stat"><strong><?php echo $statusCounts['Fulfilled'] ?? 0; ?></strong><span>Fulfilled</span></div>
                    <div class="stat"><strong><?php echo $statusCounts['Cancelled'] ?? 0; ?></strong><span>Cancelled</span></div>
                </section>

                <section class="card" id="new-request">
                    <h2>New blood request</h2>
                    <p class="card-sub">Your hospital name, place, and phone number (<?php echo BaseController::e($hospital['phone']); ?>) are added automatically. Donors call this number.</p>
                    <form method="POST" action="index.php?page=hospital-dashboard&amp;section=requests">
                        <?php echo BaseController::csrfField(); ?>
                        <input type="hidden" name="action" value="hospital_create_request">
                        <div class="form-grid">
                            <div class="field">
                                <label for="patient_name">Patient name or case number *</label>
                                <input id="patient_name" name="patient_name" minlength="2" maxlength="100" value="<?php echo BaseController::e($oldRequest['patient_name']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="contact_name">Contact person *</label>
                                <input id="contact_name" name="contact_name" maxlength="100" value="<?php echo BaseController::e($oldRequest['contact_name']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="blood_group">Blood group *</label>
                                <select id="blood_group" name="blood_group" required><?php echo Ui::options($allowedGroups, $oldRequest['blood_group'], 'Select'); ?></select>
                            </div>
                            <div class="field">
                                <label for="units_needed">Units needed (1&ndash;10) *</label>
                                <input id="units_needed" name="units_needed" type="number" inputmode="numeric" min="1" max="10" value="<?php echo BaseController::e($oldRequest['units_needed']); ?>" required>
                            </div>
                            <div class="field">
                                <label for="urgency">Urgency *</label>
                                <select id="urgency" name="urgency" required><?php echo Ui::options(array_keys(BloodRequest::URGENCIES), $oldRequest['urgency']); ?></select>
                            </div>
                            <div class="field">
                                <label for="required_date">Needed by</label>
                                <input id="required_date" name="required_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($oldRequest['required_date']); ?>">
                            </div>
                            <div class="field full">
                                <label for="notes">Ward or other notes</label>
                                <textarea id="notes" name="notes" rows="2" maxlength="2000"><?php echo BaseController::e($oldRequest['notes']); ?></textarea>
                            </div>
                        </div>
                        <div class="form-actions"><button type="submit" class="btn btn-red">Post Blood Request</button></div>
                    </form>
                </section>

                <section class="card" id="history">
                    <h2>Your requests</h2>
                    <p class="card-sub">Change the status when a donor is found, so that others are not called for nothing.</p>
                    <nav class="tabs" aria-label="Filter by status">
                        <a href="index.php?page=hospital-dashboard#history"<?php echo $statusFilter === '' ? ' class="active" aria-current="page"' : ''; ?>>All (<?php echo array_sum($statusCounts); ?>)</a>
                        <?php foreach (array_keys(BloodRequest::STATUSES) as $status): ?>
                            <a href="<?php echo Ui::url(['page' => 'hospital-dashboard', 'status' => $status]); ?>#history"<?php echo $statusFilter === $status ? ' class="active" aria-current="page"' : ''; ?>><?php echo $status; ?> (<?php echo $statusCounts[$status] ?? 0; ?>)</a>
                        <?php endforeach; ?>
                    </nav>
                    <?php if ($requests): ?>
                        <div class="table-wrap">
                            <table class="data-table table-stack">
                                <thead><tr><th>Patient</th><th>Needed</th><th>Urgency</th><th>Status</th><th>Change status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($requests as $request): ?>
                                        <tr>
                                            <td data-label="Patient"><span><strong>#<?php echo (int)$request['id']; ?> <?php echo BaseController::e($request['patient_name']); ?></strong><br><small>Contact: <?php echo BaseController::e($request['contact_name'] . ', ' . $request['contact_phone']); ?><?php echo $request['notes'] ? '<br>' . nl2br(BaseController::e($request['notes'])) : ''; ?></small></span></td>
                                            <td data-label="Needed"><span><span class="group-tag"><?php echo BaseController::e($request['blood_group']); ?></span> &times; <?php echo (int)$request['units_needed']; ?><br><small><?php echo $request['required_date'] ? 'by ' . Ui::date($request['required_date']) : 'No date given'; ?></small></span></td>
                                            <td data-label="Urgency"><span><?php echo Ui::badge($request['urgency'], BloodRequest::URGENCIES[$request['urgency']]); ?></span></td>
                                            <td data-label="Status"><span><?php echo Ui::requestStatus($request); ?><br><small><?php echo $request['status_updated_at'] ? 'Changed ' . Ui::date($request['status_updated_at']) : 'Posted ' . Ui::date($request['created_at']); ?></small></span></td>
                                            <td data-label="Change">
                                                <?php if (BloodRequest::isActive($request)): ?>
                                                    <?php
                                                    $statusAction = 'index.php?page=hospital-dashboard&amp;section=requests';
                                                    $statusName = 'hospital_set_status';
                                                    $statusReturn = '';
                                                    require __DIR__ . '/../requests/status_buttons.php';
                                                    ?>
                                                <?php else: ?>
                                                    <span class="muted">Closed</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php echo Ui::statusHelp(); ?>
                    <?php else: ?>
                        <div class="empty-state"><h3>No requests here</h3><p><?php echo $statusFilter === '' ? 'Post your first blood request above.' : 'No request has this status.'; ?></p></div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
