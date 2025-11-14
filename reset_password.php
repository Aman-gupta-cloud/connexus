<?php
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$msg = "";
$email = $_GET['email'] ?? '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $otp = $_POST["otp"];
    $new_password = $_POST["new_password"];

    // Check OTP
    $check = $conn->query("SELECT * FROM users WHERE email='$email' AND otp='$otp'");
    if ($check->num_rows > 0) {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password='$hashed', otp=NULL WHERE email='$email'");
        
        // Redirect to login page after 3 seconds
        $msg = "
        <p class='success'>
            ✅ Password reset successful! Redirecting to login page...
        </p>
        <script>
            setTimeout(() => {
                window.location.href = 'user_login.php';
            }, 3000);
        </script>
        ";
    } else {
        $msg = "<p class='error'>❌ Invalid OTP or Email!</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reset Password | OTP Verify</title>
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
    <h2>Verify OTP 🔐</h2>
    <form method="POST">
        <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
        <input type="text" name="otp" placeholder="Enter OTP" required><br>
        <input type="password" name="new_password" placeholder="Enter new password" required><br>
        <button type="submit">Reset Password</button>
    </form>
    <?php echo $msg; ?>
</div>
</body>
</html>
