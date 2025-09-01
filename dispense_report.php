<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Connect to the database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "medicine_inventory";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all dispense records for the report
$fetch_dispense_query = "SELECT dispense.id, dispense.dispense_date, dispense.quantity, deliveries.item_description, deliveries.batch_number FROM dispense JOIN deliveries ON dispense.medicine_id = deliveries.id";
$dispense_result = $conn->query($fetch_dispense_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dispatch Medicine Report</title>
    <style>
        /* Report page styles */
        body {
    font-family: Arial, sans-serif;
    background-image: url('cover.jpg');
    background-repeat: no-repeat;
            background-position: center;
            background-size: cover; /* Ensure the image covers the whole background */
            background-attachment: fixed; /* Make the background stay in place during scrolling */
            font-family: 'Arial', sans-serif;
            background-color: #4892aaff; /* Fallback background color */
            
}

/* Sidebar hidden by default */
.sidebar {
    position: fixed;
    top: 0;
    left: -240px; /* hide */
    height: 100%;
    width: 220px;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding-top: 60px;
    box-shadow: 4px 0 10px rgba(0,0,0,0.1);
    transition: left 0.3s ease;
    z-index: 1000;
}
.sidebar.active {
    left: 0; /* show */
}

.sidebar a {
    display: block;
    padding: 15px 20px;
    text-decoration: none;
    color: #333;
    font-weight: bold;
    transition: 0.3s;
}
.sidebar a:hover {
    background: #3498db;
    color: #fff;
}

/* Toggle button */
.menu-btn {
    position: fixed;
    top: 15px;
    left: 15px;
    font-size: 22px;
    background: #3498db;
    color: white;
    padding: 10px 12px;
    border-radius: 8px;
    cursor: pointer;
    z-index: 1100;
    border: none;
}

        /* Glass effect for the report container */
.report-container {
    margin-top: 120px; /* Adjusted margin to position below navbar */
    width: 80%;
    margin: 80px auto;
    background: rgba(255, 255, 255, 0.2); /* Semi-transparent white background */
    backdrop-filter: blur(10px); /* Apply blur to the background behind the container */
    padding: 30px;
    border-radius: 15px; /* Rounded corners for a smooth look */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2); /* Softer shadow for better contrast */
    transition: background 0.3s ease, box-shadow 0.3s ease; /* Smooth transition */
}


        h1 {
            text-align: center;
            color: #3498db;
            font-size: 36px;
            margin-bottom: 20px;
        }

      /* Glass effect for the table */
/* Glass effect for the table */
table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 8px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
            background-color: rgba(255, 255, 255, 0.1);
        }

        th {
            background-color: #3498db;
            color: white;
            text-align: center;
        }

        td {
            background-color: rgba(255, 255, 255, 0.2);
        }



        /* Top navigation bar with glass effect */
/* Top navigation bar with glass effect */
.top-nav {
    position: absolute; /* Positioned relative to the body */
    top: 0;
    right: 0; /* Aligns the navbar to the right side */
    width: auto; /* Auto width to allow the navbar to shrink-wrap around its content */
    background: transparent; /* Removed background color */
    backdrop-filter: blur(10px); /* Apply blur to background */
    padding: 15px 30px;
    display: flex;
    justify-content: center;
    gap: 30px;
    border-radius: 15px; /* Slightly rounded corners for a soft look */
    z-index: 1;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1); /* Soft shadow around the navbar */
    transition: background 0.3s ease, box-shadow 0.3s ease;
}

/* Navbar links */
.top-nav a {
    padding: 12px 30px;
    background-color: rgba(255, 255, 255, 0.6); /* Light transparent button */
    color: #333;
    text-decoration: none;
    font-size: 18px;
    font-weight: bold;
    border-radius: 8px;
    display: inline-block;
    transition: background-color 0.3s ease, transform 0.3s ease;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

/* Hover effect on navbar links */
.top-nav a:hover {
    background-color: rgba(255, 255, 255, 0.8); /* Slightly less transparent on hover */
    color: #ffffff;
    transform: translateY(-2px);
}

/* Active state for navbar links */
.top-nav a:active {
    background-color: rgba(255, 255, 255, 0.9); /* Less transparent when clicked */
    transform: translateY(0);
}

/* Focus state for accessibility */
.top-nav a:focus {
    outline: none;
    box-shadow: 0 0 10px rgba(52, 152, 219, 0.6); /* Focus glow effect */
}


    </style>
</head>
<body>

    <div class="sidebar" id="sidebar">
    <a href="dashboard.php">📦 Dashboard</a>
    <a href="medicine_report.php">📑 Delivery Report</a>
    <a href="dispense_report.php">💊 Dispense Report</a>
    <a href="logout.php" style="background:#e74c3c; color:white;">Logout</a>
</div>
<!-- Toggle Button -->
<button class="menu-btn" id="menuBtn">☰</button>


    <!-- Report Content -->
    <div class="report-container">
        <h1>Dispatch Medicine Report</h1>

        <!-- Table for displaying dispense records -->
        <table>
            <thead>
                <tr>
                    <th>Medicine</th>
                    <th>Batch Number</th>
                    <th>Dispense Date</th>
                    <th>Quantity Dispensed</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($dispense_result->num_rows > 0) {
                    // Output data for each row
                    while ($row = $dispense_result->fetch_assoc()) {
                        echo "<tr>
                                <td>" . htmlspecialchars($row['item_description']) . "</td>
                                <td>" . htmlspecialchars($row['batch_number']) . "</td>
                                <td>" . htmlspecialchars($row['dispense_date']) . "</td>
                                <td>" . htmlspecialchars($row['quantity']) . "</td>
                              </tr>";
                    }
                } else {
                    echo "<tr><td colspan='4'>No records found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

</body>
</html>
<script>
const sidebar = document.getElementById("sidebar");
const menuBtn = document.getElementById("menuBtn");

// Toggle show/hide on ☰ click
menuBtn.addEventListener("click", () => {
    sidebar.classList.toggle("active");
});

// Also hide when clicking a link
document.querySelectorAll(".sidebar a").forEach(link => {
    link.addEventListener("click", () => {
        sidebar.classList.remove("active");
    });
})
</script>

<?php
// Close the database connection
$conn->close();
?>
