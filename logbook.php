<?php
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

// Fetch login/logout logs
$sql = "SELECT username, login_time, logout_time FROM user_logs ORDER BY login_time DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logbook - Medicine Inventory</title>
  <style>
    body {
      margin: 0;
      font-family: "Segoe UI", Arial, sans-serif;
      background: url("cover.jpg") no-repeat center center fixed;
      background-size: cover;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    header {
      background: rgba(0, 123, 255, 0.75);
      padding: 0.7rem 2rem;
      color: white;
      display: flex;
      justify-content: space-between;
      align-items: center;
      backdrop-filter: blur(6px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }

    header h2 {
      margin: 0;
      font-size: 1.5rem;
      font-weight: bold;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    header h2 img {
      height: 40px;
      width: 40px;
      border-radius: 50%;
    }

    .back-btn {
      background: #ffffff;
      border: none;
      color: #007bff;
      padding: 10px 18px;
      border-radius: 20px;
      font-weight: bold;
      cursor: pointer;
      font-size: 0.95rem;
      transition: 0.3s;
      box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    }

    .back-btn:hover {
      background: #e6e6e6;
      transform: scale(1.05);
    }

    .container {
      flex: 1;
      padding: 2rem;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    h1 {
      color: white;
      text-shadow: 1px 1px 4px rgba(0,0,0,0.6);
      margin-bottom: 1.5rem;
    }

    table {
      width: 90%;
      border-collapse: collapse;
      background: rgba(255, 255, 255, 0.12);
      border-radius: 12px;
      overflow: hidden;
      backdrop-filter: blur(14px);
      box-shadow: 0 8px 24px rgba(0,0,0,0.3);
      color: #fff;
    }

    table th, table td {
      padding: 1rem;
      text-align: center;
      border-bottom: 1px solid rgba(255,255,255,0.25);
    }

    table th {
      background: rgba(0, 123, 255, 0.55);
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    table tr:hover {
      background: rgba(255,255,255,0.1);
      transition: 0.25s;
    }

    table td {
      font-size: 0.95rem;
    }

    .empty-state {
      text-align: center;
      padding: 1.5rem;
      color: rgba(255,255,255,0.9);
    }
  </style>
</head>
<body>
  <header>
    <h2>
      <img src="img/logo.png" alt="Logo">
      HealthTech Solution
    </h2>
    <button class="back-btn" onclick="window.location.href='login.php'">⬅ Back</button>
  </header>

  <div class="container">
    <h1>Login/Logout Records</h1>
    <table id="logTable">
      <thead>
        <tr>
          <th>Username</th>
          <th>Login Date</th>
          <th>Login Time</th>
          <th>Logout Date</th>
          <th>Logout Time</th>
        </tr>
      </thead>
      <tbody>
        <?php
        if ($result->num_rows > 0) {
          while($row = $result->fetch_assoc()) {
            $loginDate = $row["login_time"] ? date("M d, Y", strtotime($row["login_time"])) : "—";
            $loginTime = $row["login_time"] ? date("h:i:s A", strtotime($row["login_time"])) : "—";
            $logoutDate = $row["logout_time"] ? date("M d, Y", strtotime($row["logout_time"])) : "—";
            $logoutTime = $row["logout_time"] ? date("h:i:s A", strtotime($row["logout_time"])) : "—";
            echo "<tr>
                    <td>{$row['username']}</td>
                    <td>{$loginDate}</td>
                    <td>{$loginTime}</td>
                    <td>{$logoutDate}</td>
                    <td>{$logoutTime}</td>
                  </tr>";
          }
        } else {
          echo "<tr><td colspan='5' class='empty-state'>No records found.</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>
</body>
</html>
<?php $conn->close(); ?>