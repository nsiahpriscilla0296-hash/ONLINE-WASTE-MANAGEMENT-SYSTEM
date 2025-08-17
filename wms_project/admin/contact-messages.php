<?php
session_start();

// Verify admin authentication
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true || $_SESSION['admin_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Handle marking messages as read/unread
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['mark_as_read'])) {
            $messageId = $_POST['message_id'];
            $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
            $stmt->execute([$messageId]);
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Message marked as read'];
        } 
        elseif (isset($_POST['mark_as_unread'])) {
            $messageId = $_POST['message_id'];
            $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 0 WHERE id = ?");
            $stmt->execute([$messageId]);
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Message marked as unread'];
        }
        header("Location: contact-messages.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Fetch all contact messages
try {
    $messages = $pdo->query("SELECT * FROM contact_messages ORDER BY submitted_at DESC")->fetchAll();
    
    // Count read/unread messages
    $stats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(is_read) as read_count,
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread_count
        FROM contact_messages")->fetch();
} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $messages = [];
    $stats = ['total' => 0, 'read_count' => 0, 'unread_count' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Contact Messages - Admin Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <style>
    /* Custom styles to match other admin pages */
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
    .message-card {
      margin-bottom: 1rem;
      border-left: 4px solid transparent;
    }
    .message-card.unread {
      border-left-color: #0d6efd;
      background-color: #f8f9fa;
    }
    .message-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 0.75rem;
    }
    .message-sender {
      font-weight: bold;
    }
    .message-time {
      color: #6c757d;
      font-size: 0.8rem;
    }
    .message-subject {
      font-weight: bold;
      margin-bottom: 0.5rem;
    }
    .message-content {
      margin-bottom: 0.75rem;
      white-space: pre-wrap;
    }
    .message-actions {
      display: flex;
      gap: 0.5rem;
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
    /* Toastr customization */
    .toast {
      font-size: 0.85rem;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Admin</h2>
    <ul>
      <li><a href="admin-dashboard.php">Dashboard</a></li>
      <li><a href="manage-users.php">Manage Users</a></li>
      <li><a href="bin-requests.php">Manage Bin Requests</a></li>
      <li><a href="pickup-schedules.php">Manage Pickup Schedules</a></li>
      <li><a href="complaints.php">Complaints</a></li>
      <li><a href="contact-messages.php" class="active">Contact Messages</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Contact Messages</h1>

    <div class="row stats-row g-4">
      <div class="col-md-4">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">📩 Total Messages</h5>
            <div class="card-value"><?= $stats['total'] ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">📨 Read Messages</h5>
            <div class="card-value"><?= $stats['read_count'] ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">📬 Unread Messages</h5>
            <div class="card-value"><?= $stats['unread_count'] ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">All Messages</h5>
      </div>
      <div class="card-body">
        <?php if (empty($messages)): ?>
          <div class="alert alert-info">No contact messages found.</div>
        <?php else: ?>
          <?php foreach ($messages as $message): ?>
            <div class="card message-card mb-3 <?= $message['is_read'] ? '' : 'unread' ?>">
              <div class="card-body">
                <div class="message-header">
                  <div>
                    <span class="message-sender"><?= htmlspecialchars($message['name']) ?></span>
                    <span class="text-muted">&lt;<?= htmlspecialchars($message['email']) ?>&gt;</span>
                    <?php if ($message['phone']): ?>
                      <span class="text-muted"> | <?= htmlspecialchars($message['phone']) ?></span>
                    <?php endif; ?>
                  </div>
                  <span class="message-time"><?= date('M j, Y g:i a', strtotime($message['submitted_at'])) ?></span>
                </div>
                
                <div class="message-subject"><?= htmlspecialchars($message['subject']) ?></div>
                <div class="message-content"><?= htmlspecialchars($message['message']) ?></div>
                
                <div class="message-actions">
                  <form method="post" class="d-inline">
                    <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                    <?php if ($message['is_read']): ?>
                      <button type="submit" name="mark_as_unread" class="btn btn-sm btn-outline-secondary">Mark as Unread</button>
                    <?php else: ?>
                      <button type="submit" name="mark_as_read" class="btn btn-sm btn-outline-primary">Mark as Read</button>
                    <?php endif; ?>
                  </form>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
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