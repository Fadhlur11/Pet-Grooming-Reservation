<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "pet_grooming");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Approve booking
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $conn->query("UPDATE reservations SET status='Approved' WHERE reservation_id=$id");
    $message = "✅ Booking approved successfully.";
}

// Reject booking
if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $conn->query("UPDATE reservations SET status='Rejected' WHERE reservation_id=$id");
    $message = "❌ Booking rejected.";
}

// Delete booking
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM reservations WHERE reservation_id = $id");
    $message = "🗑️ Booking deleted.";
}

// Get all bookings
$bookings = $conn->query("
    SELECT r.reservation_id, u.username, s.service_name, r.reservation_date, r.reservation_time, r.status 
    FROM reservations r 
    JOIN services s ON r.service_id = s.service_id 
    JOIN users u ON r.user_id = u.user_id 
    ORDER BY r.reservation_date ASC, r.reservation_time ASC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Pet Grooming</title>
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
            max-width: 1000px;
            margin: 20px auto;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 0 25px rgba(0,0,0,0.5);
            backdrop-filter: blur(8px);
        }
        h2 {
            text-align: center;
            color: #ffffff;
        }
        .message {
            text-align: center;
            margin-top: 10px;
            color: #c5e1a5;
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
        .approve-btn {
            background: #43a047;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            border: none;
        }
        .approve-btn:hover {
            background: #388e3c;
        }
        .reject-btn {
            background: #fb8c00;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            border: none;
        }
        .reject-btn:hover {
            background: #ef6c00;
        }
        .delete-btn {
            background: #e53935;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
        }
        .delete-btn:hover {
            background: #c62828;
        }
        .status {
            font-weight: bold;
            padding: 6px 12px;
            border-radius: 6px;
        }
        .status.Pending {
            background: #ffeb3b;
            color: black;
        }
        .status.Approved {
            background: #66bb6a;
        }
        .status.Rejected {
            background: #ef5350;
        }
        .logout {
            text-align: right;
            margin-bottom: 10px;
        }
        .admin-btn {
			background: #f44336;
			color: white;
			padding: 8px 14px;
			border-radius: 6px;
			text-decoration: none;
			font-weight: bold;
			margin-left: 5px;
		}
		.admin-btn:hover {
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
				<a href="admin_services.php" class="admin-btn">Manage Services</a>
				<a href="summary_report.php" class="admin-btn">View Summary Report</a>
				<a href="logout.php" onclick="return confirm('Are you sure you want to logout?')" class="admin-btn logout-btn">Logout</a>
			</div>

            <h2>All Pet Grooming Bookings</h2>
            <?php if (isset($message)) echo "<div class='message'>$message</div>"; ?>

            <table>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php
                $no = 1;
                while ($b = $bookings->fetch_assoc()) {
                    echo "<tr>
                            <td>$no</td>
                            <td>{$b['username']}</td>
                            <td>{$b['service_name']}</td>
                            <td>{$b['reservation_date']}</td>
                            <td>{$b['reservation_time']}</td>
                            <td><span class='status {$b['status']}'>{$b['status']}</span></td>
                            <td>";

                    if ($b['status'] == 'Pending') {
                        echo "<a href='?approve={$b['reservation_id']}' class='approve-btn'>Approve</a> 
                              <a href='?reject={$b['reservation_id']}' class='reject-btn'>Reject</a> ";
                    }

                    echo "<a href='?delete={$b['reservation_id']}' onclick=\"return confirm('Delete this booking?')\" class='delete-btn'>Delete</a>
                          </td>
                          </tr>";
                    $no++;
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>
