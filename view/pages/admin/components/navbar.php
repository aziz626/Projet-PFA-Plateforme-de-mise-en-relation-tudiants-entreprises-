<style>
.admin-navbar {
    height: 76px;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 40px;
    border-bottom: 1px solid rgba(226, 232, 240, 0.8);
    position: sticky;
    top: 0;
    z-index: 999;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.01);
}
.admin-navbar .page-title {
    font-size: 1.4rem;
    font-weight: 700;
    color: #0f172a;
    text-transform: capitalize;
    letter-spacing: -0.025em;
}
.admin-navbar .nav-actions {
    display: flex;
    align-items: center;
    gap: 24px;
}
.admin-navbar .search-bar {
    position: relative;
}
.admin-navbar .search-bar input {
    padding: 10px 16px 10px 40px;
    border: 1px solid #e2e8f0;
    border-radius: 9999px;
    outline: none;
    background: rgba(248, 250, 252, 0.8);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    font-size: 0.95rem;
    width: 250px;
}
.admin-navbar .search-bar input:focus {
    border-color: #6366f1;
    background: white;
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
    width: 300px;
}
.admin-navbar .search-bar i {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    transition: color 0.3s;
}
.admin-navbar .search-bar input:focus + i {
    color: #6366f1;
}
.admin-navbar .notification-bell {
    position: relative;
    color: #64748b;
    cursor: pointer;
    font-size: 1.25rem;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 0.2s;
    background: #f8fafc;
    border: 1px solid #f1f5f9;
}
.admin-navbar .notification-bell:hover {
    background: white;
    color: #4f46e5;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    transform: translateY(-1px);
}
.admin-navbar .notification-bell .badge {
    position: absolute;
    top: -2px;
    right: -2px;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    color: white;
    font-size: 0.65rem;
    padding: 2px 6px;
    border-radius: 10px;
    font-weight: 700;
    box-shadow: 0 2px 4px rgba(239, 68, 68, 0.3);
    border: 2px solid white;
}
.admin-navbar .admin-name {
    font-weight: 600;
    color: #334155;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 12px;
}
.admin-navbar .admin-name::before {
    content: '';
    display: block;
    width: 1px;
    height: 24px;
    background: #e2e8f0;
    margin-right: 4px;
}
.admin-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #6366f1, #4f46e5);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
    box-shadow: 0 2px 4px rgba(79, 70, 229, 0.3);
}
</style>
<div class="admin-navbar">
    <div class="page-title">
        <?= htmlspecialchars($page_title ?? 'Dashboard') ?>
    </div>
    <div class="nav-actions">
        <form action="" method="GET" class="search-bar" id="navbar-search-form">
            <i class="fas fa-search"></i>
            <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
        </form>
        <div class="notification-bell">
            <i class="fas fa-bell"></i>
            <span class="badge" style="display:none;">0</span>
        </div>
        <div class="admin-name">
            <div class="admin-avatar"><?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?></div>
            <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchForm = document.getElementById('navbar-search-form');
    if (searchForm) {
        searchForm.action = window.location.pathname;
    }
});
</script>
