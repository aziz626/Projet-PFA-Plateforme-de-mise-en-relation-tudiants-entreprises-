<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <script>(function(){var t=localStorage.getItem('nextgen_theme')||'original';document.documentElement.setAttribute('data-theme',t);})();</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit My Profile — NextGen</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/modern-navbar.css">
    <style>
        .pe-container {
            max-width: 1000px;
            margin: 112px auto 40px;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 40px;
        }

        @media (max-width: 900px) {
            .pe-container { grid-template-columns: 1fr; }
        }

        /* Sidebar Nav */
        .pe-nav {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 12px;
            height: fit-content;
        }

        .pe-nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.2s ease;
        }

        .pe-nav-link:hover { background: var(--surface2); color: var(--text); }
        .pe-nav-link.active { background: var(--accent-glow); color: var(--accent); }

        /* Main Form */
        .pe-main {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 40px;
        }

        .profile-pic-section {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 40px;
        }

        .pe-avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), #818cf8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 32px;
            font-weight: 800;
        }

        .upload-btn {
            padding: 10px 20px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--surface2);
            color: var(--text);
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .pe-section-title {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 24px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }

        .pe-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        .pe-group { margin-bottom: 24px; }
        .pe-label { display: block; font-weight: 600; font-size: 14px; margin-bottom: 8px; color: var(--text-muted); }
        .pe-input, .pe-textarea {
            width: 100%;
            padding: 12px 16px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text);
            font-family: inherit;
        }

        .pe-input:focus, .pe-textarea:focus { outline: none; border-color: var(--accent); }

        .pe-actions {
            display: flex;
            justify-content: flex-end;
            gap: 16px;
            margin-top: 40px;
            padding-top: 24px;
            border-top: 1px solid var(--border);
        }

        .btn-pe-save {
            padding: 12px 32px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-pe-cancel {
            padding: 12px 24px;
            background: transparent;
            color: var(--text-muted);
            border: none;
            font-weight: 700;
            text-decoration: none;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../shared/magic.css">
</head>
<body>
<?php require_once "components/navbar.php"; ?>

<div class="pe-container">
    <aside class="pe-nav">
        <a href="#" class="pe-nav-link active">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Personal Info
        </a>
        <a href="#" class="pe-nav-link">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            Billing & Payouts
        </a>
        <a href="settings.php" class="pe-nav-link">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Settings
        </a>
    </aside>

    <main class="pe-main">
        <div class="profile-pic-section">
            <div class="pe-avatar-preview">AK</div>
            <div>
                <div style="font-weight: 800; font-size: 18px; margin-bottom: 4px;">Profile Picture</div>
                <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 12px;">Update your photo to stand out to companies.</p>
                <div style="display: flex; gap: 10px;">
                    <button class="upload-btn" style="background: var(--accent); border-color: var(--accent); color: white;">Upload New</button>
                    <button class="upload-btn">Remove</button>
                </div>
            </div>
        </div>

        <h3 class="pe-section-title">Public Identity</h3>
        <div class="pe-form-row">
            <div class="pe-group">
                <label class="pe-label">First Name</label>
                <input type="text" class="pe-input" value="Ahmed">
            </div>
            <div class="pe-group">
                <label class="pe-label">Last Name</label>
                <input type="text" class="pe-input" value="Khalil">
            </div>
        </div>
        <div class="pe-group">
            <label class="pe-label">Professional Headline</label>
            <input type="text" class="pe-input" placeholder="e.g. Master Student in Applied AI & Robotics">
        </div>
        <div class="pe-group">
            <label class="pe-label">Bio / Professional Summary</label>
            <textarea class="pe-textarea" rows="6" placeholder="Describe your background, skills, and goals…"></textarea>
        </div>

        <h3 class="pe-section-title" style="margin-top: 40px;">Contact Details</h3>
        <div class="pe-form-row">
            <div class="pe-group">
                <label class="pe-label">Email Address</label>
                <input type="email" class="pe-input" value="ahmed.khalil@example.com">
            </div>
            <div class="pe-group">
                <label class="pe-label">Phone Number</label>
                <input type="text" class="pe-input" value="+216 22 123 456">
            </div>
        </div>

        <div class="pe-actions">
            <a href="profile.php" class="btn-pe-cancel">Cancel</a>
            <button class="btn-pe-save" onclick="saveProfile()">Save All Changes</button>
        </div>
    </main>
</div>


<script>
    function saveProfile() {
        alert('Changes saved successfully!');
        window.location.href = 'profile.php';
    }
</script>
<div id="footer-placeholder"></div>


<script src="js/student-core.js"></script>
<script src="js/components.js"></script>
<script src="js/modern-navbar.js"></script>

    <script src="../shared/magic.js"></script>
</body>
</html>









