<!-- ========== components/sidebar.html ========== -->
<div class="sidebar" style="background: white; border-radius: 20px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 1px solid #eef2f6;">
    <div style="text-align: center; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid #eef2f6;">
        <i class="fas fa-user-circle" style="font-size: 60px; color: #2c7da0;"></i>
        <h4 style="margin-top: 10px;" id="sidebar-user-name">Welcome!</h4>
    </div>
    
    <nav style="display: flex; flex-direction: column; gap: 8px;">
        <a href="../pages/dashboard.php" style="padding: 12px 16px; border-radius: 12px; text-decoration: none; color: #2d3e50; display: flex; align-items: center; gap: 12px; transition: all 0.3s;">
            <i class="fas fa-tachometer-alt" style="width: 24px;"></i>
            <span>Dashboard</span>
        </a>
        <a href="../pages/profile.php" style="padding: 12px 16px; border-radius: 12px; text-decoration: none; color: #2d3e50; display: flex; align-items: center; gap: 12px; transition: all 0.3s;">
            <i class="fas fa-user" style="width: 24px;"></i>
            <span>My Profile</span>
        </a>
        <a href="../pages/benefits.php" style="padding: 12px 16px; border-radius: 12px; text-decoration: none; color: #2d3e50; display: flex; align-items: center; gap: 12px; transition: all 0.3s;">
            <i class="fas fa-hand-holding-heart" style="width: 24px;"></i>
            <span>Schemes & Benefits</span>
        </a>
        <a href="../pages/employer.php" style="padding: 12px 16px; border-radius: 12px; text-decoration: none; color: #2d3e50; display: flex; align-items: center; gap: 12px; transition: all 0.3s;">
            <i class="fas fa-briefcase" style="width: 24px;"></i>
            <span>Find Jobs</span>
        </a>
        <a href="../pages/nearby.html" style="padding: 12px 16px; border-radius: 12px; text-decoration: none; color: #2d3e50; display: flex; align-items: center; gap: 12px; transition: all 0.3s;">
            <i class="fas fa-map-marker-alt" style="width: 24px;"></i>
            <span>Nearby Resources</span>
        </a>
        <a href="../pages/support.php" style="padding: 12px 16px; border-radius: 12px; text-decoration: none; color: #2d3e50; display: flex; align-items: center; gap: 12px; transition: all 0.3s;">
            <i class="fas fa-headset" style="width: 24px;"></i>
            <span>Support</span>
        </a>
    </nav>
    
    <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #eef2f6;">
        <a href="logout.php" style="padding: 12px 16px; border-radius: 12px; text-decoration: none; color: #dc2626; display: flex; align-items: center; gap: 12px; transition: all 0.3s;">
            <i class="fas fa-sign-out-alt" style="width: 24px;"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<script>
    // Update sidebar with user name
    const sessionUser = localStorage.getItem('sahaay_session');
    if(sessionUser) {
        const user = JSON.parse(sessionUser);
        const userNameSpan = document.getElementById('sidebar-user-name');
        if(userNameSpan) userNameSpan.innerText = user.name || 'User';
    }
    
    // Highlight active link
    const currentPath = window.location.pathname;
    document.querySelectorAll('.sidebar a').forEach(link => {
        if(link.getAttribute('href') && currentPath.includes(link.getAttribute('href').replace('../pages/', ''))) {
            link.style.backgroundColor = '#e3f2fd';
            link.style.color = '#2c7da0';
            link.style.fontWeight = '600';
        }
    });
</script>