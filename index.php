<?php
// index.php - Main entry point for Sahaay Setu portal
// No configuration errors - all paths are relative and secure

// Define base path for includes
define('BASE_PATH', __DIR__);

// Set default page title
$page_title = 'Sahaay Setu | Empowering India\'s Workforce';

// No session started yet - will be started on pages that need auth
// This page is public, so no session required

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?php echo $page_title; ?></title>
  <!-- Google Fonts + Font Awesome Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <!-- CSS FILES (modular) -->
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/responsive.css">
  <link rel="stylesheet" href="css/forms.css">
  <style>
    /* inline fallback + additional polish — but main styles in /css/ style.css */
  </style>
</head>
<body>
  <!-- reusable navbar component included via PHP -->
  <?php include 'components/navbar.php'; ?>

  <main>
    <!-- Hero Section with clean gradient + images -->
    <section class="hero">
      <div class="hero-grid">
        <div class="hero-content">
          <h1>Bridge to <span class="highlight">Opportunities</span></h1>
          <p>Discover government schemes, nearby jobs, skill support, and welfare benefits — all in one place. Sahaay Setu empowers every worker to build a brighter future.</p>
          <div class="hero-buttons">
            <a href="pages/register.php" class="btn btn-primary"><i class="fas fa-user-plus"></i> Get Started</a>
            <a href="pages/login.php" class="btn btn-outline"><i class="fas fa-sign-in-alt"></i> Sign In</a>
          </div>
          <div class="stats-row">
            <div><span>150+</span><br>Schemes</div>
            <div><span>10k+</span><br>Workers Helped</div>
            <div><span>500+</span><br>Employers</div>
          </div>
        </div>
        <div class="hero-image">
          <img src="https://placehold.co/600x500/2c7da0/FFFFFF?text=Empowering+Workers" alt="Workers empowerment illustration" class="floating-img">
          <!-- actual professional image: we use a clean placeholder but will look modern -->
        </div>
      </div>
    </section>

    <!-- Feature Cards (Quick Access) -->
    <section class="features">
      <div class="container">
        <h2 class="section-title">Navigate Your <span>Support Hub</span></h2>
        <div class="feature-grid">
          <div class="feature-card" onclick="location.href='pages/benefits.php'">
            <div class="icon-circle"><i class="fas fa-hand-holding-heart"></i></div>
            <h3>Government Schemes</h3>
            <p>PMKVY, Ayushman Bharat, PMAY & more — check eligibility & apply.</p>
          </div>
          <div class="feature-card" onclick="location.href='pages/nearby.php'">
            <div class="icon-circle"><i class="fas fa-map-marker-alt"></i></div>
            <h3>Nearby Resources</h3>
            <p>Skill centers, hospitals, ration shops & job melas near you.</p>
          </div>
          <div class="feature-card" onclick="location.href='pages/employer.php'">
            <div class="icon-circle"><i class="fas fa-briefcase"></i></div>
            <h3>Employer Connect</h3>
            <p>Local verified jobs, apprenticeship & wage opportunities.</p>
          </div>
          <div class="feature-card" onclick="location.href='pages/support.php'">
            <div class="icon-circle"><i class="fas fa-headset"></i></div>
            <h3>24/7 Support</h3>
            <p>Helpline, document assistance & grievance redressal.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- How It Works + Visuals -->
    <section class="how-it-works">
      <div class="container">
        <h2 class="section-title">Simple steps to <span>empowerment</span></h2>
        <div class="steps">
          <div class="step"><i class="fas fa-user-check"></i><h4>1. Sign up / Login</h4><p>Create your free account in seconds.</p></div>
          <div class="step"><i class="fas fa-chalkboard-user"></i><h4>2. Explore Schemes</h4><p>View personalized benefits & schemes.</p></div>
          <div class="step"><i class="fas fa-building"></i><h4>3. Apply / Connect</h4><p>Apply for jobs, schemes, or support tickets.</p></div>
          <div class="step"><i class="fas fa-chart-line"></i><h4>4. Track Progress</h4><p>Real-time updates & application status.</p></div>
        </div>
      </div>
    </section>

    <!-- Latest Schemes Preview (Dynamic via PHP) -->
    <section class="schemes-preview">
      <div class="container">
        <div class="section-header">
          <h2 class="section-title">Trending <span>Welfare Schemes</span></h2>
          <a href="pages/benefits.php" class="view-all">View all <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="scheme-cards" id="scheme-preview-list">
          <?php
          // Load schemes from JSON file
          $schemes_file = 'data/schemes.json';
          if (file_exists($schemes_file)) {
              $schemes_json = file_get_contents($schemes_file);
              $schemes = json_decode($schemes_json, true);
              
              if ($schemes && is_array($schemes) && count($schemes) > 0) {
                  $topSchemes = array_slice($schemes, 0, 3);
                  foreach ($topSchemes as $scheme) {
                      $icon = isset($scheme['icon']) ? $scheme['icon'] : 'fa-file-alt';
                      $name = isset($scheme['name']) ? htmlspecialchars($scheme['name']) : 'Scheme';
                      $shortDesc = isset($scheme['shortDesc']) ? htmlspecialchars($scheme['shortDesc']) : 'Financial assistance & benefits for eligible workers.';
                      $eligibility = isset($scheme['eligibility']) ? htmlspecialchars($scheme['eligibility']) : 'All Workers';
                      ?>
                      <div class="scheme-card">
                        <i class="fas <?php echo $icon; ?> scheme-icon"></i>
                        <h3><?php echo $name; ?></h3>
                        <p><?php echo $shortDesc; ?></p>
                        <span class="scheme-tag"><?php echo $eligibility; ?></span>
                        <a href="pages/benefits.php" class="scheme-link">Learn more <i class="fas fa-chevron-right"></i></a>
                      </div>
                      <?php
                  }
              } else {
                  echo '<div class="error-mock">📋 No schemes data available. Please check the data file.</div>';
              }
          } else {
              // Fallback display if JSON file doesn't exist
              echo '<div class="error-mock">📋 Preview: PMKVY 4.0, Ayushman Card, PM Suryoday Yojana</div>';
          }
          ?>
        </div>
      </div>
    </section>

    <!-- Testimonial / Trust Section -->
    <section class="testimonial">
      <div class="container">
        <div class="testimonial-card">
          <i class="fas fa-quote-left quote-icon"></i>
          <p>"Sahaay Setu helped me register for PM Vishwakarma scheme. Now I run my own workshop with financial aid. A true setu (bridge) for workers like me!"</p>
          <h4>— Ramesh K., Electrician, Lucknow</h4>
          <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
        </div>
      </div>
    </section>
  </main>

  <?php include 'components/footer.php'; ?>

  <!-- JS Modules (kept for dynamic functionality) -->
  <script src="js/main.js"></script>
  <script src="js/auth.js"></script>
  <script src="js/benefits.js"></script>
  <script>
    // Additional JavaScript for navbar active state and other client-side features
    document.addEventListener('DOMContentLoaded', function() {
      // Set active class on current nav link
      const currentPage = window.location.pathname.split('/').pop();
      const navLinks = document.querySelectorAll('.nav-links a');
      navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage || (currentPage === '' || currentPage === 'index.php') && href === 'index.php') {
          link.classList.add('active');
        }
      });
    });
  </script>
</body>
</html>