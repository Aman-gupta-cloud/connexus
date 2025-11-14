<?php
// ---------------------------
// 🧑‍💼 Admin Login Page
// ---------------------------

session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Handle form submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    // Query admin table
    $sql = "SELECT * FROM admin WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $row["password"])) {
            $_SESSION["admin_logged_in"] = true;
            $_SESSION["admin_email"] = $row["email"];
            header("Location: admin_dashboard.php");
            exit;
        } else {
            $error = "❌ Incorrect password!";
        }
    } else {
        $error = "⚠ No admin found with that email!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login | SimpleForm</title>
<style>
    /* -------- Base Setup -------- */
    * {
        box-sizing: border-box;
    }
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #1e3c72, #2a5298, #e63946);
        color: white;
        text-align: center;
        margin: 0;
        padding: 0;
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        animation: gradientShift 10s infinite alternate ease-in-out;
        background-size: 200% 200%;
    }

    @keyframes gradientShift {
        0% { background-position: left top; }
        100% { background-position: right bottom; }
    }

    /* -------- Glass Login Box -------- */
    .login-box {
        width: 370px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        padding: 40px 30px;
        border-radius: 20px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.3);
        position: relative;
        animation: fadeIn 1s ease-in-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .login-box::before {
        content: "";
        position: absolute;
        top: -5px; left: -5px; right: -5px; bottom: -5px;
        border-radius: 22px;
        background: linear-gradient(45deg, rgba(230,57,70,0.6), rgba(255,255,255,0.2));
        z-index: -1;
        filter: blur(5px);
    }

    h2 {
        margin-bottom: 20px;
        font-size: 28px;
        letter-spacing: 1px;
        color: #fff;
        text-shadow: 0 0 8px rgba(255,255,255,0.4);
    }

    /* -------- Input Fields -------- */
    input {
        width: 100%;
        padding: 12px;
        margin: 10px 0;
        border: none;
        border-radius: 8px;
        font-size: 15px;
        outline: none;
        color: #0b132b;
        background: rgba(255,255,255,0.9);
        transition: 0.3s;
    }

    input:focus {
        box-shadow: 0 0 10px rgba(230,57,70,0.8);
        transform: scale(1.02);
    }

    /* -------- Button -------- */
    button {
        width: 100%;
        padding: 12px;
        background: linear-gradient(90deg, #e63946, #ff5c5c);
        color: white;
        border: none;
        border-radius: 10px;
        font-weight: bold;
        font-size: 16px;
        cursor: pointer;
        margin-top: 10px;
        box-shadow: 0 4px 12px rgba(230,57,70,0.5);
        transition: all 0.3s ease;
    }

    button:hover {
        background: white;
        color: #e63946;
        box-shadow: 0 0 20px rgba(255,255,255,0.4);
        transform: scale(1.05);
    }

    /* -------- Error Message -------- */
    .error {
        color: #ffb3b3;
        background: rgba(255, 0, 0, 0.2);
        border-radius: 8px;
        padding: 8px;
        margin-top: 15px;
        font-weight: bold;
        box-shadow: 0 0 10px rgba(255,0,0,0.3);
    }

    /* -------- Glow Animation Around Form -------- */
    .glow {
        position: absolute;
        width: 200px;
        height: 200px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(230,57,70,0.5), transparent 70%);
        animation: float 6s infinite ease-in-out alternate;
        z-index: -2;
    }

    .glow:nth-child(1) {
        top: 20%;
        left: 10%;
        animation-delay: 0s;
    }

    .glow:nth-child(2) {
        bottom: 10%;
        right: 15%;
        animation-delay: 3s;
    }

    @keyframes float {
        from { transform: translateY(0) scale(1); opacity: 0.8; }
        to { transform: translateY(-30px) scale(1.2); opacity: 0.5; }
    }
</style>
</head>
<body>

    <div class="glow"></div>
    <div class="glow"></div>

    <div class="login-box">
        <h2>🔐 Admin Login</h2>
        <form method="POST">
            <input type="email" name="email" placeholder="Enter email" required><br>
            <input type="password" name="password" placeholder="Enter password" required><br>
            <button type="submit">Login</button>
        </form>

        <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
    </div>

</body>
</html>
