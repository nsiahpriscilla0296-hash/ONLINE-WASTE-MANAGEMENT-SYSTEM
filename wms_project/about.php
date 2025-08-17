<?php 
session_start();

if (isset($_SESSION['logout_message'])) {
    echo '<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
          <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
          <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
          <script>
            $(document).ready(function() {
              toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: "toast-top-right",
                timeOut: 5000
              };
              toastr.success("' . addslashes($_SESSION['logout_message']) . '");
            });
          </script>';
    unset($_SESSION['logout_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>About Us | Waste Management Booking</title>
  <link rel="stylesheet" href="assets/css/index.css" />
  <link rel="shortcut icon" type="image/jpg" href="assets/images/medium bin.jpg"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    /* Header adjustment for mobile */
    header {
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1000;
      background: white;
    }
    
    /* Main content padding to account for fixed header */
    main {
      padding-top: 80px; /* Adjust based on your header height */
    }
    
    .about-section {
      padding: 2rem 1rem;
      background-color: #f5f5f5;
      color: #333;
      min-height: calc(100vh - 200px);
    }
    
    .about-container {
      max-width: 1200px;
      margin: 0 auto;
    }
    
    .about-title {
      text-align: center;
      color: #14532d;
      margin-bottom: 2rem;
      font-size: clamp(1.8rem, 5vw, 2.5rem);
      padding-top: 20px; /* Extra space for mobile */
    }
    
    .about-content {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
      padding: 0 1rem;
    }
    
    .about-card {
      background: white;
      padding: 1.5rem;
      border-radius: 8px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .about-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
    }
    
    .about-card h3 {
      color: #14532d;
      margin-bottom: 1rem;
      font-size: clamp(1.2rem, 3vw, 1.5rem);
    }
    
    .about-card p {
      line-height: 1.6;
      color: #555;
      font-size: clamp(0.9rem, 2vw, 1rem);
    }
    
    .mission-vision {
      grid-column: 1 / -1;
      text-align: center;
      padding: 2rem;
    }

    @media (max-width: 768px) {
      header {
        padding: 0.5rem 1rem;
      }
      
      main {
        padding-top: 70px; /* Reduced for mobile */
      }
      
      .about-section {
        padding: 1.5rem 0.5rem;
      }
      
      .about-content {
        grid-template-columns: 1fr;
        gap: 1.5rem;
      }
      
      .mission-vision {
        padding: 1.5rem;
      }
      
      .about-card {
        padding: 1.25rem;
      }
    }

    @media (max-width: 480px) {
      main {
        padding-top: 60px; /* Further reduced for small mobile */
      }
      
      .about-title {
        padding-top: 10px;
        margin-bottom: 1.5rem;
      }
      
      .mission-vision {
        padding: 1rem;
      }
    }
  </style>
</head>
<body>
  <header>
    <div class="logo"> WMS ♻️ </div>
    <nav id="main-nav">
      <a href="index.php">Home</a>
      <a href="about.php" class="active">About</a>
      <a href="contact.php">Contact</a>
      <a href="rider/login.php">Rider Login</a>
      <a href="admin/login.php">Admin Login</a>
    </nav>
    <button id="mobile-menu-button" class="mobile-menu-button">
      <i class="fas fa-bars"></i>
    </button>
  </header>

  <main class="about-section">
    <div class="about-container">
      <h1 class="about-title" style="margin-top: 20px;">About Waste Management System</h1>
      
      <div class="about-content">
        <div class="mission-vision about-card">
          <h3>Our Mission & Vision</h3>
          <p>To revolutionize urban waste management through digital innovation, creating cleaner, more sustainable communities while providing convenient services for residents and efficient operations for service providers.</p>
        </div>
        
        <div class="about-card">
          <h3>What We Do</h3>
          <p>We provide a digital platform that connects residents with waste management services. Our system allows for easy scheduling of trash pickups, bin requests, and efficient routing for collection teams.</p>
        </div>
        
        <div class="about-card">
          <h3>Our Technology</h3>
          <p>Using modern web technologies and optimized routing algorithms, we ensure that waste collection is as efficient as possible, reducing fuel consumption and environmental impact while improving service quality.</p>
        </div>
        
        <div class="about-card">
          <h3>Community Impact</h3>
          <p>Since our launch, we've helped divert thousands of tons of waste from landfills through proper collection and recycling initiatives, while making urban living cleaner and more pleasant for residents.</p>
        </div>
      </div>
    </div>
  </main>

  <footer>
    <span>♻️</span>
    <h2>Waste Management System </h2>
    <h2> &copy; All rights reserved. 2025</h2>
  </footer>

  <script>
    // Mobile menu functionality
    const mobileMenuButton = document.getElementById('mobile-menu-button');
    const mainNav = document.getElementById('main-nav');
    
    // Initialize menu state
    function initMenu() {
      if (window.innerWidth <= 768) {
        mainNav.style.display = 'none';
      } else {
        mainNav.style.display = 'flex';
      }
    }
    
    // Toggle menu
    mobileMenuButton.addEventListener('click', function() {
      if (mainNav.style.display === 'none' || mainNav.style.display === '') {
        mainNav.style.display = 'flex';
      } else {
        mainNav.style.display = 'none';
      }
    });
    
    // Close menu when clicking a link (mobile only)
    document.querySelectorAll('#main-nav a').forEach(link => {
      link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
          mainNav.style.display = 'none';
        }
      });
    });
    
    // Handle window resize
    window.addEventListener('resize', initMenu);
    
    // Initialize on load
    document.addEventListener('DOMContentLoaded', initMenu);
  </script>
</body>
</html>