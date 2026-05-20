document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filter-form');
    const statusFilter = document.getElementById('status-filter');

    if (statusFilter) {
        statusFilter.addEventListener('change', () => {
            filterForm.submit();
        });
    }

    const modal = document.getElementById('rejectModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const confirmBtn = document.getElementById('confirmBtn');
    const rejectReason = document.getElementById('rejectReason');

    let currentFormToSubmit = null;
    let isRejecting = false;

    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            // Fallback for delete: since we only have one modal now, we can adapt it or just submit
            if(confirm('Etes-vous sûr de vouloir supprimer ce cours ?')) {
                this.closest('form').submit();
            }
        });
    });

    document.querySelectorAll('.reject-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            currentFormToSubmit = this.closest('form');
            isRejecting = true;
            if(rejectReason) rejectReason.value = '';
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
                if (isRejecting && rejectReason) {
                    const reasonInput = currentFormToSubmit.querySelector('.reason-input');
                    if (reasonInput) {
                        reasonInput.value = rejectReason.value.trim() || 'Non conforme';
                    }
                }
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
