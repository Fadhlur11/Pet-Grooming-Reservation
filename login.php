<?php
session_start();
$conn = new mysqli("localhost", "root", "", "pet_grooming");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $input = trim($_POST['username_or_email']);
    $password = $_POST['password'];

    // Allow login with username OR email
    $stmt = $conn->prepare("SELECT * FROM users WHERE username=? OR email=?");
    $stmt->bind_param("ss", $input, $input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header("Location: " . ($user['role'] == 'admin' ? 'dashboard_admin.php' : 'dashboard_user.php'));
            exit;
        } else {
            $message = "Incorrect password.";
        }
    } else {
        $message = "User not found.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Pet Grooming</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: #ffe0b2;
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
        }
        .image-box {
            width: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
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
        }
        .form-box img.logo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            margin-bottom: 15px;
            border-radius: 50%;
            border: 2px solid #fb8c00;
        }
        .form-box h2 {
            color: #e65100;
            margin-bottom: 20px;
        }
        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0 20px 0;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        button {
            background: #fb8c00;
            color: white;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover {
            background: #ef6c00;
        }
        .message {
            margin-bottom: 15px;
            font-size: 14px;
            color: #d84315;
        }
        a {
            text-decoration: none;
            color: #e65100;
            font-size: 14px;
        }
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                width: 95%;
                margin: 10px;
            }
            .image-box, .form-box {
                width: 100%;
            }
            .image-box {
                height: 200px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="image-box">
        <img src="pet.jpg" alt="Pet Image">
    </div>
    <div class="form-box">
        <img src="logo.jpg" alt="Company Logo" class="logo">
        <h2>Login</h2>
        <?php if (isset($message)) echo "<div class='message'>$message</div>"; ?>
        <form method="POST">
            <input type="text" name="username_or_email" placeholder="Enter Username or Email" required>
            <input type="password" name="password" placeholder="Enter Password" required>
            <button name="login">Login</button>
        </form>
        <p><a href="register.php">Don't have an account? Register here</a></p>
    </div>
</div>
</body>
</html>
