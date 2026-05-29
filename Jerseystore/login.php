<?php
session_start();
include "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // We select the user_id, role, AND the securely hashed password from the database
    $stmt = $conn->prepare("SELECT user_id, role, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    // If an account with that email exists...
    if ($stmt->num_rows == 1) {
        $stmt->bind_result($user_id, $role, $db_hashed_password);
        $stmt->fetch();
        
        // =========================================
        // SECURE PASSWORD VERIFICATION
        // =========================================
        // We compare the typed password against the hashed password in the DB
        if (password_verify($password, $db_hashed_password)) {
            
            // Passwords match! Store user info in the session
            $_SESSION['user_id'] = $user_id;
            $_SESSION['role'] = $role; // Remembers if they are an admin or customer
            
            // THE MAGIC TRAFFIC CONTROLLER
            if ($role === 'admin') {
                echo "<script>alert('Admin Access Granted.'); window.location.href='admin_home.php';</script>";
            } else {
                echo "<script>alert('Welcome back to JerseyStore!'); window.location.href='cust_catalog.php';</script>";
            }
        } else {
            // Password was wrong
            echo "<script>alert('Invalid email or password. Please try again.');</script>";
        }
    } else {
        // Email was not found
        echo "<script>alert('Invalid email or password. Please try again.');</script>";
    }
    $stmt->close();
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | JerseyStore</title>
    <style>
        :root {
            --primary-dark: #111827;
            --accent-color: #f97316;
            --white: #ffffff;
            --text-main: #374151;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary-dark), #1f2937);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            color: var(--text-main);
        }

        .container {
            background: var(--white);
            padding: 40px 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 350px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
        }

        h2 {
            text-align: center;
            color: var(--primary-dark);
            margin-top: 0;
            margin-bottom: 25px;
            font-size: 28px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        h2 span {
            color: var(--accent-color);
        }

        form {
            display: flex;
            flex-direction: column;
        }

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
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 15px;
            transition: 0.3s ease;
        }

        input:focus {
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
            transition: 0.3s ease;
        }

        button:hover {
            background: var(--accent-color);
        }

        .link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }

        .link a {
            color: var(--primary-dark);
            text-decoration: none;
            font-weight: bold;
        }

        .link a:hover {
            color: var(--accent-color);
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Jersey<span>Store</span></h2>
        
        <form method="post" action="login.php">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>
            
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
            
            <button type="submit">Login</button>
        </form>
        
        <div class="link">
            <p>Don't have an account? <a href="cust_signup.php">Sign Up</a></p>
        </div>
    </div>
</body>
</html>