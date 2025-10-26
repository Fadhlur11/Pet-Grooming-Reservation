<?php
session_start();
$conn = new mysqli("localhost", "root", "", "pet_grooming");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";
$adminKey = "secret123"; // your admin key

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Email and password validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email format.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters long.";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        if ($role === "admin") {
            $enteredKey = trim($_POST['admin_key']);
            if ($enteredKey !== $adminKey) {
                $message = "Invalid Admin Key.";
            } else {
                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $email, $hashed, $role);
                if ($stmt->execute()) $message = "Registration successful. You can now login.";
                else $message = "Username or email already exists.";
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed, $role);
            if ($stmt->execute()) $message = "Registration successful. You can now login.";
            else $message = "Username or email already exists.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - Furever</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: #f0f4c3;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            display: flex;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            width: 850px;
            max-width: 100%;
            max-height: 90vh;
        }
        .image-box {
            width: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }
        .image-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .form-box {
            width: 50%;
            padding: 40px;
            text-align: center;
            overflow-y: auto;
            max-height: 90vh;
            box-sizing: border-box;
        }
        .form-box img.logo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            margin-bottom: 15px;
            border-radius: 50%;
            border: 2px solid #689f38;
        }
        .form-box h2 {
            color: #33691e;
            margin-bottom: 20px;
        }
        input, select {
            width: 100%;
            padding: 10px;
            margin: 10px 0 20px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        #admin-key-box {
            display: none;
        }
        button {
            background: #689f38;
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover {
            background: #558b2f;
        }
        .message {
            margin-bottom: 15px;
            font-size: 14px;
            font-weight: bold;
            color: #d32f2f;
        }
        a {
            text-decoration: none;
            color: #33691e;
            font-size: 14px;
        }
        @media (max-width: 768px) {
            .container { flex-direction: column; width: 95%; margin: 10px; }
            .image-box, .form-box { width: 100%; }
            .image-box { height: 200px; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="image-box">
        <img src="pet.jpg" alt="Pet Image">
    </div>
    <div class="form-box">
        <img src="logo.jpg" alt="Furever Logo" class="logo">
        <h2>Register</h2>
        <?php if ($message): ?>
            <div class="message"><?= $message ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Enter Username" required>
            <input type="email" name="email" placeholder="Enter Email" required pattern="[^@]+@[^@]+\.[a-zA-Z]{2,6}">
            <input type="password" name="password" placeholder="Enter Password (min 8 chars)" required minlength="8">
            <select name="role" onchange="toggleAdminKey(this.value)" required>
                <option value="">-- Select Role --</option>
                <option value="user">User</option>
                <option value="admin">Admin</option>
            </select>
            <div id="admin-key-box">
                <input type="text" name="admin_key" placeholder="Enter Admin Key">
            </div>
            <button name="register">Register</button>
        </form>
        <p><a href="login.php">Already have an account? Login here</a></p>
    </div>
</div>
<script>
function toggleAdminKey(role) {
    const box = document.getElementById('admin-key-box');
    box.style.display = (role === 'admin') ? 'block' : 'none';
}
</script>
</body>
</html>
