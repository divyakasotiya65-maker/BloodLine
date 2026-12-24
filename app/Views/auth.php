<?php
$pageTitle = 'Sign In | BloodLine';
$csrfField = BaseController::csrfField();
$layoutCssVersion = @filemtime(__DIR__ . '/../../assets/css/layout.css') ?: '1';
$passwordToggleVersion = @filemtime(__DIR__ . '/../../assets/js/password-toggle.js') ?: '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#142335">
    <title><?php echo BaseController::e($pageTitle); ?></title>
    <link rel="stylesheet" href="assets/css/layout.css?v=<?php echo BaseController::e($layoutCssVersion); ?>">
    <script src="assets/js/password-toggle.js?v=<?php echo BaseController::e($passwordToggleVersion); ?>" defer></script>
    <style>
        body.auth-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(ellipse at 9% 92%, rgba(200, 16, 46, 0.06), transparent 38%),
                #f4f6f9;
            color: #142335;
        }
        .auth-header {
            width: min(1120px, calc(100% - 40px));
            margin: 0 auto;
            padding: 27px 0 22px;
        }
        .auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        .auth-brand-mark {
            display: grid;
            width: 43px;
            height: 48px;
            place-items: center;
            border-radius: 55% 55% 55% 10%;
            background: #c8102e;
            box-shadow: 0 5px 13px rgba(200, 16, 46, 0.2);
            color: #fff;
            transform: rotate(-45deg);
        }
        .auth-brand-mark svg { transform: rotate(45deg); }
        .auth-brand-name {
            display: block;
            color: #142335;
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -0.5px;
            line-height: 1.1;
        }
        .auth-brand-name span { color: #c8102e; }
        .auth-tagline {
            display: block;
            margin-top: 3px;
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
        }
        .auth-main {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 10px 20px 46px;
        }
        .auth-card {
            display: grid;
            grid-template-columns: minmax(0, 0.94fr) minmax(420px, 1.06fr);
            width: min(980px, 100%);
            min-height: 560px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(20, 35, 53, 0.12);
            animation: authCardIn 0.45s ease-out both;
        }
        .auth-visual {
            position: relative;
            display: flex;
            min-height: 100%;
            align-items: flex-end;
            padding: 40px;
            overflow: hidden;
            background: #142335;
            color: #fff;
        }
        .auth-visual::before {
            position: absolute;
            inset: 0;
            content: "";
            background: linear-gradient(180deg, rgba(20, 35, 53, 0.08) 8%, rgba(20, 35, 53, 0.92) 100%);
            z-index: 1;
        }
        .auth-visual img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }
        .auth-visual-copy {
            position: relative;
            z-index: 2;
        }
        .auth-visual-kicker {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 14px;
            color: #ffd5dd;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.3px;
            text-transform: uppercase;
        }
        .auth-visual-kicker span { color: #ff6d8b; font-size: 17px; }
        .auth-visual h1 {
            max-width: 380px;
            margin-bottom: 10px;
            color: #fff;
            font-size: clamp(30px, 3.4vw, 41px);
            font-weight: 800;
            letter-spacing: -1px;
            line-height: 1.1;
        }
        .auth-visual p {
            max-width: 360px;
            color: rgba(255, 255, 255, 0.84);
            font-size: 14px;
            line-height: 1.75;
        }
        .auth-form-panel {
            align-self: center;
            padding: 42px clamp(28px, 5vw, 54px);
        }
        .auth-eyebrow {
            margin-bottom: 6px;
            color: #c8102e;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.3px;
            text-transform: uppercase;
        }
        .auth-heading {
            margin: 0 0 5px;
            color: #142335;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .auth-subheading {
            margin: 0 0 23px;
            color: #64748b;
            font-size: 13.5px;
            line-height: 1.6;
        }
        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            margin-bottom: 20px;
            padding: 4px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f4f6f9;
        }
        .auth-tab {
            min-height: 40px;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: #64748b;
            cursor: pointer;
            font: inherit;
            font-size: 13.5px;
            font-weight: 700;
            transition: background-color 0.2s ease, box-shadow 0.2s ease, color 0.2s ease;
        }
        .auth-tab[aria-selected="true"] {
            background: #fff;
            color: #142335;
            box-shadow: 0 2px 7px rgba(20, 35, 53, 0.1);
        }
        .auth-role-label {
            display: block;
            margin: 0 0 8px;
            color: #526075;
            font-size: 12px;
            font-weight: 700;
        }
        .auth-role-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 7px;
            margin-bottom: 19px;
        }
        .auth-role {
            min-height: 36px;
            padding: 7px 6px;
            border: 1px solid #dce3eb;
            border-radius: 8px;
            background: #fff;
            color: #526075;
            cursor: pointer;
            font: inherit;
            font-size: 11.5px;
            font-weight: 700;
            transition: border-color 0.2s ease, background-color 0.2s ease, color 0.2s ease;
        }
        .auth-role[aria-pressed="true"] {
            border-color: #c8102e;
            background: #fff5f6;
            color: #a50d27;
        }
        .auth-form { margin: 0; }
        .auth-field { margin-bottom: 15px; }
        .auth-field label {
            display: block;
            margin-bottom: 6px;
            color: #334155;
            font-size: 12.5px;
            font-weight: 700;
        }
        .auth-field input {
            width: 100%;
            min-height: 45px;
            padding: 11px 13px;
            border: 1px solid #d7dee8;
            border-radius: 8px;
            background: #fff;
            color: #142335;
            font: inherit;
            font-size: 13.5px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .auth-field input:focus {
            outline: none;
            border-color: #c8102e;
            box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.1);
        }
        .auth-form-meta {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: -4px 0 16px;
            font-size: 12px;
        }
        .auth-form-meta a, .auth-back-login {
            color: #b20e2a;
            font-weight: 700;
            text-decoration: none;
        }
        .auth-form-meta a:hover, .auth-back-login:hover { text-decoration: underline; }
        .auth-submit {
            width: 100%;
            min-height: 46px;
            border: 0;
            border-radius: 8px;
            background: #c8102e;
            box-shadow: 0 5px 13px rgba(200, 16, 46, 0.18);
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-size: 14px;
            font-weight: 800;
            transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }
        .auth-submit:hover {
            transform: translateY(-1px);
            background: #a90d27;
            box-shadow: 0 7px 16px rgba(200, 16, 46, 0.23);
        }
        .auth-signup-copy {
            margin: 0 0 18px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }
        .auth-signup-options { display: grid; gap: 11px; }
        .auth-signup-option {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 14px;
            border: 1px solid #e0e6ee;
            border-radius: 10px;
            background: #fff;
            color: #142335;
            text-decoration: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
        }
        .auth-signup-option:hover {
            transform: translateY(-1px);
            border-color: #e8a4b0;
            box-shadow: 0 5px 14px rgba(20, 35, 53, 0.08);
        }
        .auth-signup-icon {
            display: grid;
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            place-items: center;
            border-radius: 9px;
            background: #fff1f3;
            color: #c8102e;
        }
        .auth-signup-option strong { display: block; font-size: 13px; }
        .auth-signup-option small { display: block; margin-top: 2px; color: #64748b; font-size: 11.5px; }
        .auth-arrow { margin-left: auto; color: #94a3b8; font-size: 18px; }
        .auth-message {
            margin: 0 0 16px;
            padding: 10px 12px;
            border: 1px solid #f3cfd5;
            border-radius: 8px;
            background: #fff5f6;
            color: #9e0b22;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .auth-footer {
            padding: 0 20px 18px;
            color: #94a3b8;
            font-size: 11px;
            text-align: center;
        }
        .auth-footer-links { display: flex; justify-content: center; gap: 18px; margin-bottom: 8px; font-size: 12.5px; font-weight: 700; }
        .auth-footer-links a { color: #526075; }
        .auth-footer-links a:hover { color: #c8102e; text-decoration: underline; }
        [hidden] { display: none !important; }
        @keyframes authCardIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 780px) {
            .auth-header { padding-top: 21px; }
            .auth-card { grid-template-columns: minmax(0, 1fr); min-height: 0; max-width: 540px; }
            .auth-visual { min-height: 180px; padding: 25px 28px; }
            .auth-visual img { object-position: center 42%; }
            .auth-visual h1 { font-size: 28px; }
            .auth-visual p { max-width: 430px; font-size: 12.5px; }
            .auth-form-panel { padding: 28px; }
        }
        @media (max-width: 460px) {
            .auth-header { width: calc(100% - 32px); padding: 17px 0; }
            .auth-main { padding: 4px 12px 24px; }
            .auth-card { border-radius: 15px; }
            .auth-visual { min-height: 150px; padding: 19px 21px; }
            .auth-visual h1 { margin-bottom: 5px; font-size: 24px; }
            .auth-visual p { font-size: 11.5px; line-height: 1.5; }
            .auth-form-panel { padding: 23px 20px 25px; }
            .auth-heading { font-size: 24px; }
            .auth-role-options { gap: 5px; }
            .auth-role { font-size: 10.5px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body class="auth-page">
    <header class="auth-header">
        <a class="auth-brand" href="index.php" aria-label="BloodLine home">
            <span class="auth-brand-mark" aria-hidden="true">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
            </span>
            <span>
                <span class="auth-brand-name">Blood<span>Line</span></span>
                <span class="auth-tagline">Every Drop Connects a Life</span>
            </span>
        </a>
    </header>

    <main class="auth-main">
        <section class="auth-card" aria-label="BloodLine account access">
            <div class="auth-visual">
                <img src="images/page-portal.jpg" alt="" aria-hidden="true">
                <div class="auth-visual-copy">
                    <div class="auth-visual-kicker"><span aria-hidden="true">♥</span> Give blood. Give hope.</div>
                    <h1>Every drop connects a life.</h1>
                    <p>Join a caring community of donors and hospitals ready to make a difference when it matters most.</p>
                </div>
            </div>

            <div class="auth-form-panel">
                <div class="auth-eyebrow">BloodLine Account</div>
                <h2 class="auth-heading" id="auth-heading">Welcome back</h2>
                <p class="auth-subheading" id="auth-subheading">Sign in to continue to your BloodLine account.</p>

                <?php if ($authNotice !== ''): ?>
                    <div class="auth-message" role="status"><?php echo BaseController::e($authNotice); ?></div>
                <?php endif; ?>

                <div class="auth-tabs" role="tablist" aria-label="Account action">
                    <button class="auth-tab" type="button" role="tab" id="login-tab" aria-selected="true" aria-controls="login-panel">Login</button>
                    <button class="auth-tab" type="button" role="tab" id="signup-tab" aria-selected="false" aria-controls="signup-panel">Sign Up</button>
                </div>

                <div id="login-panel" role="tabpanel" aria-labelledby="login-tab">
                    <span class="auth-role-label">Choose your account type</span>
                    <div class="auth-role-options" role="group" aria-label="Login account type">
                        <button class="auth-role" type="button" data-login-role="donor" aria-pressed="<?php echo $authRole === 'donor' ? 'true' : 'false'; ?>">Donor</button>
                        <button class="auth-role" type="button" data-login-role="hospital" aria-pressed="<?php echo $authRole === 'hospital' ? 'true' : 'false'; ?>">Hospital</button>
                        <button class="auth-role" type="button" data-login-role="admin" aria-pressed="<?php echo $authRole === 'admin' ? 'true' : 'false'; ?>">Admin</button>
                    </div>

                    <form class="auth-form" data-login-form="donor" method="POST" action="index.php?page=portal"<?php echo $authRole === 'donor' ? '' : ' hidden'; ?>>
                        <?php echo $csrfField; ?>
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="auth_entry" value="1">
                        <div class="auth-field">
                            <label for="donor-identifier">Email or Mobile Number</label>
                            <input id="donor-identifier" name="phone" type="text" autocomplete="username" placeholder="Email address or 10-digit mobile number" required>
                        </div>
                        <div class="auth-field">
                            <label for="donor-password">Password</label>
                            <input id="donor-password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                        </div>
                        <div class="auth-form-meta"><a href="index.php?page=setup-pin">Set up your PIN</a><a href="index.php?page=forgot-password">Forgot Password?</a></div>
                        <button class="auth-submit" type="submit">Login to BloodLine</button>
                    </form>

                    <form class="auth-form" data-login-form="hospital" method="POST" action="index.php?page=hospital-login"<?php echo $authRole === 'hospital' ? '' : ' hidden'; ?>>
                        <?php echo $csrfField; ?>
                        <input type="hidden" name="action" value="hospital_login">
                        <input type="hidden" name="auth_entry" value="1">
                        <div class="auth-field">
                            <label for="hospital-email">Hospital Email</label>
                            <input id="hospital-email" name="email" type="email" autocomplete="username" placeholder="name@hospital.org" required>
                        </div>
                        <div class="auth-field">
                            <label for="hospital-password">Password</label>
                            <input id="hospital-password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                        </div>
                        <button class="auth-submit" type="submit">Login to BloodLine</button>
                    </form>

                    <form class="auth-form" data-login-form="admin" method="POST" action="index.php?page=admin"<?php echo $authRole === 'admin' ? '' : ' hidden'; ?>>
                        <?php echo $csrfField; ?>
                        <input type="hidden" name="action" value="admin_login">
                        <input type="hidden" name="auth_entry" value="1">
                        <div class="auth-field">
                            <label for="admin-username">Admin Username</label>
                            <input id="admin-username" name="username" type="text" autocomplete="username" placeholder="Enter admin username" required>
                        </div>
                        <div class="auth-field">
                            <label for="admin-password">Password</label>
                            <input id="admin-password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                        </div>
                        <button class="auth-submit" type="submit">Login to BloodLine</button>
                    </form>
                </div>

                <div id="signup-panel" role="tabpanel" aria-labelledby="signup-tab" hidden>
                    <p class="auth-signup-copy">Choose the account that best describes you. Your registration will use BloodLine's existing secure sign-up process.</p>
                    <div class="auth-signup-options">
                        <a class="auth-signup-option" href="index.php?page=register">
                            <span class="auth-signup-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
                            </span>
                            <span><strong>Register as a Donor</strong><small>Join the voluntary donor community</small></span>
                            <span class="auth-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                        <a class="auth-signup-option" href="index.php?page=hospital-register">
                            <span class="auth-signup-icon" aria-hidden="true">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
                            </span>
                            <span><strong>Register a Hospital</strong><small>Create a hospital account</small></span>
                            <span class="auth-arrow" aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="auth-footer">
        <nav class="auth-footer-links" aria-label="Public pages">
            <a href="index.php?page=hospitals">Verified Hospitals</a>
            <a href="index.php?page=support">Support BloodLine</a>
        </nav>
        BloodLine &middot; Every Drop Connects a Life
    </footer>

    <script>
        (function () {
            var loginTab = document.getElementById('login-tab');
            var signupTab = document.getElementById('signup-tab');
            var loginPanel = document.getElementById('login-panel');
            var signupPanel = document.getElementById('signup-panel');
            var heading = document.getElementById('auth-heading');
            var subheading = document.getElementById('auth-subheading');

            function setTab(tab) {
                var loginSelected = tab === 'login';
                loginTab.setAttribute('aria-selected', loginSelected ? 'true' : 'false');
                signupTab.setAttribute('aria-selected', loginSelected ? 'false' : 'true');
                loginPanel.hidden = !loginSelected;
                signupPanel.hidden = loginSelected;
                heading.textContent = loginSelected ? 'Welcome back' : 'Create your account';
                subheading.textContent = loginSelected
                    ? 'Sign in to continue to your BloodLine account.'
                    : 'Choose how you would like to join BloodLine.';
            }

            loginTab.addEventListener('click', function () { setTab('login'); });
            signupTab.addEventListener('click', function () { setTab('signup'); });

            document.querySelectorAll('[data-login-role]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var role = button.getAttribute('data-login-role');
                    document.querySelectorAll('[data-login-role]').forEach(function (option) {
                        option.setAttribute('aria-pressed', option === button ? 'true' : 'false');
                    });
                    document.querySelectorAll('[data-login-form]').forEach(function (form) {
                        form.hidden = form.getAttribute('data-login-form') !== role;
                    });
                });
            });
        }());
    </script>
</body>
</html>
