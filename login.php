<?php
session_start();
session_unset();
session_destroy();


session_start();

// Map roles to their homepage (falls back to stdhomepage.php if file doesn't exist)
function resolveLandingPage($role)
{
    $rolePages = [
        'STUDENT'            => 'stdhomepage.php',
        'DRIVER'             => 'driverhomepage.php',
        'TRANSPORT_VERIFIER' => 'verifierhomepage.php',
        'ADMIN'              => 'adminhomepage.php',
    ];

    $page = $rolePages[$role] ?? 'stdhomepage.php';
    return is_file(__DIR__ . '/' . $page) ? $page : 'stdhomepage.php';
}

// If already logged in, go straight to their homepage
if (!empty($_SESSION['account_id'])) {
    $existingRole = strtoupper(trim($_SESSION['active_role'] ?? $_SESSION['role'] ?? 'STUDENT'));
    header('Location: ' . resolveLandingPage($existingRole));
    exit;
}

$loginIdValue = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginIdValue = strtoupper(trim($_POST['login_id'] ?? ''));
    $password     = $_POST['password'] ?? '';

    if ($loginIdValue === '' || $password === '') {
        $errorMessage = 'Please enter both your Login ID and password.';
    } else {
        ob_start();
        require_once __DIR__ . '/dbconn.php';
        ob_end_clean();

        // Look up account and role using login_id from account_roles
        $stmt = $conn->prepare(
            'SELECT a.account_id, a.full_name, a.password, a.account_status, ar.login_id, r.role_name,
                    dp.verification_status
             FROM account_roles ar
             INNER JOIN accounts a ON ar.account_id = a.account_id
             INNER JOIN roles r ON ar.role_id = r.role_id
             LEFT JOIN driver_profiles dp ON a.account_id = dp.account_id
             WHERE ar.login_id = ?
             LIMIT 1'
        );
        $stmt->bind_param('s', $loginIdValue);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$account || $password !== $account['password']) {
            $errorMessage = 'Invalid Login ID or password.';
        } elseif (strtoupper($account['account_status']) !== 'ACTIVE') {
            $status = strtoupper($account['account_status']);
            $errorMessage = $status === 'SUSPENDED'
                ? 'Your account is currently suspended. Please contact the administrator.'
                : 'Your account is deactivated. Please contact the administrator.';
        } elseif (
            strtoupper(trim($account['role_name'])) === 'DRIVER'
            && strtoupper(trim($account['verification_status'] ?? '')) !== 'APPROVED'
        ) {
            $errorMessage = 'Your driver account has not been approved yet. Please check back later.';
        } else {
            $activeRole = strtoupper(trim($account['role_name']));

            $_SESSION['account_id']  = (int) $account['account_id'];
            $_SESSION['login_id']    = $account['login_id'];
            $_SESSION['full_name']   = $account['full_name'];
            $_SESSION['active_role'] = $activeRole;
            $_SESSION['role']        = $activeRole;

            header('Location: ' . resolveLandingPage($activeRole));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — APU GreenCommute</title>
    <style>
        :root {
            --bg-page: #0F172A;
            --bg-card: #264653;
            --bg-input: rgba(15, 23, 42, 0.42);
            --bg-input-focus: rgba(15, 23, 42, 0.62);
            --border-input: rgba(250, 247, 242, 0.2);
            --border-focus: #52B788;
            --text-primary: #FAF7F2;
            --text-muted: rgba(250, 247, 242, 0.78);
            --text-placeholder: rgba(250, 247, 242, 0.48);
            --accent: #2D6A4F;
            --accent-hover: #40916C;
            --error-bg: rgba(239, 68, 68, 0.16);
            --error-border: rgba(248, 113, 113, 0.5);
            --error-text: #FECACA;
            --radius-lg: 16px;
            --radius-md: 10px;
            --shadow-card: 0 18px 40px rgba(0, 0, 0, 0.38);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background-color: var(--bg-page);
            color: var(--text-primary);
            font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
        }

        .login-card {
            background-color: var(--bg-card);
            border-radius: var(--radius-lg);
            padding: 32px 26px 28px;
            box-shadow: var(--shadow-card);
            border: 1px solid rgba(250, 247, 242, 0.1);
        }

        .logo-container {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 22px;
        }

        .logo-img {
            display: block;
            width: 100%;
            max-width: 320px;
            height: auto;
            border-radius: 10px;
        }

        .login-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .login-title {
            margin: 0 0 6px;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .login-subtitle {
            margin: 0;
            font-size: 0.92rem;
            color: var(--text-muted);
        }

        .alert {
            border-radius: var(--radius-md);
            padding: 11px 14px;
            margin-bottom: 18px;
            font-size: 0.88rem;
            line-height: 1.4;
        }

        .alert-error {
            background-color: var(--error-bg);
            border: 1px solid var(--error-border);
            color: var(--error-text);
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            margin-bottom: 7px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .input-wrapper {
            position: relative;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
            font-size: 0.96rem;
            font-family: inherit;
            color: var(--text-primary);
            background-color: var(--bg-input);
            border: 1px solid var(--border-input);
            border-radius: var(--radius-md);
            outline: none;
            transition: border-color 0.18s ease, background-color 0.18s ease, box-shadow 0.18s ease;
        }

        .form-control::placeholder {
            color: var(--text-placeholder);
        }

        .form-control:focus {
            background-color: var(--bg-input-focus);
            border-color: var(--border-focus);
            box-shadow: 0 0 0 3px rgba(82, 183, 136, 0.22);
        }

        .form-control.is-invalid {
            border-color: #F87171;
        }

        .password-input {
            padding-right: 46px;
        }

        .toggle-password {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            padding: 0;
            background: transparent;
            border: 0;
            border-radius: 8px;
            color: var(--text-muted);
            cursor: pointer;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .toggle-password:hover,
        .toggle-password:focus-visible {
            color: var(--text-primary);
            background-color: rgba(250, 247, 242, 0.1);
            outline: none;
        }

        .field-error {
            display: none;
            margin: 6px 0 0;
            font-size: 0.8rem;
            color: var(--error-text);
        }

        .field-error.visible {
            display: block;
        }

        .btn-submit {
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 6px;
            padding: 13px 16px;
            font-size: 0.98rem;
            font-weight: 600;
            font-family: inherit;
            color: #FFFFFF;
            background-color: var(--accent);
            border: 0;
            border-radius: var(--radius-md);
            cursor: pointer;
            transition: background-color 0.18s ease, transform 0.12s ease, opacity 0.18s ease;
        }

        .btn-submit:hover {
            background-color: var(--accent-hover);
        }

        .btn-submit:active {
            transform: translateY(1px);
        }

        .btn-submit:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(82, 183, 136, 0.35);
        }

        .btn-submit:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #FFFFFF;
            border-radius: 50%;
            animation: spin 0.75s linear infinite;
        }

        .btn-submit.is-loading .spinner {
            display: inline-block;
        }

        .login-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid rgba(250, 247, 242, 0.12);
            text-align: center;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (min-width: 480px) {
            .login-card {
                padding: 36px 34px 30px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .form-control,
            .toggle-password,
            .btn-submit {
                transition: none;
            }

            .spinner {
                animation: none;
            }
        }
    </style>
</head>
<body>
    <main class="login-wrapper">
        <section class="login-card" aria-labelledby="loginHeading">
            <div class="logo-container">
                <img
                    src="images/logo.png"
                    alt="APU GreenCommute Logo"
                    class="logo-img"
                >
            </div>

            <header class="login-header">
                <h1 id="loginHeading" class="login-title">Sign In</h1>
                <p class="login-subtitle">Enter your Login ID and password to continue</p>
            </header>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-error" role="alert" id="serverError">
                    <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="login.php" novalidate>
                <div class="form-group">
                    <label for="login_id" class="form-label">Login ID</label>
                    <input
                        type="text"
                        id="login_id"
                        name="login_id"
                        class="form-control"
                        placeholder="e.g. ST001, DR001, AD001, TR001"
                        autocomplete="username"
                        value="<?php echo htmlspecialchars($loginIdValue, ENT_QUOTES, 'UTF-8'); ?>"
                        required
                        autofocus
                    >
                    <p id="loginIdError" class="field-error" aria-live="polite"></p>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control password-input"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        <button
                            type="button"
                            id="togglePassword"
                            class="toggle-password"
                            aria-label="Show password"
                            aria-controls="password"
                            aria-pressed="false"
                        >
                            <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                    <p id="passwordError" class="field-error" aria-live="polite"></p>
                </div>

                <button type="submit" id="submitBtn" class="btn-submit">
                    <span class="spinner" aria-hidden="true"></span>
                    <span id="submitLabel">Sign In</span>
                </button>
            </form>

            <footer class="login-footer">
                APU GreenCommute &middot; A Sustainable Transit Platform
            </footer>
        </section>
    </main>

    <script>
        (function () {
            'use strict';

            const form = document.getElementById('loginForm');
            const loginIdInput = document.getElementById('login_id');
            const passwordInput = document.getElementById('password');
            const loginIdError = document.getElementById('loginIdError');
            const passwordError = document.getElementById('passwordError');
            const togglePassword = document.getElementById('togglePassword');
            const eyeIcon = document.getElementById('eyeIcon');
            const submitBtn = document.getElementById('submitBtn');
            const submitLabel = document.getElementById('submitLabel');

            const EYE_OPEN_SVG =
                '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>' +
                '<circle cx="12" cy="12" r="3"></circle>';
            const EYE_OFF_SVG =
                '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>' +
                '<path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>' +
                '<path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>' +
                '<line x1="1" y1="1" x2="23" y2="23"></line>';

            function setFieldError(input, errorEl, message) {
                if (message) {
                    input.classList.add('is-invalid');
                    input.setAttribute('aria-invalid', 'true');
                    errorEl.textContent = message;
                    errorEl.classList.add('visible');
                } else {
                    input.classList.remove('is-invalid');
                    input.removeAttribute('aria-invalid');
                    errorEl.textContent = '';
                    errorEl.classList.remove('visible');
                }
            }

            if (togglePassword && passwordInput && eyeIcon) {
                togglePassword.addEventListener('click', function () {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    togglePassword.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                    togglePassword.setAttribute('aria-pressed', String(isHidden));
                    eyeIcon.innerHTML = isHidden ? EYE_OFF_SVG : EYE_OPEN_SVG;
                });
            }

            loginIdInput.addEventListener('input', function () {
                if (loginIdInput.classList.contains('is-invalid')) {
                    setFieldError(loginIdInput, loginIdError, '');
                }
            });

            passwordInput.addEventListener('input', function () {
                if (passwordInput.classList.contains('is-invalid')) {
                    setFieldError(passwordInput, passwordError, '');
                }
            });

            form.addEventListener('submit', function (event) {
                const loginIdVal = loginIdInput.value.trim();
                const passwordVal = passwordInput.value;
                let hasError = false;

                if (!loginIdVal) {
                    setFieldError(loginIdInput, loginIdError, 'Please enter your Login ID.');
                    hasError = true;
                } else {
                    setFieldError(loginIdInput, loginIdError, '');
                }

                if (!passwordVal) {
                    setFieldError(passwordInput, passwordError, 'Please enter your password.');
                    hasError = true;
                } else {
                    setFieldError(passwordInput, passwordError, '');
                }

                if (hasError) {
                    event.preventDefault();
                    if (loginIdInput.classList.contains('is-invalid')) {
                        loginIdInput.focus();
                    } else {
                        passwordInput.focus();
                    }
                    return;
                }

                submitBtn.disabled = true;
                submitBtn.classList.add('is-loading');
                submitLabel.textContent = 'Signing in...';
            });
        })();
    </script>
</body>
</html>
