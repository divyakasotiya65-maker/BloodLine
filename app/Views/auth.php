<?php
/** The shared login and sign-up page. index.php sets $authNotice and $authRole. */
$pageTitle = 'Login | BloodLine';
$activePage = 'login';
$extraCss = <<<'CSS'
.auth-main { flex: 1; display: grid; place-items: center; padding: 28px 16px; }
.auth-card { display: grid; grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.1fr); width: min(980px, 100%); overflow: hidden; border: 1px solid var(--bl-border); border-radius: 20px; background: var(--bl-surface); box-shadow: 0 24px 70px rgba(20, 35, 53, 0.12); }
.auth-visual { position: relative; display: flex; align-items: flex-end; padding: 36px; background: var(--bl-navy); color: #fff; }
.auth-visual::before { content: ""; position: absolute; inset: 0; z-index: 1; background: linear-gradient(180deg, rgba(20, 35, 53, 0.1) 10%, rgba(20, 35, 53, 0.94) 100%); }
.auth-visual img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.auth-visual-copy { position: relative; z-index: 2; }
.auth-visual h1 { margin-bottom: 10px; color: #fff; font-size: clamp(26px, 3.4vw, 38px); }
.auth-visual p { color: rgba(255, 255, 255, 0.88); }
.auth-panel { padding: 38px clamp(20px, 5vw, 50px); }
.auth-panel h2 { font-size: 26px; }
.auth-tabs, .auth-roles { display: grid; gap: 6px; margin-bottom: 18px; }
.auth-tabs { grid-template-columns: 1fr 1fr; padding: 4px; border-radius: 11px; background: var(--bl-grey-chip); }
.auth-roles { grid-template-columns: repeat(3, 1fr); margin-top: 7px; }
.auth-tabs button, .auth-roles button { min-height: 44px; border: 1px solid transparent; border-radius: 9px; background: transparent; color: var(--bl-muted); font-size: 14.5px; font-weight: 700; cursor: pointer; }
.auth-tabs button[aria-selected="true"] { background: var(--bl-raised); color: var(--bl-heading); box-shadow: 0 2px 7px rgba(20, 35, 53, 0.12); }
.auth-roles button { border-color: var(--bl-border-strong); background: var(--bl-surface); }
.auth-roles button[aria-pressed="true"] { border-color: var(--bl-accent); background: var(--bl-red-soft); color: var(--bl-accent-strong); box-shadow: inset 0 0 0 1px var(--bl-accent); }
.auth-meta { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 4px 14px; margin: -4px 0 16px; font-size: 13.5px; }
.auth-option { display: flex; align-items: center; gap: 14px; padding: 16px; border: 1px solid var(--bl-border); border-radius: 12px; }
.auth-option + .auth-option { margin-top: 12px; }
.auth-option:hover { border-color: var(--bl-accent); background: var(--bl-red-soft); }
.auth-option .icon { color: var(--bl-accent); }
.auth-option strong { display: block; color: var(--bl-heading); }
.auth-option span { color: var(--bl-muted); font-size: 13.5px; }
@media (max-width: 780px) {
    .auth-main { padding: 16px 14px; }
    .auth-card { grid-template-columns: minmax(0, 1fr); max-width: 540px; }
    .auth-visual { min-height: 128px; padding: 18px 20px; }
    .auth-visual h1 { margin: 0; font-size: 23px; }
    .auth-visual p { display: none; }
    .auth-panel { padding: 24px 20px; }
}
CSS;
$formHidden = static fn(string $role): string => $authRole === $role ? '' : ' hidden';
require __DIR__ . '/layouts/header.php';
?>

<main class="auth-main" id="main">
    <section class="auth-card" aria-label="BloodLine account">
        <div class="auth-visual">
            <img src="images/page-portal.jpg" alt="">
            <div class="auth-visual-copy">
                <h1>Every drop connects a life.</h1>
                <p>A free community of voluntary donors and hospitals. Log in to find donors or post an urgent blood request.</p>
            </div>
        </div>

        <div class="auth-panel">
            <h2 id="auth-heading">Welcome back</h2>
            <p class="card-sub" id="auth-subheading">Log in to your BloodLine account.</p>
            <?php echo Ui::alert('error', $authNotice); ?>

            <div class="auth-tabs" role="tablist" aria-label="Login or sign up">
                <button type="button" role="tab" id="login-tab" aria-selected="true" aria-controls="login-panel">Login</button>
                <button type="button" role="tab" id="signup-tab" aria-selected="false" aria-controls="signup-panel">Sign Up</button>
            </div>

            <div id="login-panel" role="tabpanel" aria-labelledby="login-tab">
                <span class="label" id="role-label">I am a</span>
                <div class="auth-roles" role="group" aria-labelledby="role-label">
                    <?php foreach (['donor' => 'Donor', 'hospital' => 'Hospital', 'admin' => 'Admin'] as $role => $label): ?>
                        <button type="button" data-login-role="<?php echo $role; ?>" aria-pressed="<?php echo $authRole === $role ? 'true' : 'false'; ?>"><?php echo $label; ?></button>
                    <?php endforeach; ?>
                </div>

                <form class="form-stack" data-login-form="donor" method="POST" action="index.php?page=portal"<?php echo $formHidden('donor'); ?>>
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="auth_entry" value="1">
                    <div class="field">
                        <label for="donor-identifier">Mobile number or email</label>
                        <input id="donor-identifier" name="phone" type="text" autocomplete="username" placeholder="10-digit mobile number or email" required>
                    </div>
                    <div class="field">
                        <label for="donor-password">PIN / Password</label>
                        <input id="donor-password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="auth-meta">
                        <a class="text-link" href="index.php?page=forgot-password">Forgot PIN / Password?</a>
                        <a class="text-link" href="index.php?page=setup-pin">Set up your PIN</a>
                    </div>
                    <button class="btn btn-red btn-block" type="submit">Login as Donor</button>
                </form>

                <form class="form-stack" data-login-form="hospital" method="POST" action="index.php?page=hospital-login"<?php echo $formHidden('hospital'); ?>>
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="hospital_login">
                    <input type="hidden" name="auth_entry" value="1">
                    <div class="field">
                        <label for="hospital-email">Hospital email</label>
                        <input id="hospital-email" name="email" type="email" autocomplete="username" placeholder="name@hospital.org" required>
                    </div>
                    <div class="field">
                        <label for="hospital-password">Password</label>
                        <input id="hospital-password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="auth-meta"><a class="text-link" href="index.php?page=hospital-forgot-password">Forgot password?</a></div>
                    <button class="btn btn-red btn-block" type="submit">Login as Hospital</button>
                </form>

                <form class="form-stack" data-login-form="admin" method="POST" action="index.php?page=admin"<?php echo $formHidden('admin'); ?>>
                    <?php echo BaseController::csrfField(); ?>
                    <input type="hidden" name="action" value="admin_login">
                    <input type="hidden" name="auth_entry" value="1">
                    <div class="field">
                        <label for="admin-username">Admin username</label>
                        <input id="admin-username" name="username" type="text" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="admin-password">Password</label>
                        <input id="admin-password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-red btn-block" type="submit">Login as Admin</button>
                </form>
            </div>

            <div id="signup-panel" role="tabpanel" aria-labelledby="signup-tab" hidden>
                <a class="auth-option" href="index.php?page=register">
                    <?php echo Ui::icon('user-plus', 26); ?>
                    <div><strong>I want to donate blood</strong><span>Register as a voluntary donor</span></div>
                </a>
                <a class="auth-option" href="index.php?page=hospital-register">
                    <?php echo Ui::icon('hospital', 26); ?>
                    <div><strong>I represent a hospital</strong><span>Register to post blood requests</span></div>
                </a>
                <p class="hint" style="margin-top:16px;">Registration is free. You are logged in as soon as you finish.</p>
            </div>
        </div>
    </section>
</main>

<?php
$extraScripts = <<<'JS'
<script>
(function () {
    var tabs = { login: document.getElementById('login-tab'), signup: document.getElementById('signup-tab') };
    function setTab(name) {
        var isLogin = name === 'login';
        tabs.login.setAttribute('aria-selected', String(isLogin));
        tabs.signup.setAttribute('aria-selected', String(!isLogin));
        document.getElementById('login-panel').hidden = !isLogin;
        document.getElementById('signup-panel').hidden = isLogin;
        document.getElementById('auth-heading').textContent = isLogin ? 'Welcome back' : 'Create your account';
        document.getElementById('auth-subheading').textContent = isLogin ? 'Log in to your BloodLine account.' : 'Choose how you would like to join BloodLine.';
    }
    tabs.login.addEventListener('click', function () { setTab('login'); });
    tabs.signup.addEventListener('click', function () { setTab('signup'); });
    document.querySelectorAll('[data-login-role]').forEach(function (button) {
        button.addEventListener('click', function () {
            document.querySelectorAll('[data-login-role]').forEach(function (option) {
                option.setAttribute('aria-pressed', String(option === button));
            });
            document.querySelectorAll('[data-login-form]').forEach(function (form) {
                form.hidden = form.dataset.loginForm !== button.dataset.loginRole;
            });
        });
    });
}());
</script>
JS;
require __DIR__ . '/layouts/footer.php';
