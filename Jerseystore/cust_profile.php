<?php
session_start();
include "db_connect.php";

// Use user_id from the unified login script
$user_id = $_SESSION['user_id'] ?? null;

if (!$user_id) {
    header("Location: login.php");
    exit();
}

// Fetch current user data from the 'users' table
$stmt = $conn->prepare("SELECT full_name, email, password, phone, address FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($full_name, $email, $db_hashed_password, $phone, $address);
$stmt->fetch();
$stmt->close();

$message = "";

// Handle update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_phone = $_POST['phone'];
    $new_address = $_POST['address'];
    
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $password_to_save = $db_hashed_password; // Keep old password by default
    $has_error = false;

    // ONLY attempt password change if the user typed something in the new password box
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

    // If there were no errors with the password (or they just updated phone/address)
    if (!$has_error) {
        $update = $conn->prepare("UPDATE users SET password = ?, phone = ?, address = ? WHERE user_id = ?");
        $update->bind_param("sssi", $password_to_save, $new_phone, $new_address, $user_id);

        if ($update->execute()) {
            // Update the variables so the page shows the new info instantly
            $phone = $new_phone;
            $address = $new_address;
            $db_hashed_password = $password_to_save;
            $message = "<script>alert('Profile updated successfully!');</script>";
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
    <title>My Profile | JerseyStore</title>
    <style>
        /* =========================================
           Modern Sports Theme CSS
           ========================================= */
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

        /* --- Header Navigation --- */
        header {
            background: var(--primary-dark);
            color: var(--white);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        header h1 { margin: 0; font-size: 26px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; }
        header h1 span { color: var(--accent-color); }

        header nav a {
            color: var(--white);
            margin-left: 25px;
            text-decoration: none;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            transition: color 0.3s ease;
        }
        header nav a:hover, header nav a.active { color: var(--accent-color); }

        /* --- Sub-Header --- */
        .sub-header { background: #1f2937; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid var(--accent-color); }
        .sub-header h2 { margin: 0; font-size: 22px; color: var(--white); text-transform: uppercase; letter-spacing: 1px;}

        .sub-header .nav-btn {
            color: var(--white);
            margin-left: 15px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            text-transform: uppercase;
            transition: color 0.3s ease;
        }
        .sub-header .nav-btn:hover { color: var(--accent-color); }
        .sub-header .nav-btn.active { color: var(--accent-color); }

        .logout-btn {
            background: #ef4444; 
            padding: 8px 15px;
            border-radius: 6px;
            margin-left: 20px !important;
        }
        .logout-btn:hover { background: #dc2626 !important; color: var(--white) !important; }

        /* --- Form Container --- */
        .container {
            max-width: 600px;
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
            font-size: 28px;
            text-transform: uppercase;
        }

        .text-center { text-align: center; }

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
            font-size: 14px;
            text-transform: uppercase;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 15px;
            font-family: inherit;
            transition: border-color 0.3s ease;
        }

        input:focus { outline: none; border-color: var(--accent-color); box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.2); }

        input[readonly] { background-color: var(--bg-light); color: #9ca3af; cursor: not-allowed; border-color: #e5e7eb; }

        .password-note {
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
            margin-bottom: 0;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 35px;
            border: none;
            border-radius: 6px;
            background: var(--primary-dark);
            color: var(--white);
            font-weight: bold;
            font-size: 16px;
            text-transform: uppercase;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.1s ease;
        }

        button:hover { background: var(--accent-color); }
        button:active { transform: scale(0.98); }

        footer { text-align: center; background: var(--primary-dark); color: var(--white); padding: 20px; font-size: 14px; margin-top: auto; }
        footer span { color: var(--accent-color); font-weight: bold; }
    </style>
    <script>
        function validateProfile() {
            const newPass = document.getElementById("new_password").value;
            const confirmPass = document.getElementById("confirm_password").value;
            const currentPass = document.getElementById("current_password").value;

            // If user is trying to change password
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

    <header>
        <h1>Jersey<span>Store</span></h1>
        <nav>
            <a href="cust_catalog.php">Catalog</a>
        </nav>
    </header>

    <div class="sub-header">
        <h2>Player Dashboard</h2>
        <nav>
            <a href="cust_orders.php" class="nav-btn">My Orders</a>
            <a href="cust_profile.php" class="nav-btn active">My Profile</a>
            <a href="logout.php" class="nav-btn logout-btn">Log Out</a>
        </nav>
    </div>

    <div class="container">
        <div class="text-center">
            <h2 class="page-title">My Profile</h2>
        </div>
        
        <form method="post" action="cust_profile.php" onsubmit="return validateProfile()">
            
            <!-- SECTION 1: PERSONAL DETAILS -->
            <label>Full Name</label>
            <input type="text" value="<?php echo htmlspecialchars($full_name ?? ''); ?>" readonly title="Name cannot be changed">

            <label>Email Address (Login ID)</label>
            <input type="email" value="<?php echo htmlspecialchars($email ?? ''); ?>" readonly title="Email cannot be changed">

            <label>Phone Number</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($phone ?? ''); ?>" placeholder="e.g., +60 12-345 6789">

            <label>Delivery Address</label>
            <input type="text" name="address" value="<?php echo htmlspecialchars($address ?? ''); ?>" placeholder="Enter your full shipping address">

            <!-- SECTION 2: SECURE PASSWORD CHANGE -->
            <div class="section-divider">Change Password (Optional)</div>
            <p class="password-note" style="margin-top: -10px; margin-bottom: 15px;">Leave these fields blank if you do not want to change your password.</p>

            <label>Current Password</label>
            <input type="password" name="current_password" id="current_password" placeholder="Enter current password to authorize changes">

            <label>New Password</label>
            <input type="password" name="new_password" id="new_password" placeholder="Create a new password">
            <p class="password-note">Must be at least 8 characters, include an uppercase letter, lowercase letter, and a number.</p>

            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" id="confirm_password" placeholder="Repeat your new password">

            <button type="submit">Update Profile</button>
        </form>
    </div>

    <footer>
        <p>&copy; 2026 <span>JerseyStore</span>. All rights reserved.</p>
    </footer>

</body>
</html>