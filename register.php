<?php
// ---------------------------
// 🧾 Connexus Registration
// ---------------------------

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = trim($_POST["password"]);
    $message = trim($_POST["message"]);

    if (!empty($name) && !empty($email) && !empty($phone) && !empty($password)) {
        // Hash password for security
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $phone, $hashed_password, $message);
        if ($stmt->execute()) {
            $success = "✅ Registration Successful!";
            $stmt->close();
        } else {
            $error = "❌ Error: " . $conn->error;
        }
    } else {
        $error = "⚠ Please fill all required fields!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register | SimpleForm</title>
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
        margin: 0;
        padding: 0;
        color: white;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-height: 100vh;
    }

    header {
        width: 100%;
        background: rgba(255, 255, 255, 0.1);
        padding: 20px 0;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        position: sticky;
        top: 0;
        backdrop-filter: blur(10px);
    }

    header h1 {
        margin: 0;
        font-size: 30px;
        letter-spacing: 1px;
    }

    nav {
        margin-top: 10px;
    }

    nav a {
        color: white;
        text-decoration: none;
        margin: 0 15px;
        font-weight: bold;
        font-size: 15px;
        transition: all 0.3s ease;
    }

    nav a:hover {
        color: #ff4b5c;
        text-shadow: 0 0 10px #ff4b5c;
    }

    .container {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(15px);
        border-radius: 18px;
        padding: 40px;
        width: 420px;
        margin-top: 70px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0,0,0,0.25);
        animation: fadeIn 1s ease forwards;
    }

    .container h2 {
        margin-bottom: 20px;
        font-size: 26px;
        letter-spacing: 0.5px;
    }

    input, textarea {
        width: 90%;
        padding: 12px;
        margin: 8px 0;
        border: none;
        border-radius: 10px;
        font-size: 15px;
        outline: none;
        transition: 0.3s;
        background: rgba(255, 255, 255, 0.9);
        color: #333;
    }

    input:focus, textarea:focus {
        box-shadow: 0 0 10px rgba(255, 75, 92, 0.7);
        background: white;
    }

    button {
        background: linear-gradient(to right, #ff4b5c, #ff758c);
        color: white;
        border: none;
        padding: 12px;
        width: 90%;
        border-radius: 25px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
        margin-top: 10px;
    }

    button:hover {
        transform: scale(1.05);
        background: linear-gradient(to right, #ff758c, #ff4b5c);
        box-shadow: 0 0 10px rgba(255, 75, 92, 0.8);
    }

    .msg {
        margin-top: 15px;
        font-weight: bold;
        letter-spacing: 0.5px;
    }

    .success {
        color: #00ffb3;
        text-shadow: 0 0 8px #00ffb3;
    }

    .error {
        color: #ff6b6b;
        text-shadow: 0 0 8px #ff6b6b;
    }

    .home-btn {
        display: inline-block;
        margin-top: 15px;
        padding: 10px 20px;
        border-radius: 20px;
        background-color: #ff4b5c;
        color: white;
        text-decoration: none;
        transition: 0.3s;
        font-weight: bold;
    }

    .home-btn:hover {
        background-color: white;
        color: #ff4b5c;
    }

    footer {
        text-align: center;
        color: rgba(255, 255, 255, 0.8);
        font-size: 14px;
        margin-top: auto;
        padding: 15px 0;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
</head>
<body>

<header>
    <h1>🌟 SimpleForm</h1>
    <nav>
        <a href="index.php">🏠 Home</a>
        <a href="about.php">ℹ️ About</a>
        <a href="register.php">📝 Register</a>
        <a href="retrieve.php">📋 View Data</a>
    </nav>
</header>

<div class="container">
    <h2>📝 Registration Form</h2>

    <form method="POST">
        <input type="text" name="name" placeholder="Enter your name" required><br>
        <input type="email" name="email" placeholder="Enter your email" required><br>
        <input type="text" name="phone" placeholder="Enter your phone number" required><br>
        <input type="password" name="password" placeholder="Create a password" required><br>
        <textarea name="message" placeholder="Your message (optional)" rows="3"></textarea><br>
        <button type="submit">Submit</button>
    </form>

    <?php
        if (isset($success)) {
            echo "<p class='msg success'>$success</p>";
            echo '<a href="index.php" class="home-btn">🏠 Go Back Home</a>';
        }
        if (isset($error)) echo "<p class='msg error'>$error</p>";
    ?>
</div>

<footer>
    © 2025 SimpleForm | Crafted with ❤️ by You
</footer>

</body>
</html>
