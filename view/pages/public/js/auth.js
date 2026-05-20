document.addEventListener('DOMContentLoaded', () => {
    // Smooth Parallax for mesh balls
    document.addEventListener('mousemove', (e) => {
        const x = (e.clientX / window.innerWidth - 0.5) * 2;
        const y = (e.clientY / window.innerHeight - 0.5) * 2;
        
        const balls = document.querySelectorAll('.mesh-ball');
        balls.forEach((ball, index) => {
            const speed = (index + 1) * 20;
            ball.style.transform = `translate(${x * speed}px, ${y * speed}px)`;
        });
    });

    // Button loading state
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('.btn-auth');
            if (btn) {
                btn.classList.add('loading');
                btn.innerHTML = `
                    <svg class="spinner" viewBox="0 0 50 50" style="width:20px; height:20px; animation: spin 1s linear infinite;">
                        <circle cx="25" cy="25" r="20" fill="none" stroke="currentColor" stroke-width="5" stroke-dasharray="31.4 31.4"></circle>
                    </svg>
                    Processing...
                `;
                btn.style.pointerEvents = 'none';
            }
        });
    });

    // Initialize role fields on register page based on pre-selected role
    const checked = document.querySelector('input[name="role"]:checked');
    if (checked && document.getElementById('register-form')) {
        toggleRoleFields(checked.value);
    }
});

/**
 * Toggle visibility of student vs company fields on register page.
 * Also manages required attributes so hidden fields don't block submission.
 */
function toggleRoleFields(role) {
    const studentFields = document.getElementById('student-fields');
    const companyFields = document.getElementById('company-fields');

    if (!studentFields || !companyFields) return;

    if (role === 'student') {
        studentFields.style.display = 'block';
        companyFields.style.display = 'none';
        // Set required for student fields
        setFieldsRequired(studentFields, true);
        setFieldsRequired(companyFields, false);
    } else {
        studentFields.style.display = 'none';
        companyFields.style.display = 'block';
        // Set required for company fields
        setFieldsRequired(studentFields, false);
        setFieldsRequired(companyFields, true);
    }
}

/**
 * Set or remove required on all inputs/selects within a container
 */
function setFieldsRequired(container, isRequired) {
    const fields = container.querySelectorAll('input, select');
    fields.forEach(f => {
        // Only toggle required on fields that should be required
        // (location is optional for companies)
        if (f.name === 'location') return;
        f.required = isRequired;
    });
}

// Add spin animation to CSS if not present
const style = document.createElement('style');
style.textContent = `
    @keyframes spin { to { transform: rotate(360deg); } }
    .btn-auth.loading { opacity: 0.8; }
`;
document.head.appendChild(style);
