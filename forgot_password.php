<?php
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);

    // Check if user exists
    $check = $conn->query("SELECT * FROM users WHERE email='$email'");
    if ($check->num_rows > 0) {
        // Generate 6-digit OTP
        $otp = rand(100000, 999999);
        $conn->query("UPDATE users SET otp='$otp' WHERE email='$email'");

        // For now, show OTP directly on screen (simulate email)
        $msg = "<p class='success'>✅ OTP generated: <b>$otp</b><br>Enter it on the next page.</p>";
        $msg .= "<p><a href='reset_password.php?email=$email'>Go to Reset Page</a></p>";
    } else {
        $msg = "<p class='error'>⚠ No account found with that email!</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Forgot Password | OTP Step</title>
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #001f3f, #B22222);
    color: white;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}
.container {
    background: rgba(255,255,255,0.1);
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 0 15px rgba(0,0,0,0.3);
    width: 350px;
    text-align: center;
}
input {
    width: 90%;
    padding: 10px;
    margin: 10px 0;
    border-radius: 8px;
    border: none;
}
button {
    background: linear-gradient(90deg, #B22222, #001f3f);
    color: white;
    padding: 10px;
    border-radius: 8px;
    border: none;
    cursor: pointer;
    font-weight: bold;
}
button:hover {
    background: white;
    color: #001f3f;
}
.success { color: #00ffb3; }
.error { color: #ff6b6b; }
a { color: #FFD700; text-decoration: none; }
</style>
</head>
<body>
<div class="container">
    <h2>Forgot Password 🔑</h2>
    <form method="POST">
        <input type="email" name="email" placeholder="Enter registered email" required><br>
        <button type="submit">Send OTP</button>
    </form>
    <?php echo $msg; ?>
    <br><a href="user_login.php">🔙 Back to Login</a>
</div>
</body>
</html>
