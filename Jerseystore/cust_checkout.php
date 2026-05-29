<?php
// =========================================
// 1. SESSION & DATABASE CONNECTION
// =========================================
session_start();

// Security Check: Redirect to login if the user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include "db_connect.php";

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: login.php");
    exit();
}

// 1. Fetch Item Details
$jersey_id = $_GET['jersey_id'] ?? ($_SESSION['checkout_data']['jersey_id'] ?? 0);
$title = $_GET['title'] ?? ($_SESSION['checkout_data']['title'] ?? 'Unknown Jersey');
$unit_price = (float)($_GET['price'] ?? ($_SESSION['checkout_data']['unit_price'] ?? 0.00));
$shipping_fee = 15.00; // Flat delivery charge

// 2. State Management
$step = 1;
$checkout = $_SESSION['checkout_data'] ?? null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // MOVE FROM STEP 1 -> STEP 2
    if (isset($_POST['go_to_step2'])) {
        $quantity = (int)$_POST['quantity'];
        $_SESSION['checkout_data'] = [
            'name'       => mysqli_real_escape_string($conn, $_POST['full_name']),
            'email'      => mysqli_real_escape_string($conn, $_POST['email']),
            'quantity'   => $quantity,
            'size'       => $_POST['size'],
            'address'    => mysqli_real_escape_string($conn, $_POST['address']),
            'method'     => $_POST['payment_method'],
            'jersey_id'  => $_POST['jersey_id'],
            'title'      => $_POST['title'],
            'unit_price' => (float)$_POST['unit_price'],
            'subtotal'   => (float)$_POST['unit_price'] * $quantity,
            'total'      => ((float)$_POST['unit_price'] * $quantity) + $shipping_fee
        ];
        $step = 2;
    } 
    
    // MOVE FROM STEP 2 -> STEP 3 (PROCESS PAYMENT)
    elseif (isset($_POST['confirm_payment'])) {
        $checkout = $_SESSION['checkout_data'] ?? null;
        
        if ($checkout) {
            $total_price = $checkout['total'];
            $delivery_address = $checkout['address']; // Grab the address from session
            $status = "Paid";
            
            // 1. Insert Order (Now includes delivery_address!)
            $stmt1 = $conn->prepare("INSERT INTO orders (user_id, total_amount, delivery_address, status) VALUES (?, ?, ?, ?)");
            $stmt1->bind_param("idss", $user_id, $total_price, $delivery_address, $status);
            
            if ($stmt1->execute()) {
                $order_id = $conn->insert_id;
                
                // 2. Insert Order Item
                $stmt2 = $conn->prepare("INSERT INTO order_items (order_id, jersey_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt2->bind_param("iiid", $order_id, $checkout['jersey_id'], $checkout['quantity'], $checkout['unit_price']);
                
                if ($stmt2->execute()) {
                    $step = 3;
                    $trans_id = $order_id;
                    
                    // OPTIONAL BONUS: Deduct stock from inventory
                    $update_stock = $conn->prepare("UPDATE jerseys SET stock = stock - ? WHERE jersey_id = ? AND stock >= ?");
                    $update_stock->bind_param("iii", $checkout['quantity'], $checkout['jersey_id'], $checkout['quantity']);
                    $update_stock->execute();
                    $update_stock->close();
                }
                $stmt2->close();
            }
            $stmt1->close();
        } else {
            $step = 1; // Fallback if session drops
        }
    }
    
    // GO BACK TO STEP 1
    elseif (isset($_POST['back_to_step1'])) {
        $step = 1;
    }
}

// Refresh local variable from session
$checkout = $_SESSION['checkout_data'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout | JerseyStore</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-dark: #111827;
            --accent-color: #f97316;
            --accent-hover: #ea580c;
            --bg-light: #f3f4f6;
            --white: #ffffff;
            --text-main: #374151;
            --border-color: #d1d5db;
        }

        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e5e7eb;
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        header {
            background: var(--primary-dark);
            color: var(--white);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 800;
            text-transform: uppercase;
        }

        header h1 span {
            color: var(--accent-color);
        }

        nav a {
            color: var(--white);
            margin-left: 25px;
            text-decoration: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
        }

        nav a:hover {
            color: var(--accent-color);
        }
        
        .main-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .card-custom {
            background: var(--white);
            padding: 45px;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 550px;
            box-sizing: border-box;
        }
        
        .step-indicator {
            font-size: 13px;
            text-transform: uppercase;
            font-weight: 800;
            color: var(--accent-color);
            margin-bottom: 12px;
            display: block;
            letter-spacing: 1.5px;
        }

        h3.title {
            margin-top: 0;
            font-size: 26px;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }

        p.subtitle {
            color: #6b7280;
            font-size: 15px;
            margin-bottom: 25px;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
        }

        label {
            font-weight: bold;
            display: block;
            margin-top: 15px;
            color: var(--primary-dark);
            font-size: 13px;
            text-transform: uppercase;
        }

        input, select {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 15px;
            font-family: inherit;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.2);
        }
        
        .btn-main {
            background: var(--primary-dark);
            color: var(--white);
            border-radius: 8px;
            padding: 15px;
            font-weight: bold;
            font-size: 16px;
            border: none;
            transition: 0.3s;
            width: 100%;
            cursor: pointer;
            text-transform: uppercase;
            margin-top: 25px;
        }

        .btn-main:hover {
            background: var(--accent-color);
        }

        .btn-success {
            background: #10b981;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-link {
            background: none;
            color: #6b7280;
            text-decoration: none;
            display: block;
            text-align: center;
            margin-top: 15px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            width: 100%;
            font-size: 14px;
        }

        .btn-link:hover {
            color: var(--accent-color);
        }

        .info-box {
            background: var(--bg-light);
            border: 1px solid var(--border-color);
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .badge {
            background: var(--primary-dark);
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            float: right;
        }

        .qr-box {
            text-align: center;
            padding: 15px 0;
        }
        
        .receipt-card {
            border: 2px dashed var(--border-color);
            padding: 30px;
            border-radius: 12px;
            background: #fafafa;
            margin-bottom: 25px;
        }

        .receipt-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 14px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 8px;
        }

        .receipt-line:last-child {
            border-bottom: none;
        }

        .total-line {
            font-size: 20px;
            font-weight: 800;
            color: var(--primary-dark);
            border-top: 2px solid var(--primary-dark);
            padding-top: 15px;
            margin-top: 10px;
            display: flex;
            justify-content: space-between;
        }

        .success-icon {
            color: #10b981;
            font-size: 50px;
            text-align: center;
            margin-bottom: 15px;
        }

        footer {
            text-align: center;
            background: var(--primary-dark);
            color: var(--white);
            padding: 20px;
            font-size: 14px;
        }

        footer span {
            color: var(--accent-color);
            font-weight: bold;
        }
    </style>
</head>
<body>

    <header>
        <h1>Jersey<span>Store</span></h1>
        <nav>
            <a href="cust_catalog.php">Catalog</a>
            <a href="cust_orders.php">My Orders</a>
        </nav>
    </header>

    <div class="main-wrapper">
        <div class="card-custom">
            <form method="POST" action="">

                <?php if ($step == 1): ?>
                    <span class="step-indicator">Step 1: Order Details</span>
                    <h3 class="title">Secure Checkout</h3>
                    <p class="subtitle"><strong>Item:</strong> <?= htmlspecialchars($title) ?> (RM <?= number_format($unit_price, 2) ?>)</p>
                    
                    <input type="hidden" name="jersey_id" value="<?= htmlspecialchars($jersey_id) ?>">
                    <input type="hidden" name="title" value="<?= htmlspecialchars($title) ?>">
                    <input type="hidden" name="unit_price" value="<?= htmlspecialchars($unit_price) ?>">

                    <label>Full Name (For Receipt)</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($checkout['name'] ?? '') ?>" required>
                    
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($checkout['email'] ?? '') ?>" required>
                    
                    <div style="display: flex; gap: 15px;">
                        <div style="flex: 1;">
                            <label>Quantity</label>
                            <input type="number" name="quantity" min="1" value="<?= $checkout['quantity'] ?? 1 ?>" required>
                        </div>
                        <div style="flex: 1;">
                            <label>Jersey Size</label>
                            <select name="size" required>
                                <option value="S" <?= (isset($checkout['size']) && $checkout['size']=='S')?'selected':'' ?>>Small (S)</option>
                                <option value="M" <?= (isset($checkout['size']) && $checkout['size']=='M')?'selected':'' ?>>Medium (M)</option>
                                <option value="L" <?= (isset($checkout['size']) && $checkout['size']=='L')?'selected':'' ?>>Large (L)</option>
                                <option value="XL" <?= (isset($checkout['size']) && $checkout['size']=='XL')?'selected':'' ?>>X-Large (XL)</option>
                            </select>
                        </div>
                    </div>

                    <label>Shipping Address (RM 15.00 Flat Rate Delivery)</label>
                    <input type="text" name="address" placeholder="Enter your full home address" value="<?= htmlspecialchars($checkout['address'] ?? '') ?>" required>

                    <label>Payment Method</label>
                    <select name="payment_method" required>
                        <option value="Online Banking" <?= (isset($checkout['method']) && $checkout['method']=='Online Banking')?'selected':'' ?>>FPX Online Banking</option>
                        <option value="Credit/Debit Card" <?= (isset($checkout['method']) && $checkout['method']=='Credit/Debit Card')?'selected':'' ?>>Credit / Debit Card</option>
                        <option value="E-Wallet" <?= (isset($checkout['method']) && $checkout['method']=='E-Wallet')?'selected':'' ?>>E-Wallet (TNG/GrabPay)</option>
                    </select>
                    
                    <button type="submit" name="go_to_step2" class="btn-main">Continue to Payment</button>
                    <a href="cust_catalog.php" class="btn-link">Cancel Order</a>


                <?php elseif ($step == 2 && $checkout): ?>
                    <span class="step-indicator">Step 2: Verification</span>
                    <h3 class="title">Payment Security</h3>
                    <p class="subtitle">Complete your transaction securely.</p>

                    <div class="info-box">
                        <div style="margin-bottom: 20px;">
                            <span style="font-weight: bold; font-size: 14px; text-transform: uppercase;">Method</span>
                            <span class="badge"><?= htmlspecialchars($checkout['method']) ?></span>
                        </div>
                        
                        <?php if ($checkout['method'] == 'Online Banking'): ?>
                            <select required>
                                <option value="">Select Your Bank</option>
                                <option>Maybank2u</option>
                                <option>CIMB Clicks</option>
                                <option>Bank Islam</option>
                            </select>
                            <input type="text" placeholder="Bank Username" required>
                            <input type="password" placeholder="Password" required>
                        
                        <?php elseif ($checkout['method'] == 'Credit/Debit Card'): ?>
                            <input type="text" placeholder="Card Number (16 Digits)" maxlength="16" required>
                            <div style="display: flex; gap: 10px;">
                                <input type="text" placeholder="MM/YY" maxlength="5" required>
                                <input type="text" placeholder="CVV" maxlength="3" required>
                            </div>
                        
                        <?php else: ?>
                            <div class="qr-box">
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=JERSEYSTORE_PAYMENT" alt="QR Code">
                                <p style="font-size: 13px; color: #6b7280; margin-top: 15px; font-weight: bold;">Scan with TNG or GrabPay app</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" name="confirm_payment" class="btn-main btn-success">Pay RM <?= number_format($checkout['total'], 2) ?></button>
                    <button type="submit" name="back_to_step1" formnovalidate class="btn-link">Back to Details</button>


                <?php elseif ($step == 3 && $checkout): ?>
                    <div class="text-center">
                        <div class="success-icon"><i class="fas fa-check-circle"></i></div>
                        <h3 class="title">Payment Complete</h3>
                        <p class="subtitle" style="border: none;">Your kit is being prepped for dispatch!</p>
                    </div>

                    <div class="receipt-card">
                        <div style="text-align: center; margin-bottom: 20px;">
                            <h4 style="margin: 0; font-weight: 800;">OFFICIAL RECEIPT</h4>
                            <p style="margin: 5px 0 0; font-size: 13px; color: #6b7280;">Order #JS-<?= str_pad($trans_id, 5, '0', STR_PAD_LEFT) ?></p>
                        </div>
                        
                        <div class="receipt-line"><span>Name:</span> <strong><?= htmlspecialchars($checkout['name']) ?></strong></div>
                        <div class="receipt-line"><span>Item:</span> <strong><?= htmlspecialchars($checkout['title']) ?> (<?= $checkout['size'] ?>)</strong></div>
                        <div class="receipt-line"><span>Quantity:</span> <strong><?= $checkout['quantity'] ?></strong></div>
                        <div class="receipt-line"><span>Subtotal:</span> <strong>RM <?= number_format($checkout['subtotal'], 2) ?></strong></div>
                        <div class="receipt-line"><span>Shipping:</span> <strong>RM <?= number_format($shipping_fee, 2) ?></strong></div>
                        
                        <div class="total-line">
                            <span>TOTAL PAID</span>
                            <span>RM <?= number_format($checkout['total'], 2) ?></span>
                        </div>
                        
                        <div style="text-align: center; margin-top: 20px; font-size: 12px; color: #6b7280;">
                            Deliver to: <br> <?= htmlspecialchars($checkout['address']) ?>
                        </div>
                    </div>

                    <button type="button" class="btn-main" style="background: #4b5563; margin-top: 0;" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                    <a href="cust_orders.php" class="btn-link" onclick="<?php unset($_SESSION['checkout_data']); ?>">View My Orders</a>

                <?php endif; ?>

            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 <span>JerseyStore</span>. All rights reserved.</p>
    </footer>

</body>
</html>