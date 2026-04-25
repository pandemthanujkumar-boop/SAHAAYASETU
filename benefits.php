<?php
// ========== pages/benefits.php ==========
require_once 'db.php';

// Check if user is logged in (optional - for personalized recommendations)
$isLoggedIn = isLoggedIn();
$currentUser = null;
$recommendedSchemes = [];

if ($isLoggedIn) {
    $currentUser = getCurrentUser($pdo);
    
    // Get personalized scheme recommendations based on user profile
    if ($currentUser) {
        try {
            $recommendStmt = $pdo->prepare("
                SELECT * FROM schemes 
                WHERE is_active = 1 
                AND (
                    eligibility_criteria LIKE CONCAT('%', ?, '%')
                    OR (category = 'skill' AND ? IN ('Student', 'Unemployed'))
                    OR (category = 'financial' AND annual_income LIKE '%Below%')
                )
                LIMIT 3
            ");
            $recommendStmt->execute([$currentUser['occupation'], $currentUser['occupation']]);
            $recommendedSchemes = $recommendStmt->fetchAll();
        } catch(PDOException $e) {
            // Silently fail
        }
    }
}

// Handle AJAX requests for filtering
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if ($isAjax && isset($_GET['action']) && $_GET['action'] === 'filter') {
    header('Content-Type: application/json');
    
    $category = $_GET['category'] ?? 'all';
    $search = $_GET['search'] ?? '';
    
    try {
        $sql = "SELECT * FROM schemes WHERE is_active = 1";
        $params = [];
        
        if ($category !== 'all') {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        if (!empty($search)) {
            $sql .= " AND (name LIKE ? OR description LIKE ? OR benefits LIKE ? OR eligibility_criteria LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        
        $sql .= " ORDER BY launch_date DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $schemes = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'schemes' => $schemes]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

// Handle scheme application submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_scheme'])) {
    if (!$isLoggedIn) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
    
    $scheme_id = intval($_POST['scheme_id']);
    $scheme_name = $_POST['scheme_name'];
    
    try {
        // Check if already applied
        $checkStmt = $pdo->prepare("SELECT id FROM scheme_applications WHERE user_id = ? AND scheme_id = ?");
        $checkStmt->execute([$_SESSION['user_id'], $scheme_id]);
        
        if ($checkStmt->fetch()) {
            $_SESSION['error'] = "You have already applied for {$scheme_name}";
        } else {
            // Generate application number
            $appNumber = 'APP-' . date('Ymd') . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            
            $insertStmt = $pdo->prepare("
                INSERT INTO scheme_applications (user_id, scheme_id, application_number, status, submitted_date)
                VALUES (?, ?, ?, 'submitted', NOW())
            ");
            $insertStmt->execute([$_SESSION['user_id'], $scheme_id, $appNumber]);
            
            $_SESSION['success'] = "Application submitted successfully for {$scheme_name}. Application ID: {$appNumber}";
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Failed to submit application. Please try again.";
        error_log("Scheme application error: " . $e->getMessage());
    }
    
    header('Location: benefits.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sahaay Setu - Government Schemes & Benefits | Empowering Workers</title>
    <meta name="description" content="Explore 100+ government schemes for workers, artisans, farmers. Check eligibility, benefits, and apply online for PM Vishwakarma, Ayushman Bharat, PMKVY, and more.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <style>
        /* Benefits Page Enhanced Styles */
        :root {
            --scheme-central: #2c7da0;
            --scheme-state: #2a9d8f;
            --scheme-skill: #e9c46a;
            --scheme-financial: #f4a261;
            --scheme-health: #e76f51;
        }

        .benefits-hero {
            background: linear-gradient(135deg, #1e5a7a 0%, #2c7da0 100%);
            color: white;
            padding: 60px 32px;
            text-align: center;
        }
        .benefits-hero h1 { font-size: 2.8rem; margin-bottom: 16px; }
        .benefits-hero h1 i { margin-right: 12px; }
        .benefits-hero p { font-size: 1.2rem; max-width: 700px; margin: 0 auto; opacity: 0.95; }
        
        .search-filter-bar {
            max-width: 1280px;
            margin: -30px auto 40px;
            padding: 0 32px;
            position: relative;
            z-index: 10;
        }
        .filter-container {
            background: white;
            border-radius: 60px;
            padding: 12px 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            align-items: center;
            justify-content: space-between;
        }
        .search-box {
            flex: 2;
            min-width: 200px;
            display: flex;
            align-items: center;
            background: #f8f9fa;
            border-radius: 50px;
            padding: 8px 20px;
        }
        .search-box i { color: #6c757d; margin-right: 10px; }
        .search-box input {
            border: none;
            background: transparent;
            width: 100%;
            padding: 10px 0;
            font-size: 1rem;
            outline: none;
        }
        .filter-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        .filter-btn {
            padding: 8px 24px;
            border-radius: 40px;
            border: none;
            background: #f0f0f0;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-family: inherit;
        }
        .filter-btn.active {
            background: #2c7da0;
            color: white;
        }
        .filter-btn:hover { transform: translateY(-2px); }
        
        .schemes-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px 32px 60px;
        }
        .scheme-detailed-card {
            background: white;
            border-radius: 28px;
            margin-bottom: 32px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid #eef2f6;
        }
        .scheme-detailed-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }
        .scheme-header {
            padding: 28px 32px 20px;
            border-bottom: 1px solid #eef2f6;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
        }
        .scheme-title h2 {
            font-size: 1.8rem;
            margin-bottom: 8px;
            color: #2d3e50;
        }
        .scheme-category-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 40px;
            font-size: 0.8rem;
            font-weight: 700;
        }
        .badge-central { background: #2c7da020; color: #2c7da0; }
        .badge-state { background: #2a9d8f20; color: #2a9d8f; }
        .badge-skill { background: #e9c46a20; color: #b88b1f; }
        .badge-financial { background: #f4a26120; color: #c45c1a; }
        .badge-health { background: #e76f5120; color: #c4451a; }
        
        .scheme-benefits-amount {
            background: linear-gradient(135deg, #f8f9fa, white);
            padding: 8px 20px;
            border-radius: 60px;
            font-weight: 800;
            font-size: 1.3rem;
            color: #2a9d8f;
        }
        .scheme-body {
            padding: 24px 32px;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
        }
        @media (max-width: 768px) {
            .scheme-body { grid-template-columns: 1fr; }
        }
        .scheme-description p { color: #4a5568; line-height: 1.7; margin-bottom: 20px; }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin: 20px 0;
        }
        .info-item {
            background: #f8f9fa;
            padding: 12px 16px;
            border-radius: 16px;
        }
        .info-item i { width: 28px; color: #2c7da0; margin-right: 8px; }
        .info-item strong { display: inline-block; margin-bottom: 4px; }
        .scheme-sidebar {
            background: #f8f9fa;
            border-radius: 20px;
            padding: 20px;
        }
        .apply-btn-large {
            width: 100%;
            background: #2c7da0;
            color: white;
            padding: 14px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 20px;
        }
        .apply-btn-large:hover { background: #1f5e7a; transform: scale(1.02); }
        .deadline-warning {
            background: #fff3cd;
            padding: 12px;
            border-radius: 12px;
            margin-top: 16px;
            font-size: 0.9rem;
        }
        .stats-mini {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #dee2e6;
        }
        .no-results {
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 28px;
        }
        .scheme-footer {
            background: #f1f9fe;
            padding: 24px 32px;
            border-top: 1px solid #e0eef5;
        }
        .scheme-footer a {
            color: #2c7da0;
            text-decoration: none;
            font-weight: 600;
        }
        .loading-spinner {
            text-align: center;
            padding: 60px;
        }
        .alert {
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            max-width: 1280px;
            margin-left: auto;
            margin-right: auto;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        .recommendation-section {
            max-width: 1400px;
            margin: 20px auto 0;
            padding: 0 32px;
        }
        .recommendation-card {
            background: linear-gradient(135deg, #e8f4f8, #ffffff);
            border-radius: 20px;
            padding: 20px 24px;
            margin-bottom: 20px;
            border-left: 4px solid #2c7da0;
        }
    </style>
</head>
<body>
    <div id="navbar-container"></div>

    <!-- Hero Section -->
    <section class="benefits-hero">
        <h1><i class="fas fa-hand-holding-heart"></i> Government Schemes & Benefits</h1>
        <p>Discover 100+ central & state schemes for workers, artisans, farmers, and families. Check eligibility and apply online.</p>
    </section>

    <!-- Display Session Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <!-- Personalized Recommendations for Logged-in Users -->
    <?php if ($isLoggedIn && !empty($recommendedSchemes)): ?>
    <div class="recommendation-section">
        <div class="recommendation-card">
            <i class="fas fa-star" style="color: #f4a261; margin-right: 8px;"></i>
            <strong>Recommended for you based on your profile (<?php echo htmlspecialchars($currentUser['occupation'] ?? 'Worker'); ?>)</strong>
            <div style="margin-top: 10px; display: flex; gap: 15px; flex-wrap: wrap;">
                <?php foreach ($recommendedSchemes as $rec): ?>
                <a href="#scheme-<?php echo $rec['id']; ?>" style="background: #2c7da020; padding: 5px 12px; border-radius: 20px; text-decoration: none; color: #2c7da0; font-size: 0.85rem;">
                    <i class="fas fa-arrow-right"></i> <?php echo htmlspecialchars($rec['name']); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Search & Filter Bar -->
    <div class="search-filter-bar">
        <div class="filter-container">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchScheme" placeholder="Search by scheme name, benefit, or keyword...">
            </div>
            <div class="filter-buttons" id="filterButtons">
                <button class="filter-btn active" data-category="all">All Schemes</button>
                <button class="filter-btn" data-category="central">🇮🇳 Central</button>
                <button class="filter-btn" data-category="state">🏛️ State</button>
                <button class="filter-btn" data-category="financial">💰 Financial</button>
                <button class="filter-btn" data-category="skill">📚 Skill Dev.</button>
                <button class="filter-btn" data-category="health">🏥 Health</button>
                <button class="filter-btn" data-category="pension">👴 Pension</button>
                <button class="filter-btn" data-category="housing">🏠 Housing</button>
                <button class="filter-btn" data-category="education">📖 Education</button>
            </div>
        </div>
    </div>

    <!-- Schemes List Container -->
    <div class="schemes-container" id="schemesContainer">
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-pulse fa-3x" style="color:#2c7da0"></i>
            <p>Loading detailed scheme information...</p>
        </div>
    </div>

    <div id="footer-container"></div>

    <script src="../js/main.js"></script>
    <script src="../js/auth.js"></script>
    <script>
        // PHP variables passed to JavaScript
        const isUserLoggedIn = <?php echo $isLoggedIn ? 'true' : 'false'; ?>;
        const currentUserEmail = <?php echo json_encode($currentUser['email'] ?? ''); ?>;
        
        let currentFilter = "all";
        let currentSearch = "";

        // Function to render schemes from API
        function renderSchemes() {
            const container = document.getElementById('schemesContainer');
            if(!container) return;
            
            container.innerHTML = `<div class="loading-spinner">
                <i class="fas fa-spinner fa-pulse fa-3x" style="color:#2c7da0"></i>
                <p>Loading schemes...</p>
            </div>`;
            
            // Fetch schemes via AJAX
            fetch(`benefits.php?action=filter&category=${currentFilter}&search=${encodeURIComponent(currentSearch)}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if(!data.success || !data.schemes || data.schemes.length === 0) {
                    container.innerHTML = `<div class="no-results">
                        <i class="fas fa-search fa-3x" style="color:#6c757d"></i>
                        <h3>No schemes found</h3>
                        <p>Try adjusting your search or filter criteria</p>
                    </div>`;
                    return;
                }
                
                container.innerHTML = data.schemes.map(scheme => {
                    const categoryDisplay = getCategoryDisplay(scheme.category);
                    const badgeClass = getBadgeClass(scheme.category);
                    const iconClass = getIconClass(scheme.category);
                    
                    return `
                        <div class="scheme-detailed-card" id="scheme-${scheme.id}">
                            <div class="scheme-header">
                                <div class="scheme-title">
                                    <h2><i class="fas ${iconClass}" style="color:#2c7da0; margin-right:12px"></i>${escapeHtml(scheme.name)}</h2>
                                    <span class="scheme-category-badge ${badgeClass}">
                                        <i class="fas ${scheme.category === 'central' ? 'fa-flag' : (scheme.category === 'health' ? 'fa-heartbeat' : 'fa-chart-line')}"></i>
                                        ${categoryDisplay}
                                    </span>
                                </div>
                                <div class="scheme-benefits-amount">
                                    <i class="fas fa-rupee-sign"></i> ${escapeHtml(scheme.financial_assistance || 'Varies')}
                                </div>
                            </div>
                            
                            <div class="scheme-body">
                                <div class="scheme-description">
                                    <p>${escapeHtml(scheme.description).substring(0, 300)}${scheme.description.length > 300 ? '...' : ''}</p>
                                    <div class="info-grid">
                                        <div class="info-item"><i class="fas fa-gift"></i> <strong>Key Benefits:</strong><br>${escapeHtml(scheme.benefits).substring(0, 120)}${scheme.benefits.length > 120 ? '...' : ''}</div>
                                        <div class="info-item"><i class="fas fa-check-circle"></i> <strong>Eligibility:</strong><br>${escapeHtml(scheme.eligibility_criteria).substring(0, 120)}${scheme.eligibility_criteria.length > 120 ? '...' : ''}</div>
                                    </div>
                                </div>
                                
                                <div class="scheme-sidebar">
                                    <form method="POST" action="benefits.php" onsubmit="return handleApply(event, ${scheme.id}, '${escapeHtml(scheme.name).replace(/'/g, "\\'")}')">
                                        <input type="hidden" name="apply_scheme" value="1">
                                        <input type="hidden" name="scheme_id" value="${scheme.id}">
                                        <input type="hidden" name="scheme_name" value="${escapeHtml(scheme.name)}">
                                        <button type="submit" class="apply-btn-large">
                                            <i class="fas fa-pen-alt"></i> Apply Online
                                        </button>
                                    </form>
                                    <div class="info-item" style="margin-bottom:12px">
                                        <i class="fas fa-file-alt"></i> <strong>Documents Required</strong><br>
                                        ${escapeHtml(scheme.documents_required).substring(0, 80)}...
                                    </div>
                                    <div class="deadline-warning">
                                        <i class="fas fa-calendar-alt"></i> <strong>Application Mode:</strong> ${escapeHtml(scheme.application_mode || 'Online/Offline')}
                                    </div>
                                    <div class="stats-mini">
                                        <span><i class="fas fa-users"></i> ${escapeHtml(scheme.beneficiaries_count || 'Information available')}</span>
                                        <span><i class="fas fa-calendar-week"></i> Launched: ${scheme.launch_date || 'N/A'}</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="scheme-footer">
                                <a href="${escapeHtml(scheme.official_website || '#')}" target="_blank"><i class="fas fa-external-link-alt"></i> Official Website</a>
                                &nbsp;&nbsp;|&nbsp;
                                <a href="#" onclick="showFullDetails(${scheme.id}); return false;"><i class="fas fa-info-circle"></i> View Complete Details</a>
                            </div>
                        </div>
                    `;
                }).join('');
            })
            .catch(error => {
                console.error('Error:', error);
                container.innerHTML = `<div class="no-results">
                    <i class="fas fa-exclamation-triangle fa-3x" style="color:#dc2626"></i>
                    <h3>Error Loading Schemes</h3>
                    <p>Please refresh the page or try again later.</p>
                </div>`;
            });
        }
        
        function getCategoryDisplay(category) {
            const categories = {
                'central': 'Central Government',
                'state': 'State Government',
                'financial': 'Financial Scheme',
                'skill': 'Skill Development',
                'health': 'Health Scheme',
                'pension': 'Pension Scheme',
                'housing': 'Housing Scheme',
                'education': 'Education Scheme'
            };
            return categories[category] || 'Government Scheme';
        }
        
        function getBadgeClass(category) {
            const classes = {
                'central': 'badge-central',
                'state': 'badge-state',
                'financial': 'badge-financial',
                'skill': 'badge-skill',
                'health': 'badge-health',
                'pension': 'badge-central',
                'housing': 'badge-central',
                'education': 'badge-skill'
            };
            return classes[category] || 'badge-central';
        }
        
        function getIconClass(category) {
            const icons = {
                'central': 'fa-flag',
                'state': 'fa-building',
                'financial': 'fa-rupee-sign',
                'skill': 'fa-chalkboard-user',
                'health': 'fa-hospital-user',
                'pension': 'fa-user-shield',
                'housing': 'fa-home',
                'education': 'fa-graduation-cap'
            };
            return icons[category] || 'fa-hand-holding-heart';
        }
        
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function handleApply(event, schemeId, schemeName) {
            if (!isUserLoggedIn) {
                event.preventDefault();
                if(confirm('Please login to apply for this scheme. Go to login page?')) {
                    window.location.href = 'login.php';
                }
                return false;
            }
            return true;
        }
        
        function showFullDetails(schemeId) {
            // Fetch full scheme details via AJAX
            fetch(`api/get_scheme.php?id=${schemeId}`)
                .then(response => response.json())
                .then(scheme => {
                    if(scheme) {
                        alert(`📋 ${scheme.name}\n\n━━━━━━━━━━━━━━━━━━━━━━━━━━\n💰 Financial Benefit: ${scheme.financial_assistance || 'Information available'}\n━━━━━━━━━━━━━━━━━━━━━━━━━━\n📝 Full Description:\n${scheme.description}\n━━━━━━━━━━━━━━━━━━━━━━━━━━\n✅ Eligibility:\n${scheme.eligibility_criteria}\n━━━━━━━━━━━━━━━━━━━━━━━━━━\n📄 Documents:\n${scheme.documents_required}\n━━━━━━━━━━━━━━━━━━━━━━━━━━\n🔗 Official Site: ${scheme.official_website || 'Visit official portal'}`);
                    }
                })
                .catch(() => {
                    alert('Unable to fetch scheme details. Please visit the official website for more information.');
                });
        }
        
        // Filter and Search Event Listeners
        document.addEventListener('DOMContentLoaded', function() {
            renderSchemes();
            
            // Load navbar & footer
            fetch('../components/navbar.html')
                .then(res => res.text())
                .then(data => document.getElementById('navbar-container').innerHTML = data)
                .catch(() => document.getElementById('navbar-container').innerHTML = '<nav class="navbar">Sahaay Setu</nav>');
            
            fetch('../components/footer.html')
                .then(res => res.text())
                .then(data => document.getElementById('footer-container').innerHTML = data)
                .catch(() => document.getElementById('footer-container').innerHTML = '<footer>© 2025 Sahaay Setu</footer>');
            
            // Filter buttons
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentFilter = this.getAttribute('data-category');
                    renderSchemes();
                });
            });
            
            // Search input with debounce
            const searchInput = document.getElementById('searchScheme');
            let debounceTimer;
            if(searchInput) {
                searchInput.addEventListener('input', function(e) {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(() => {
                        currentSearch = e.target.value;
                        renderSchemes();
                    }, 500);
                });
            }
        });
    </script>
</body>
</html>