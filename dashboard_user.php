<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'user') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "pet_grooming");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$services = $conn->query("SELECT * FROM services");
$username = $_SESSION['username'];
$user_query = $conn->query("SELECT user_id FROM users WHERE username = '$username'");
$user_data = $user_query->fetch_assoc();
$user_id = $user_data['user_id'];

// Handle booking creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book'])) {
    $service_id = $_POST['service_id'];
    $date = $_POST['date'];
    $time = $_POST['time'];

    $booking_time = strtotime($time);
    $open_time = strtotime("09:00");
    $close_time = strtotime("18:00");

    if ($booking_time < $open_time || $booking_time > $close_time) {
        $message = "⚠️ Booking time must be between 9:00 AM and 6:00 PM.";
    } else {
        // Only block if booking is Pending or Approved
        $stmt = $conn->prepare("SELECT * FROM reservations WHERE service_id=? AND reservation_date=? AND reservation_time=? AND status IN ('Pending', 'Approved')");
        $stmt->bind_param("iss", $service_id, $date, $time);
        $stmt->execute();
        $conflict = $stmt->get_result();

        if ($conflict->num_rows == 0) {
            $stmt = $conn->prepare("INSERT INTO reservations (user_id, service_id, reservation_date, reservation_time, status) VALUES (?, ?, ?, ?, 'Pending')");
            $stmt->bind_param("iiss", $user_id, $service_id, $date, $time);
            $stmt->execute();
            $message = "✅ Reservation submitted! Waiting for admin approval.";
        } else {
            $message = "❌ This slot is already booked.";
        }
    }
}

// Handle booking update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_booking'])) {
    $res_id = $_POST['reservation_id'];
    $new_service = $_POST['edit_service_id'];
    $new_date = $_POST['edit_date'];
    $new_time = $_POST['edit_time'];

    $booking_time = strtotime($new_time);
    $open_time = strtotime("09:00");
    $close_time = strtotime("18:00");

    if ($booking_time < $open_time || $booking_time > $close_time) {
        $message = "⚠️ Booking time must be between 9:00 AM and 6:00 PM.";
    } else {
        // Only block if booking is Pending or Approved
        $stmt = $conn->prepare("SELECT * FROM reservations WHERE service_id=? AND reservation_date=? AND reservation_time=? AND reservation_id<>? AND status IN ('Pending', 'Approved')");
        $stmt->bind_param("issi", $new_service, $new_date, $new_time, $res_id);
        $stmt->execute();
        $conflict = $stmt->get_result();

        if ($conflict->num_rows == 0) {
            $stmt = $conn->prepare("UPDATE reservations SET service_id=?, reservation_date=?, reservation_time=?, status='Pending' WHERE reservation_id=? AND user_id=? AND status='Pending'");
            $stmt->bind_param("issii", $new_service, $new_date, $new_time, $res_id, $user_id);
            $stmt->execute();
            $message = "✅ Booking updated successfully! Waiting for admin approval again.";
        } else {
            $message = "❌ This slot is already booked.";
        }
    }
}

// Handle booking delete
if (isset($_GET['delete'])) {
    $res_id = intval($_GET['delete']);
    $conn->query("DELETE FROM reservations WHERE reservation_id=$res_id AND user_id=$user_id AND status='Pending'");
    $message = "🗑️ Booking deleted.";
}

$bookings = $conn->query("
    SELECT r.reservation_id, s.service_name, r.service_id, r.reservation_date, r.reservation_time, r.status
    FROM reservations r 
    JOIN services s ON r.service_id = s.service_id 
    WHERE r.user_id = '$user_id'
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Dashboard - Pet Grooming</title>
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
            max-width: 900px;
            margin: 20px auto;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 0 25px rgba(0,0,0,0.5);
            backdrop-filter: blur(8px);
        }
        h2 {
            color: #ffffff;
            text-align: center;
        }
        form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 20px;
            justify-content: center;
        }
        select, input[type="date"], input[type="time"], button {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-family: inherit;
        }
        select, input {
            width: 180px;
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
        .message {
            text-align: center;
            color: #c5e1a5;
            margin-top: 10px;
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
        .edit-form {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
            text-align: center;
        }
        .edit-form input, .edit-form select {
            margin: 5px;
        }
        .status-approved { color: #81c784; font-weight: bold; }
        .status-rejected { color: #e57373; font-weight: bold; }
        .status-pending { color: #fff176; font-weight: bold; }
    </style>
</head>
<body>
<div class="overlay">
    <div class="logo-container">
        <img src="logo.jpg" alt="Company Logo">
    </div>

    <div class="container">
        <div class="logout">
            Welcome, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong> |
            <a href="about.php">About Us</a> |
            <a href="contact.php">Contact Us</a> |
            <a href="logout.php" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
        </div>

        <h2>Book a Pet Grooming Service</h2>
        <?php if (isset($message)) echo "<div class='message'>$message</div>"; ?>

        <form method="POST">
            <select name="service_id" required>
                <option value="">-- Select Service --</option>
                <?php $services->data_seek(0); while ($row = $services->fetch_assoc()) { ?>
                    <option value="<?= $row['service_id'] ?>"><?= htmlspecialchars($row['service_name']) ?></option>
                <?php } ?>
            </select>
            <input type="date" name="date" required min="<?= date('Y-m-d'); ?>">
            <input type="time" name="time" required min="09:00" max="18:00">
            <button type="submit" name="book">Book Now</button>
        </form>

        <h2>My Bookings</h2>
        <table>
            <tr>
                <th>#</th>
                <th>Service</th>
                <th>Date</th>
                <th>Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php
            $no = 1;
            while ($b = $bookings->fetch_assoc()) {
                $status_class = strtolower($b['status']);
                echo "<tr>
                        <td>$no</td>
                        <td>{$b['service_name']}</td>
                        <td>{$b['reservation_date']}</td>
                        <td>{$b['reservation_time']}</td>
                        <td class='status-$status_class'>{$b['status']}</td>
                        <td>";

                if ($b['status'] == 'Pending') {
                    echo "
                    <form method='POST' style='display:inline;'>
                        <input type='hidden' name='edit_res_id' value='{$b['reservation_id']}'>
                        <button type='submit' name='edit' style='background:#ffa726;'>Edit</button>
                    </form>
                    <a href='?delete={$b['reservation_id']}' onclick=\"return confirm('Delete this booking?')\" style='background:#ef5350;color:white;padding:6px 10px;border-radius:5px;text-decoration:none;'>Delete</a>";
                } else {
                    echo "<em>-</em>";
                }

                echo "</td></tr>";
                $no++;
            }
            ?>
        </table>

        <?php
        // Show edit form if user clicked "Edit"
        if (isset($_POST['edit'])) {
            $edit_id = $_POST['edit_res_id'];
            $edit_data = $conn->query("SELECT * FROM reservations WHERE reservation_id=$edit_id AND user_id=$user_id")->fetch_assoc();
            if ($edit_data) {
        ?>
        <div class="edit-form">
            <h3>Edit Booking #<?= $edit_id ?></h3>
            <form method="POST">
                <input type="hidden" name="reservation_id" value="<?= $edit_id ?>">
                <select name="edit_service_id" required>
                    <?php
                    $services->data_seek(0);
                    while ($srv = $services->fetch_assoc()) {
                        $selected = ($srv['service_id'] == $edit_data['service_id']) ? 'selected' : '';
                        echo "<option value='{$srv['service_id']}' $selected>{$srv['service_name']}</option>";
                    }
                    ?>
                </select>
                <input type="date" name="edit_date" value="<?= $edit_data['reservation_date'] ?>" required>
                <input type="time" name="edit_time" value="<?= $edit_data['reservation_time'] ?>" required min="09:00" max="18:00">
                <button type="submit" name="update_booking" style="background:#4caf50;color:white;">Save</button>
            </form>
        </div>
        <?php } } ?>
    </div>
</div>
</body>
</html>
