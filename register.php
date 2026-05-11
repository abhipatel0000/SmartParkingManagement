<?php
require_once __DIR__ . '/config/helpers.php';


if (!empty($_SESSION['user_id'])) {
    redirect($_SESSION['role'] === 'admin'
        ? '/Smart Parking Management System/admin/dashboard.php'
        : '/Smart Parking Management System/user/dashboard.php');
}

$error = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Register — Smart Parking</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/style.css" />
    <link rel="stylesheet" href="/Smart Parking Management System/assets/css/auth.css" />
</head>

<body class="auth-page">
    <div class="auth-wrapper">
        <div class="auth-brand">
            <div class="brand-content">
                <div class="brand-icon">
                    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="64" height="64" rx="16" fill="url(#brand-grad2)" />
                        <path d="M20 44V22h14c5.523 0 10 4.477 10 10s-4.477 10-10 10H20z" stroke="#fff" stroke-width="3"
                            stroke-linejoin="round" />
                        <path d="M20 32h14" stroke="#fff" stroke-width="3" stroke-linecap="round" />
                        <defs>
                            <linearGradient id="brand-grad2" x1="0" y1="0" x2="64" y2="64"
                                gradientUnits="userSpaceOnUse">
                                <stop stop-color="#6366F1" />
                                <stop offset="1" stop-color="#8B5CF6" />
                            </linearGradient>
                        </defs>
                    </svg>
                </div>
                <h1 class="brand-title">Smart Parking</h1>
                <p class="brand-subtitle">Join thousands of drivers who never stress about parking</p>
                <div class="brand-features">
                    <div class="feature-item"><span class="feature-dot"></span>Find & book slots instantly</div>
                    <div class="feature-item"><span class="feature-dot"></span>Track your vehicle in real-time</div>
                    <div class="feature-item"><span class="feature-dot"></span>Pay securely online or offline</div>
                </div>
            </div>
        </div>

        <div class="auth-form-panel">
            <div class="auth-form-box">
                <div class="auth-header">
                    <h2>Create Account</h2>
                    <p>Register to start booking parking slots</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <?= sanitize($error) ?>
                    </div>
                <?php endif; ?>

                <form id="registerForm" action="/Smart Parking Management System/auth/register_process.php"
                    method="POST" novalidate>
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"
                                    clip-rule="evenodd" />
                            </svg>
                            <input type="text" id="name" name="name" class="form-input" placeholder="John Doe"
                                required />
                        </div>
                        <span class="form-error" id="nameError"></span>
                    </div>

                    <div class="form-group">
                        <label for="reg-email" class="form-label">Email Address</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                                <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                            </svg>
                            <input type="email" id="reg-email" name="email" class="form-input"
                                placeholder="you@example.com" required />
                        </div>
                        <span class="form-error" id="regEmailError"></span>
                    </div>

                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path
                                    d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" />
                            </svg>
                            <input type="tel" id="phone" name="phone" class="form-input" placeholder="9876543210" />
                        </div>
                        <span class="form-error" id="phoneError"></span>
                    </div>

                    <div class="form-group">
                        <label for="reg-password" class="form-label">Password</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"
                                    clip-rule="evenodd" />
                            </svg>
                            <input type="password" id="reg-password" name="password" class="form-input"
                                placeholder="Min 8 characters" required />
                            <button type="button" class="toggle-password" onclick="togglePass(this)">
                                <svg viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 12a2 2 0 100-4 2 2 0 000 4z" />
                                    <path fill-rule="evenodd"
                                        d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                        <span class="form-error" id="regPasswordError"></span>
                    </div>

                    <div class="form-group">
                        <label for="confirm-password" class="form-label">Confirm Password</label>
                        <div class="input-wrapper">
                            <svg class="input-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"
                                    clip-rule="evenodd" />
                            </svg>
                            <input type="password" id="confirm-password" name="confirm_password" class="form-input"
                                placeholder="Repeat password" required />
                        </div>
                        <span class="form-error" id="confirmPassError"></span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full" id="registerBtn">
                        <span class="btn-text">Create Account</span>
                        <span class="btn-loader" style="display:none"></span>
                    </button>
                </form>

                <div class="auth-divider"><span>or</span></div>
                <div class="auth-footer">
                    <p>Already have an account? <a href="/Smart Parking Management System/login.php">Sign in</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePass(btn) {
            const input = btn.closest('.input-wrapper').querySelector('input');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        document.getElementById('registerForm').addEventListener('submit', function (e) {
            let valid = true;
            const fields = {
                name: { el: document.getElementById('name'), err: 'nameError' },
                email: { el: document.getElementById('reg-email'), err: 'regEmailError' },
                phone: { el: document.getElementById('phone'), err: 'phoneError' },
                password: { el: document.getElementById('reg-password'), err: 'regPasswordError' },
                confirm: { el: document.getElementById('confirm-password'), err: 'confirmPassError' }
            };

            Object.values(fields).forEach(f => document.getElementById(f.err).textContent = '');

            if (fields.name.el.value.trim().length < 2) {
                document.getElementById('nameError').textContent = 'Name must be at least 2 characters.'; valid = false;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(fields.email.el.value)) {
                document.getElementById('regEmailError').textContent = 'Enter a valid email.'; valid = false;
            }
            if (fields.phone.el.value && !/^\d{10}$/.test(fields.phone.el.value)) {
                document.getElementById('phoneError').textContent = 'Phone must be 10 digits.'; valid = false;
            }
            if (fields.password.el.value.length < 8) {
                document.getElementById('regPasswordError').textContent = 'Password min 8 characters.'; valid = false;
            }
            if (fields.password.el.value !== fields.confirm.el.value) {
                document.getElementById('confirmPassError').textContent = 'Passwords do not match.'; valid = false;
            }
            if (!valid) { e.preventDefault(); return; }

            const btn = document.getElementById('registerBtn');
            btn.querySelector('.btn-text').style.display = 'none';
            btn.querySelector('.btn-loader').style.display = 'inline-block';
            btn.disabled = true;
        });
    </script>
    <script src="/Smart Parking Management System/assets/js/main.js"></script>
</body>

</html>