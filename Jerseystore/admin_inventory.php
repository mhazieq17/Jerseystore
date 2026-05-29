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
// CRUD OPERATIONS (WITH IMAGE UPLOAD)
// =========================================

// 1. ADD NEW JERSEY
if (isset($_POST['add'])) {
    $imagePath = 'default-jersey.jpg'; 

    // Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        
        // Auto-create folder if it doesn't exist
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // Create unique filename so images don't overwrite each other
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $imagePath = $target_file;
        }
    }

    $stmt = $conn->prepare("INSERT INTO jerseys (name, team_name, sku, season, price, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssdis", $_POST['name'], $_POST['team_name'], $_POST['sku'], $_POST['season'], $_POST['price'], $_POST['stock'], $imagePath);
    
    // ERROR HANDLING FOR DUPLICATE SKUs
    try {
        $stmt->execute();
        echo "<script>alert('Jersey added successfully!');</script>";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) { // 1062 is the MySQL error code for Duplicate Entry
            echo "<script>alert('Error: A jersey with this SKU already exists! Please use a unique SKU.');</script>";
        } else {
            echo "<script>alert('Database Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
    $stmt->close();
}

// 2. DELETE JERSEY
if (isset($_POST['delete_id'])) {
    $id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM jerseys WHERE jersey_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

// 3. EDIT JERSEY
if (isset($_POST['edit_id'])) {
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $new_filename = uniqid() . '.' . $file_extension;
        $target_file = $target_dir . $new_filename;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("UPDATE jerseys SET name=?, team_name=?, sku=?, season=?, price=?, stock=?, image=? WHERE jersey_id=?");
            $stmt->bind_param("ssssdisi", $_POST['name'], $_POST['team_name'], $_POST['sku'], $_POST['season'], $_POST['price'], $_POST['stock'], $target_file, $_POST['edit_id']);
        }
    } else {
        $stmt = $conn->prepare("UPDATE jerseys SET name=?, team_name=?, sku=?, season=?, price=?, stock=? WHERE jersey_id=?");
        $stmt->bind_param("ssssdii", $_POST['name'], $_POST['team_name'], $_POST['sku'], $_POST['season'], $_POST['price'], $_POST['stock'], $_POST['edit_id']);
    }
    
    // ERROR HANDLING FOR DUPLICATE SKUs
    try {
        $stmt->execute();
        echo "<script>alert('Jersey updated successfully!');</script>";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            echo "<script>alert('Error: You cannot change the SKU to one that is already in use by another jersey.');</script>";
        } else {
            echo "<script>alert('Database Error: " . addslashes($e->getMessage()) . "');</script>";
        }
    }
    $stmt->close();
}

// =========================================
// FETCH INVENTORY DATA
// =========================================
$jerseys = $conn->query("SELECT * FROM jerseys ORDER BY jersey_id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Inventory | JerseyStore</title>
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
            padding: 30px 40px;
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .card {
            background: var(--white);
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            border-top: 4px solid var(--primary-dark);
        }

        h2 {
            color: var(--primary-dark);
            margin-top: 0;
            text-transform: uppercase;
            width: 100%;
        }

        h3 {
            margin-top: 0;
            color: var(--primary-dark);
            text-transform: uppercase;
            font-size: 18px;
            border-bottom: 2px solid var(--accent-color);
            padding-bottom: 5px;
            display: inline-block;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            align-items: end;
            margin-top: 15px;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .input-group label {
            font-weight: bold;
            font-size: 12px;
            color: var(--primary-dark);
            text-transform: uppercase;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        input, button {
            padding: 10px 12px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            font-family: inherit;
            font-size: 14px;
            width: 100%;
            box-sizing: border-box;
        }

        input[type="file"] {
            padding: 7px;
            background: #f9fafb;
            cursor: pointer;
        }

        input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.2);
        }

        button {
            background: var(--primary-dark);
            color: var(--white);
            border: none;
            font-weight: bold;
            cursor: pointer;
            text-transform: uppercase;
            transition: 0.3s;
            margin-top: 5px;
        }

        button:hover {
            background: var(--accent-color);
        }

        button.action-btn {
            padding: 6px 12px;
            margin: 2px;
            font-size: 12px;
            width: auto;
            margin-top: 0;
        }

        button.delete-btn:hover {
            background: #ef4444;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            font-size: 14px;
            min-width: 900px;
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
        }

        tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #e5e7eb;
            background: #fff;
        }

        .edit-form {
            display: none;
            background: #fff7ed;
        }

        .edit-form td {
            padding: 25px;
            border-top: 2px dashed var(--accent-color);
            border-bottom: 2px dashed var(--accent-color);
        }
    </style>
    <script>
        function confirmDelete(id){
            if(confirm("Are you sure you want to delete this jersey from the inventory?")){
                document.getElementById('delForm'+id).submit();
            }
        }
        function toggleEdit(id){
            const form = document.getElementById('editForm'+id);
            form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'table-row' : 'none';
        }
    </script>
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
        <h2>Manage Inventory</h2>
        
        <div class="card">
            <h3>Add New Kit</h3>
            <form method="POST" enctype="multipart/form-data" class="form-grid">
                <div class="input-group">
                    <label>Jersey Image</label>
                    <input type="file" name="image" accept="image/*">
                </div>
                <div class="input-group">
                    <label>SKU (Stock Code)</label>
                    <input name="sku" placeholder="ARS-23-H" required>
                </div>
                <div class="input-group">
                    <label>Jersey Name</label>
                    <input name="name" placeholder="Arsenal Home" required>
                </div>
                <div class="input-group">
                    <label>Team Name</label>
                    <input name="team_name" placeholder="Arsenal FC" required>
                </div>
                <div class="input-group">
                    <label>Season</label>
                    <input name="season" placeholder="23/24" required>
                </div>
                <div class="input-group">
                    <label>Price (RM)</label>
                    <input type="number" step="0.01" name="price" placeholder="0.00" required>
                </div>
                <div class="input-group">
                    <label>Stock Qty</label>
                    <input type="number" name="stock" placeholder="0" required>
                </div>
                <div class="full-width">
                    <button name="add">+ Add to Catalog</button>
                </div>
            </form>
        </div>

        <div class="card" style="padding: 15px;">
            <div class="table-wrapper">
                <table style="border: none; margin: 0;">
                    <tr>
                        <th>Image</th>
                        <th>SKU</th>
                        <th>Name</th>
                        <th>Team</th>
                        <th>Season</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Actions</th>
                    </tr>
                    
                    <?php if($jerseys && $jerseys->num_rows > 0): ?>
                        <?php while($j = $jerseys->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <img src="<?= !empty($j['image']) ? htmlspecialchars($j['image']) : 'default-jersey.jpg' ?>" class="thumb" alt="Jersey">
                            </td>
                            <td><strong><?= htmlspecialchars($j['sku']) ?></strong></td>
                            <td><?= htmlspecialchars($j['name']) ?></td>
                            <td><?= htmlspecialchars($j['team_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($j['season']) ?></td>
                            <td style="color: var(--accent-color); font-weight: bold;">RM <?= number_format($j['price'], 2) ?></td>
                            <td><?= (int)$j['stock'] ?></td>
                            <td>
                                <button type="button" class="action-btn" onclick="toggleEdit(<?= $j['jersey_id'] ?>)">Edit</button>
                                <form id="delForm<?= $j['jersey_id'] ?>" method="POST" style="display:inline;">
                                    <input type="hidden" name="delete_id" value="<?= $j['jersey_id'] ?>">
                                    <button type="button" class="action-btn delete-btn" onclick="confirmDelete(<?= $j['jersey_id'] ?>)">Delete</button>
                                </form>
                            </td>
                        </tr>

                        <tr id="editForm<?= $j['jersey_id'] ?>" class="edit-form">
                            <td colspan="8">
                                <form method="POST" enctype="multipart/form-data" class="form-grid">
                                    <input type="hidden" name="edit_id" value="<?= $j['jersey_id'] ?>">
                                    
                                    <div class="input-group">
                                        <label>Update Image</label>
                                        <input type="file" name="image" accept="image/*">
                                    </div>
                                    <div class="input-group">
                                        <label>SKU</label>
                                        <input name="sku" value="<?= htmlspecialchars($j['sku']) ?>" required>
                                    </div>
                                    <div class="input-group">
                                        <label>Name</label>
                                        <input name="name" value="<?= htmlspecialchars($j['name']) ?>" required>
                                    </div>
                                    <div class="input-group">
                                        <label>Team Name</label>
                                        <input name="team_name" value="<?= htmlspecialchars($j['team_name'] ?? '') ?>" required>
                                    </div>
                                    <div class="input-group">
                                        <label>Season</label>
                                        <input name="season" value="<?= htmlspecialchars($j['season']) ?>" required>
                                    </div>
                                    <div class="input-group">
                                        <label>Price (RM)</label>
                                        <input type="number" step="0.01" name="price" value="<?= $j['price'] ?>" required>
                                    </div>
                                    <div class="input-group">
                                        <label>Stock Qty</label>
                                        <input type="number" name="stock" value="<?= $j['stock'] ?>" required>
                                    </div>
                                    
                                    <div class="full-width">
                                        <button type="submit">Save Changes</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8">No jerseys found in the inventory.</td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
</body>
</html>