<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Resident Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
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
    .stats-card {
      text-align: center;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
    }
    .stats-card .card-title {
      font-size: 1rem;
      margin-bottom: 0.5rem;
    }
    .stats-card .card-value {
      font-size: 1.5rem;
      font-weight: bold;
    }
    .dashboard-cards {
      display: flex;
      flex-wrap: wrap;
      gap: 20px;
    }
    .dashboard-card {
      flex: 1 1 300px;
      min-height: 200px;
      display: flex;
      flex-direction: column;
    }
    .dashboard-card .card-body {
      flex-grow: 1;
      display: flex;
      flex-direction: column;
    }
    .dashboard-card .btn {
      margin-top: auto;
      align-self: flex-start;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Resident</h2>
    <ul>
      <li><a href="dashboard.php" class="active">Dashboard</a></li>
      <li><a href="requestbin.php">Request Bin</a></li>
      <li><a href="pickup.php">Schedule Pickup</a></li>
      <li><a href="complaints.php">Submit Complaint</a></li>
      <li><a href="profile.php">Manage Account</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?></h1>

    <div class="row dashboard-cards g-4">
      <div class="col-md-4">
        <div class="card dashboard-card">
          <div class="card-body">
            <h5 class="card-title">🗑️ Request a Bin</h5>
            <p class="card-text">Need a new bin? Choose between Medium (₵50) or Large (₵70).</p>
            <a href="requestbin.php" class="btn btn-primary">Request Now</a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card dashboard-card">
          <div class="card-body">
            <h5 class="card-title">📆 Schedule Pickup</h5>
            <p class="card-text">Book a general or recycling waste pickup using our calendar.</p>
            <a href="pickup.php" class="btn btn-primary">Schedule</a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card dashboard-card">
          <div class="card-body">
            <h5 class="card-title">⚙️ Manage Account</h5>
            <p class="card-text">Update your details, view login history, or change password.</p>
            <a href="profile.php" class="btn btn-primary">Manage</a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card dashboard-card">
          <div class="card-body">
            <h5 class="card-title">📢 Submit Complaint</h5>
            <p class="card-text">Report any issues or concerns regarding waste management services.</p>
            <a href="complaints.php" class="btn btn-primary">Submit Complaint</a>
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

      // Show toast message if set in session
      <?php if (isset($_SESSION['toast'])): ?>
        toastr.<?= $_SESSION['toast']['type'] ?>('<?= $_SESSION['toast']['message'] ?>');
        <?php unset($_SESSION['toast']); ?>
      <?php endif; ?>
    });
  </script>
</body>
</html>