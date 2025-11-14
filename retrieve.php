<?php
// ---------------------------
// 📋 Retrieve User Data (View Only)
// ---------------------------

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Search feature
$search = "";
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
    $sql = "SELECT * FROM users WHERE name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%'";
} else {
    $sql = "SELECT * FROM users";
}
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Registered Users | Connexus</title>
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
        color: white;
        margin: 0;
        padding: 0;
    }

    header {
        background: rgba(255, 255, 255, 0.1);
        padding: 15px 0;
        text-align: center;
        backdrop-filter: blur(10px);
        box-shadow: 0 2px 10px rgba(0,0,0,0.3);
    }

    header h1 {
        margin: 0;
        font-size: 28px;
        letter-spacing: 1px;
    }

    nav a {
        color: #fff;
        text-decoration: none;
        margin: 0 15px;
        font-weight: bold;
        transition: 0.3s;
    }

    nav a:hover {
        color: #ff4b5c;
        text-shadow: 0 0 10px #ff4b5c;
    }

    .container {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        padding: 40px;
        width: 85%;
        margin: 40px auto;
        border-radius: 20px;
        text-align: center;
        box-shadow: 0 0 25px rgba(0,0,0,0.3);
    }

    h2 {
        color: #ff4b5c;
        margin-bottom: 20px;
        letter-spacing: 1px;
    }

    .search-box {
        margin-bottom: 25px;
    }

    input[type="text"] {
        padding: 10px 15px;
        width: 280px;
        border-radius: 8px;
        border: none;
        font-size: 15px;
        outline: none;
        box-shadow: 0 0 5px rgba(255,255,255,0.2);
    }

    button, .pdf-btn, .csv-btn {
        background: linear-gradient(90deg, #ff4b5c, #b4161b);
        color: white;
        border: none;
        padding: 10px 22px;
        border-radius: 8px;
        font-weight: bold;
        cursor: pointer;
        margin: 5px;
        transition: all 0.3s ease;
    }

    button:hover, .pdf-btn:hover, .csv-btn:hover {
        background: white;
        color: #b4161b;
        transform: scale(1.05);
        box-shadow: 0 0 10px #ff4b5c;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 0 20px rgba(255,255,255,0.1);
    }

    th, td {
        border-bottom: 1px solid rgba(255,255,255,0.15);
        padding: 12px;
        text-align: center;
    }

    th {
        background: rgba(255, 75, 92, 0.8);
        color: white;
        font-weight: bold;
    }

    tr:nth-child(even) {
        background: rgba(255, 255, 255, 0.05);
    }

    tr:hover {
        background: rgba(255, 75, 92, 0.2);
        transition: 0.3s;
    }

    .no-data {
        color: #ffb3b3;
        font-weight: bold;
        margin-top: 15px;
        font-size: 18px;
    }

    footer {
        text-align: center;
        padding: 15px;
        color: #aaa;
        font-size: 14px;
        background: rgba(255, 255, 255, 0.05);
    }
</style>
</head>
<body>
    <header>
        <h1>📋 Registered Users</h1><br>
        <nav>
            <a href="index.php">🏠 Home</a>
            <a href="about.php">ℹ️ About</a>
            <a href="register.php">📝 Register</a>
            <a href="retrieve.php">📊 View Data</a>
        </nav>
    </header>

    <div class="container">
        <h2>✨ View Only Mode</h2>

        <div class="search-box">
            <form method="GET">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or phone">
                <button type="submit">🔍 Search</button>
                <a href="generate_pdf.php" class="pdf-btn">📄 Export PDF</a>
                <a href="download_csv.php" class="csv-btn">📥 Download CSV</a>
            </form>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Message</th>
                    <th>Registered At</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone']); ?></td>
                        <td><?php echo htmlspecialchars($row['message']); ?></td>
                        <td><?php echo $row['created_at']; ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p class="no-data">⚠ No records found!</p>
        <?php endif; ?>
    </div>

    <footer>© 2025 Connexus | Built with ❤️ Navy & Red Style</footer>
</body>
</html>
