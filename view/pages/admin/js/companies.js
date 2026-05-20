document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    const roleFilter = document.getElementById('role-filter');

    if (roleFilter) {
        roleFilter.addEventListener('change', () => {
            filterForm.submit();
        });
    }

    const modal = document.getElementById('confirmModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const confirmBtn = document.getElementById('confirmBtn');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');

    let currentFormToSubmit = null;

    document.querySelectorAll('.suspend-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            currentFormToSubmit = this.closest('form');
            modalTitle.textContent = 'Suspend Company';
            modalMessage.textContent = 'Are you sure you want to suspend this company? This will also suspend the owner account.';
            modal.classList.add('active');
        });
    });

    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            modal.classList.remove('active');
            currentFormToSubmit = null;
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', () => {
            if (currentFormToSubmit) {
                currentFormToSubmit.submit();
            }
        });
    }

    const toast = document.getElementById('toast-message');
    if (toast) {
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }
});
