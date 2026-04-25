<!-- components/navbar.php -->
<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get current page filename for active link highlighting
$current_page = basename($_SERVER['PHP_SELF']);

// Optional: Get unread notification count (if you have notifications table)
$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/../pages/db.php';
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $unread_count);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
}
?>
<nav class="navbar">
    <div class="container nav-container">
        <div class="logo">
            <i class="fas fa-hands-helping"></i> 
            <a href="../index.php" style="color: white; text-decoration: none;">Sahaay-Setu</a>
        </div>
        <div class="menu-icon" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </div>
        <ul class="nav-links" id="navLinks">
            <li><a href="/SAHAAYSETU/index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">Home</a></li>
            <li><a href="/SAHAAYSETU/benefits.php" class="nav-link <?php echo ($current_page == 'benefits.php') ? 'active' : ''; ?>">Schemes</a></li>
            <li><a href="/SAHAAYSETU/nearby.php" class="nav-link <?php echo ($current_page == 'nearby.php') ? 'active' : ''; ?>">Nearby Services</a></li>
            <li><a href="/SAHAAYSETU/employer.php" class="nav-link <?php echo ($current_page == 'employer.php') ? 'active' : ''; ?>">Employment</a></li>
            <li><a href="/SAHAAYSETU/support.php" class="nav-link <?php echo ($current_page == 'support.php') ? 'active' : ''; ?>">Support</a></li>
            <li id="authNav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div style="display: flex; gap: 0.8rem; align-items: center;">
                        <a href="../pages/dashboard.php" class="nav-link">
                            Dashboard 
                            <?php if ($unread_count > 0): ?>
                                <span class="badge"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="../pages/logout.php" class="btn-logout" style="background: #dc3545; color: white; padding: 0.3rem 1rem; border-radius: 1.5rem; text-decoration: none;">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="../pages/login.php" class="nav-link">Login</a>
                    <a href="/SAHAAYSETU/pages/register.php" class="btn-primary" style="padding: 0.3rem 1rem;">Register</a>
                <?php endif; ?>
            </li>
        </ul>
    </div>
</nav>

<style>
    .navbar {
        background: #2c3e50;
        color: white;
        padding: 0.8rem 0;
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .nav-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
    }
    .logo {
        font-size: 1.5rem;
        font-weight: bold;
    }
    .logo a {
        color: white;
        text-decoration: none;
    }
    .nav-links {
        display: flex;
        list-style: none;
        gap: 1.5rem;
        align-items: center;
        margin: 0;
        padding: 0;
    }
    .nav-link {
        color: #ecf0f1;
        text-decoration: none;
        transition: 0.3s;
        padding: 0.3rem 0;
    }
    .nav-link:hover, .nav-link.active {
        color: #3498db;
        border-bottom: 2px solid #3498db;
    }
    .btn-primary {
        background: #007bff;
        color: white;
        border-radius: 1.5rem;
        text-decoration: none;
    }
    .btn-logout {
        background: #dc3545;
        color: white;
        border-radius: 1.5rem;
        text-decoration: none;
    }
    .btn-primary:hover, .btn-logout:hover {
        opacity: 0.9;
    }
    .menu-icon {
        display: none;
        font-size: 1.5rem;
        cursor: pointer;
    }
    .badge {
        background: #dc3545;
        color: white;
        border-radius: 50%;
        padding: 0.1rem 0.4rem;
        font-size: 0.7rem;
        margin-left: 0.3rem;
    }
    @media (max-width: 768px) {
        .menu-icon {
            display: block;
        }
        .nav-links {
            display: none;
            width: 100%;
            flex-direction: column;
            gap: 1rem;
            padding: 1rem 0;
        }
        .nav-links.show {
            display: flex;
        }
        #authNav {
            width: 100%;
        }
        #authNav div {
            justify-content: space-between;
            width: 100%;
        }
    }
</style>

<script>
    // Mobile menu toggle (pure JS, no jQuery)
    document.addEventListener('DOMContentLoaded', function() {
        const mobileBtn = document.getElementById('mobileMenuBtn');
        const navLinks = document.getElementById('navLinks');
        if (mobileBtn && navLinks) {
            mobileBtn.addEventListener('click', function() {
                navLinks.classList.toggle('show');
            });
        }
    });
</script>