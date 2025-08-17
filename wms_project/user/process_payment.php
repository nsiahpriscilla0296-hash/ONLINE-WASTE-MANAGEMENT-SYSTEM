<?php
session_start();

// Check if user is logged in and payment details exist
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['payment_details'])) {
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Initialize variables
$error = '';
$success = '';
$paymentDetails = $_SESSION['payment_details'];

// Process payment when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paymentMethod = $_POST['payment_method'] ?? '';
    $mobileNumber = $_POST['mobile_number'] ?? '';
    $network = $_POST['network'] ?? '';
    $serviceType = $_POST['service_type'] ?? '';
    $referenceId = $_POST['reference_id'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $email = $_POST['email'] ?? '';
    $paystackRef = $_POST['paystack_ref'] ?? '';
    $paymentStatus = $_POST['payment_status'] ?? '';

    // Validate inputs
    if (empty($paymentMethod) || empty($serviceType) || empty($referenceId) || $amount <= 0) {
        $error = "Invalid payment details!";
    } elseif ($paymentMethod === 'mobile_money' && (empty($mobileNumber) || empty($network))) {
        $error = "Please provide mobile money details!";
    } elseif (empty($paystackRef) || $paymentStatus !== 'completed') {
        $error = "Payment not completed!";
    } else {
        try {
            // Verify payment with Paystack
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => "https://api.paystack.co/transaction/verify/" . rawurlencode($paystackRef),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    "accept: application/json",
                    "authorization: Bearer sk_test_ac18d1594cf3ca1a7ae8cce027a4f624a20c7b23", // Replace with your test secret key
                    "cache-control: no-cache"
                ],
            ]);
            
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            
            if ($err) {
                throw new Exception("Payment verification failed: " . $err);
            }
            
            $result = json_decode($response);
            
            if (!$result->status || $result->data->status !== 'success') {
                throw new Exception("Payment verification failed: " . ($result->message ?? 'Unknown error'));
            }
            
            // Start transaction
            $pdo->beginTransaction();

            // Generate payment reference
            $paymentRef = 'WMS-' . strtoupper(uniqid());

            // Record payment in database
            $stmt = $pdo->prepare("INSERT INTO payments 
                                  (user_id, service_type, reference_id, payment_ref, amount, 
                                  payment_method, mobile_number, network, status, gateway_ref, created_at) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?, NOW())");
            $stmt->execute([
                $_SESSION['user_id'],
                $serviceType,
                $referenceId,
                $paymentRef,
                $amount,
                $paymentMethod,
                $mobileNumber,
                $network,
                $paystackRef
            ]);

            // Update the original service request
            if ($serviceType === 'pickup') {
                $pdo->prepare("UPDATE pickups SET payment_status = 'paid', payment_ref = ?, gateway_ref = ?
                              WHERE id = ?")->execute([$paymentRef, $paystackRef, $referenceId]);
            } elseif ($serviceType === 'bin_request') {
                $pdo->prepare("UPDATE bin_requests SET payment_status = 'paid', payment_ref = ?, gateway_ref = ?
                              WHERE id = ?")->execute([$paymentRef, $paystackRef, $referenceId]);
            }

            // Commit transaction
            $pdo->commit();

            // Clear payment details from session
            unset($_SESSION['payment_details']);

            // Redirect to success page
            $_SESSION['payment_success'] = [
                'payment_ref' => $paymentRef,
                'gateway_ref' => $paystackRef,
                'amount' => $amount,
                'service_type' => $serviceType,
                'payment_method' => $paymentMethod
            ];
            header("Location: payment_success.php");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

// If we get here, there was an error
$_SESSION['payment_error'] = $error ?: 'Unknown payment error';
header("Location: payment.php");
exit();
?>