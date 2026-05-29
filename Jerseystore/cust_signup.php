<?php
include "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];

    // 1. Server-side Password Complexity Check
    $uppercase = preg_match('@[A-Z]@', $password);
    $lowercase = preg_match('@[a-z]@', $password);
    $number    = preg_match('@[0-9]@', $password);

    if (!$uppercase || !$lowercase || !$number || strlen($password) < 8) {
        echo "<script>alert('Error: Password does not meet security requirements.');</script>";
    } 
    // 2. Check if passwords match
    elseif ($password !== $confirm) {
        echo "<script>alert('Passwords do not match. Please try again.');</script>";
    } 
    else {
        // 3. HASH THE PASSWORD
        // PASSWORD_DEFAULT securely hashes the password using the bcrypt algorithm
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert into the 'users' table using the HASHED password
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $full_name, $email, $hashed_password);

        if ($stmt->execute()) {
            // Note: Make sure it points to your universal login.php page
            echo "<script>alert('Registration successful! Welcome to the squad.'); window.location.href='login.php';</script>";
        } else {
            echo "<script>alert('Error: That email already exists or an issue occurred.');</script>";
        }
        
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | JerseyStore</title>
    <style>
        :root {
            --primary-dark: #111827; 
            --accent-color: #f97316; 
            --bg-light: #f3f4f6;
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
            margin: 20px 0;
        }

        h2 {
            text-align: center;
            color: var(--primary-dark);
            margin-top: 0;
            margin-bottom: 5px;
            font-size: 28px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        h2 span { color: var(--accent-color); }

        p.subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 25px;
            margin-top: 0;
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
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 15px;
            transition: border-color 0.3s ease;
        }

        input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.2);
        }

        .password-note {
            font-size: 11px;
            color: #6b7280;
            margin-top: 5px;
            margin-bottom: 0;
            line-height: 1.4;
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
            transition: background 0.3s ease, transform 0.1s ease;
        }

        button:hover { background: var(--accent-color); }
        button:active { transform: scale(0.98); }

        .link { text-align: center; margin-top: 20px; font-size: 14px; }
        .link a { color: var(--primary-dark); text-decoration: none; font-weight: bold; transition: color 0.3s ease; }
        .link a:hover { color: var(--accent-color); }
    </style>
    <script>
        function validateForm() {
            const pass = document.getElementById("password").value;
            const confirm = document.getElementById("confirm").value;
            
            // Client-side Javascript regex validation
            const hasUpperCase = /[A-Z]/.test(pass);
            const hasLowerCase = /[a-z]/.test(pass);
            const hasNumbers = /\d/.test(pass);

            if (pass.length < 8 || !hasUpperCase || !hasLowerCase || !hasNumbers) {
                alert("Password must be at least 8 characters long and include an uppercase letter, a lowercase letter, and a number.");
                return false;
            }

            if (pass !== confirm) {
                alert("Passwords do not match. Please ensure both fields are identical.");
                return false;
            }
            return true;
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Jersey<span>Store</span></h2>
        <p class="subtitle">Create your fan account</p>
        
        <form method="post" onsubmit="return validateForm()">
            <label for="full_name">Full Name</label>
            <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" required>
            
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>
            
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Create a password" required>
            <p class="password-note">Must be at least 8 characters, include an uppercase letter, lowercase letter, and a number.</p>
            
            <label for="confirm">Confirm Password</label>
            <input type="password" id="confirm" name="confirm" placeholder="Repeat your password" required>
            
            <button type="submit">Register</button>
        </form>
        
        <div class="link">
            <p>Already have an account? <a href="login.php">Login</a></p>
        </div>
    </div>
</body>
</html>