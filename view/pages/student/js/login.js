/**
 * login.js
 * Client-side logic for the login page, including demo helpers and password toggling.
 */

function fillDemo(email, pass) {
    const emailField = document.getElementById('email');
    const passField = document.getElementById('password');
    if (emailField && passField) {
        emailField.value = email;
        passField.value = pass;
        emailField.focus();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const pwToggle = document.getElementById('pwToggle');
    const passwordInput = document.getElementById('password');
    const loginForm = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    const btnText = document.getElementById('btnText');
    const btnSpinner = document.getElementById('btnSpinner');
    const emailInput = document.getElementById('email');

    // Password Toggle
    if (pwToggle && passwordInput) {
        pwToggle.addEventListener('click', function() {
            const isText = passwordInput.type === 'text';
            passwordInput.type = isText ? 'password' : 'text';
            this.style.opacity = isText ? '.4' : '.9';
            this.textContent = isText ? '<i class="bi bi-eye-fill"></i>' : '<i class="bi bi-lock-fill"></i>'; // Optional: change icon
        });
    }

    // Form Submission UI
    if (loginForm && loginBtn && btnText && btnSpinner) {
        loginForm.addEventListener('submit', function() {
            btnText.style.display = 'none';
            btnSpinner.style.display = 'block';
            loginBtn.disabled = true;

            // Safety timeout to re-enable (e.g. if page takes too long or fails)
            setTimeout(() => {
                if (loginBtn.disabled) {
                    btnText.style.display = 'block';
                    btnSpinner.style.display = 'none';
                    loginBtn.disabled = false;
                }
            }, 8000);
        });
    }

    // Initial Focus
    if (emailInput) {
        if (!emailInput.value) {
            emailInput.focus();
        } else if (passwordInput) {
            passwordInput.focus();
        }
    }
});
