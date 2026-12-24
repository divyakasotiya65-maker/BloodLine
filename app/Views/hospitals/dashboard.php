<?php
$extraCss = <<<'CSS'
.hospital-dashboard { max-width: 1240px; margin: 28px auto 60px; padding: 0 16px; }
.hospital-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
.hospital-heading h1 { color: #142335; font-size: 26px; margin-bottom: 4px; }
.hospital-heading p { color: #526075; font-size: 13.5px; }
.hospital-status { display: inline-block; border-radius: 999px; padding: 5px 11px; color: #047857; background: #ecfdf5; font-size: 12px; font-weight: 700; }
.hospital-tabs { display: flex; gap: 8px; margin: 16px 0; flex-wrap: wrap; }
.hospital-tabs a { display: inline-block; padding: 8px 13px; border: 1px solid #cbd5e1; border-radius: 7px; color: #334155; background: #fff; font-size: 13px; font-weight: 700; }
.hospital-tabs a.active, .hospital-tabs a:hover { background: #c8102e; border-color: #c8102e; color: #fff; }
.hospital-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 22px; margin-bottom: 18px; box-shadow: 0 4px 12px rgba(20,35,53,.04); }
.hospital-panel h2 { color: #142335; font-size: 19px; margin-bottom: 14px; }
.hospital-form-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 12px 16px; }
.hospital-field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 4px; }
.hospital-field.full { grid-column: 1 / -1; }
.hospital-field label { color: #2b3a4f; font-size: 13px; font-weight: 600; }
.hospital-field input, .hospital-field select, .hospital-field textarea { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; color: #142335; }
.hospital-field input:focus, .hospital-field select:focus, .hospital-field textarea:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200,16,46,.1); }
.hospital-table-wrap { overflow-x: auto; }
.hospital-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.hospital-table th, .hospital-table td { padding: 10px 12px; border-bottom: 1px solid #eef2f6; text-align: left; vertical-align: top; }
.hospital-table th { background: #f8fafc; color: #334155; }
.hospital-empty { padding: 24px; border: 1px dashed #cbd5e1; border-radius: 9px; color: #526075; text-align: center; }
.request-status { font-weight: 700; color: #334155; }
@media(max-width:650px) { .hospital-form-grid { grid-template-columns: 1fr; } .hospital-field.full { grid-column: auto; } .hospital-panel { padding: 18px; } }
CSS;
require __DIR__ . '/../layouts/header.php';
?>

<main class="hospital-dashboard">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="hospital-heading">
        <div>
            <h1><?php echo BaseController::e($hospital['hospital_name']); ?></h1>
            <p>Manage your verified hospital account and patient blood requirements.</p>
        </div>
        <span class="hospital-status">Verified Hospital</span>
    </div>

    <nav class="hospital-tabs" aria-label="Hospital dashboard">
        <a class="<?php echo $activeSection === 'requests' ? 'active' : ''; ?>" href="index.php?page=hospital-dashboard&amp;section=requests">Requests &amp; History</a>
        <a class="<?php echo $activeSection === 'profile' ? 'active' : ''; ?>" href="index.php?page=hospital-dashboard&amp;section=profile">My Profile</a>
    </nav>

    <?php if ($activeSection === 'profile'): ?>
        <section class="hospital-panel">
            <h2>Update Hospital Profile</h2>
            <form method="POST" action="index.php?page=hospital-dashboard&amp;section=profile">
                <?php echo BaseController::csrfField(); ?>
                <input type="hidden" name="action" value="hospital_update_profile">
                <div class="hospital-form-grid">
                    <div class="hospital-field">
                        <label for="hospital_name">Hospital Name *</label>
                        <input id="hospital_name" name="hospital_name" maxlength="150" value="<?php echo BaseController::e($hospital['hospital_name']); ?>" required>
                    </div>
                    <div class="hospital-field">
                        <label for="email">Login Email *</label>
                        <input id="email" name="email" type="email" maxlength="190" value="<?php echo BaseController::e($hospital['email']); ?>" required>
                    </div>
                    <div class="hospital-field">
                        <label for="phone">Mobile Phone *</label>
                        <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="<?php echo BaseController::e($hospital['phone']); ?>" required>
                    </div>
                    <div class="hospital-field">
                        <label for="city">City *</label>
                        <input id="city" name="city" maxlength="80" value="<?php echo BaseController::e($hospital['city']); ?>" required>
                    </div>
                    <div class="hospital-field">
                        <label for="state">State *</label>
                        <input id="state" name="state" list="state-list" maxlength="80" value="<?php echo BaseController::e($hospital['state']); ?>" required>
                        <datalist id="state-list">
                            <?php foreach ($states as $st): ?>
                                <option value="<?php echo BaseController::e($st); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="hospital-field full">
                        <label for="address">Address *</label>
                        <input id="address" name="address" maxlength="255" value="<?php echo BaseController::e($hospital['address']); ?>" required>
                    </div>
                    <div class="hospital-field full">
                        <label for="password">New Password (optional)</label>
                        <input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password">
                        <small style="color:#64748b;">Leave blank to keep your current password; new passwords must be at least 10 characters.</small>
                    </div>
                </div>
                <button type="submit" class="btn btn-red" style="margin-top:12px;">Save Profile</button>
            </form>
        </section>
    <?php else: ?>
        <section class="hospital-panel">
            <h2>Submit a Blood Request</h2>
            <p style="color:#526075;font-size:13.5px;margin:-6px 0 16px;">
                Hospital name and location come from your verified profile. Your registered phone will be shared with donors for coordination.
            </p>
            <form method="POST" action="index.php?page=hospital-dashboard&amp;section=requests">
                <?php echo BaseController::csrfField(); ?>
                <input type="hidden" name="action" value="hospital_create_request">
                <div class="hospital-form-grid">
                    <div class="hospital-field">
                        <label for="patient_name">Patient Name / Case Reference *</label>
                        <input id="patient_name" name="patient_name" maxlength="100" value="<?php echo BaseController::e($oldRequest['patient_name']); ?>" required>
                    </div>
                    <div class="hospital-field">
                        <label for="blood_group">Blood Group *</label>
                        <select id="blood_group" name="blood_group" required>
                            <option value="">Select</option>
                            <?php foreach ($allowedGroups as $group): ?>
                                <option value="<?php echo BaseController::e($group); ?>" <?php echo $oldRequest['blood_group'] === $group ? 'selected' : ''; ?>><?php echo BaseController::e($group); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="hospital-field">
                        <label for="units_needed">Required Units *</label>
                        <input id="units_needed" name="units_needed" type="number" min="1" max="10" value="<?php echo BaseController::e($oldRequest['units_needed']); ?>" required>
                    </div>
                    <div class="hospital-field">
                        <label for="contact_name">Patient Attendant / Contact Person *</label>
                        <input id="contact_name" name="contact_name" maxlength="100" value="<?php echo BaseController::e($oldRequest['contact_name']); ?>" required>
                    </div>
                    <div class="hospital-field">
                        <label for="urgency">Urgency *</label>
                        <select id="urgency" name="urgency" required>
                            <?php foreach (['Critical', 'Urgent', 'Normal'] as $urgency): ?>
                                <option value="<?php echo BaseController::e($urgency); ?>" <?php echo $oldRequest['urgency'] === $urgency ? 'selected' : ''; ?>><?php echo BaseController::e($urgency); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="hospital-field">
                        <label for="required_date">Required Date</label>
                        <input id="required_date" name="required_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($oldRequest['required_date']); ?>">
                    </div>
                    <div class="hospital-field full">
                        <label for="notes">Patient / Ward Information (optional)</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="2000"><?php echo BaseController::e($oldRequest['notes']); ?></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-red" style="margin-top:12px;">Submit Blood Request</button>
            </form>
        </section>

        <section class="hospital-panel">
            <h2>Request History</h2>
            <?php if (!empty($requests)): ?>
                <div class="hospital-table-wrap">
                    <table class="hospital-table">
                        <thead>
                            <tr>
                                <th>Patient / Case</th>
                                <th>Blood Group</th>
                                <th>Units</th>
                                <th>Urgency</th>
                                <th>Required Date</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo (int)$request['id']; ?> <?php echo BaseController::e($request['patient_name']); ?></strong><br>
                                        <small>Contact: <?php echo BaseController::e($request['contact_name']); ?>, <?php echo BaseController::e($request['contact_phone']); ?></small>
                                        <?php if (!empty($request['notes'])): ?>
                                            <br><small><?php echo nl2br(BaseController::e($request['notes'])); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo BaseController::e($request['blood_group']); ?></strong></td>
                                    <td><?php echo (int)$request['units_needed']; ?></td>
                                    <td><?php echo BaseController::e($request['urgency']); ?></td>
                                    <td><?php echo !empty($request['required_date']) ? BaseController::e(date('d M Y', strtotime($request['required_date']))) : '&mdash;'; ?></td>
                                    <td class="request-status"><?php echo BaseController::e($request['status']); ?></td>
                                    <td><?php echo BaseController::e(date('d M Y', strtotime($request['created_at']))); ?></td>
                                    <td>
                                        <?php if ($request['status'] === 'Open'): ?>
                                            <form method="POST" action="index.php?page=hospital-dashboard&amp;section=requests" onsubmit="return confirm('Close this request as fulfilled?');">
                                                <?php echo BaseController::csrfField(); ?>
                                                <input type="hidden" name="action" value="hospital_close_request">
                                                <input type="hidden" name="request_id" value="<?php echo (int)$request['id']; ?>">
                                                <button type="submit" class="btn btn-white" style="padding:6px 11px;font-size:12.5px;white-space:nowrap;">Close Request</button>
                                            </form>
                                        <?php else: ?>
                                            &mdash;
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="hospital-empty">You have not submitted any blood requests yet.</div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
