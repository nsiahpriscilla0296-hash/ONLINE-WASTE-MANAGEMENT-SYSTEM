<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login | WasteTrack</title>
  <link rel="stylesheet" href="../assets/css/login.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Toastr JS -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  <script>
    // Configure Toastr
    toastr.options = {
      "closeButton": true,
      "progressBar": true,
      "positionClass": "toast-top-right",
      "timeOut": "3000", // 3 seconds
      "extendedTimeOut": "1000"
    };
  </script>
</head>
<body>

  <div class="login-container">
    <form class="login-form" method="POST" action="">
      <h2>♻️ WMS Login</h2>
      <p>Please enter your credentials</p>

      <input type="text" id="username" name="username" placeholder="Username" required>
      <input type="password" id="password" name="password" placeholder="Password" required>

      <button type="submit" name="login">Login</button>
      <p class="signup-text">Don't have an account? <a href="resident-signup.php">Sign Up</a></p>
    </form>
  </div>

  <?php
  session_start();
  
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
      require_once '../includes/db.php';

      $username = trim($_POST['username']);
      $password = $_POST['password'];

      try {
          $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
          $stmt->execute([$username]);
          $user = $stmt->fetch();

          if ($user && password_verify($password, $user['password'])) {
              // Check if user has the correct role
              if ($user['role'] !== 'user') {
                  echo "<script>
                          $(document).ready(function() {
                            toastr.error('Access denied. Please use the appropriate login portal.');
                          });
                        </script>";
                  exit();
              }

              // Set session variables
              $_SESSION['user_id'] = $user['id'];
              $_SESSION['username'] = $user['username'];
              $_SESSION['first_name'] = $user['first_name'];
              $_SESSION['last_name'] = $user['last_name'];
              $_SESSION['email'] = $user['email'];
              $_SESSION['role'] = $user['role'];
              $_SESSION['loggedin'] = true;

              // Show success toast and then redirect
              echo "<script>
                      $(document).ready(function() {
                        toastr.success('Login successful! Welcome back, " . addslashes($user['first_name']) . "');
                        setTimeout(function() {
                          window.location.href = 'dashboard.php';
                        }, 2000); // Redirect after 2 seconds
                      });
                    </script>";
              exit();
          } else {
              echo "<script>
                      $(document).ready(function() {
                        toastr.error('Invalid username or password');
                      });
                    </script>";
          }
      } catch (PDOException $e) {
          echo "<script>
                  $(document).ready(function() {
                    toastr.error('Error: " . addslashes($e->getMessage()) . "');
                  });
                </script>";
      }
  }
  ?>
</body>
</html>