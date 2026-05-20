document.addEventListener('DOMContentLoaded', function() {
    // 1. Auto-submit form on filter change
    const filterForm = document.getElementById('filter-form');
    const roleFilter = document.getElementById('role-filter');
    const searchInput = document.querySelector('input[name="search"]');

    if (roleFilter) {
        roleFilter.addEventListener('change', () => {
            filterForm.submit();
        });
    }

    // Optional: Delay search auto-submit or just rely on Enter key
    let typingTimer;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(() => {
                filterForm.submit();
            }, 800);
        });
    }

    // 2. Modal Confirmation Logic
    const modal = document.getElementById('confirmModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const confirmBtn = document.getElementById('confirmBtn');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');

    let currentFormToSubmit = null;

    // Attach click events to delete buttons
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            currentFormToSubmit = this.closest('form');
            modalTitle.textContent = 'Delete User';
            modalMessage.textContent = 'Are you sure you want to permanently delete this user? This action cannot be undone.';
            modal.classList.add('active');
        });
    });

    // Attach click events to suspend buttons (optional, to confirm suspension)
    document.querySelectorAll('.suspend-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            currentFormToSubmit = this.closest('form');
            modalTitle.textContent = 'Suspend User';
            modalMessage.textContent = 'Are you sure you want to suspend this user? They will not be able to log in.';
            modal.classList.add('active');
        });
    });

    // Close modal
    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => {
            modal.classList.remove('active');
            currentFormToSubmit = null;
        });
    }

    // Confirm and submit
    if (confirmBtn) {
        confirmBtn.addEventListener('click', () => {
            if (currentFormToSubmit) {
                currentFormToSubmit.submit();
            }
        });
    }

    // 3. Toast auto-dismiss
    const toast = document.getElementById('toast-message');
    if (toast) {
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2000); // 2s auto-dismiss as requested
    }
});
