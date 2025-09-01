<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "medicine_inventory";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch totals
$total_delivery_qty = $conn->query("SELECT SUM(quantity) as total FROM deliveries")->fetch_assoc()['total'] ?? 0;
$total_dispense_qty = $conn->query("SELECT SUM(quantity) as total FROM dispense")->fetch_assoc()['total'] ?? 0;
$current_stock = $total_delivery_qty - $total_dispense_qty;

// Collect alerts into an array
$alerts = [];

// Low stock items (threshold < 10)
$low_stock_query = $conn->query("SELECT item_description, quantity FROM deliveries WHERE quantity < 10");

// Near expiry (within 30 days)
$near_expiry_query = $conn->query("
    SELECT item_description, expiry_date 
    FROM deliveries 
    WHERE expiry_date IS NOT NULL 
    AND expiry_date > CURDATE()
    AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY expiry_date ASC
");

// Expired
$expired_query = $conn->query("
    SELECT item_description, expiry_date 
    FROM deliveries 
    WHERE expiry_date IS NOT NULL 
    AND expiry_date < CURDATE()
    ORDER BY expiry_date ASC
");

// Build alerts
if ($low_stock_query->num_rows > 0) {
    while ($row = $low_stock_query->fetch_assoc()) {
        $alerts[] = "⚠️ Low stock: " . $row['item_description'] . " (Qty: " . $row['quantity'] . ")";
    }
}
if ($near_expiry_query->num_rows > 0) {
    while ($row = $near_expiry_query->fetch_assoc()) {
        $alerts[] = "⏰ Near expiry: " . $row['item_description'] . " (Exp: " . $row['expiry_date'] . ")";
    }
}
if ($expired_query->num_rows > 0) {
    while ($row = $expired_query->fetch_assoc()) {
        $alerts[] = "❌ Expired: " . $row['item_description'] . " (Expired: " . $row['expiry_date'] . ")";
    }
}
if ($row['expiry_date'] < $today) $rowClass = "expired-row";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Medicine Dashboard</title>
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

/* Main Section */
.main-content { 
    margin: 100px auto; 
    width: 90%; 
    max-width: 1200px; 
    text-align: center; /* ✅ center headings, search bar, etc. */
}

/* Dashboard Cards */
.dashboard-cards { 
    margin-top:100px;
    display: flex; 
    justify-content: center; /* ✅ horizontally center cards */
    gap: 20px; 
    margin-bottom: 30px; 
    flex-wrap: wrap; /* ✅ makes responsive in small screens */
}
.card { 
    flex: 1; 
    min-width: 200px; /* ✅ keep card readable */
    padding: 20px; 
    border-radius: 12px; 
    background: rgba(255,255,255,0.8); 
    backdrop-filter: blur(10px); 
    text-align: center; 
    box-shadow: 0 4px 12px rgba(0,0,0,0.15); 
}
.card h3 { 
    margin: 0 0 10px; 
    color: #3498db; 
}
.card p { 
    font-size: 22px; 
    font-weight: bold; 
}

/* Table Styles */
.table-container { 
    background: rgba(255,255,255,0.8); 
    border-radius: 10px; 
    overflow: hidden; 
    box-shadow: 0 4px 10px rgba(0,0,0,0.1); 
    margin-top: 20px; 
    padding: 15px; 
    text-align: center; /* ✅ centers table container */
}
table { 
    width: 100%; 
    border-collapse: collapse; 
}
th, td { 
    padding: 12px; 
    text-align: center; 
    border: 1px solid #ddd; 
}
th { 
    background: #3498db; 
    color: white; 
}

/* Search Box */
.search-box { 
    margin: 15px auto; 
    padding: 8px; 
    width: 50%; 
    border-radius: 6px; 
    border: 1px solid #ccc; 
    display: block; /* ✅ centers input */
}

/* Row Highlights */
.low-stock-row { background-color: #d4edda; color: #155724; font-weight: bold; animation: pulseGreen 1.5s infinite; }
@keyframes pulseGreen { 0% { background-color: #d4edda; } 50% { background-color: #c3e6cb; } 100% { background-color: #d4edda; } }
.near-expiry-row { background-color: #ffe5b4; color: #8a4500; font-weight: bold; }
.expired-row { background-color: #f8d7da; color: #721c24; font-weight: bold; }

/* Toast Notifications */
#toast-container { position: fixed; top: 20px; right: 20px; z-index: 2000; }
.toast { 
    background: #333; 
    color: #fff; 
    padding: 15px 20px; 
    margin-top: 10px; 
    border-radius: 8px; 
    box-shadow: 0 4px 8px rgba(0,0,0,0.2); 
    opacity: 0; 
    transform: translateX(100%); 
    transition: all 0.6s ease; 
    font-size: 14px; 
    min-width: 250px; 

    .expired-row { 
    background-color: #ff4d4d !important; /* Bright red */
    color: white !important;             /* White text for contrast */
    font-weight: bold; 
    animation: pulseRed 1.5s infinite;   /* Optional blinking effect */
}

@keyframes pulseRed {
    0% { background-color: #ff4d4d; }
    50% { background-color: #cc0000; }
    100% { background-color: #ff4d4d; }
}

}
.toast.show { opacity: 1; transform: translateX(0); }
.toast.low-stock { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.toast.near-expiry { background: #ffe5b4; color: #8a4500; border: 1px solid #ffcc80; }
.toast.expired { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

h1 { color: white; text-align: center; } /* ✅ centers main heading */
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
    <a href="delivery.php">📦 Delivery</a>
    <a href="medicine_report.php">📑 Delivery Report</a>
    <a href="dispense_report.php">💊 Dispense Report</a>
    <a href="logout.php" style="background:#e74c3c; color:white;">Logout</a>
</div>

<!-- Toggle Button -->
<button class="menu-btn" id="menuBtn">☰</button>

        <!-- Summary Cards -->
        <div class="dashboard-cards">
            <div class="card"><h3>Total Deliveries</h3><p><?php echo $total_delivery_qty; ?></p></div>
            <div class="card"><h3>Total Dispensed</h3><p><?php echo $total_dispense_qty; ?></p></div>
            <div class="card"><h3>Current Stock</h3><p><?php echo $current_stock; ?></p></div>
        </div>

        <!-- Delivery Records -->
        <div class="table-container">
            <h2>📦 Delivery Records</h2>
            <input type="text" id="deliverySearch" onkeyup="filterTable('deliverySearch','deliveryTable')" placeholder="🔍 Search deliveries..." class="search-box">
            <table id="deliveryTable">
                <thead>
                    <tr>
                        <th>Date of Arrival</th>
                        <th>Item Description</th>
                        <th>Dosage Strength</th>
                        <th>Dosage Form</th>
                        <th>Quantity</th>
                        <th>Batch Number</th>
                        <th>Expiry Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $deliveries = $conn->query("SELECT * FROM deliveries ORDER BY date_of_arrival DESC");
                    $today = date("Y-m-d");
                    if ($deliveries->num_rows > 0):
                        while($row = $deliveries->fetch_assoc()):
                            $rowClass = "";
                            if ($row['quantity'] < 10) $rowClass = "low-stock-row";
                            if (!empty($row['expiry_date'])) {
                                if ($row['expiry_date'] < $today) $rowClass = "expired-row";
                                elseif ($row['expiry_date'] <= date("Y-m-d", strtotime("+30 days"))) $rowClass = "near-expiry-row";
                            }
                    ?>
                    <tr class="<?php echo $rowClass; ?>">
                        <td><?php echo $row['date_of_arrival']; ?></td>
                        <td><?php echo $row['item_description']; ?></td>
                        <td><?php echo $row['dosage_strength']; ?></td>
                        <td><?php echo $row['dosage_form']; ?></td>
                        <td><?php echo $row['quantity']; ?></td>
                        <td><?php echo $row['batch_number']; ?></td>
                        <td><?php echo $row['expiry_date']; ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="7">No delivery records found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Stock Balances -->
        <div class="table-container">
            <h2>📊 Medicine Stock Summary Balances</h2>
            <input type="text" id="balanceSearch" onkeyup="filterTable('balanceSearch','balanceTable')" placeholder="🔍 Search balances..." class="search-box">
            <table id="balanceTable">
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Total Delivered</th>
                        <th>Total Dispensed</th>
                        <th>Current Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $balances = $conn->query("
                        SELECT d.item_description,
                               COALESCE(SUM(d.quantity), 0) AS total_delivered,
                               COALESCE((
                                   SELECT SUM(ds.quantity)
                                   FROM dispense ds
                                   JOIN deliveries dd ON ds.medicine_id = dd.id
                                   WHERE dd.item_description = d.item_description
                               ), 0) AS total_dispensed
                        FROM deliveries d
                        GROUP BY d.item_description
                        ORDER BY d.item_description ASC
                    ");
                    if ($balances->num_rows > 0):
                        while ($row = $balances->fetch_assoc()):
                            $balance = $row['total_delivered'] - $row['total_dispensed'];
                            $balanceClass = ($balance <= 0) ? "expired-row" : "";
                    ?>
                    <tr class="<?php echo $balanceClass; ?>">
                        <td><?php echo $row['item_description']; ?></td>
                        <td><?php echo $row['total_delivered']; ?></td>
                        <td><?php echo $row['total_dispensed']; ?></td>
                        <td><b><?php echo $balance; ?></b></td>
                    </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="4">No balance data found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Dispense Records -->
        <div class="table-container">
            <h2>💊 Dispense Records</h2>
            <input type="text" id="dispenseSearch" onkeyup="filterTable('dispenseSearch','dispenseTable')" placeholder="🔍 Search dispenses..." class="search-box">
            <table id="dispenseTable">
                <thead>
                    <tr>
                        <th>Medicine</th>
                        <th>Dispense Date</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $dispenses = $conn->query("SELECT * FROM dispense ORDER BY dispense_date DESC");
                    if ($dispenses->num_rows > 0):
                        while($row = $dispenses->fetch_assoc()):
                            $medicine = $conn->query("SELECT item_description FROM deliveries WHERE id=".$row['medicine_id'])->fetch_assoc();
                    ?>
                        <tr>
                            <td><?php echo $medicine['item_description']; ?></td>
                            <td><?php echo $row['dispense_date']; ?></td>
                            <td><?php echo $row['quantity']; ?></td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="3">No dispense records found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div id="toast-container"></div>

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
function showToast(message, type = '') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = 'toast ' + type;
    toast.innerText = message;
    container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 100);
    setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 600); }, 5000);
}

window.onload = function() {
    <?php foreach ($alerts as $alert): ?>
        <?php 
            $type = "low-stock";
            if (strpos($alert, "Near expiry") !== false) $type = "near-expiry";
            if (strpos($alert, "Expired") !== false) $type = "expired";
        ?>
        showToast("<?php echo $alert; ?>", "<?php echo $type; ?>");
    <?php endforeach; ?>
};

// 🔍 Generic search filter
function filterTable(inputId, tableId) {
    const input = document.getElementById(inputId).value.toLowerCase();
    const rows = document.getElementById(tableId).getElementsByTagName("tr");
    for (let i = 1; i < rows.length; i++) {
        let cells = rows[i].getElementsByTagName("td");
        let match = false;
        for (let j = 0; j < cells.length; j++) {
            if (cells[j].innerText.toLowerCase().includes(input)) {
                match = true;
                break;
            }
        }
        rows[i].style.display = match ? "" : "none";
    }
}
</script>
</body>
</html>
