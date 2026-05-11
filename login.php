<?php
require_once __DIR__ . '/config/helpers.php';


$error = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login — Smart Parking</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/auth.css" />
</head>

<body class="auth-page">
    <div class="auth-wrapper">
        <!-- Left panel -->
        <div class="auth-brand">
            <div class="brand-content">
                <div class="brand-icon">
                    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="64" height="64" rx="16" fill="url(#brand-grad)" />
                        <path d="M20 44V22h14c5.523 0 10 4.477 10 10s-4.477 10-10 10H20z" stroke="#fff" stroke-width="3"
                            stroke-linejoin="round" />
                        <path d="M20 32h14" stroke="#fff" stroke-width="3" stroke-linecap="round" />
                        <defs>
                            <linearGradient id="brand-grad" x1="0" y1="0" x2="64" y2="64"
                                gradientUnits="userSpaceOnUse">
                                <stop stop-color="#6366F1" />
                                <stop offset="1" stop-color="#8B5CF6" />
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <h1 class="brand-title">Smart Parking</h1>
                <p class="brand-subtitle">Intelligent Parking Management System</p>
                <div class="brand-features">
                    <div class="feature-item"><span class="feature-dot"></span>Real-time slot availability</div>
                    <div class="feature-item"><span class="feature-dot"></span>Instant booking & confirmation</div>
                    <div class="feature-item"><span class="feature-dot"></span>Automated billing & payments</div>
                </div>
            </div>
        </div>

        <!-- Right panel -->
        <div class="auth-form-panel">
            <div class="auth-form-box">
                <div class="auth-header">
                    <h2>Welcome Back</h2>
                    <p>Sign in to your account to continue</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error" id="auth-alert">
                        <svg viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd" />
                        </svg>
                        <?= sanitize($error) ?>
                    </div>
                <?php endif; ?>

                <form id="loginForm" action="/Smart Parking Management System/auth/login_process.php" method="POST"
                    novalidate>
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                                <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                            </svg>
                            <input type="email" id="email" name="email" class="form-input" placeholder="you@example.com"
                                required autocomplete="email" />
                        </div>
                        <span class="form-error" id="emailError"></span>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"
                                    clip-rule="evenodd" />
                            </svg>
                            <input type="password" id="password" name="password" class="form-input"
                                placeholder="••••••••" required autocomplete="current-password" />
                            <button type="button" class="toggle-password" onclick="togglePass(this)">
                                <svg viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                                    <path fill-rule="evenodd"
                                        d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                        <span class="form-error" id="passwordError"></span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="loginBtn">
                        <span class="btn-text">Sign In</span>
                        <span class="btn-loader" style="display:none"></span>
                    </button>
                </form>

                <div class="auth-divider"><span>or</span></div>
                <div class="auth-footer">
                    <p>Don't have an account? <a href="/Smart Parking Management System/register.php">Create one</a></p>
                </div>

                <div class="auth-demo-info">
                    <strong>Demo Credentials</strong>
                    <p>Admin: admin@parking.com / Admin@123</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePass(btn) {
            const input = btn.closest('.input-wrapper').querySelector('input');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        document.getElementById('loginForm').addEventListener('submit', function (e) {
            let valid = true;
            const email = document.getElementById('email');
            const password = document.getElementById('password');

            document.getElementById('emailError').textContent = '';
            document.getElementById('passwordError').textContent = '';

            if (!email.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
                document.getElementById('emailError').textContent = 'Enter a valid email address.';
                valid = false;
            }
            if (password.value.length < 6) {
                document.getElementById('passwordError').textContent = 'Password must be at least 6 characters.';
                valid = false;
            }
            if (!valid) { e.preventDefault(); return; }

            const btn = document.getElementById('loginBtn');
            btn.querySelector('.btn-text').style.display = 'none';
            btn.querySelector('.btn-loader').style.display = 'inline-block';
            btn.disabled = true;
        });
    </script>
    <script src="/Smart Parking Management System/assets/js/main.js"></script>
</body>

</html>

<!-- For Login : http://localhost/Smart%20Parking%20Management%20System/login.php -->