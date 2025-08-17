<?php 
session_start();

// Display logout message if it exists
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
    // Clear the message
    unset($_SESSION['logout_message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Waste Management Booking</title>
  <link rel="stylesheet" href="assets/css/index.css" />
  <link rel="shortcut icon" type="image/jpg" href="assets/images/medium bin.jpg"/>
  <!-- Add Font Awesome for mobile menu icon -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
  <header>
    <div class="logo"> WMS ♻️ </div>
    <nav id="main-nav">
      <a href="index.php">Home</a>
      <a href="about.php">About</a>
      <a href="contact.php">Contact</a>
      <a href="rider/login.php">Rider Login</a>
      <a href="admin/login.php">Admin Login</a>
    </nav>
    <button id="mobile-menu-button" class="mobile-menu-button">
      <i class="fas fa-bars"></i>
    </button>
  </header>

  <main class="hero">
    <div class="hero-content">
      <h1>Online Waste Management System</h1>
      <p>
        Streamline waste management: request dustbins and book trash pickup easily.
      </p>
      <div class="hero-buttons">
        <a href="user/login.php" class="hero-link">Log in</a>
        <a href="user/resident-signup.php" class="hero-link">Sign Up</a>
      </div>
    </div>
  </main>

  <footer>
    <div class="footer-content">
      <span>♻️</span>
      <h2>Waste Management System</h2>
      <h2>&copy; All rights reserved. 2025</h2>
    </div>
  </footer>

  <script src="JS/index.js"></script>
  <script>
    // Mobile menu toggle functionality
    document.getElementById('mobile-menu-button').addEventListener('click', function() {
      const nav = document.getElementById('main-nav');
      nav.style.display = nav.style.display === 'flex' ? 'none' : 'flex';
    });
    
    // Close mobile menu when a link is clicked
    document.querySelectorAll('#main-nav a').forEach(link => {
      link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
          document.getElementById('main-nav').style.display = 'none';
        }
      });
    });
    
    // Adjust menu display on window resize
    window.addEventListener('resize', function() {
      const nav = document.getElementById('main-nav');
      if (window.innerWidth > 768) {
        nav.style.display = 'flex';
      } else {
        nav.style.display = 'none';
      }
    });
  </script>
</body>
</html>