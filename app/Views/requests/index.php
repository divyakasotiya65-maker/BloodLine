<?php
$extraCss = <<<'CSS'
.wrap { max-width: 1160px; margin: 28px auto 60px; padding: 0 16px; }
.layout { display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 22px; align-items: start; }
.filter-pills { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 16px; align-items: center; }
.pill { padding: 5px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; background: #ffffff; border: 1px solid #cbd5e1; color: #334155; }
.pill.active, .pill:hover { background: #c8102e; border-color: #c8102e; color: #ffffff; }
.privacy-note {
    font-size: 12.5px; color: #475569; background: #ffffff; border: 1px solid #e2e8f0;
    border-radius: 8px; padding: 9px 12px; margin-bottom: 16px;
}
.req-card {
    background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 14px;
    box-shadow: 0 4px 12px rgba(20, 35, 53, 0.04);
}
.req-top { display: flex; gap: 14px; align-items: flex-start; }
.blood-badge {
    width: 52px; height: 52px; flex-shrink: 0; border-radius: 10px; background: #fdf2f4;
    border: 1px solid #f3cfd5; color: #c8102e; font-weight: 800; font-size: 17px;
    display: grid; place-items: center;
}
.req-head { display: flex; justify-content: space-between; gap: 10px; align-items: center; flex-wrap: wrap; }
.req-head h3 { font-size: 16.5px; color: #142335; margin: 0; }
.own-tag { font-size: 11.5px; font-weight: 700; color: #1d4ed8; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 999px; padding: 2px 8px; white-space: nowrap; }
.urg-pill { font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 999px; }
.meta { font-size: 13.5px; color: #526075; margin-top: 6px; line-height: 1.65; }
.req-notes { margin-top: 10px; padding: 8px 11px; border-radius: 7px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 13.5px; color: #334155; }
.req-actions { margin-top: 14px; padding-top: 12px; border-top: 1px solid #eef2f6; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
.phone-btn { display: inline-flex; align-items: center; gap: 7px; background: #c8102e; color: #ffffff; padding: 8px 13px; border-radius: 7px; font-size: 13.5px; font-weight: 700; }
.phone-btn:hover { background: #9e0b22; }
.fulfill-btn { background: #ffffff; border: 1px solid #cbd5e1; color: #334155; padding: 8px 12px; border-radius: 7px; font-size: 13px; font-weight: 600; cursor: pointer; }
.fulfill-btn:hover { background: #ecfdf5; border-color: #6ee7b7; color: #047857; }
.form-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; box-shadow: 0 6px 20px rgba(20, 35, 53, 0.05); }
.form-card h2 { font-size: 19px; color: #142335; margin-bottom: 4px; }
.form-card > p { font-size: 13.5px; color: #526075; margin-bottom: 18px; }
.field { display: flex; flex-direction: column; gap: 5px; margin-bottom: 13px; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
label { font-weight: 600; font-size: 13px; color: #2b3a4f; }
input, select, textarea { width: 100%; padding: 10px 11px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; font-size: 14px; background: #ffffff; color: #142335; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #c8102e; box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1); }
.empty-box { background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 10px; padding: 28px 20px; text-align: center; color: #526075; }
@media (max-width: 880px) { .layout { grid-template-columns: 1fr; } }
@media (max-width: 540px) { .two { grid-template-columns: 1fr; } }
CSS;

require __DIR__ . '/../layouts/header.php';
?>

<section class="portal-banner">
    <div class="container portal-banner-grid">
        <div>
            <span class="portal-banner-eyebrow">Hospital &amp; Emergency Blood Coordination</span>
            <h1>Urgent Blood Requests</h1>
            <p>Submit a hospital blood requirement with required date and contact details, or respond directly to an open emergency request.</p>
        </div>
        <div class="portal-banner-photo">
            <img src="images/page-requests.jpg" alt="Doctor and nurse reviewing urgent hospital blood transfusion requests">
        </div>
    </div>
</section>

<main class="wrap">
    <?php if ($message !== ''): ?>
        <div class="note <?php echo $messageType === 'success' ? 'note-success' : 'note-error'; ?>">
            <?php echo BaseController::e($message); ?>
        </div>
    <?php endif; ?>

    <div class="layout">
        <section>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:10px;">
                <h2 style="font-size:20px;color:#142335;">Active Blood Requests (<?php echo count($requests); ?>)</h2>
            </div>

            <div class="filter-pills">
                <a class="pill <?php echo $filterGroup === '' ? 'active' : ''; ?>" href="index.php?page=requests">All</a>
                <?php foreach ($allowedGroups as $bg): ?>
                    <a class="pill <?php echo $filterGroup === $bg ? 'active' : ''; ?>" href="index.php?page=requests&amp;blood_group=<?php echo urlencode($bg); ?>">
                        <?php echo BaseController::e($bg); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="privacy-note">
                Patient names are partially masked on the public board for medical privacy. Full hospital &amp; attendant contact details are shown for donor coordination.
            </div>

            <?php if (!empty($requests)): ?>
                <?php foreach ($requests as $req): ?>
                    <?php
                    $urgBg = '#f1f5f9';
                    $urgColor = '#475569';
                    if ($req['urgency'] === 'Critical') {
                        $urgBg = '#fee2e2';
                        $urgColor = '#991b1b';
                    } elseif ($req['urgency'] === 'Urgent') {
                        $urgBg = '#fef3c7';
                        $urgColor = '#92400e';
                    }
                    ?>
                    <article class="req-card">
                        <div class="req-top">
                            <div class="blood-badge"><?php echo BaseController::e($req['blood_group']); ?></div>
                            <div style="flex:1;min-width:0;">
                                <div class="req-head">
                                    <h3>Patient: <?php echo BaseController::e(BloodRequest::maskPatientName($req['patient_name'])); ?> &middot; <?php echo (int)$req['units_needed']; ?> Unit(s)<?php echo $req['is_own'] ? ' <span class="own-tag">Your request</span>' : ''; ?></h3>
                                    <span class="urg-pill" style="background:<?php echo $urgBg; ?>;color:<?php echo $urgColor; ?>;">
                                        <?php echo BaseController::e($req['urgency']); ?>
                                    </span>
                                </div>
                                <div class="meta">
                                    <div>Hospital: <strong><?php echo BaseController::e($req['hospital_name']); ?></strong></div>
                                    <div>Location: <?php echo BaseController::e($req['city']); ?>, <?php echo BaseController::e($req['state']); ?></div>
                                    <div>
                                        Attendant: <?php echo BaseController::e($req['contact_name']); ?>
                                        <?php if (!empty($req['required_date'])): ?>
                                            &middot; Required by: <strong><?php echo BaseController::e(date('d M Y', strtotime($req['required_date']))); ?></strong>
                                        <?php endif; ?>
                                        &middot; Posted <?php echo BaseController::e(BloodRequest::timeAgo($req['created_at'])); ?>
                                    </div>
                                </div>
                                <?php if (!empty($req['notes'])): ?>
                                    <div class="req-notes"><?php echo BaseController::e($req['notes']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="req-actions">
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a class="phone-btn" href="tel:<?php echo BaseController::e($req['contact_phone']); ?>">
                                    Call: <?php echo BaseController::e($req['contact_phone']); ?>
                                </a>
                                <a class="btn btn-white" href="index.php?page=search&amp;blood_group=<?php echo urlencode($req['blood_group']); ?>&amp;state=<?php echo urlencode($req['state']); ?>&amp;city=<?php echo urlencode($req['city']); ?>&amp;search=1">
                                    Find <?php echo BaseController::e($req['blood_group']); ?> Donors
                                </a>
                            </div>

                            <?php if ($req['can_close']): ?>
                            <form method="POST" action="index.php?page=requests" onsubmit="return confirm('Mark this blood request as fulfilled?');">
                                <?php echo BaseController::csrfField(); ?>
                                <input type="hidden" name="action" value="mark_fulfilled">
                                <input type="hidden" name="request_id" value="<?php echo (int)$req['id']; ?>">
                                <button type="submit" class="fulfill-btn">Mark Fulfilled</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-box">
                    <h3 style="margin-bottom:6px;color:#142335;">No active blood requests<?php echo $filterGroup !== '' ? ' for ' . BaseController::e($filterGroup) : ''; ?></h3>
                    <p>Use the form on this page to submit a genuine hospital blood requirement.</p>
                </div>
            <?php endif; ?>
        </section>

        <aside class="form-card" id="post-request">
            <h2>Post Urgent Requirement</h2>
            <p>Enter hospital and attendant details for patients needing blood.</p>

            <form method="POST" action="index.php?page=requests#post-request">
                <?php echo BaseController::csrfField(); ?>
                <input type="hidden" name="action" value="create_request">

                <div class="field">
                    <label for="patient_name">Patient Name / Case Ref *</label>
                    <input id="patient_name" name="patient_name" minlength="2" maxlength="100" value="<?php echo BaseController::e($old['patient_name']); ?>" placeholder="e.g. Rameshbhai Patel" required>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="req_blood">Blood Group *</label>
                        <select id="req_blood" name="blood_group" required>
                            <option value="">Select</option>
                            <?php foreach ($allowedGroups as $bg): ?>
                                <option value="<?php echo BaseController::e($bg); ?>" <?php echo $old['blood_group'] === $bg ? 'selected' : ''; ?>><?php echo BaseController::e($bg); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="units">Units Needed *</label>
                        <input id="units" name="units_needed" type="number" min="1" max="10" value="<?php echo BaseController::e($old['units_needed']); ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label for="hospital_name">Hospital / Blood Bank Name *</label>
                    <input id="hospital_name" name="hospital_name" maxlength="150" value="<?php echo BaseController::e($old['hospital_name']); ?>" placeholder="e.g. Sir T General Hospital" required>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="req_city">City *</label>
                        <input id="req_city" name="city" maxlength="80" value="<?php echo BaseController::e($old['city']); ?>" placeholder="e.g. Bhavnagar" required>
                    </div>
                    <div class="field">
                        <label for="req_state">State *</label>
                        <input id="req_state" name="state" maxlength="80" list="req-states" value="<?php echo BaseController::e($old['state']); ?>" placeholder="e.g. Gujarat" required>
                        <datalist id="req-states">
                            <?php foreach ($states as $st): ?>
                                <option value="<?php echo BaseController::e($st); ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="contact_name">Attendant Name *</label>
                        <input id="contact_name" name="contact_name" maxlength="100" value="<?php echo BaseController::e($old['contact_name']); ?>" placeholder="Contact person" required>
                    </div>
                    <div class="field">
                        <label for="contact_phone">Contact Number *</label>
                        <input id="contact_phone" name="contact_phone" type="tel" inputmode="numeric" title="Enter a 10-digit mobile number" pattern="[0-9]{10}" maxlength="10" value="<?php echo BaseController::e($old['contact_phone']); ?>" placeholder="10-digit mobile" required>
                    </div>
                </div>

                <div class="two">
                    <div class="field">
                        <label for="urgency">Urgency *</label>
                        <select id="urgency" name="urgency">
                            <option value="Critical" <?php echo $old['urgency'] === 'Critical' ? 'selected' : ''; ?>>Critical (Immediate)</option>
                            <option value="Urgent" <?php echo $old['urgency'] === 'Urgent' ? 'selected' : ''; ?>>Urgent (24 hrs)</option>
                            <option value="Normal" <?php echo $old['urgency'] === 'Normal' ? 'selected' : ''; ?>>Normal (Scheduled)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="required_date">Required Date *</label>
                        <input id="required_date" name="required_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo BaseController::e($old['required_date'] !== '' ? $old['required_date'] : date('Y-m-d')); ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label for="notes">Ward / Notes (optional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="2000" placeholder="e.g. ICU Ward 2, Whole blood or platelets"><?php echo BaseController::e($old['notes']); ?></textarea>
                </div>

                <button type="submit" class="btn btn-red" style="width:100%;padding:11px 18px;">Submit Blood Request</button>
            </form>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
