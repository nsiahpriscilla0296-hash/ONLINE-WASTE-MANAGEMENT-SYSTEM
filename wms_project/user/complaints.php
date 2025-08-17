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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $complaint_type = $_POST['complaint_type'] ?? '';
    $description = trim($_POST['description'] ?? '');
    
    // Validate inputs
    if (empty($complaint_type)) {
        $error = "Please select a complaint type!";
    } elseif (!in_array($complaint_type, ['missed_pickup', 'damaged_bin', 'billing', 'other'])) {
        $error = "Invalid complaint type selected!";
    } elseif (empty($description)) {
        $error = "Please provide a description of your complaint!";
    } else {
        try {
            $full_name = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
            
            $stmt = $pdo->prepare("INSERT INTO complaints 
                                 (user_id, name, complaint_type, description, status, created_at) 
                                 VALUES (?, ?, ?, ?, 'pending', NOW())");
            $stmt->execute([
                $_SESSION['user_id'],
                $full_name,
                $complaint_type,
                $description
            ]);
            
            $success = "Your complaint has been submitted successfully!";
            
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Fetch user's complaints
$user_complaints = [];
try {
    $stmt = $pdo->prepare("SELECT id, complaint_type, description, status, created_at 
                          FROM complaints 
                          WHERE user_id = ? 
                          ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $user_complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Submit Complaint | WMS</title>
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
    
    /* Complaints specific styles */
    .complaint-header {
      background-color: #2e7d32;
      color: white;
      padding: 15px 20px;
      margin-bottom: 0;
    }
    .complaint-card {
      border-radius: 8px;
      overflow: hidden;
      margin-bottom: 2rem;
    }
    .form-label {
      font-weight: 500;
      color: #2e7d32;
      margin-bottom: 1rem;
    }
    .complaint-option {
      border: 1px solid #dee2e6;
      border-radius: 6px;
      padding: 1rem;
      margin-bottom: 1rem;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    .complaint-option:hover {
      border-color: #2e7d32;
      background-color: #f8f9fa;
    }
    .complaint-option.selected {
      border-color: #2e7d32;
      background-color: #e8f5e9;
    }
    .complaint-option input[type="radio"] {
      display: none;
    }
    .btn-submit {
      background-color: #2e7d32;
      border: none;
      padding: 0.5rem 1.5rem;
      font-weight: 500;
    }
    .btn-submit:hover {
      background-color: #256428;
    }
    .complaint-item {
      border-left: 4px solid #2e7d32;
      margin-bottom: 1rem;
      padding: 1rem;
      background-color: #f8f9fa;
      border-radius: 4px;
    }
    .status-pending {
      color: #ffc107;
      font-weight: 500;
    }
    .status-resolved {
      color: #28a745;
      font-weight: 500;
    }
    .status-rejected {
      color: #dc3545;
      font-weight: 500;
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
      <li><a href="complaints.php" class="active">Submit Complaint</a></li>
      <li><a href="profile.php">Manage Account</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Submit a Complaint</h1>
    <p class="text-muted">Report any issues or concerns about our services</p>

    <div class="row">
      <div class="col-lg-6">
        <div class="card complaint-card">
          <div class="complaint-header">
            <h5 class="mb-0">New Complaint</h5>
          </div>
          <div class="card-body">
            <form method="POST" action="complaints.php">
              <div class="mb-4">
                <h5 class="form-label">Complaint Type</h5>
                <p class="text-muted mb-3">Select the type of complaint:</p>
                
                <label class="complaint-option d-block" for="missed_pickup">
                  <input type="radio" id="missed_pickup" name="complaint_type" value="missed_pickup" required>
                  <div>
                    <h6 class="mb-0">Missed Pickup</h6>
                    <p class="mb-0">Waste collection was not performed as scheduled</p>
                  </div>
                </label>
                
                <label class="complaint-option d-block" for="damaged_bin">
                  <input type="radio" id="damaged_bin" name="complaint_type" value="damaged_bin" required>
                  <div>
                    <h6 class="mb-0">Damaged Bin</h6>
                    <p class="mb-0">Your waste bin is damaged or needs replacement</p>
                  </div>
                </label>
                
                <label class="complaint-option d-block" for="billing">
                  <input type="radio" id="billing" name="complaint_type" value="billing" required>
                  <div>
                    <h6 class="mb-0">Billing Issue</h6>
                    <p class="mb-0">Problem with your invoice or payment</p>
                  </div>
                </label>
                
                <label class="complaint-option d-block" for="other">
                  <input type="radio" id="other" name="complaint_type" value="other" required>
                  <div>
                    <h6 class="mb-0">Other Complaint</h6>
                    <p class="mb-0">Any other issue not listed above</p>
                  </div>
                </label>
              </div>
              
              <div class="mb-4">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="4" 
                          placeholder="Please provide details about your complaint..." required></textarea>
              </div>
              
              <div class="d-grid">
                <button type="submit" class="btn btn-submit text-white">Submit Complaint</button>
              </div>
            </form>
          </div>
        </div>
      </div>
      
      <div class="col-lg-6">
        <div class="card complaint-card">
          <div class="complaint-header">
            <h5 class="mb-0">Your Complaint History</h5>
          </div>
          <div class="card-body">
            <?php if (empty($user_complaints)): ?>
              <p class="text-muted">You haven't submitted any complaints yet.</p>
            <?php else: ?>
              <?php foreach ($user_complaints as $complaint): ?>
                <div class="complaint-item">
                  <div class="d-flex justify-content-between">
                    <h6 class="mb-1 text-capitalize"><?= str_replace('_', ' ', $complaint['complaint_type']) ?></h6>
                    <span class="status-<?= $complaint['status'] ?>"><?= ucfirst($complaint['status']) ?></span>
                  </div>
                  <p class="mb-1"><?= htmlspecialchars($complaint['description']) ?></p>
                  <small class="text-muted">Submitted on <?= date('M j, Y g:i a', strtotime($complaint['created_at'])) ?></small>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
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

      // Enhance radio button selection
      $('.complaint-option').click(function() {
        $('.complaint-option').removeClass('selected');
        $(this).addClass('selected');
        $(this).find('input[type="radio"]').prop('checked', true);
      });
    });
  </script>
</body>
</html>