<?php
// --- DATABASE CONNECTION ---
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);

    // --- INSERT INTO DATABASE ---
    $sql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $name, $email, $password);

    if ($stmt->execute()) {
        echo "<script>alert('✅ Registration successful!'); window.location='user_login.php';</script>";
    } else {
        echo "<script>alert('❌ Error: Could not register user.');</script>";
    }

    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Registration | SimpleForm</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
    color: white;
    text-align: center;
    padding: 50px;
}
.container {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    width: 400px;
    margin: 100px auto;
    padding: 35px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
}
h2 {
    color: #ff4b5c;
}
input {
    width: 85%;
    padding: 10px;
    margin: 10px 0;
    border-radius: 8px;
    border: none;
    font-size: 15px;
    outline: none;
}
button {
    background: linear-gradient(90deg, #ff4b5c, #b4161b);
    border: none;
    color: white;
    padding: 12px 30px;
    border-radius: 30px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}
button:hover {
    background: white;
    color: #b4161b;
    transform: scale(1.05);
}
a {
    color: #ff4b5c;
    text-decoration: none;
    display: block;
    margin-top: 15px;
}
a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>
    <div class="container">
        <h2>📝 User Registration</h2>
        <form method="POST">
            <input type="text" name="name" placeholder="Full Name" required><br>
            <input type="email" name="email" placeholder="Email Address" required><br>
            <input type="password" name="password" placeholder="Create Password" required><br>
            <button type="submit">Register</button>
        </form>
        <a href="user_login.php">Already have an account? Login</a>
    </div>
</body>
</html>
