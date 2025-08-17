<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rider Login | WasteTrack</title>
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
      <h2>♻️ Rider Portal</h2>
      <p>Rider Credentials Required</p>

      <input type="text" id="username" name="username" placeholder="Rider Username" required>
      <input type="password" id="password" name="password" placeholder="Rider Password" required>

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
          // Prepare statement with explicit role check for rider
          $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = 'rider'");
          $stmt->execute([$username]);
          $rider = $stmt->fetch();

          if ($rider) {
              // Compare passwords (consider using password_verify if hashed)
              if (password_verify($password, $rider['password'])) {
                  // Set rider-specific session variables
                  $_SESSION['rider_id'] = $rider['id'];
                  $_SESSION['rider_username'] = $rider['username'];
                  $_SESSION['rider_first_name'] = $rider['first_name'];
                  $_SESSION['rider_last_name'] = $rider['last_name'];
                  $_SESSION['rider_email'] = $rider['email'];
                  $_SESSION['rider_phone'] = $rider['phone']; // Added phone if needed
                  $_SESSION['rider_role'] = $rider['role'];
                  $_SESSION['rider_loggedin'] = true;

                  // Show success toast and redirect to rider dashboard
                  echo "<script>
                          $(document).ready(function() {
                            toastr.success('Rider login successful! Welcome, " . addslashes($rider['first_name']) . "');
                            setTimeout(function() {
                              window.location.href = 'dashboard.php';
                            }, 2000);
                          });
                        </script>";
                  exit();
              } else {
                  echo "<script>
                          $(document).ready(function() {
                            toastr.error('Invalid rider credentials');
                          });
                        </script>";
              }
          } else {
              echo "<script>
                      $(document).ready(function() {
                        toastr.error('Rider account not found');
                      });
                    </script>";
          }
      } catch (PDOException $e) {
          echo "<script>
                  $(document).ready(function() {
                    toastr.error('System error. Please try again later.');
                    console.error('Rider login error: " . addslashes($e->getMessage()) . "');
                  });
                </script>";
      }
  }
  ?>
</body>
</html>