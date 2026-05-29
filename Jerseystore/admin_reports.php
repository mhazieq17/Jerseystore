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

// 1. Get total jerseys in inventory
$totalJerseys = $conn->query("SELECT COUNT(*) c FROM jerseys")->fetch_assoc()['c'];

// 2. Get total orders ever placed
$totalOrders = $conn->query("SELECT COUNT(*) c FROM orders")->fetch_assoc()['c'];

// 3. Get total sales revenue (only from 'Completed' orders)
$totalSales = $conn->query("SELECT IFNULL(SUM(total_amount),0) s FROM orders WHERE status='Completed'")->fetch_assoc()['s'];

// 4. Get recent 10 orders with customer names
$history_query = "
    SELECT o.order_id, o.order_date, o.total_amount, o.status, u.full_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.user_id 
    ORDER BY o.order_date DESC 
    LIMIT 10
";
$history = $conn->query($history_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics | JerseyStore</title>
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
            display: flex;
            flex-direction: column;
            min-height: 100vh;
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
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
            flex: 1;
        }
        
        .stats {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: var(--primary-dark);
            color: var(--white);
            border-radius: 12px;
            padding: 30px 20px;
            flex: 1;
            min-width: 250px;
            text-align: center;
            box-shadow: 0 6px 12px rgba(0,0,0,0.1);
            border-bottom: 5px solid var(--accent-color);
        }

        .stat-box h3 {
            margin: 0 0 10px 0;
            font-size: 16px;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-box h2 {
            margin: 0;
            font-size: 36px;
        }
        
        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            padding: 30px;
            border-top: 4px solid var(--primary-dark);
            overflow-x: auto;
        }

        .card h2 {
            color: var(--primary-dark);
            margin-top: 0;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
            font-size: 15px;
        }

        th, td {
            border: 1px solid var(--border-color);
            padding: 15px 12px;
            text-align: center;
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
        
        .status-badge {
            font-weight: bold;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 12px;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-Pending {
            color: #d97706;
            background: #fef3c7;
        }

        .status-Paid {
            color: #2563eb;
            background: #dbeafe;
        }

        .status-Shipped {
            color: #7c3aed;
            background: #ede9fe;
        }

        .status-Completed {
            color: #10b981;
            background: #d1fae5;
        }

        .status-Cancelled {
            color: #ef4444;
            background: #fee2e2;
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
        
        <div class="stats">
            <div class="stat-box">
                <h3>Total Unique Kits</h3>
                <h2><?= $totalJerseys ?></h2>
            </div>
            <div class="stat-box">
                <h3>Total Orders</h3>
                <h2><?= $totalOrders ?></h2>
            </div>
            <div class="stat-box">
                <h3>Completed Sales</h3>
                <h2 style="color: var(--accent-color);">RM <?= number_format($totalSales, 2) ?></h2>
            </div>
        </div>

        <div class="card">
            <h2>Recent Sales History</h2>
            <table>
                <tr>
                    <th>Order ID</th>
                    <th>Date</th>
                    <th>Customer Name</th>
                    <th>Total (RM)</th>
                    <th>Status</th>
                </tr>
                
                <?php if ($history && $history->num_rows > 0): ?>
                    <?php while ($h = $history->fetch_assoc()) : ?>
                        <tr>
                            <td><strong>#JS-<?= str_pad($h['order_id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><?= date("d M Y", strtotime($h['order_date'])) ?></td>
                            <td><?= htmlspecialchars($h['full_name']) ?></td>
                            <td style="font-weight: bold;">RM <?= number_format($h['total_amount'], 2) ?></td>
                            <td>
                                <span class="status-badge status-<?= $h['status'] ?>">
                                    <?= htmlspecialchars($h['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">No sales history found.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 <span>JerseyStore</span>. Internal Staff Portal.</p>
    </footer>

</body>
</html>