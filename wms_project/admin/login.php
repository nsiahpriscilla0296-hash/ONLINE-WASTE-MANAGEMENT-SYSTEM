<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login | WasteTrack</title>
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
      "timeOut": "3000",
      "extendedTimeOut": "1000",
      "newestOnTop": true
    };
  </script>
</head>
<body>

  <div class="login-container">
    <form class="login-form" method="POST" action="">
      <h2>♻️ Admin Portal</h2>
      <p>Administrator Credentials Required</p>

      <input type="text" id="username" name="username" placeholder="Admin Username" required>
      <input type="password" id="password" name="password" placeholder="Admin Password" required>

      <button type="submit" name="login">Login</button>
    </form>
  </div>

  <?php
  session_start();
  
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
      require_once '../includes/db.php';

      $username = trim($_POST['username']);
      $password = $_POST['password'];

      try {
          // Prepare statement with explicit role check
          $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'admin'");
          $stmt->execute([$username]);
          $admin = $stmt->fetch();

          if ($admin) {
              // Compare plain text passwords (for admin only)
              if (password_verify($password, $admin['password'])) {
                  // Set session variables
                  $_SESSION['admin_id'] = $admin['id'];
                  $_SESSION['admin_username'] = $admin['username'];
                  $_SESSION['admin_first_name'] = $admin['first_name'];
                  $_SESSION['admin_last_name'] = $admin['last_name'];
                  $_SESSION['admin_email'] = $admin['email'];
                  $_SESSION['admin_role'] = $admin['role'];
                  $_SESSION['admin_loggedin'] = true;

                  // Show success toast and redirect to admin dashboard
                  echo "<script>
                          $(document).ready(function() {
                            toastr.success('Admin access granted. Welcome, " . addslashes($admin['first_name']) . "');
                            setTimeout(function() {
                              window.location.href = 'admin-dashboard.php';
                            }, 2000);
                          });
                        </script>";
                  exit();
              } else {
                  echo "<script>
                          $(document).ready(function() {
                            toastr.error('Invalid admin credentials');
                          });
                        </script>";
              }
          } else {
              echo "<script>
                      $(document).ready(function() {
                        toastr.error('Administrator account not found');
                      });
                    </script>";
          }
      } catch (PDOException $e) {
          echo "<script>
                  $(document).ready(function() {
                    toastr.error('System error. Please try again later.');
                    console.error('Admin login error: " . addslashes($e->getMessage()) . "');
                  });
                </script>";
      }
  }
  ?>
</body>
</html>