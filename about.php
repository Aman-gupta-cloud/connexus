<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>About | Connexus</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    /* === GLOBAL === */
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
        color: #f1f1f1;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
        min-height: 100vh;
    }

    /* === HEADER === */
    header {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        padding: 25px 0;
        text-align: center;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        position: sticky;
        top: 0;
        z-index: 100;
    }

    header h1 {
        margin: 0;
        font-size: 2rem;
        color: #ff4b5c;
        letter-spacing: 1px;
    }

    header p {
        margin: 5px 0 0 0;
        font-size: 1rem;
        color: #ffd700;
        font-weight: 500;
    }

    nav {
        margin-top: 10px;
    }

    nav a {
        color: #f1f1f1;
        text-decoration: none;
        margin: 0 15px;
        font-weight: 600;
        transition: 0.3s ease;
        border-bottom: 2px solid transparent;
    }

    nav a:hover {
        color: #ff4b5c;
        border-bottom: 2px solid #ff4b5c;
    }

    /* === CONTENT === */
    .content {
        max-width: 900px;
        margin: 100px auto 80px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        border-radius: 20px;
        padding: 50px;
        text-align: center;
        box-shadow: 0 6px 25px rgba(0, 0, 0, 0.4);
        animation: fadeIn 1s ease-in-out;
    }

    .content h2 {
        font-size: 2.4rem;
        color: #ff4b5c;
        margin-bottom: 20px;
    }

    .content p {
        font-size: 1.1rem;
        line-height: 1.7;
        margin-bottom: 20px;
        color: #e0e0e0;
    }

    /* === BUTTON === */
    .btn {
        display: inline-block;
        background: #ff4b5c;
        color: white;
        padding: 14px 28px;
        border-radius: 50px;
        font-weight: 600;
        text-decoration: none;
        transition: 0.3s ease;
        box-shadow: 0 4px 15px rgba(255, 75, 92, 0.3);
    }

    .btn:hover {
        background: white;
        color: #ff4b5c;
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(255, 75, 92, 0.5);
    }

    /* === FOOTER === */
    footer {
        background: rgba(255, 255, 255, 0.1);
        text-align: center;
        padding: 15px 0;
        position: fixed;
        width: 100%;
        bottom: 0;
        backdrop-filter: blur(10px);
        color: #ccc;
        font-size: 0.9rem;
    }

    /* === ANIMATION === */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* === RESPONSIVE === */
    @media (max-width: 768px) {
        .content {
            margin: 60px 20px;
            padding: 30px;
        }

        .content h2 {
            font-size: 1.8rem;
        }

        .content p {
            font-size: 1rem;
        }
    }
</style>
</head>
<body>
    <header>
        <h1>About Connexus</h1>
        <p>Connect and collaborate with your network effortlessly</p>
        <nav>
            <a href="index.php">Home</a>
            <a href="about.php">About</a>
            <a href="register.php">Register</a>
            <a href="retrieve.php">View Data</a>
        </nav>
    </header>

    <div class="content">
        <h2>Why Connexus?</h2>
        <p>
            <strong>Connexus</strong> is a lightweight PHP-based web platform designed to help users easily
            connect, communicate, and collaborate through a clean, modern interface.
        </p>
        <p>
            Built using <strong>HTML, CSS, PHP, and MySQL</strong>, it demonstrates how frontend and backend
            seamlessly work together in real-world applications.
        </p>
        <p>
            Key features include user registration, database integration, data retrieval, PDF export, notifications, and 
            a fully responsive, mobile-friendly design.
        </p>
        <a href="register.php" class="btn">🚀 Get Started</a>
    </div>

    <footer>
        <p>© 2025 Connexus | Created with ❤️ by You</p>
    </footer>
</body>
</html>
