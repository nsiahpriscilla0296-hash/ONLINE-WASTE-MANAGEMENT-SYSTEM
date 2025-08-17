<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

// Include database connection
require_once '../includes/db.php';

// Initialize variables
$error = '';
$success = '';
$userData = [];

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, username, email, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$userData) {
        $error = "User not found!";
    }
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize inputs
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Validate inputs
    if (empty($first_name) || empty($last_name) || empty($username) || empty($email)) {
        $error = "Please fill in all required fields!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format!";
    } elseif (!empty($password) && $password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        try {
            // Check if username or email already exists (excluding current user)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() > 0) {
                $error = "Username or email already exists!";
            } else {
                // Update user data
                if (!empty($password)) {
                    // Update with password change
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, phone = ?, password = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$first_name, $last_name, $username, $email, $phone, $hashed_password, $_SESSION['user_id']]);
                } else {
                    // Update without password change
                    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, phone = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$first_name, $last_name, $username, $email, $phone, $_SESSION['user_id']]);
                }
                
                // Update session variables
                $_SESSION['first_name'] = $first_name;
                $_SESSION['username'] = $username;
                
                $success = "Profile updated successfully!";
                
                // Refresh user data
                $stmt = $pdo->prepare("SELECT id, first_name, last_name, username, email, phone FROM users WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Account | WMS</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <style>
    /* Custom styles to match admin dashboard */
    body {
      font-size: 14px;
    }
    .sidebar {
      width: 220px;
    }
    h1 {
      font-size: 1.8rem;
      margin-bottom: 1.5rem;
    }
    h2 {
      font-size: 1.4rem;
      margin-bottom: 1rem;
    }
    h5 {
      font-size: 1.1rem;
    }
    .card {
      font-size: 0.9rem;
      border: none;
      box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
    }
    .card-body {
      padding: 1.25rem;
    }
    
    /* Profile page specific styles */
    .profile-header {
      background-color: #2e7d32;
      color: white;
      padding: 15px 20px;
      margin-bottom: 0;
    }
    .profile-card {
      border-radius: 8px;
      overflow: hidden;
      margin-bottom: 2rem;
    }
    .form-label {
      font-weight: 500;
      color: #2e7d32;
      margin-bottom: 0.5rem;
    }
    .btn-update {
      background-color: #2e7d32;
      border: none;
      padding: 0.5rem 1.5rem;
      font-weight: 500;
    }
    .btn-update:hover {
      background-color: #256428;
    }
    .form-group-spacing {
      margin-bottom: 1.25rem;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Resident</h2>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="requestbin.php">Request Bin</a></li>
      <li><a href="pickup.php">Schedule Pickup</a></li>
      <li><a href="complaints.php">Submit Complaint</a></li>
      <li><a href="profile.php" class="active">Manage Account</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Manage Your Account</h1>
    <p class="text-muted">Update your personal information and password</p>

    <div class="row justify-content-center">
      <div class="col-lg-8">
        <div class="card profile-card">
          <div class="profile-header">
            <h5 class="mb-0">Profile Information</h5>
          </div>
          <div class="card-body">
            <form method="POST" action="profile.php">
              <div class="row form-group-spacing">
                <div class="col-md-6">
                  <label for="first_name" class="form-label">First Name</label>
                  <input type="text" class="form-control" id="first_name" name="first_name" 
                         value="<?php echo htmlspecialchars($userData['first_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-6">
                  <label for="last_name" class="form-label">Last Name</label>
                  <input type="text" class="form-control" id="last_name" name="last_name" 
                         value="<?php echo htmlspecialchars($userData['last_name'] ?? ''); ?>" required>
                </div>
              </div>
              
              <div class="form-group-spacing">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username" 
                       value="<?php echo htmlspecialchars($userData['username'] ?? ''); ?>" required>
              </div>
              
              <div class="form-group-spacing">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?php echo htmlspecialchars($userData['email'] ?? ''); ?>" required>
              </div>
              
              <div class="form-group-spacing">
                <label for="phone" class="form-label">Phone Number</label>
                <input type="tel" class="form-control" id="phone" name="phone" 
                       value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>">
              </div>
              
              <div class="form-group-spacing">
                <label for="password" class="form-label">New Password (leave blank to keep current)</label>
                <input type="password" class="form-control" id="password" name="password">
              </div>
              
              <div class="form-group-spacing">
                <label for="confirm_password" class="form-label">Confirm New Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
              </div>
              
              <div class="d-grid mt-3">
                <button type="submit" class="btn btn-update text-white">Update Profile</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS Bundle with Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <!-- Toastr JS -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  
  <script>
    $(document).ready(function() {
      // Toastr options
      toastr.options = {
        "closeButton": true,
        "debug": false,
        "newestOnTop": true,
        "progressBar": true,
        "positionClass": "toast-top-right",
        "preventDuplicates": false,
        "onclick": null,
        "showDuration": "300",
        "hideDuration": "1000",
        "timeOut": "5000",
        "extendedTimeOut": "1000",
        "showEasing": "swing",
        "hideEasing": "linear",
        "showMethod": "fadeIn",
        "hideMethod": "fadeOut"
      };

      // Show toast messages if they exist
      <?php if ($error): ?>
        toastr.error('<?= addslashes($error) ?>');
      <?php endif; ?>
      
      <?php if ($success): ?>
        toastr.success('<?= addslashes($success) ?>');
      <?php endif; ?>
    });
  </script>
</body>
</html>