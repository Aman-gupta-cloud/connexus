<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$countQuery = $conn->query("SELECT COUNT(*) AS total FROM users");
$total_users = $countQuery ? $countQuery->fetch_assoc()['total'] : 0;

$message = "";

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "✅ User deleted successfully!";
    } else {
        $message = "❌ Failed to delete user.";
    }
    $stmt->close();
    echo "<script>
        alert('$message');
        window.location='admin_dashboard.php';
    </script>";
    exit;
}

if (isset($_GET['edited']) && $_GET['edited'] == 'true') {
    $message = "✅ User details updated successfully!";
}

$search = "";
if (isset($_GET['search']) && trim($_GET['search']) != "") {
    $search = $conn->real_escape_string(trim($_GET['search']));
    $sql = "SELECT * FROM users WHERE name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%' ORDER BY id DESC";
    $message = "🔍 Search results for: '$search'";
} else {
    $sql = "SELECT * FROM users ORDER BY id DESC";
}
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard | SimpleForm</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --bg-color: #f0f4ff;
        --text-color: #0b132b;
        --header-bg: linear-gradient(135deg, #1e3c72, #2a5298);
        --card-bg: #ffffff;
        --table-border: #cbd5e0;
        --table-row-alt: #e6ecff;
        --link-color: #1e3c72;
        --accent-color: #e63946;
    }

    body.dark-mode {
        --bg-color: #0b132b;
        --text-color: #e5e5e5;
        --header-bg: linear-gradient(135deg, #1f1f2e, #2b2b45);
        --card-bg: #1a1a2e;
        --table-border: #333;
        --table-row-alt: #252545;
        --link-color: #ff6b6b;
        --accent-color: #ff4d6d;
    }

    body {
        font-family: 'Poppins', sans-serif;
        background: var(--bg-color);
        color: var(--text-color);
        margin: 0;
        padding: 0;
        transition: background 0.4s ease, color 0.4s ease;
    }

    header {
        background: var(--header-bg);
        color: white;
        text-align: center;
        padding: 20px 0;
        position: relative;
        box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    }

    .logout-btn {
        position: absolute;
        right: 20px;
        top: 20px;
        background: var(--accent-color);
        color: white;
        padding: 8px 14px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        transition: 0.3s;
    }

    .logout-btn:hover {
        background: white;
        color: var(--accent-color);
        border: 2px solid var(--accent-color);
    }

    .theme-toggle {
        position: absolute;
        left: 20px;
        top: 20px;
        background: white;
        color: var(--accent-color);
        padding: 8px 14px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: bold;
        transition: 0.3s;
    }

    .theme-toggle:hover {
        background: var(--accent-color);
        color: white;
    }

    .container {
        width: 90%;
        margin: 30px auto;
        background: var(--card-bg);
        padding: 25px;
        border-radius: 14px;
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
        transition: background 0.3s;
    }

    .stats {
        background: linear-gradient(90deg, #1e3c72, #2a5298);
        color: white;
        padding: 18px;
        border-radius: 10px;
        margin-bottom: 25px;
        text-align: center;
        font-weight: bold;
        font-size: 19px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }

    .alert {
        padding: 12px;
        border-radius: 8px;
        text-align: center;
        margin-bottom: 20px;
        font-weight: bold;
        background: #e0ffe0;
        color: #0b3d0b;
    }

    body.dark-mode .alert {
        background: #264d26;
        color: #b4ffb4;
    }

    .search-box {
        text-align: center;
        margin-bottom: 25px;
    }

    input[type="text"] {
        padding: 10px;
        width: 260px;
        border-radius: 8px;
        border: 1px solid #ccc;
        font-size: 15px;
        background: var(--card-bg);
        color: var(--text-color);
        transition: 0.3s;
    }

    input[type="text"]:focus {
        border: 1px solid var(--accent-color);
        outline: none;
        box-shadow: 0 0 6px rgba(230,57,70,0.4);
    }

    button, .pdf-btn, .edit-btn, .delete-btn {
        border: none;
        padding: 8px 15px;
        border-radius: 6px;
        font-weight: bold;
        cursor: pointer;
        transition: 0.3s;
    }

    button {
        background: var(--accent-color);
        color: white;
    }

    .pdf-btn {
        background: #007bff;
        color: white;
    }

    .edit-btn {
        background: #f1c40f;
        color: #000;
    }

    .delete-btn {
        background: #e63946;
        color: white;
    }

    button:hover, .pdf-btn:hover, .edit-btn:hover, .delete-btn:hover {
        transform: scale(1.05);
        opacity: 0.9;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
        border-radius: 8px;
        overflow: hidden;
    }

    th, td {
        border: 1px solid var(--table-border);
        padding: 12px;
        text-align: center;
    }

    th {
        background: var(--header-bg);
        color: white;
        font-size: 16px;
        letter-spacing: 0.5px;
    }

    tr:nth-child(even) {
        background: var(--table-row-alt);
    }

    tr:hover {
        background: rgba(230,57,70,0.1);
    }

    .no-data {
        text-align: center;
        color: var(--accent-color);
        font-weight: bold;
        margin-top: 15px;
    }
</style>

</head>
<body>

<header>
    <span class="theme-toggle" id="themeToggle">🌞 Light</span>
    <h1>📋 Admin Dashboard</h1>
    <a href="logout.php" class="logout-btn">Logout</a>
</header>

<div class="container">
    <?php if (!empty($message)): ?>
        <div class="alert"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="stats">
        👥 Total Registered Users: <?php echo $total_users; ?>
    </div>

    <div class="search-box">
        <form method="GET">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by name, email, or phone">
            <button type="submit">🔍 Search</button>
            <a href="generate_pdf.php" class="pdf-btn">📄 Export PDF</a>
        </form>
    </div>

    <?php if ($result && $result->num_rows > 0): ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Message</th>
                <th>Registered At</th>
                <th>Actions</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><?= htmlspecialchars($row['message']) ?></td>
                    <td><?= $row['created_at'] ?></td>
                    <td>
                        <a href="edit_user.php?id=<?= $row['id'] ?>" class="edit-btn">✏️ Edit</a>
                        <a href="admin_dashboard.php?delete=<?= $row['id'] ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this user?');">🗑️ Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p class="no-data">⚠ No records found!</p>
    <?php endif; ?>
</div>

<script>
    const themeToggle = document.getElementById("themeToggle");
    const body = document.body;

    if (localStorage.getItem("theme") === "dark") {
        body.classList.add("dark-mode");
        themeToggle.textContent = "🌙 Dark";
    }

    themeToggle.addEventListener("click", () => {
        body.classList.toggle("dark-mode");
        const isDark = body.classList.contains("dark-mode");
        themeToggle.textContent = isDark ? "🌙 Dark" : "🌞 Light";
        localStorage.setItem("theme", isDark ? "dark" : "light");
    });
</script>

</body>
</html>
