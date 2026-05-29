<?php
include "db_connect.php";

// The exact email of your admin account (from our sample data)
$admin_email = 'admin@jerseystore.com';

// The new password we want to set
$plain_password = 'admin123'; 

// Generate a fresh, highly secure hash
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

// Force the update in the database
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $hashed_password, $admin_email);

echo "<div style='font-family: Arial; padding: 40px; text-align: center;'>";
if ($stmt->execute()) {
    if ($stmt->affected_rows > 0 || $stmt->insert_id !== -1) {
        echo "<h2 style='color: #10b981;'>✅ Admin Password Reset Successfully!</h2>";
        echo "<p><strong>Email:</strong> " . $admin_email . "</p>";
        echo "<p><strong>Password:</strong> " . $plain_password . "</p>";
        echo "<br><a href='login.php' style='padding: 10px 20px; background: #111827; color: white; text-decoration: none; border-radius: 5px;'>Go to Login Page</a>";
    } else {
        echo "<h2 style='color: #ef4444;'>⚠️ Warning: No account updated.</h2>";
        echo "<p>Are you sure the email <strong>" . $admin_email . "</strong> exists in your database?</p>";
    }
} else {
    echo "Database Error: " . $conn->error;
}
echo "</div>";

$stmt->close();
$conn->close();
?>