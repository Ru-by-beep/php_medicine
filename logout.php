<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root"; // change if needed
$password = "";     // change if needed
$dbname = "medicine_inventory";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// If user is logged in, update their logout_time
if (isset($_SESSION["username"])) {
    $username = $_SESSION["username"];

    // Update the last login record for this user
    $sql = "UPDATE user_logs 
            SET logout_time = NOW() 
            WHERE username = '$username' 
            ORDER BY id DESC 
            LIMIT 1";
    $conn->query($sql);
}

// Clear session and destroy
session_unset();
session_destroy();

$conn->close();

// Redirect back to login page
header("Location: login.php");
exit;
?>
