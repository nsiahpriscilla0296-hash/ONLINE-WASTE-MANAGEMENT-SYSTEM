<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resident Sign Up - Waste Management System</title>
  <link rel="stylesheet" href="../assets/css/resident-signup.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/large bin.jpg"/>
  <!-- Add Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
</head>
<body>
  <div class="container">
    <div class="signup-container">
      <h2>Resident Sign Up 🏠</h2>
      <form id="signupForm" method="post">
        <!-- Username Field (New) -->
        <div class="form-group full-width">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="firstName">First Name</label>
            <input type="text" id="firstName" name="firstName" required>
          </div>
          <div class="form-group">
            <label for="lastName">Last Name</label>
            <input type="text" id="lastName" name="lastName" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
          </div>
          <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
          </div>
          <div class="form-group">
            <label for="confirmPassword">Confirm Password</label>
            <input type="password" id="confirmPassword" name="confirmPassword" required>
          </div>
        </div>

        <button type="submit" name="signup">Sign Up</button>
      </form>
    </div>
  </div>

  <!-- Add jQuery and Toastr JS -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

  <?php
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
      // Include database connection
      require_once '../includes/db.php';

      // Get form data
      $username = trim($_POST['username']);
      $firstName = trim($_POST['firstName']);
      $lastName = trim($_POST['lastName']);
      $email = trim($_POST['email']);
      $phone = trim($_POST['phone']);
      $password = $_POST['password'];
      $confirmPassword = $_POST['confirmPassword'];

      // Validate passwords match
      if ($password !== $confirmPassword) {
          echo "<script>toastr.error('Passwords do not match!');</script>";
          exit();
      }

      // Validate password strength
      if (strlen($password) < 8) {
          echo "<script>toastr.error('Password must be at least 8 characters long!');</script>";
          exit();
      }

      // Hash the password
      $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

      try {
          // Check if username or email already exists
          $checkStmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
          $checkStmt->execute([$username, $email]);
          
          if ($checkStmt->rowCount() > 0) {
              echo "<script>toastr.error('Username or email already exists!');</script>";
              exit();
          }

          // Insert new resident
          $stmt = $pdo->prepare("INSERT INTO users (username, first_name, last_name, email, phone, password) 
                                 VALUES (?, ?, ?, ?, ?, ?)");
          $stmt->execute([$username, $firstName, $lastName, $email, $phone, $hashedPassword]);

          if ($stmt->rowCount() > 0) {
              echo "<script>
                      toastr.success('Registration successful! Redirecting to login page...');
                      setTimeout(function() {
                          window.location.href = 'login.php';
                      }, 2000);
                    </script>";
          } else {
              echo "<script>toastr.error('Registration failed. Please try again.');</script>";
          }
      } catch (PDOException $e) {
          echo "<script>toastr.error('Error: " . addslashes($e->getMessage()) . "');</script>";
      }
  }
  ?>
</body>
</html>