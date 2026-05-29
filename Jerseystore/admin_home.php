<?php
session_start();

// =========================================
// SECURITY CHECK: ONLY ADMINS ALLOWED
// =========================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // If they aren't logged in, or they are a normal customer, kick them out!
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | JerseyStore</title>
    <style>
        :root {
            --primary-dark: #111827;
            --accent-color: #f97316;
            --accent-hover: #ea580c;
            --bg-light: #f3f4f6;
            --white: #ffffff;
            --text-main: #374151;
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

        nav {
            background-color: var(--primary-dark);
            color: var(--white);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        nav .logo {
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        nav .logo span {
            color: var(--accent-color);
        }

        nav a {
            color: var(--white);
            text-decoration: none;
            margin-left: 20px;
            background: #1f2937;
            padding: 10px 18px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            transition: 0.3s ease;
        }

        nav a:hover {
            background-color: var(--accent-color);
        }

        nav a.logout-btn:hover {
            background-color: #ef4444;
        }

        .container {
            padding: 50px 20px;
            max-width: 1100px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
            flex: 1;
        }

        .container h2 {
            color: var(--primary-dark);
            margin-top: 0;
            margin-bottom: 5px;
            font-size: 28px;
            text-transform: uppercase;
        }

        .container p {
            color: #6b7280;
            font-size: 16px;
            margin-bottom: 40px;
        }

        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
        }

        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 6px 12px rgba(0,0,0,0.05);
            padding: 35px 30px;
            text-align: left;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-top: 4px solid var(--primary-dark);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
            border-top: 4px solid var(--accent-color);
        }

        .card h3 {
            color: var(--primary-dark);
            margin-top: 0;
            font-size: 20px;
            text-transform: uppercase;
        }

        .card p {
            color: var(--text-main);
            font-size: 14px;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .card a {
            text-decoration: none;
            color: var(--white);
            background: var(--primary-dark);
            font-weight: bold;
            display: inline-block;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            text-transform: uppercase;
            transition: 0.3s ease;
        }

        .card a:hover {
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
    
    <nav>
        <div class="logo">Jersey<span>Store</span> Admin</div>
        <div>
            <a href="admin_profile.php">Profile</a>
            <a href="logout.php" class="logout-btn">Log Out</a>
        </div>
    </nav>

    <div class="container">
        <h2>Welcome to the Staff Portal!</h2>
        <p>Select a module below to manage the store operations.</p>

        <div class="card-grid">
            <div class="card">
                <h3>Manage Inventory</h3>
                <p>Add new kits, update stock quantities, or remove old jerseys from the catalog.</p>
                <a href="admin_inventory.php">Go to Inventory</a>
            </div>

            <div class="card">
                <h3>Manage Orders</h3>
                <p>View customer orders, track payments, and update delivery/shipping statuses.</p>
                <a href="admin_orders.php">Go to Orders</a>
            </div>

            <div class="card">
                <h3>Reports & Analytics</h3>
                <p>View sales history, revenue generated, and generate performance reports.</p>
                <a href="admin_reports.php">Go to Reports</a>
            </div>
        </div>
    </div>

    <footer>
        <p>&copy; 2026 <span>JerseyStore</span>. Internal Staff Portal.</p>
    </footer>

</body>
</html>