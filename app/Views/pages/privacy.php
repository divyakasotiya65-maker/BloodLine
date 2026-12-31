<?php
$extraCss = <<<'CSS'
.prose h2 { margin: 28px 0 8px; font-size: 19px; }
.prose h2:first-child { margin-top: 0; }
.prose ul { padding-left: 21px; }
.prose li { margin-bottom: 6px; }
CSS;
require __DIR__ . '/../layouts/header.php';
echo Ui::banner('Your information', 'Privacy', 'What BloodLine saves, who can see it, and how to change or remove it.');
?>

<main class="page page-form" id="main">
    <article class="card prose">
        <h2>What we save</h2>
        <ul>
            <li><strong>Donors:</strong> name, mobile number, blood group, age, city, state, donation dates, and, if you give them, your email and address.</li>
            <li><strong>Hospitals:</strong> name, email, phone number, and address.</li>
            <li><strong>Blood requests:</strong> patient name or case number, blood group, hospital, contact person, contact number, and notes.</li>
            <li><strong>Contact messages:</strong> what you write in the contact form.</li>
            <li><strong>Contributions:</strong> name, email, mobile number if given, amount, and the Razorpay reference. We never receive card or UPI details.</li>
        </ul>

        <h2>Who can see it</h2>
        <ul>
            <li><strong>Everyone:</strong> the name, address, and phone number of registered hospitals.</li>
            <li><strong>Logged-in donors, hospitals, and administrators:</strong> a donor's name, mobile number, blood group, age, city, state, and whether they can donate now, and the hospital, contact person, contact number, and notes of active blood requests.</li>
            <li><strong>Only the person who posted a request and administrators:</strong> the full patient name. Others see part of it.</li>
            <li><strong>Only you and administrators:</strong> a donor's email, address, and donation history.</li>
        </ul>
        <p style="margin-top:8px;">Anyone can register, so do not write anything in a request that you would not want a stranger to read. A case number is enough instead of the patient's name.</p>

        <h2>How we protect it</h2>
        <ul>
            <li>PINs and passwords are stored only in a scrambled (hashed) form. Nobody at BloodLine can read them.</li>
            <li>To stop password guessing and fake accounts, we count attempts for each internet connection. The address is stored only in a scrambled form.</li>
            <li>We use one cookie, which keeps you logged in until you close the browser. There are no advertising or tracking cookies. Our web host may add its own security cookie.</li>
        </ul>

        <h2>Who we share it with</h2>
        <p>We do not sell your information. These services receive only what they need:</p>
        <ul>
            <li><strong>Brevo</strong> receives your name and email address to send login codes.</li>
            <li><strong>Razorpay</strong> receives your name, email, mobile number, and amount when you make a contribution.</li>
            <li>Our <strong>web hosting company</strong> stores the website and its database.</li>
        </ul>

        <h2>Changing or removing your information</h2>
        <ul>
            <li>Donors and hospitals can change their details in their dashboard at any time.</li>
            <li>To have your account or a blood request deleted, <a class="text-link" href="index.php?page=contact">contact us</a>. We first confirm that the request comes from you.</li>
        </ul>

        <h2>Questions</h2>
        <p>Write to <a class="text-link" href="mailto:<?php echo Ui::SUPPORT_EMAIL; ?>"><?php echo Ui::SUPPORT_EMAIL; ?></a>.</p>
        <p class="hint" style="margin-top:20px;">Last updated: 31 December 2026</p>
    </article>
</main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
