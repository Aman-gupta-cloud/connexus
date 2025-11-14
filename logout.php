<?php
session_start();

// Destroy admin session
session_unset();
session_destroy();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Logged Out | SimpleForm</title>
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
        color: white;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100vh;
        text-align: center;
        animation: fadeIn 1s ease-in;
    }

    h1 {
        color: #ff4b5c;
        margin-bottom: 15px;
    }

    p {
        color: #ffb3b3;
        margin-bottom: 30px;
    }

    .btn {
        background: linear-gradient(90deg, #ff4b5c, #b4161b);
        border: none;
        padding: 12px 25px;
        border-radius: 25px;
        color: white;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: 0.3s;
        margin: 10px;
    }

    .btn:hover {
        background: white;
        color: #b4161b;
        transform: scale(1.05);
        box-shadow: 0 0 10px #ff4b5c;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
</head>
<body>

    <h1>You've Logged Out Successfully 👋</h1>
    <p>Thank you for managing the system. Have a great day!</p>

    <div>
        <a href="index.php"><button class="btn">🏠 Back to Home</button></a>
        <a href="adminlogin.php"><button class="btn">🔑 Login Again</button></a>
    </div>

</body>
</html>
