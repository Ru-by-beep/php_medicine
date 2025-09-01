<?php
// Connect to the database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "medicine_inventory";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check the connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch all medicines data for the report
$fetch_medicines_query = "SELECT * FROM deliveries";
$medicines_result = $conn->query($fetch_medicines_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Medicine Report</title>
    <style>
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

        .report-container {
            margin-top: 120px;
            width: 80%;
            margin: 120px auto;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2);
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        h1 {
            text-align: center;
            color: #3498db;
        }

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

        .select-btn {
            margin-bottom: 15px;
            padding: 10px 20px;
            background-color: #3498db;
            color: white;
            border-radius: 8px;
            border: none;
            cursor: pointer;
        }

        .select-btn:hover {
            background-color: #2980b9;
        }

        #generateReportBtn {
            display: none;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #27ae60;
            color: white;
            border-radius: 8px;
            border: none;
            cursor: pointer;
        }

        #generateReportBtn:hover {
            background-color: #2ecc71;
        }

        .generate-printable-btn {
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #e67e22;
            color: white;
            border-radius: 8px;
            border: none;
            cursor: pointer;
        }

        .generate-printable-btn:hover {
            background-color: #d35400;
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
        <h1>Medicine Delivery Report</h1>

        <!-- Select/Deselect Button -->
       

        <!-- Generate Report Button -->
        <button id="generateReportBtn" onclick="generateReport()">Generate Report</button>


        <!-- Generate Printable Report Button -->
        <button class="generate-printable-btn" onclick="generatePrintableReport()">Generate Printable Report</button>
        <br>
       <br> 

        <!-- Table for Report -->
        <table>
            <thead>
                <tr>
                    <th>Select</th>
                    <th>Date of Arrival</th>
                    <th>Item Description</th>
                    <th>Batch Number</th>
                    <th>Expiry Date</th>
                    <th>Dosage Form</th>
                    <th>Dosage Strength</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $medicines_result->fetch_assoc()): ?>
                    <tr>
                        <td><input type="radio" name="selectRow" class="select-row" data-description="<?php echo $row['item_description']; ?>" data-batch="<?php echo $row['batch_number']; ?>" data-expiry="<?php echo $row['expiry_date']; ?>" data-dosage="<?php echo $row['dosage_form']; ?>" data-strength="<?php echo $row['dosage_strength']; ?>"></td>
                        <td><?php echo $row['date_of_arrival']; ?></td>
                        <td><?php echo $row['item_description']; ?></td>
                        <td><?php echo $row['batch_number']; ?></td>
                        <td><?php echo $row['expiry_date']; ?></td>
                        <td><?php echo $row['dosage_form']; ?></td>
                        <td><?php echo $row['dosage_strength']; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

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
       

        // Generate report with selected data
        function generateReport() {
            const selectedRow = document.querySelector('.select-row:checked');
            if (selectedRow) {
                const row = selectedRow.closest('tr');
                const description = row.querySelector('td:nth-child(3)').textContent;
                const batch = row.querySelector('td:nth-child(4)').textContent;
                const expiry = row.querySelector('td:nth-child(5)').textContent;
                const dosage = row.querySelector('td:nth-child(6)').textContent;
                const strength = row.querySelector('td:nth-child(7)').textContent;

                const selectedData = [{ description, batch, expiry, dosage, strength }];

                // Store selected data in localStorage and redirect to the report page
                localStorage.setItem('reportData', JSON.stringify(selectedData));
                window.location.href = 'generate_report.html'; // Generate the report in a new page
            }
        }

        // Generate printable report
        function generatePrintableReport() {
            const selectedRow = document.querySelector('.select-row:checked');
            if (selectedRow) {
                const row = selectedRow.closest('tr');
                const description = row.querySelector('td:nth-child(3)').textContent;
                const batch = row.querySelector('td:nth-child(4)').textContent;
                const expiry = row.querySelector('td:nth-child(5)').textContent;
                const dosage = row.querySelector('td:nth-child(6)').textContent;
                const strength = row.querySelector('td:nth-child(7)').textContent;

                const selectedData = [{ description, batch, expiry, dosage, strength }];

                // Store the selected data and prepare for printing or saving
                localStorage.setItem('reportData', JSON.stringify(selectedData));
                window.open('generate_report.html', '_blank'); // Open a new window for printable report
            }
        }
    </script>

</body>
</html>
