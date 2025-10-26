<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "pet_grooming");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Add service
if (isset($_POST['add']) && !empty($_POST['service_name'])) {
    $name = trim($_POST['service_name']);
    $stmt = $conn->prepare("INSERT INTO services (service_name) VALUES (?)");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $message = " Service added.";
}

// Delete service
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM services WHERE service_id = $id");
    $message = " Service deleted.";
}

// Update service
if (isset($_POST['update']) && !empty($_POST['new_name']) && isset($_POST['service_id'])) {
    $new_name = trim($_POST['new_name']);
    $id = intval($_POST['service_id']);
    $stmt = $conn->prepare("UPDATE services SET service_name=? WHERE service_id=?");
    $stmt->bind_param("si", $new_name, $id);
    $stmt->execute();
    $message = " Service updated.";
}

$services = $conn->query("SELECT * FROM services ORDER BY service_id ASC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Services - Admin</title>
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
            max-width: 800px;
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
        form {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        input[type="text"], button {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        button {
            background-color: #8bc34a;
            color: black;
            font-weight: bold;
            cursor: pointer;
            border: none;
        }
        button:hover {
            background-color: #7cb342;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            color: white;
        }
        th, td {
            padding: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            text-align: center;
        }
        .delete-btn, .edit-btn {
            background: #f44336;
            color: white;
            padding: 5px 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
        }
        .delete-btn:hover {
            background: #d32f2f;
        }
        .edit-form {
            display: flex;
            gap: 5px;
            justify-content: center;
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
        .message {
            text-align: center;
            color: #c5e1a5;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="overlay">
        <div class="logo-container">
            <img src="logo.jpg" alt="Logo">
        </div>

        <div class="container">
            <div class="logout">
				Welcome Admin, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> |
				<a href="dashboard_admin.php" class="admin-btn">Grooming Bookings</a>
				<a href="summary_report.php" class="admin-btn">View Summary Report</a>
				<a href="logout.php" onclick="return confirm('Are you sure you want to logout?')" class="admin-btn logout-btn">Logout</a>
			</div>

            <h2>Manage Grooming Services</h2>
            <?php if (isset($message)) echo "<div class='message'>$message</div>"; ?>

            <form method="POST">
                <input type="text" name="service_name" placeholder="New Service Name" required>
                <button type="submit" name="add">Add Service</button>
            </form>

            <table>
                <tr>
                    <th>#</th>
                    <th>Service Name</th>
                    <th>Actions</th>
                </tr>
                <?php
                $no = 1;
                while ($s = $services->fetch_assoc()) {
                    echo "<tr>
                        <td>{$no}</td>
                        <td>
                            <form method='POST' class='edit-form'>
                                <input type='hidden' name='service_id' value='{$s['service_id']}'>
                                <input type='text' name='new_name' value='".htmlspecialchars($s['service_name'])."' required>
                                <button type='submit' name='update'>Update</button>
                            </form>
                        </td>
                        <td><a href='?delete={$s['service_id']}' class='delete-btn' onclick=\"return confirm('Delete this service?')\">Delete</a></td>
                    </tr>";
                    $no++;
                }
                ?>
            </table>
        </div>
    </div>
</body>
</html>