<?php
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('About us', 'About BloodLine', 'A free directory of voluntary blood donors and a board for urgent blood requests across India.');
?>

<main class="page" id="main">
    <div class="split">
        <section class="card">
            <h2 style="margin-bottom:10px;">Why BloodLine exists</h2>
            <p style="margin-bottom:12px;">When a patient needs blood, families lose time calling one person after another. <strong>BloodLine</strong> shortens that search: donors register once, and patients' families and hospitals can find them by blood group and city.</p>
            <p style="margin-bottom:12px;">Inspired by services such as e-RaktKosh, it connects donors and patients directly, without middlemen or fees.</p>
            <p>Donors keep their own details up to date and can see when they may donate again.</p>
            <div class="form-actions">
                <?php if ($currentRole === 'guest'): ?>
                    <a href="index.php?page=register" class="btn btn-red">Register as Donor</a>
                    <a href="index.php" class="btn btn-white">Log In</a>
                <?php else: ?>
                    <a href="index.php?page=search" class="btn btn-red">Find Blood Donors</a>
                <?php endif; ?>
            </div>
        </section>
        <div class="card" style="overflow:hidden;padding:0;">
            <img src="images/page-about.jpg" alt="Doctors and nurses in a blood bank" width="1100" height="619" loading="lazy" style="width:100%;height:240px;object-fit:cover;">
            <p style="padding:16px 20px;" class="small"><strong>Voluntary donation only.</strong> The hospital or blood bank always does the medical checks.</p>
        </div>
    </div>

    <div class="grid-3" style="margin-top:22px;">
        <article class="card">
            <h3 style="margin-bottom:6px;">Voluntary donors</h3>
            <p class="muted">Donors enter their own blood group, city, age, and last donation. BloodLine does not check medical details.</p>
        </article>
        <article class="card">
            <h3 style="margin-bottom:6px;">Registered hospitals</h3>
            <p class="muted">Any hospital can register. Only those an administrator has checked are marked "Verified by admin".</p>
        </article>
        <article class="card">
            <h3 style="margin-bottom:6px;">Privacy</h3>
            <p class="muted">Passwords are stored in a scrambled form, donor numbers are shown only after login, and patient names are partly hidden. <a class="text-link" href="index.php?page=privacy">Read more</a></p>
        </article>
    </div>

    <section class="grid-3" style="margin-top:22px;" aria-label="BloodLine in numbers">
        <div class="stat"><strong><?php echo $donorCount; ?></strong><span>Registered donors</span></div>
        <div class="stat"><strong><?php echo $cityCount; ?></strong><span><?php echo $cityCount === 1 ? 'City' : 'Cities'; ?></span></div>
        <div class="stat"><strong><?php echo $openRequestCount; ?></strong><span>Active blood requests</span></div>
    </section>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
