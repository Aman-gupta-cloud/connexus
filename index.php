<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Connexus | Home</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
/* === GLOBAL STYLES === */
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
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
    position: sticky;
    top: 0;
    z-index: 100;
}
header h1 {
    margin: 0;
    font-size: 2.2rem;
    letter-spacing: 1px;
    color: #ff4b5c;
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
    transition: color 0.3s ease, border-bottom 0.3s ease;
    border-bottom: 2px solid transparent;
}
nav a:hover {
    color: #ff4b5c;
    border-bottom: 2px solid #ff4b5c;
}

/* === HERO SECTION === */
.hero {
    text-align: center;
    padding: 140px 20px 100px;
}
.hero h2 {
    font-size: 3rem;
    margin-bottom: 15px;
    background: linear-gradient(90deg, #ff4b5c, #ffd700);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    font-weight: 700;
}
.hero p {
    font-size: 1.2rem;
    margin-bottom: 40px;
    color: #e0e0e0;
}
.hero .btn {
    margin: 8px;
}

/* === BUTTONS === */
.btn {
    background: #ff4b5c;
    color: white;
    padding: 14px 30px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    transition: 0.3s ease;
    display: inline-block;
    box-shadow: 0 4px 15px rgba(255, 75, 92, 0.3);
}
.btn:hover {
    background: white;
    color: #ff4b5c;
    transform: scale(1.05);
    box-shadow: 0 6px 20px rgba(255, 75, 92, 0.5);
}
.admin-btn {
    background: transparent;
    border: 2px solid #ff4b5c;
    margin-left: 10px;
}
.admin-btn:hover {
    background: #ff4b5c;
    color: white;
}

/* === LOGIN MODAL === */
.modal {
    display: none;
    position: fixed;
    z-index: 200;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.8);
    align-items: center;
    justify-content: center;
}
.modal-content {
    background: #1b263b;
    border: 2px solid #ff4b5c;
    border-radius: 15px;
    padding: 30px 40px;
    text-align: center;
    width: 350px;
    color: white;
    box-shadow: 0 0 20px rgba(255, 75, 92, 0.4);
}
.modal-content h3 {
    margin-bottom: 20px;
    color: #ff4b5c;
}
.modal-content input {
    width: 90%;
    padding: 10px;
    margin: 10px 0;
    border-radius: 8px;
    border: none;
    font-size: 15px;
    outline: none;
}
.modal-content button {
    background: #ff4b5c;
    border: none;
    color: white;
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}
.modal-content button:hover {
    background: white;
    color: #ff4b5c;
}
.close-btn {
    position: absolute;
    top: 15px;
    right: 25px;
    color: white;
    font-size: 30px;
    cursor: pointer;
    transition: 0.3s;
}
.close-btn:hover {
    color: #ff4b5c;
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
    font-size: 0.9rem;
    color: #ccc;
}

/* === RESPONSIVE === */
@media (max-width: 768px) {
    .hero h2 { font-size: 2rem; }
    nav a { display: inline-block; margin: 10px; }
    .btn { padding: 12px 20px; font-size: 0.9rem; }
}
</style>
</head>
<body>
    <header>
        <h1>🤝 Connexus</h1>
        <p>Connect, share & collaborate effortlessly</p>
        <nav>
            <a href="index.php">Home</a>
            <a href="about.php">About</a>
            <a href="register.php">Register</a>
            <a href="retrieve.php">View Data</a>
        </nav>
    </header>

    <div class="hero">
        <h2>Connect. Share. Collaborate.</h2>
        <p>Bring your network together — communicate and create in one place.</p>
        <a href="register.php" class="btn">📝 Get Started</a>
        <a href="#" class="btn admin-btn" onclick="openLogin()">👤 User Login</a>
        <a href="admin_login.php" class="btn admin-btn">👨‍💼 Admin Login</a>
    </div>

    <!-- User Login Modal -->
    <div class="modal" id="loginModal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeLogin()">&times;</span>
            <h3>🔐 User Login</h3>
            <form action="user_login.php" method="POST">
                <input type="email" name="email" placeholder="Enter Email" required><br>
                <input type="password" name="password" placeholder="Enter Password" required><br>
                <button type="submit">Login</button>
            </form>
        </div>
    </div>

    <footer>
        <p>© 2025 Connexus | Developed by You 💻</p>
    </footer>

<script>
function openLogin() {
    document.getElementById('loginModal').style.display = 'flex';
}
function closeLogin() {
    document.getElementById('loginModal').style.display = 'none';
}
window.onclick = function(event) {
    const modal = document.getElementById('loginModal');
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>
</body>
</html>
