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

// Add Delivery - Use prepared statements to prevent SQL injection
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_delivery'])) {
    // Collect data from the form
    $date_of_arrival = $_POST['date_of_arrival'];
    $quantity = $_POST['quantity'];
    $batch_number = $_POST['batch_number'];
    $expiry_date = $_POST['expiry_date'];
    $item_description = $_POST['item_description'];
    $dosage_strength = $_POST['dosage_strength'];
    $dosage_form = $_POST['dosage_form'];

    // Prepared statement to insert data into deliveries table
    $add_delivery_query = $conn->prepare("INSERT INTO deliveries (date_of_arrival, quantity, batch_number, expiry_date, item_description, dosage_strength, dosage_form) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $add_delivery_query->bind_param("sisssss", $date_of_arrival, $quantity, $batch_number, $expiry_date, $item_description, $dosage_strength, $dosage_form);

    if ($add_delivery_query->execute()) {
        $success_message = "Delivery successfully added! The medicine details have been recorded.";
    } else {
        $error_message = "Error: " . $conn->error . "<br>";
    }
}

// Add Dispense Medicine - Use prepared statements to prevent SQL injection
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['dispense'])) {
    // Collect data from the form
    $medicine_id = $_POST['medicine_id'];
    $dispense_date = $_POST['dispense_date'];
    $quantity_dispensed = $_POST['quantity'];

    // Deduct the quantity from the delivery
    $update_query = $conn->prepare("UPDATE deliveries SET quantity = quantity - ? WHERE id = ?");
    $update_query->bind_param("ii", $quantity_dispensed, $medicine_id);
    
    if ($update_query->execute()) {
        // After updating quantity, add a dispense record
        $dispense_query = $conn->prepare("INSERT INTO dispense (medicine_id, dispense_date, quantity) VALUES (?, ?, ?)");
        $dispense_query->bind_param("isi", $medicine_id, $dispense_date, $quantity_dispensed);

        if ($dispense_query->execute()) {
            $success_message = "Medicine successfully dispensed!";
        } else {
            $error_message = "Error in dispensing: " . $conn->error . "<br>";
        }
    } else {
        $error_message = "Error updating quantity: " . $conn->error . "<br>";
    }
}

// Handle Deletion for deliveries
if (isset($_GET['delete'])) {
    $id_to_delete = $_GET['delete'];

    // Delete the record with the given ID
    $delete_query = "DELETE FROM deliveries WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param("i", $id_to_delete);

    if ($delete_stmt->execute()) {
        $success_message = "Delivery record deleted successfully!";
    } else {
        $error_message = "Error: " . $conn->error . "<br>";
    }
}

// Fetch all deliveries after submitting
$fetch_deliveries_query = "SELECT * FROM deliveries";
$deliveries_result = $conn->query($fetch_deliveries_query);

// Fetch all medicines (from deliveries) for the dispense dropdown
$fetch_medicines_query = "SELECT id, item_description, batch_number FROM deliveries";
$medicines_result = $conn->query($fetch_medicines_query);

// Fetch all dispense records
$fetch_dispense_query = "SELECT * FROM dispense";
$dispense_result = $conn->query($fetch_dispense_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Medicine Delivery and Dispensing</title>
    <style>
        /* General styles */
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



        .main-content {
            margin-left: 0;
            padding: 40px;
            margin-top: 100px;
        }

        h1 {
            color: antiquewhite;
            font-size: 28px;
            margin-bottom: 20px;
        }
        h2 {
            color: white;
            font-size: 28px;
            margin-bottom: 20px; 
        }

        /* Button for triggering modal */
        #myBtn, #dispenseBtn {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        #myBtn:hover, #dispenseBtn:hover {
            background-color: #2980b9;
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 80%;
            max-width: 400px;
            height: auto;
            overflow-y: auto;
            max-height: 80%;
            backdrop-filter: blur(10px); /* Glass effect */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }

        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }

        /* Form styling */
        form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        form label {
            font-weight: bold;
            margin-bottom: 5px;
        }

        form input {
            padding: 10px;
            margin: 5px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 14px;
        }

        form button {
            padding: 10px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        form button:hover {
            background-color: #2980b9;
        }

        /* Table styling */
        .table-container {
            margin-top: 20px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px); /* Glass effect */
            background: rgba(255, 255, 255, 0.2);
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
            font-weight: bolder;
            color: black;
            background-color: rgba(255, 255, 255, 0.2);
        }

        .delete-btn {
            background-color: #f44336;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .delete-btn:hover {
            background-color: #d32f2f;
        }
        #medicine_id {
            width: 100%;
            padding: 12px;
            font-size: 16px;
            color: #333;
            border-radius: 8px;
            border: 1px solid #ccc;
            background-color: #f9f9f9;
            transition: border-color 0.3s ease;
        }
        .top-nav a.logout {
    background: #e74c3c;
    color: white;
}
.top-nav a.logout:hover {
    background: #c0392b;
    color: #fff;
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

    <!-- Main Content -->
    <div class="main-content">
        <h1>Medicine Delivery</h1>

        <!-- Success/Error Notification -->
        <?php if (isset($success_message)): ?>
            <div class="notification"><?php echo $success_message; ?></div>
        <?php elseif (isset($error_message)): ?>
            <div class="notification error"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Add New Delivery Button -->
        <button id="myBtn">Add New Delivery</button>

        <!-- The Modal for Adding Delivery -->
        <div id="myModal" class="modal">
            <div class="modal-content">
                <span class="close" id="closeDeliveryModal">&times;</span>
                <h2>Medicine Delivery Form</h2>
                <form method="POST">
                    <label for="date_of_arrival">Date of Arrival:</label>
                    <input type="date" name="date_of_arrival" required>

                    <label for="item_description">Item Description:</label>
                    <input type="text" name="item_description" required>

                    <label for="dosage_strength">Dosage Strength:</label>
                    <input type="text" name="dosage_strength" required>

                    <label for="dosage_form">Dosage Form:</label>
                    <input type="text" name="dosage_form" required>

                    <label for="quantity">Quantity:</label>
                    <input type="number" name="quantity" required>

                    <label for="batch_number">Batch Number:</label>
                    <input type="text" name="batch_number" required>

                    <label for="expiry_date">Expiry Date:</label>
                    <input type="date" name="expiry_date" required>

                    <button type="submit" name="add_delivery">Add Delivery</button>
                </form>
            </div>
        </div>

        <!-- Display Delivery Records -->
        <div class="table-container">
            <h2>Delivery Records</h2>
            <table>
                <thead>
                    <tr>
                        <th>Date of Arrival</th>
                        <th>Item Description</th>
                        <th>Dosage Strength</th>
                        <th>Dosage Form</th>
                        <th>Quantity</th>
                        <th>Batch Number</th>
                        <th>Expiry Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $deliveries_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['date_of_arrival']; ?></td>
                        <td><?php echo $row['item_description']; ?></td>
                        <td><?php echo $row['dosage_strength']; ?></td>
                        <td><?php echo $row['dosage_form']; ?></td>
                        <td><?php echo $row['quantity']; ?></td>
                        <td><?php echo $row['batch_number']; ?></td>
                        <td><?php echo $row['expiry_date']; ?></td>
                        <td>
                            <a href="?delete=<?php echo $row['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this delivery?');">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Dispense Medicine Section -->
        <h1>Dispense Medicine</h1>

        <!-- Dispense Medicine Button -->
        <button id="dispenseBtn">Dispense Medicine</button>

        <!-- The Modal for Dispensing Medicine -->
        <div id="dispenseModal" class="modal">
            <div class="modal-content">
                <span class="close" id="closeDispenseModal">&times;</span>
                <h2>Dispense Medicine Form</h2>
                <form method="POST">
                    <label for="medicine_id">Medicine:</label>
                    <select name="medicine_id" required>
                        <?php while($row = $medicines_result->fetch_assoc()): ?>
                            <option value="<?php echo $row['id']; ?>"><?php echo $row['item_description']; ?> (Batch: <?php echo $row['batch_number']; ?>)</option>
                        <?php endwhile; ?>
                    </select>

                    <label for="dispense_date">Date of Dispense:</label>
                    <input type="date" name="dispense_date" required>

                    <label for="quantity">Quantity Dispensed:</label>
                    <input type="number" name="quantity" required>

                    <button type="submit" name="dispense">Dispense Medicine</button>
                </form>
            </div>
        </div>

        <!-- Display Dispense Records -->
        <div class="table-container">
            <h2>Dispense Records</h2>
            <table>
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Dispense Date</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $dispense_result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php
                                $medicine_id = $row['medicine_id'];
                                $medicine_query = $conn->query("SELECT item_description FROM deliveries WHERE id = $medicine_id");
                                $medicine_data = $medicine_query->fetch_assoc();
                                echo $medicine_data['item_description'];
                            ?>
                        </td>
                        <td><?php echo $row['dispense_date']; ?></td>
                        <td><?php echo $row['quantity']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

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
        // Modal functionality for Delivery and Dispensing Forms
        var modal = document.getElementById("myModal");
        var dispenseModal = document.getElementById("dispenseModal");
        var btn = document.getElementById("myBtn");
        var dispenseBtn = document.getElementById("dispenseBtn");
        var closeDeliveryModal = document.getElementById("closeDeliveryModal");
        var closeDispenseModal = document.getElementById("closeDispenseModal");

        btn.onclick = function() {
            modal.style.display = "block";
        }

        dispenseBtn.onclick = function() {
            dispenseModal.style.display = "block";
        }

        closeDeliveryModal.onclick = function() {
            modal.style.display = "none";
        }

        closeDispenseModal.onclick = function() {
            dispenseModal.style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target == modal || event.target == dispenseModal) {
                modal.style.display = "none";
                dispenseModal.style.display = "none";
            }
        }
    </script>

</body>
</html>
