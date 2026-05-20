document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('confirmModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const confirmBtn = document.getElementById('confirmBtn');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');

    let currentFormToSubmit = null;

    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            currentFormToSubmit = this.closest('form');
            modalTitle.textContent = 'Delete Offer';
            modalMessage.textContent = 'Are you sure you want to completely delete this offer and all associated applications?';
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
