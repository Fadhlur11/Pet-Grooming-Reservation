<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "pet_grooming");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$result = $conn->query("
    SELECT s.service_name, COUNT(r.reservation_id) AS total_bookings
    FROM services s
    LEFT JOIN reservations r ON s.service_id = r.service_id
    GROUP BY s.service_id
    ORDER BY total_bookings DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Service Usage Summary</title>
    <style>
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: url('background.jpg') no-repeat center center fixed;
            background-size: cover;
        }
        .overlay {
            background-color: rgba(0, 0, 0, 0.6);
            min-height: 100vh;
            padding: 20px;
            color: white;
        }
        .logo-container {
            text-align: center;
            padding: 20px 0;
        }
        .logo-container img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #fff;
            background: white;
        }
        .container {
            max-width: 700px;
            margin: 20px auto;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(8px);
        }
        h2 {
            text-align: center;
            color: #ffffff;
        }
        table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
            color: white;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        .logout {
            text-align: right;
            margin-bottom: 10px;
        }
        .logout a {
            background: #f44336;
            color: white;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
        }
        .logout a:hover {
            background: #d32f2f;
        }
    </style>
</head>
<body>
    <div class="overlay">
        <div class="logo-container">
            <img src="logo.jpg" alt="Company Logo">
        </div>

        <div class="container">
            <div class="logout">
				Welcome Admin, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> |
				<a href="dashboard_admin.php" class="admin-btn">Grooming Bookings</a>
				<a href="admin_services.php" class="admin-btn">Manage Services</a>
				<a href="logout.php" onclick="return confirm('Are you sure you want to logout?')" class="admin-btn logout-btn">Logout</a>
			</div>

            <h2>Service Usage Summary</h2>

            <table>
                <tr>
                    <th>#</th>
                    <th>Service</th>
                    <th>Total Bookings</th>
                </tr>
                <?php
                $no = 1;
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>
                            <td>{$no}</td>
                            <td>" . htmlspecialchars($row['service_name']) . "</td>
                            <td>{$row['total_bookings']}</td>
                          </tr>";
                    $no++;
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>
