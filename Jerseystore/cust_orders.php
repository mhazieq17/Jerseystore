<?php
session_start();
include "db_connect.php";

$user_id = $_SESSION['user_id'] ?? null;

// Use the new unified login page
if (!$user_id) {
    header("Location: login.php");
    exit();
}

// =========================================
// Handle Form Submission for Reviews
// =========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_review'])) {
    $comment = $_POST['comment'];
    $rating = $_POST['rating'];
    $jersey_name = $_POST['jersey_name']; 

    $stmt = $conn->prepare("INSERT INTO reviews (user_id, jersey_name, comment, rating) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("issi", $user_id, $jersey_name, $comment, $rating);
        $stmt->execute();
        $stmt->close();
        echo "<script>alert('Review submitted successfully! Thank you for your feedback.');</script>";
    } else {
        echo "<script>alert('Error submitting review. Please try again later.');</script>";
    }
}

// =========================================
// Fetch User's Orders WITH Item Details & Images
// =========================================
$orders_sql = "
    SELECT orders.order_id, orders.order_date, orders.total_amount, orders.status, 
           jerseys.name AS jersey_name, jerseys.image, order_items.quantity, order_items.price
    FROM orders 
    JOIN order_items ON orders.order_id = order_items.order_id
    JOIN jerseys ON order_items.jersey_id = jerseys.jersey_id
    WHERE orders.user_id = ? 
    ORDER BY orders.order_date DESC";

$orders_stmt = $conn->prepare($orders_sql);
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

// =========================================
// Fetch ONLY Purchased Jerseys for Reviews
// =========================================
$purchased_sql = "
    SELECT DISTINCT jerseys.name 
    FROM order_items 
    JOIN orders ON order_items.order_id = orders.order_id 
    JOIN jerseys ON order_items.jersey_id = jerseys.jersey_id 
    WHERE orders.user_id = ? AND orders.status = 'Completed'"; 

$purchased_stmt = $conn->prepare($purchased_sql);
$purchased_stmt->bind_param("i", $user_id);
$purchased_stmt->execute();
$jerseys_result = $purchased_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | JerseyStore</title>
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
            background-color: var(--bg-light);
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
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        header h1 {
            margin: 0;
            font-size: 26px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 800;
        }

        header h1 span {
            color: var(--accent-color);
        }
        
        header nav a {
            color: var(--white);
            margin-left: 25px;
            text-decoration: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            transition: 0.3s;
        }

        header nav a:hover, header nav a.active {
            color: var(--accent-color);
        }

        .sub-header {
            background: #1f2937;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid var(--accent-color);
        }

        .sub-header h2 {
            margin: 0;
            font-size: 22px;
            color: var(--white);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sub-header .nav-btn {
            color: var(--white);
            margin-left: 15px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            transition: color 0.3s ease;
        }

        .sub-header .nav-btn:hover {
            color: var(--accent-color);
        }

        .sub-header .nav-btn.active {
            color: var(--accent-color);
        }

        .logout-btn {
            background: #ef4444;
            padding: 8px 15px;
            border-radius: 6px;
            margin-left: 20px !important;
        }

        .logout-btn:hover {
            background: #dc2626 !important;
            color: var(--white) !important;
        }

        .container {
            max-width: 800px;
            margin: 50px auto;
            background: var(--white);
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.05);
            flex: 1;
            width: 100%;
            box-sizing: border-box;
        }

        .container h2.page-title {
            text-align: center;
            color: var(--primary-dark);
            margin-top: 0;
            border-bottom: 3px solid var(--accent-color);
            display: inline-block;
            padding-bottom: 5px;
            margin-bottom: 30px;
            text-transform: uppercase;
        }

        .text-center {
            text-align: center;
        }

        .order-info {
            background: var(--bg-light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 5px solid var(--accent-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .order-content-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .order-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: #fff;
        }

        .order-details h3 {
            margin: 0 0 10px 0;
            font-size: 18px;
            color: var(--primary-dark);
            text-transform: uppercase;
        }

        .order-details p {
            margin: 5px 0;
            font-size: 14px;
        }

        .status {
            font-weight: bold;
            color: #10b981;
            background: #d1fae5;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 14px;
            text-transform: uppercase;
            text-align: center;
        }
        
        .status.pending {
            color: #d97706;
            background: #fef3c7;
        }

        .status.cancelled {
            color: #ef4444;
            background: #fee2e2;
        }

        .status.shipped {
            color: #7c3aed;
            background: #ede9fe;
        }

        .no-orders {
            text-align: center;
            padding: 30px;
            background: #f9fafb;
            border-radius: 8px;
            border: 2px dashed var(--border-color);
            color: #6b7280;
            font-size: 16px;
        }

        .review-section {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid var(--bg-light);
        }

        .review-section h2 {
            margin-top: 0;
            color: var(--primary-dark);
            text-transform: uppercase;
        }
        
        form label {
            font-weight: bold;
            display: block;
            margin-top: 20px;
            color: var(--primary-dark);
            text-transform: uppercase;
            font-size: 14px;
        }

        textarea, select {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 15px;
            box-sizing: border-box;
            font-family: inherit;
        }

        textarea:focus, select:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.2);
        }
        
        button {
            width: 100%;
            padding: 14px;
            margin-top: 25px;
            border: none;
            border-radius: 6px;
            background: var(--primary-dark);
            color: var(--white);
            font-weight: bold;
            font-size: 16px;
            text-transform: uppercase;
            cursor: pointer;
            transition: 0.3s;
        }

        button:hover {
            background: var(--accent-color);
        }

        footer {
            text-align: center;
            background: var(--primary-dark);
            color: var(--white);
            padding: 20px;
            font-size: 14px;
            margin-top: auto;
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
        </nav>
    </header>

    <div class="sub-header">
        <h2>Player Dashboard</h2>
        <nav>
            <a href="cust_orders.php" class="nav-btn active">My Orders</a>
            <a href="cust_profile.php" class="nav-btn">My Profile</a>
            <a href="logout.php" class="nav-btn logout-btn">Log Out</a>
        </nav>
    </div>

    <div class="container">
        <div class="text-center">
            <h2 class="page-title">Order History</h2>
        </div>

        <?php
        if ($orders_result->num_rows > 0) {
            while ($order = $orders_result->fetch_assoc()) {
                $date = date("F j, Y", strtotime($order['order_date']));
                
                $total = number_format($order['total_amount'], 2);
                
                $imgSrc = !empty($order['image']) ? htmlspecialchars($order['image']) : 'default-jersey.jpg';
                
                $statusClass = "status";
                if (strtolower($order['status']) == 'pending') $statusClass .= " pending";
                if (strtolower($order['status']) == 'cancelled') $statusClass .= " cancelled";
                if (strtolower($order['status']) == 'shipped') $statusClass .= " shipped";

                echo '
                <div class="order-info">
                    <div class="order-content-left">
                        <img src="' . $imgSrc . '" alt="Jersey" class="order-img">
                        <div class="order-details">
                            <h3>' . htmlspecialchars($order['jersey_name']) . '</h3>
                            <p><strong>Order ID:</strong> #JS-' . str_pad($order['order_id'], 5, '0', STR_PAD_LEFT) . '</p>
                            <p><strong>Date:</strong> ' . $date . '</p>
                            <p><strong>Total Paid:</strong> RM ' . $total . ' (Qty: ' . $order['quantity'] . ')</p>
                        </div>
                    </div>
                    <div class="' . $statusClass . '">' . htmlspecialchars($order['status']) . '</div>
                </div>';
            }
        } else {
            echo '<div class="no-orders">You haven\'t placed any orders yet. Head over to the catalog to grab some gear!</div>';
        }
        $orders_stmt->close();
        ?>

        <div class="review-section">
            <div class="text-center">
                <h2>Leave a Review</h2>
            </div>
            <form method="post" id="reviewForm">
                
                <label>Which Purchased Item Are You Reviewing?</label>
                <select name="jersey_name" required>
                    <option value="">-- Select a Kit --</option>
                    <?php
                    if ($jerseys_result && $jerseys_result->num_rows > 0) {
                        while ($jersey = $jerseys_result->fetch_assoc()) {
                            echo '<option value="' . htmlspecialchars($jersey['name']) . '">' . htmlspecialchars($jersey['name']) . '</option>';
                        }
                    } else {
                        echo '<option value="" disabled>No completed purchases found.</option>';
                    }
                    ?>
                </select>

                <label>Your Feedback</label>
                <textarea name="comment" rows="4" placeholder="How does the kit fit? How is the material quality?" required></textarea>

                <label>Rate This Item</label>
                <select name="rating" required>
                    <option value="">-- Select a rating --</option>
                    <option value="1">★☆☆☆☆ - Poor</option>
                    <option value="2">★★☆☆☆ - Fair</option>
                    <option value="3">★★★☆☆ - Good</option>
                    <option value="4">★★★★☆ - Very Good</option>
                    <option value="5">★★★★★ - Excellent!</option>
                </select>

                <button type="submit" name="submit_review">Submit Review</button>
            </form>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 <span>JerseyStore</span>. All rights reserved.</p>
    </footer>

</body>
</html>