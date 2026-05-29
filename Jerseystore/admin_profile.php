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

$user_id = $_SESSION['user_id'];
$message = "";

// =========================================
// FETCH CURRENT ADMIN DATA
// =========================================
$stmt = $conn->prepare("SELECT full_name, email, password, phone, address FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($full_name, $email, $db_hashed_password, $phone, $address);
$stmt->fetch();
$stmt->close();

// =========================================
// UPDATE PROFILE LOGIC
// =========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_full_name = $_POST['full_name'];
    $new_phone = $_POST['phone'];
    $new_address = $_POST['address'];
    
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $password_to_save = $db_hashed_password; // Keep old password by default
    $has_error = false;

    // ONLY attempt password change if the admin typed something in the new password box
    if (!empty($new_password)) {
        
        // 1. Verify current password
        if (empty($current_password) || !password_verify($current_password, $db_hashed_password)) {
            $message = "<script>alert('Error: Your current password is incorrect.');</script>";
            $has_error = true;
        } 
        // 2. Check if new passwords match
        elseif ($new_password !== $confirm_password) {
            $message = "<script>alert('Error: New passwords do not match.');</script>";
            $has_error = true;
        } 
        // 3. Check password complexity
        else {
            $uppercase = preg_match('@[A-Z]@', $new_password);
            $lowercase = preg_match('@[a-z]@', $new_password);
            $number    = preg_match('@[0-9]@', $new_password);

            if (!$uppercase || !$lowercase || !$number || strlen($new_password) < 8) {
                $message = "<script>alert('Error: New password does not meet security requirements.');</script>";
                $has_error = true;
            } else {
                // Everything is good, hash the new password!
                $password_to_save = password_hash($new_password, PASSWORD_DEFAULT);
            }
        }
    }

    // If there were no errors with the password (or they just updated text fields)
    if (!$has_error) {
        $update = $conn->prepare("UPDATE users SET full_name = ?, password = ?, phone = ?, address = ? WHERE user_id = ?");
        $update->bind_param("ssssi", $new_full_name, $password_to_save, $new_phone, $new_address, $user_id);

        if ($update->execute()) {
            // Update the variables so the page shows the new info instantly
            $full_name = $new_full_name;
            $phone = $new_phone;
            $address = $new_address;
            $db_hashed_password = $password_to_save;
            $message = "<script>alert('Staff profile updated successfully!');</script>";
        } else {
            $message = "<script>alert('Error updating profile: " . $conn->error . "');</script>";
        }
        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Profile | JerseyStore</title>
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

        nav a:hover { background: var(--accent-color); }
        nav a.logout:hover { background: #ef4444; }

        .container {
            padding: 40px;
            max-width: 600px;
            margin: 40px auto;
            width: 100%;
            box-sizing: border-box;
            flex: 1;
        }
        
        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
            padding: 40px;
            border-top: 5px solid var(--primary-dark);
        }
        
        .card-header { text-align: center; margin-bottom: 30px; }
        .card-header h2 { color: var(--primary-dark); margin: 0 0 5px 0; text-transform: uppercase; font-size: 26px; }
        .card-header p { color: #6b7280; font-weight: bold; letter-spacing: 1px; font-size: 13px; margin: 0; text-transform: uppercase; }
        
        .badge {
            background: var(--accent-color);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            vertical-align: middle;
            margin-left: 10px;
        }

        .section-divider {
            margin-top: 30px;
            margin-bottom: 15px;
            padding-top: 25px;
            border-top: 2px dashed var(--border-color);
            color: var(--primary-dark);
            font-size: 18px;
            font-weight: bold;
            text-transform: uppercase;
        }

        form { display: flex; flex-direction: column; }
        
        label {
            font-weight: bold;
            display: block;
            margin-top: 15px;
            color: var(--primary-dark);
            font-size: 13px;
            text-transform: uppercase;
        }
        
        input {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-family: inherit;
            font-size: 15px;
            box-sizing: border-box;
            transition: border-color 0.3s ease;
        }

        input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.2);
        }
        
        input[readonly] { background-color: var(--bg-light); color: #9ca3af; cursor: not-allowed; }

        .password-note {
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
            margin-bottom: 0;
        }

        button {
            background: var(--primary-dark);
            color: var(--white);
            border: none;
            padding: 15px;
            margin-top: 30px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            text-transform: uppercase;
            transition: 0.3s;
        }

        button:hover { background: var(--accent-color); }
        button:active { transform: scale(0.98); }

        footer { text-align: center; background: var(--primary-dark); color: var(--white); padding: 20px; font-size: 14px; margin-top: auto; }
        footer span { color: var(--accent-color); font-weight: bold; }
    </style>
    <script>
        function validateAdminProfile() {
            const newPass = document.getElementById("new_password").value;
            const confirmPass = document.getElementById("confirm_password").value;
            const currentPass = document.getElementById("current_password").value;

            // If admin is trying to change password
            if (newPass.length > 0) {
                if (currentPass.length === 0) {
                    alert("Please enter your Current Password to authorize the change.");
                    return false;
                }

                const hasUpperCase = /[A-Z]/.test(newPass);
                const hasLowerCase = /[a-z]/.test(newPass);
                const hasNumbers = /\d/.test(newPass);

                if (newPass.length < 8 || !hasUpperCase || !hasLowerCase || !hasNumbers) {
                    alert("New Password must be at least 8 characters long and include an uppercase letter, a lowercase letter, and a number.");
                    return false;
                }

                if (newPass !== confirmPass) {
                    alert("New Passwords do not match.");
                    return false;
                }
            }
            return true;
        }
    </script>
</head>
<body>

    <?php echo $message; ?>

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
            
            <div class="card-header">
                <h2>Staff Profile <span class="badge">ADMIN</span></h2>
                <p>Manage your internal account credentials</p>
            </div>

            <form method="POST" action="" onsubmit="return validateAdminProfile()">
                
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($full_name ?? '') ?>" required>

                <label>Staff Email Address (Read Only)</label>
                <input type="email" value="<?= htmlspecialchars($email ?? '') ?>" readonly title="Email cannot be changed">

                <label>Contact Number</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($phone ?? '') ?>" placeholder="e.g. 012-345 6789">

                <label>Headquarters / Branch Address</label>
                <input type="text" name="address" value="<?= htmlspecialchars($address ?? '') ?>" placeholder="Enter office or branch address">

                <div class="section-divider">Change Password (Optional)</div>
                <p class="password-note" style="margin-top: -10px; margin-bottom: 15px;">Leave these fields blank if you do not want to change your password.</p>

                <label>Current Password</label>
                <input type="password" name="current_password" id="current_password" placeholder="Enter current password to authorize changes">

                <label>New Password</label>
                <input type="password" name="new_password" id="new_password" placeholder="Create a new password">
                <p class="password-note">Must be at least 8 characters, include an uppercase letter, lowercase letter, and a number.</p>

                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" placeholder="Repeat your new password">

                <button type="submit">Update Staff Profile</button>
            </form>
            
        </div>
    </div>

    <footer>
        <p>&copy; 2026 <span>JerseyStore</span>. Internal Staff Portal.</p>
    </footer>

</body>
</html>