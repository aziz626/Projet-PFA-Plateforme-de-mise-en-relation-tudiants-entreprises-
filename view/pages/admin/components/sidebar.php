<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

.admin-sidebar {
    font-family: 'Inter', sans-serif;
    position: fixed;
    top: 0;
    left: 0;
    width: 260px;
    height: 100vh;
    background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
    color: white;
    display: flex;
    flex-direction: column;
    z-index: 1000;
    box-shadow: 4px 0 24px rgba(0,0,0,0.1);
}
.admin-sidebar .brand {
    padding: 24px 20px;
    font-size: 1.7rem;
    font-weight: 800;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.05);
    background: linear-gradient(90deg, #60a5fa, #818cf8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    letter-spacing: 0.5px;
}
.admin-sidebar nav {
    flex: 1;
    padding: 24px 0;
    overflow-y: auto;
}
.admin-sidebar nav a {
    display: flex;
    align-items: center;
    padding: 14px 24px;
    color: #94a3b8;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.95rem;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border-left: 3px solid transparent;
}
.admin-sidebar nav a:hover {
    color: #f8fafc;
    background: rgba(255, 255, 255, 0.03);
    border-left-color: rgba(99, 102, 241, 0.5);
    transform: translateX(4px);
}
.admin-sidebar nav a.active {
    color: #ffffff;
    background: linear-gradient(90deg, rgba(99, 102, 241, 0.15) 0%, rgba(99, 102, 241, 0) 100%);
    border-left-color: #6366f1;
}
.admin-sidebar nav a i {
    margin-right: 16px;
    width: 20px;
    font-size: 1.1rem;
    text-align: center;
    transition: transform 0.3s ease;
}
.admin-sidebar nav a:hover i {
    transform: scale(1.1);
    color: #818cf8;
}
.admin-sidebar nav a.active i {
    color: #818cf8;
}
.admin-sidebar .user-info {
    padding: 20px;
    background: rgba(15, 23, 42, 0.5);
    border-top: 1px solid rgba(255,255,255,0.05);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.admin-sidebar .user-info .avatar {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #6366f1, #4f46e5);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
}
.admin-sidebar .user-info .details {
    flex: 1;
    margin-left: 12px;
}
.admin-sidebar .user-info .details .name {
    font-size: 0.95rem;
    font-weight: 600;
    color: #f8fafc;
}
.admin-sidebar .user-info .details .role {
    font-size: 0.75rem;
    color: #64748b;
    margin-top: 2px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.admin-sidebar .user-info .logout {
    color: #64748b;
    text-decoration: none;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    transition: all 0.2s;
}
.admin-sidebar .user-info .logout:hover {
    color: #ef4444;
    background: rgba(239, 68, 68, 0.1);
}
.nav-section-label {
    font-size: 0.7rem;
    color: #334155;
    padding: 16px 24px 6px;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    font-weight: 700;
}
.nav-badge {
    background: #ef4444;
    color: white;
    border-radius: 99px;
    font-size: 0.7rem;
    padding: 2px 7px;
    margin-left: auto;
    font-weight: 600;
}
</style>
<div class="admin-sidebar">
    <div class="brand">NextGen Admin</div>
    <nav>
        <a href="dashboard.php" class="nav-link" data-page="dashboard"><i class="fas fa-chart-line"></i> Dashboard</a>
        
        <div class="nav-section-label" style="color: #64748b;">MANAGEMENT</div>
        <a href="users.php" class="nav-link" data-page="users">
            <i class="fas fa-users"></i> Users
            <?php if(isset($users) && count($users) > 0) echo '<span class="nav-badge">'.count($users).'</span>'; ?>
        </a>
        <a href="companies.php" class="nav-link" data-page="companies">
            <i class="fas fa-building"></i> Companies
            <?php if(isset($companies) && count($companies) > 0) echo '<span class="nav-badge">'.count($companies).'</span>'; ?>
        </a>
        
        <div class="nav-section-label" style="color: #64748b;">CONTENT</div>
        <a href="offers.php" class="nav-link" data-page="offers">
            <i class="fas fa-briefcase"></i> Offers
            <?php if(isset($offers) && count($offers) > 0) echo '<span class="nav-badge">'.count($offers).'</span>'; ?>
        </a>
        <a href="courses.php" class="nav-link" data-page="courses">
            <i class="fas fa-graduation-cap"></i> Courses
            <?php if(isset($courses) && count($courses) > 0) echo '<span class="nav-badge">'.count($courses).'</span>'; ?>
        </a>
        <a href="activity_logs.php" class="nav-link" data-page="activity_logs"><i class="fas fa-history"></i> Activity Logs</a>
    </nav>
    <div class="user-info">
        <div class="avatar"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?></div>
        <div class="details">
            <div class="name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></div>
            <div class="role">Administrator</div>
        </div>
        <a href="../public/logout.php" class="logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Highlight active link based on URL
    const currentPage = window.location.pathname.split('/').pop().replace('.php', '') || 'dashboard';
    
    // Check $_GET['page'] from URL
    const urlParams = new URLSearchParams(window.location.search);
    const getPage = urlParams.get('page');
    
    const activePage = getPage || currentPage;

    document.querySelectorAll('.admin-sidebar .nav-link').forEach(link => {
        if (link.dataset.page === activePage || link.getAttribute('href') === activePage + '.php' || (activePage.includes('_detail') && link.dataset.page === activePage.split('_')[0] + 's')) {
            link.classList.add('active');
        }
    });
});
</script>
