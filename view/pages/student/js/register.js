/**
 * register.js
 * Client-side logic for the registration page, including password strength and validation.
 */

function togglePw(id, btn) {
    const pw = document.getElementById(id);
    if (!pw) return;
    const s = pw.type === 'text';
    pw.type = s ? 'password' : 'text';
    btn.style.opacity = s ? '.4' : '.9';
    btn.textContent = s ? '<i class="bi bi-eye-fill"></i>' : '<i class="bi bi-lock-fill"></i>';
}

document.addEventListener('DOMContentLoaded', () => {
    const pw1 = document.getElementById('pw1');
    const pw2 = document.getElementById('pw2');
    const pwFill = document.getElementById('pwFill');
    const pwHint = document.getElementById('pwHint');
    const matchHint = document.getElementById('matchHint');
    const regForm = document.getElementById('regForm');

    function checkMatch() {
        if (!pw2 || !pw2.value) { 
            if (matchHint) matchHint.textContent = ''; 
            return; 
        }
        if (pw1.value === pw2.value) {
            matchHint.textContent = '✓ Passwords match';
            matchHint.style.color = '#10b981';
        } else {
            matchHint.textContent = '✕ Passwords do not match';
            matchHint.style.color = '#ef4444';
        }
    }

    if (pw1) {
        pw1.addEventListener('input', () => {
            const v = pw1.value;
            let strength = 0;
            if (v.length >= 8) strength++;
            if (/[A-Z]/.test(v)) strength++;
            if (/[0-9]/.test(v)) strength++;
            if (/[^A-Za-z0-9]/.test(v)) strength++;

            const colors = ['#ef4444', '#f59e0b', '#10b981', '#6382fa'];
            const labels = ['Weak', 'Fair', 'Good', 'Strong'];
            const w = [25, 50, 75, 100];

            if (pwFill) {
                pwFill.style.width = v.length ? w[strength - 1] + '%' : '0';
                pwFill.style.background = v.length ? colors[strength - 1] : '';
            }
            if (pwHint) {
                pwHint.textContent = v.length ? labels[strength - 1] : '';
                pwHint.style.color = v.length ? colors[strength - 1] : 'var(--muted)';
            }
            checkMatch();
        });
    }

    if (pw2) {
        pw2.addEventListener('input', checkMatch);
    }
});
