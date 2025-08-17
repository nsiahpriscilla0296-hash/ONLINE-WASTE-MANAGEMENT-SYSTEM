<?php
session_start();

// Check if user is logged in and has payment details
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['payment_details']) || !isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$paymentDetails = $_SESSION['payment_details'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | Waste Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .payment-container {
            max-width: 600px;
            margin: 3rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .payment-header {
            color: #2e7d32;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        .payment-card {
            border-left: 4px solid #2e7d32;
            margin-bottom: 2rem;
        }
        .payment-method {
            cursor: pointer;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s;
        }
        .payment-method:hover {
            border-color: #2e7d32;
            background-color: #f8fff8;
        }
        .payment-method.active {
            border-color: #2e7d32;
            background-color: #e8f5e9;
        }
        .btn-pay {
            background-color: #2e7d32;
            border: none;
            padding: 12px;
            font-size: 1.1rem;
            transition: background-color 0.3s;
        }
        .btn-pay:hover {
            background-color: #1e5a23;
        }
        .back-link {
            color: #2e7d32;
            text-decoration: none;
            display: inline-block;
            margin-top: 1.5rem;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="payment-container">
            <!-- Payment Header -->
            <div class="text-center mb-4">
                <h2 class="payment-header">
                    <i class="fas fa-credit-card me-2"></i>Complete Your Payment
                </h2>
                <p class="text-muted">Please select your preferred payment method</p>
            </div>

            <!-- Order Summary -->
            <div class="card payment-card mb-4">
                <div class="card-body">
                    <h5 class="card-title"><i class="fas fa-receipt me-2"></i>Order Summary</h5>
                    <hr>
                    <p class="card-text"><strong>Service:</strong> <?= htmlspecialchars($paymentDetails['description']) ?></p>
                    <p class="card-text"><strong>Reference ID:</strong> <?= $paymentDetails['reference_id'] ?></p>
                    <h4 class="mt-3 text-success">
                        <strong>Total Amount:</strong> ₵<?= number_format($paymentDetails['amount'], 2) ?>
                    </h4>
                </div>
            </div>

            <!-- Payment Form -->
            <form id="paymentForm" action="process_payment.php" method="POST">
                <!-- Hidden fields for payment details -->
                <input type="hidden" name="service_type" value="<?= $paymentDetails['service_type'] ?>">
                <input type="hidden" name="reference_id" value="<?= $paymentDetails['reference_id'] ?>">
                <input type="hidden" name="amount" value="<?= $paymentDetails['amount'] ?>">
                <input type="hidden" name="email" value="<?= $_SESSION['email'] ?>">

                <!-- Payment Method Selection -->
                <div class="mb-4">
                    <h5 class="mb-3"><i class="fas fa-wallet me-2"></i>Payment Method</h5>
                    
                    <!-- Mobile Money Option -->
                    <div class="payment-method active" id="mobileMoneyOption" onclick="selectPaymentMethod('mobile_money')">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="mobile_money" value="mobile_money" checked>
                            <label class="form-check-label fw-bold" for="mobile_money">
                                <i class="fas fa-mobile-alt me-2"></i>Mobile Money (via Paystack)
                            </label>
                        </div>
                        
                        <div id="mobileMoneyFields" class="mt-3">
                            <div class="mb-3">
                                <label for="mobile_number" class="form-label">Mobile Number</label>
                                <input type="tel" class="form-control" id="mobile_number" name="mobile_number" 
                                       placeholder="e.g., 0244123456" pattern="[0-9]{10}" required>
                                <small class="text-muted">Enter your 10-digit mobile number</small>
                            </div>
                            <div class="mb-3">
                                <label for="network" class="form-label">Network Provider</label>
                                <select class="form-control" id="network" name="network" required>
                                    <option value="">Select Network</option>
                                    <option value="MTN">MTN Mobile Money</option>
                                    <option value="VOD">Vodafone Cash</option>
                                    <option value="TIGO">AirtelTigo Money</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Card Payment Option -->
                    <div class="payment-method" id="cardOption" onclick="selectPaymentMethod('card')">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   id="card" value="card">
                            <label class="form-check-label fw-bold" for="card">
                                <i class="far fa-credit-card me-2"></i>Credit/Debit Card (via Paystack)
                            </label>
                        </div>
                        
                        <div id="cardFields" class="mt-3" style="display: none;">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                You will be redirected to Paystack's secure payment page for card transactions.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Button -->
                <button type="submit" class="btn btn-pay btn-lg w-100 text-white">
                    <i class="fas fa-lock me-2"></i>Pay ₵<?= number_format($paymentDetails['amount'], 2) ?>
                </button>

                <!-- Back Link -->
                <a href="javascript:history.back()" class="back-link">
                    <i class="fas fa-arrow-left me-2"></i>Back to previous page
                </a>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://js.paystack.co/v1/inline.js"></script>
    <script>
        function selectPaymentMethod(method) {
            // Update active state of payment methods
            if (method === 'mobile_money') {
                $('#mobileMoneyOption').addClass('active');
                $('#cardOption').removeClass('active');
                $('#mobileMoneyFields').show();
                $('#mobile_money').prop('checked', true);
                
                $('#cardFields').hide();
            } else {
                $('#cardOption').addClass('active');
                $('#mobileMoneyOption').removeClass('active');
                $('#cardFields').show();
                $('#card').prop('checked', true);
                
                $('#mobileMoneyFields').hide();
            }
        }

        // Mobile number validation
        $('#mobile_number').on('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '').substring(0, 10);
        });

        // Paystack payment integration
        $('#paymentForm').on('submit', function(e) {
            e.preventDefault();
            
            // Show loading state
            const payButton = $('button[type="submit"]');
            payButton.html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...');
            payButton.prop('disabled', true);
            
            // Get form data
            const paymentMethod = $('input[name="payment_method"]:checked').val();
            const amount = <?= $paymentDetails['amount'] * 100 ?>; // Convert to pesewas
            const email = '<?= $_SESSION['email'] ?>';
            const mobileNumber = $('#mobile_number').val();
            const network = $('#network').val();
            const serviceType = '<?= $paymentDetails['service_type'] ?>';
            const referenceId = '<?= $paymentDetails['reference_id'] ?>';
            
            // Initialize Paystack
            const handler = PaystackPop.setup({
                key: 'pk_test_4f882c0e528b31f2df1f0fa6dbfbc84212419a0f', // Replace with your Paystack test public key
                email: email,
                amount: amount,
                currency: 'GHS',
                ref: 'WMS-' + referenceId + '-' + Math.floor(Math.random() * 1000000),
                channels: paymentMethod === 'mobile_money' ? ['mobile_money'] : ['card'],
                metadata: {
                    custom_fields: [
                        {
                            display_name: "Mobile Number",
                            variable_name: "mobile_number",
                            value: mobileNumber
                        },
                        {
                            display_name: "Network",
                            variable_name: "network",
                            value: network
                        },
                        {
                            display_name: "Service Type",
                            variable_name: "service_type",
                            value: serviceType
                        }
                    ]
                },
                callback: function(response) {
                    // Payment was successful
                    $('#paymentForm').append(
                        `<input type="hidden" name="paystack_ref" value="${response.reference}">` +
                        `<input type="hidden" name="payment_status" value="completed">`
                    );
                    // Submit the form to process_payment.php
                    $('#paymentForm').off('submit').submit();
                },
                onClose: function() {
                    // Payment window was closed
                    payButton.html('<i class="fas fa-lock me-2"></i>Pay ₵<?= number_format($paymentDetails['amount'], 2) ?>');
                    payButton.prop('disabled', false);
                }
            });
            
            handler.openIframe();
        });
    </script>
</body>
</html>