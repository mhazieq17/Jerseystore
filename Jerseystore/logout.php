<?php
// 1. Start the session so PHP knows which session to destroy
session_start();

// 2. Unset all the session variables (like user_id, checkout_data, etc.)
session_unset();

// 3. Completely destroy the session
session_destroy();

// 4. Redirect the user back to the login page
header("Location: login.php");
exit();
?>