<?php
session_start();

if (!isset($_SESSION['payment_success'])) {
    header("Location: dashboard.php");
    exit();
}

$paymentSuccess = $_SESSION['payment_success'];
unset($_SESSION['payment_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful | WMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .success-container {
            max-width: 600px;
            margin: 3rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success-icon {
            font-size: 5rem;
            color: #2e7d32;
            margin-bottom: 1.5rem;
        }
        .btn-dashboard {
            background-color: #2e7d32;
            color: white;
            padding: 10px 20px;
            margin-top: 2rem;
        }
        .receipt-details {
            text-align: left;
            margin-top: 1.5rem;
        }
        .receipt-details p {
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-container">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 class="text-success">Payment Successful!</h2>
            <p class="lead">Thank you for your payment</p>
            
            <div class="card mt-4 mb-4">
                <div class="card-body receipt-details">
                    <h5 class="card-title"><i class="fas fa-receipt me-2"></i>Payment Receipt</h5>
                    <hr>
                    <p><strong>Transaction Reference:</strong> <?= htmlspecialchars($paymentSuccess['payment_ref']) ?></p>
                    <p><strong>Gateway Reference:</strong> <?= htmlspecialchars($paymentSuccess['gateway_ref']) ?></p>
                    <p><strong>Amount Paid:</strong> ₵<?= number_format($paymentSuccess['amount'], 2) ?></p>
                    <p><strong>Payment Method:</strong> 
                        <?= $paymentSuccess['payment_method'] === 'mobile_money' ? 'Mobile Money' : 'Card Payment' ?>
                    </p>
                    <p><strong>Service:</strong> <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $paymentSuccess['service_type']))) ?></p>
                    <p><strong>Date:</strong> <?= date('F j, Y, g:i a') ?></p>
                </div>
            </div>
            
            <p>Your <?= htmlspecialchars($paymentSuccess['service_type'] === 'pickup' ? 'waste pickup' : 'bin request') ?> has been confirmed.</p>
            <p>A receipt has been sent to your email address.</p>
            
            <div class="d-flex justify-content-center gap-3">
                <a href="dashboard.php" class="btn btn-dashboard">
                    <i class="fas fa-home me-2"></i>Return to Dashboard
                </a>
                <a href="receipt.php?ref=<?= urlencode($paymentSuccess['payment_ref']) ?>" class="btn btn-outline-success">
                    <i class="fas fa-print me-2"></i>Print Receipt
                </a>
            </div>
        </div>
    </div>
</body>
</html><?php
session_start();

if (!isset($_SESSION['payment_success'])) {
    header("Location: dashboard.php");
    exit();
}

$paymentSuccess = $_SESSION['payment_success'];
unset($_SESSION['payment_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful | WMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .success-container {
            max-width: 600px;
            margin: 3rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .success-icon {
            font-size: 5rem;
            color: #2e7d32;
            margin-bottom: 1.5rem;
        }
        .btn-dashboard {
            background-color: #2e7d32;
            color: white;
            padding: 10px 20px;
            margin-top: 2rem;
        }
        .receipt-details {
            text-align: left;
            margin-top: 1.5rem;
        }
        .receipt-details p {
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="success-container">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 class="text-success">Payment Successful!</h2>
            <p class="lead">Thank you for your payment</p>
            
            <div class="card mt-4 mb-4">
                <div class="card-body receipt-details">
                    <h5 class="card-title"><i class="fas fa-receipt me-2"></i>Payment Receipt</h5>
                    <hr>
                    <p><strong>Transaction Reference:</strong> <?= htmlspecialchars($paymentSuccess['payment_ref']) ?></p>
                    <p><strong>Gateway Reference:</strong> <?= htmlspecialchars($paymentSuccess['gateway_ref']) ?></p>
                    <p><strong>Amount Paid:</strong> ₵<?= number_format($paymentSuccess['amount'], 2) ?></p>
                    <p><strong>Payment Method:</strong> 
                        <?= $paymentSuccess['payment_method'] === 'mobile_money' ? 'Mobile Money' : 'Card Payment' ?>
                    </p>
                    <p><strong>Service:</strong> <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $paymentSuccess['service_type']))) ?></p>
                    <p><strong>Date:</strong> <?= date('F j, Y, g:i a') ?></p>
                </div>
            </div>
            
            <p>Your <?= htmlspecialchars($paymentSuccess['service_type'] === 'pickup' ? 'waste pickup' : 'bin request') ?> has been confirmed.</p>
            <p>A receipt has been sent to your email address.</p>
            
            <div class="d-flex justify-content-center gap-3">
                <a href="dashboard.php" class="btn btn-dashboard">
                    <i class="fas fa-home me-2"></i>Return to Dashboard
                </a>
                <a href="receipt.php?ref=<?= urlencode($paymentSuccess['payment_ref']) ?>" class="btn btn-outline-success">
                    <i class="fas fa-print me-2"></i>Print Receipt
                </a>
            </div>
        </div>
    </div>
</body>
</html>