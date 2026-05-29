<?php
session_start();
include "db_connect.php";

// =========================================
// SECURITY CHECK: ONLY ADMINS ALLOWED
// =========================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// =========================================
// UPDATE ORDER STATUS
// =========================================
if (isset($_POST['update_status'])) {
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->bind_param("si", $_POST['status'], $_POST['order_id']);
    
    if($stmt->execute()) {
        echo "<script>alert('Order #".$_POST['order_id']." status updated to ".$_POST['status']."!');</script>";
    } else {
        echo "<script>alert('Error updating order status.');</script>";
    }
    $stmt->close();
}

// =========================================
// FETCH ALL ORDERS (Joined with Users table)
// =========================================
// Added u.phone to the SELECT query so we can display it!
$query = "
    SELECT o.order_id, o.order_date, o.total_amount, o.status, o.delivery_address, u.full_name, u.email, u.phone 
    FROM orders o 
    JOIN users u ON o.user_id = u.user_id 
    ORDER BY o.order_date DESC
";
$orders = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | JerseyStore Admin</title>
    <style>
        :root {
            --primary-dark: #111827;
            --accent-color: #f97316;
            --bg-light: #f3f4f6;
            --white: #ffffff;
            --text-main: #374151;
            --border-color: #d1d5db;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-light);
            margin: 0;
            color: var(--text-main);
        }
        
        nav {
            background: var(--primary-dark);
            color: var(--white);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        nav .logo {
            font-size: 24px;
            font-weight: 800;
            text-transform: uppercase;
        }

        nav .logo span {
            color: var(--accent-color);
        }

        nav a {
            color: var(--white);
            text-decoration: none;
            margin-left: 15px;
            background: #1f2937;
            padding: 8px 14px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            transition: 0.3s;
        }

        nav a:hover {
            background: var(--accent-color);
        }

        nav a.logout:hover {
            background: #ef4444;
        }

        .container {
            padding: 40px;
            max-width: 1300px;
            margin: 0 auto;
        }

        .card {
            background: var(--white);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            border-top: 4px solid var(--primary-dark);
            overflow-x: auto;
        }

        h2 {
            color: var(--primary-dark);
            margin-top: 0;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
            font-size: 14px;
        }

        th, td {
            border: 1px solid var(--border-color);
            padding: 12px;
            text-align: center;
            vertical-align: middle;
        }

        th {
            background: var(--primary-dark);
            color: var(--white);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        tr:nth-child(even) {
            background-color: #f9fafb;
        }
        
        .customer-info { text-align: left; line-height: 1.4; }
        .customer-info strong { display: block; color: var(--primary-dark); font-size: 15px; margin-bottom: 2px;}
        .customer-info small { color: #6b7280; display: block; }
        .customer-info .phone-tag { color: var(--accent-color); font-weight: bold; }

        .address-info {
            text-align: left;
            font-size: 13px;
            color: var(--text-main);
            max-width: 250px;
            line-height: 1.4;
        }

        select {
            padding: 8px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        select:focus { border-color: var(--accent-color); }
        
        button {
            background: var(--primary-dark);
            color: var(--white);
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            text-transform: uppercase;
            font-size: 12px;
            transition: 0.3s;
        }

        button:hover { background: var(--accent-color); }

        .status-badge {
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-Pending { color: #d97706; background: #fef3c7; }
        .status-Paid { color: #2563eb; background: #dbeafe; }
        .status-Shipped { color: #7c3aed; background: #ede9fe; }
        .status-Completed { color: #10b981; background: #d1fae5; }
        .status-Cancelled { color: #ef4444; background: #fee2e2; }
    </style>
</head>
<body>
    
    <nav>
        <div class="logo">Jersey<span>Store</span> Admin</div>
        <div>
            <a href="admin_home.php">Dashboard</a>
            <a href="admin_inventory.php">Inventory</a>
            <a href="admin_orders.php">Orders</a>
            <a href="admin_reports.php">Reports</a>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h2>Customer Orders</h2>
            
            <table>
                <tr>
                    <th>Order ID</th>
                    <th>Date & Time</th>
                    <th>Customer Details</th>
                    <th>Shipping Address</th>
                    <th>Total Paid</th>
                    <th>Current Status</th>
                    <th>Update Status</th>
                </tr>
                
                <?php if ($orders && $orders->num_rows > 0): ?>
                    <?php while ($o = $orders->fetch_assoc()) : ?>
                        <tr>
                            <td><strong>#JS-<?= str_pad($o['order_id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                            
                            <td><?= date("d M Y, H:i", strtotime($o['order_date'])) ?></td>
                            
                            <td class="customer-info">
                                <strong><?= htmlspecialchars($o['full_name']) ?></strong>
                                <small><?= htmlspecialchars($o['email']) ?></small>
                                <small class="phone-tag">
                                    <?= !empty($o['phone']) ? htmlspecialchars($o['phone']) : 'No phone provided' ?>
                                </small>
                            </td>

                            <td class="address-info">
                                <?= !empty($o['delivery_address']) ? nl2br(htmlspecialchars($o['delivery_address'])) : '<em style="color:#9ca3af;">No address provided</em>' ?>
                            </td>
                            
                            <td style="color: var(--accent-color); font-weight: bold;">
                                RM <?= number_format($o['total_amount'], 2) ?>
                            </td>
                            
                            <td>
                                <span class="status-badge status-<?= $o['status'] ?>">
                                    <?= htmlspecialchars($o['status']) ?>
                                </span>
                            </td>
                            
                            <td>
                                <form method="POST" style="display:flex; gap:10px; justify-content:center; align-items:center;">
                                    <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                                    <select name="status" required>
                                        <option value="Pending" <?= $o['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="Paid" <?= $o['status'] == 'Paid' ? 'selected' : '' ?>>Paid</option>
                                        <option value="Shipped" <?= $o['status'] == 'Shipped' ? 'selected' : '' ?>>Shipped</option>
                                        <option value="Completed" <?= $o['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                                        <option value="Cancelled" <?= $o['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" name="update_status">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7">No orders have been placed yet.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</body>
</html>