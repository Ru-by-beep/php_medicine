<?php
session_start();

// Hardcoded users (simulate database)
$users = [
    "admin" => ["password" => "admin123", "role" => "admin"],
    "staff" => ["password" => "staff123", "role" => "staff"]
];

$error = "";
$success = "";

// Handle login
if (isset($_POST["login"])) {
    $username = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    if (isset($users[$username]) && $users[$username]["password"] === $password) {
        // Set session
        $_SESSION["username"] = $username;
        $_SESSION["role"] = $users[$username]["role"];

        // ✅ Save login to logbook (user_logs table)
        $conn = new mysqli("localhost", "root", "", "medicine_inventory");
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        $stmt = $conn->prepare("INSERT INTO user_logs (username, login_time) VALUES (?, NOW())");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->close();
        $conn->close();

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "❌ Invalid username or password!";
    }
}

// Handle change password
if (isset($_POST["change_password"])) {
    $username = trim($_POST["cp_username"]);
    $old_pass = trim($_POST["old_password"]);
    $new_pass = trim($_POST["new_password"]);

    if (isset($users[$username]) && $users[$username]["password"] === $old_pass) {
        // Normally update database here
        $users[$username]["password"] = $new_pass;
        $success = "✅ Password changed successfully!";
    } else {
        $error = "❌ Invalid username or old password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - Medicine Inventory</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 0;
      height: 100vh;
      display: flex;
      flex-direction: column;
      background: url('cover.jpg') no-repeat center center/cover;
      color: white;
    }

    /* 🌐 NAVBAR */
    .navbar {
      background: rgba(44, 62, 80, 0.95);
      padding: 12px 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      color: white;
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .navbar h1 {
      margin: 0;
      font-size: 20px;
    }
    .navbar a {
      color: white;
      text-decoration: none;
      margin-left: 15px;
      padding: 6px 12px;
      border-radius: 6px;
      transition: background 0.3s;
    }
    .navbar a:hover {
      background: #3498db;
    }

    /* Main layout */
    .main-container {
      flex: 1;
      display: flex;
    }

    /* Left side (branding text) */
    .left-side {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
      font-size: 60px;
      font-weight: bold;
      text-align: center;
      text-shadow: 2px 2px 6px rgba(0,0,0,0.5);
    }

    /* Right side (login form) */
    .right-side {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .login-container {
      background: rgba(255,255,255,0.9);
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.3);
      width: 320px;
      text-align: center;
      animation: fadeIn 0.5s ease-in-out;
      color: #2c3e50;
    }

    h2 {
      margin-bottom: 20px;
      color: #2c3e50;
    }

    input {
      width: 90%;
      padding: 12px;
      margin: 10px 0;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 14px;
    }

    button {
      width: 100%;
      padding: 12px;
      background: #3498db;
      color: white;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      font-weight: bold;
      font-size: 15px;
      margin-top: 5px;
    }

    button:hover {
      background: #2980b9;
    }

    .link-btn {
      background: none;
      border: none;
      color: #3498db;
      font-size: 14px;
      cursor: pointer;
      margin-top: 10px;
    }

    .error { color: red; margin-top: 10px; font-size: 14px; }
    .success { color: green; margin-top: 10px; font-size: 14px; }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Popup modal (hidden by default) */
    .modal {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0; 
      top: 0;
      width: 100%; 
      height: 100%;
      background: rgba(0,0,0,0.6);
      justify-content: center;
      align-items: center;
    }
    .modal.active { display: flex; }

    .modal-content {
      background: white;
      padding: 25px;
      border-radius: 10px;
      width: 350px;
      text-align: center;
      color: #2c3e50;
      position: relative;
    }
    .close {
      position: absolute;
      top: 10px; right: 15px;
      font-size: 18px;
      cursor: pointer;
      color: #333;
    }
  </style>
</head>
<body>
  <!-- 🌐 NAVBAR -->
  <div class="navbar">
    <h1>Medicine Inventory</h1>
    <div>
      <a href="logbook.php">📖 View Logbook</a>
    </div>
  </div>

  <!-- Main layout -->
  <div class="main-container">
    <!-- Left branding -->
    <div class="left-side">
      HEALTH TECH <br> SOLUTION
    </div>

    <!-- Right login form -->
    <div class="right-side">
      <div class="login-container">
        <h2>Medicine Inventory Login</h2>
        <form method="POST" action="">
          <input type="text" name="username" placeholder="Enter Username" required>
          <input type="password" name="password" placeholder="Enter Password" required>
          <button type="submit" name="login">Login</button>
        </form>

        <button class="link-btn" onclick="openModal()">Change Password</button>

        <?php 
          if (!empty($error)) echo "<div class='error'>$error</div>"; 
          if (!empty($success)) echo "<div class='success'>$success</div>"; 
        ?>
      </div>
    </div>
  </div>

  <!-- Change Password Modal -->
  <div class="modal" id="passwordModal">
    <div class="modal-content">
      <span class="close" onclick="closeModal()">&times;</span>
      <h3>Change Password</h3>
      <form method="POST" action="">
        <input type="text" name="cp_username" placeholder="Username" required>
        <input type="password" name="old_password" placeholder="Old Password" required>
        <input type="password" name="new_password" placeholder="New Password" required>
        <button type="submit" name="change_password">Update Password</button>
      </form>
    </div>
  </div>

  <script>
    function openModal() {
      document.getElementById("passwordModal").style.display = "flex";
    }
    function closeModal() {
      document.getElementById("passwordModal").style.display = "none";
    }
  </script>
</body>
</html>
