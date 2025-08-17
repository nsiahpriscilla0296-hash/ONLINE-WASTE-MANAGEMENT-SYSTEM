<?php 
session_start();

// Database configuration
require_once 'includes/db.php';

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
    unset($_SESSION['logout_message']);
}

// Process contact form submission
$formErrors = [];
$formSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize inputs
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Validate inputs
    if (empty($name)) {
        $formErrors['name'] = 'Please enter your name';
    } elseif (strlen($name) > 100) {
        $formErrors['name'] = 'Name must be less than 100 characters';
    }

    if (empty($email)) {
        $formErrors['email'] = 'Please enter your email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formErrors['email'] = 'Please enter a valid email address';
    } elseif (strlen($email) > 100) {
        $formErrors['email'] = 'Email must be less than 100 characters';
    }

    if (!empty($phone) && !preg_match('/^[0-9\-\+\s\(\)]{10,20}$/', $phone)) {
        $formErrors['phone'] = 'Please enter a valid phone number';
    }

    if (empty($subject)) {
        $formErrors['subject'] = 'Please enter a subject';
    } elseif (strlen($subject) > 200) {
        $formErrors['subject'] = 'Subject must be less than 200 characters';
    }

    if (empty($message)) {
        $formErrors['message'] = 'Please enter your message';
    }

    // If no errors, proceed with database insertion
    if (empty($formErrors)) {
        try {
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) 
                                  VALUES (:name, :email, :phone, :subject, :message)");
            
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':subject', $subject);
            $stmt->bindParam(':message', $message);
            
            if ($stmt->execute()) {
                $formSuccess = true;
                $_SESSION['form_success'] = 'Thank you! Your message has been sent successfully.';
                // Redirect to prevent form resubmission
                header('Location: contact.php');
                exit();
            }
        } catch (PDOException $e) {
            $formErrors['database'] = 'Sorry, there was an error submitting your message. Please try again later.';
            error_log("Database error: " . $e->getMessage());
        }
    }
}

// Display form success message if it exists
if (isset($_SESSION['form_success'])) {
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
              toastr.success("' . addslashes($_SESSION['form_success']) . '");
            });
          </script>';
    unset($_SESSION['form_success']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
  <title>Contact Us | Waste Management Booking</title>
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
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    /* Main content padding to account for fixed header */
    main {
      padding-top: 80px; /* Adjust based on your header height */
    }
    
    /* Contact page specific styles */
    .contact-section {
      padding: 2rem 1rem;
      background-color: #f5f5f5;
      color: #333;
      min-height: calc(100vh - 200px);
    }
    
    .contact-container {
      max-width: 1200px;
      margin: 0 auto;
    }
    
    .contact-title {
      text-align: center;
      color: #14532d;
      margin-bottom: 1.5rem;
      font-size: clamp(1.8rem, 5vw, 2.5rem);
      padding-top: 10px;
    }
    
    .contact-content {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
      padding: 0 1rem;
    }
    
    .contact-info, .contact-form {
      background: white;
      padding: 1.5rem;
      border-radius: 8px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .contact-info h3, .contact-form h3 {
      color: #14532d;
      margin-bottom: 1.25rem;
      font-size: clamp(1.2rem, 3vw, 1.5rem);
    }
    
    .contact-details {
      margin-bottom: 1.5rem;
    }
    
    .contact-details p {
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: clamp(0.9rem, 2vw, 1rem);
    }
    
    .contact-details svg {
      min-width: 16px;
    }
    
    .form-group {
      margin-bottom: 1.25rem;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 0.5rem;
      color: #555;
      font-weight: 500;
      font-size: clamp(0.9rem, 2vw, 1rem);
    }
    
    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 0.75rem;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-family: inherit;
      font-size: clamp(0.9rem, 2vw, 1rem);
    }
    
    .form-group textarea {
      min-height: 120px;
      resize: vertical;
    }
    
    .error-message {
      color: #dc3545;
      font-size: 0.875rem;
      margin-top: 0.25rem;
    }
    
    .submit-btn {
      background-color: #14532d;
      color: white;
      border: none;
      padding: 0.75rem 1.5rem;
      border-radius: 6px;
      cursor: pointer;
      font-size: 1rem;
      transition: background-color 0.3s ease;
      width: 100%;
    }
    
    .submit-btn:hover {
      background-color: #0e3b1f;
    }
    
    .database-error {
      color: #dc3545;
      text-align: center;
      margin-bottom: 1rem;
      padding: 0 1rem;
    }

    /* Mobile menu styles */
    .mobile-menu-button {
      display: none;
      background: none;
      border: none;
      color: #333;
      font-size: 1.5rem;
      cursor: pointer;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
      header {
        padding: 0.75rem 1rem;
      }
      
      main {
        padding-top: 70px;
      }
      
      nav {
        display: none;
        position: absolute;
        top: 70px;
        left: 0;
        right: 0;
        background: white;
        padding: 1rem;
        flex-direction: column;
        gap: 1rem;
        box-shadow: 0 5px 10px rgba(0,0,0,0.1);
      }
      
      nav.show {
        display: flex;
      }
      
      .mobile-menu-button {
        display: block;
      }
      
      .contact-section {
        padding: 1.5rem 0.5rem;
      }
      
      .contact-content {
        grid-template-columns: 1fr;
        gap: 1.25rem;
      }
      
      .contact-info, .contact-form {
        padding: 1.25rem;
      }
    }

    @media (max-width: 480px) {
      main {
        padding-top: 60px;
      }
      
      .contact-title {
        margin-bottom: 1rem;
      }
      
      .contact-details p, .form-group label {
        font-size: 0.9rem;
      }
      
      .form-group input, .form-group textarea {
        padding: 0.65rem;
      }
    }
  </style>
</head>
<body>
  <header>
    <div class="logo"> WMS ♻️ </div>
    <nav id="main-nav">
      <a href="index.php">Home</a>
      <a href="about.php">About</a>
      <a href="#" class="active">Contact</a>
      <a href="rider/login.php">Rider Login</a>
      <a href="admin/login.php">Admin Login</a>
    </nav>
    <button id="mobile-menu-button" class="mobile-menu-button">
      <i class="fas fa-bars"></i>
    </button>
  </header>

  <main class="contact-section">
    <div class="contact-container">
      <h1 class="contact-title" style="margin-top: 20px;">Contact Us</h1>
      
      <?php if (isset($formErrors['database'])): ?>
        <div class="database-error"><?php echo htmlspecialchars($formErrors['database']); ?></div>
      <?php endif; ?>
      
      <div class="contact-content">
        <div class="contact-info">
          <h3>Get in Touch</h3>
          
          <div class="contact-details">
            <p>
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#14532d" viewBox="0 0 16 16">
                <path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0zm4 8c0 1-1 1-1 1H3s-1 0-1-1 1-4 6-4 6 3 6 4zm-1-.004c-.001-.246-.154-.986-.832-1.664C11.516 10.68 10.289 10 8 10c-2.29 0-3.516.68-4.168 1.332-.678.678-.83 1.418-.832 1.664h10z"/>
              </svg>
              123 Greenway Blvd, Eco City
            </p>
            <p>
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#14532d" viewBox="0 0 16 16">
                <path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V4zm2-1a1 1 0 0 0-1 1v.217l7 4.2 7-4.2V4a1 1 0 0 0-1-1H2zm13 2.383-4.758 2.855L15 11.114v-5.73zm-.034 6.878L9.271 8.82 8 9.583 6.728 8.82l-5.694 3.44A1 1 0 0 0 2 13h12a1 1 0 0 0 .966-.739zM1 11.114l4.758-2.876L1 5.383v5.73z"/>
              </svg>
              info@wastemanagement.com
            </p>
            <p>
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#14532d" viewBox="0 0 16 16">
                <path d="M3.654 1.328a.678.678 0 0 0-1.015-.063L1.605 2.3c-.483.484-.661 1.169-.45 1.77a17.568 17.568 0 0 0 4.168 6.608 17.569 17.569 0 0 0 6.608 4.168c.601.211 1.286.033 1.77-.45l1.034-1.034a.678.678 0 0 0-.063-1.015l-2.307-1.794a.678.678 0 0 0-.58-.122l-2.19.547a1.745 1.745 0 0 1-1.657-.459L5.482 8.062a1.745 1.745 0 0 1-.46-1.657l.548-2.19a.678.678 0 0 0-.122-.58L3.654 1.328zM1.884.511a1.745 1.745 0 0 1 2.612.163L6.29 2.98c.329.423.445.974.315 1.494l-.547 2.19a.678.678 0 0 0 .178.643l2.457 2.457a.678.678 0 0 0 .644.178l2.189-.547a1.745 1.745 0 0 1 1.494.315l2.306 1.794c.829.645.905 1.87.163 2.611l-1.034 1.034c-.74.74-1.846 1.065-2.877.702a18.634 18.634 0 0 1-7.01-4.42 18.634 18.634 0 0 1-4.42-7.009c-.362-1.03-.037-2.137.703-2.877L1.885.511z"/>
              </svg>
              +1 (555) 123-4567
            </p>
          </div>
          
          <h3>Business Hours</h3>
          <p>Monday - Friday: 8:00 AM - 6:00 PM</p>
          <p>Saturday: 9:00 AM - 2:00 PM</p>
          <p>Sunday: Closed</p>
        </div>
        
        <div class="contact-form">
          <h3>Send Us a Message</h3>
          <form action="contact.php" method="POST">
            <div class="form-group">
              <label for="name">Your Name</label>
              <input type="text" id="name" name="name" value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
              <?php if (isset($formErrors['name'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($formErrors['name']); ?></div>
              <?php endif; ?>
            </div>
            
            <div class="form-group">
              <label for="email">Email Address</label>
              <input type="email" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
              <?php if (isset($formErrors['email'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($formErrors['email']); ?></div>
              <?php endif; ?>
            </div>
            
            <div class="form-group">
              <label for="phone">Phone Number (optional)</label>
              <input type="tel" id="phone" name="phone" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
              <?php if (isset($formErrors['phone'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($formErrors['phone']); ?></div>
              <?php endif; ?>
            </div>
            
            <div class="form-group">
              <label for="subject">Subject</label>
              <input type="text" id="subject" name="subject" value="<?php echo isset($subject) ? htmlspecialchars($subject) : ''; ?>" required>
              <?php if (isset($formErrors['subject'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($formErrors['subject']); ?></div>
              <?php endif; ?>
            </div>
            
            <div class="form-group">
              <label for="message">Message</label>
              <textarea id="message" name="message" required><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
              <?php if (isset($formErrors['message'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($formErrors['message']); ?></div>
              <?php endif; ?>
            </div>
            
            <button type="submit" class="submit-btn">Send Message</button>
          </form>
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