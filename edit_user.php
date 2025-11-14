<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: admin.php");
    exit;
}

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Validate user ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_dashboard.php");
    exit;
}

$id = intval($_GET['id']);

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "<script>alert('User not found!'); window.location.href='admin_dashboard.php';</script>";
    exit;
}

// Update details
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $message = trim($_POST["message"]);

    $update = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, message=? WHERE id=?");
    $update->bind_param("ssssi", $name, $email, $phone, $message, $id);

    if ($update->execute()) {
        echo "<script>alert('✅ User details updated successfully!'); window.location.href='admin_dashboard.php';</script>";
    } else {
        $error = "❌ Failed to update record.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit User | Admin Panel</title>
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #0a0c2d, #1a1f4b);
        color: white;
        margin: 0;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }

    .form-box {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.2);
        padding: 40px;
        border-radius: 20px;
        width: 420px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
        transition: 0.4s;
    }

    .form-box:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 35px rgba(255, 0, 0, 0.3);
    }

    h2 {
        color: #ff4d4d;
        margin-bottom: 25px;
    }

    input, textarea {
        width: 90%;
        padding: 12px;
        margin: 8px 0;
        border: none;
        border-radius: 10px;
        font-size: 15px;
        background: rgba(255, 255, 255, 0.95);
        color: #222;
        transition: 0.3s;
    }

    input:focus, textarea:focus {
        box-shadow: 0 0 10px #ff4d4d;
        outline: none;
    }

    button {
        background: linear-gradient(to right, #ff4d4d, #e60023);
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 25px;
        font-size: 16px;
        cursor: pointer;
        transition: 0.3s;
        margin-top: 10px;
        font-weight: bold;
    }

    button:hover {
        transform: scale(1.05);
        box-shadow: 0 0 15px #ff4d4d;
    }

    a {
        display: inline-block;
        margin-top: 15px;
        color: #ff4d4d;
        text-decoration: none;
        font-weight: bold;
        transition: 0.3s;
    }

    a:hover {
        text-decoration: underline;
        color: #ff7373;
    }

    p.error {
        color: #ff8080;
        font-weight: bold;
    }
</style>
</head>
<body>
    <div class="form-box">
        <h2>✏️ Edit User Details</h2>
        <form method="POST">
            <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required><br>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required><br>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required><br>
            <textarea name="message" rows="3"><?php echo htmlspecialchars($user['message']); ?></textarea><br>
            <button type="submit">💾 Save Changes</button>
        </form>
        <a href="admin_dashboard.php">⬅️ Back to Dashboard</a>
        <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
    </div>
</body>
</html>
