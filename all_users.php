<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: user_login.php");
    exit;
}

$logged_in_id = $_SESSION['user_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) die("Database Connection Failed: " . $conn->connect_error);

// Fetch all other users
$stmt = $conn->prepare("SELECT id, name, email, profile_pic FROM users WHERE id != ?");
$stmt->bind_param("i", $logged_in_id);
$stmt->execute();
$users = $stmt->get_result();
$stmt->close();

// Fetch follow status for logged-in user
$follow_stmt = $conn->prepare("SELECT following_id FROM follows WHERE follower_id=?");
$follow_stmt->bind_param("i", $logged_in_id);
$follow_stmt->execute();
$followed = $follow_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$follow_stmt->close();

$following_ids = array_column($followed, 'following_id');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>All Users | Simple Social</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #0a0a23, #1b1f4a, #2b2e63);
    color: #fff;
    margin: 0;
    text-align: center;
}
header {
    background: rgba(255,255,255,0.08);
    padding: 20px;
    font-size: 28px;
    color: #ff3b3f;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
}
.user-card {
    background: rgba(255,255,255,0.08);
    border-radius: 18px;
    width: 90%;
    max-width: 500px;
    margin: 20px auto;
    padding: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.4);
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: 0.3s;
}
.user-card:hover {
    transform: translateY(-4px);
    background: rgba(255,255,255,0.12);
}
.user-info {
    text-align: left;
}
.profile-pic {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    border: 2px solid #FFD700;
    object-fit: cover;
    margin-right: 15px;
}
.btn {
    background: linear-gradient(to right, #ff3b3f, #c41427);
    color: #fff;
    padding: 8px 20px;
    border: none;
    border-radius: 25px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}
.btn.following {
    background: linear-gradient(to right, #1E90FF, #4682B4);
}
.btn:hover {
    background: #fff;
    color: #c41427;
    transform: scale(1.05);
}
a {
    color: #FFD700;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
.toast-container {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
}
.toast {
    background: linear-gradient(to right, #ff4b5c, #ff6b6b);
    color: #fff;
    padding: 10px 20px;
    margin-top: 10px;
    border-radius: 10px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    opacity: 0;
    transform: translateX(100%);
    transition: 0.5s;
}
.toast.show {
    opacity: 1;
    transform: translateX(0);
}
footer {
    margin-top: 30px;
    padding: 15px;
    background: rgba(255,255,255,0.05);
    text-align: center;
}
@media (max-width: 600px) {
    .user-card { flex-direction: column; text-align: center; }
    .user-info { margin-top: 10px; }
}
</style>
</head>
<body>

<header>👥 All Users</header>

<div id="users-list">
<?php while($user = $users->fetch_assoc()): 
    $isFollowing = in_array($user['id'], $following_ids);
?>
<div class="user-card" id="user-<?php echo $user['id']; ?>">
    <div style="display:flex; align-items:center;">
        <img src="<?php echo $user['profile_pic'] ?: 'default_user.png'; ?>" class="profile-pic" alt="Profile">
        <div class="user-info">
            <h3><?php echo htmlspecialchars($user['name']); ?></h3>
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <a href="user_profile.php?user_id=<?php echo $user['id']; ?>">View Profile</a>
        </div>
    </div>
    <button class="btn follow-btn <?php echo $isFollowing ? 'following' : ''; ?>" 
            data-user-id="<?php echo $user['id']; ?>" 
            data-user-name="<?php echo htmlspecialchars($user['name']); ?>">
        <?php echo $isFollowing ? 'Unfollow' : 'Follow'; ?>
    </button>
</div>
<?php endwhile; ?>
</div>

<div class="toast-container" id="toast-container"></div>

<footer>
    <a href="user_dashboard.php" class="btn">🏠 Back to Dashboard</a>
    <a href="user_logout.php" class="btn" style="background:#ff6b6b;">🚪 Logout</a>
</footer>

<script>
const toastContainer = document.getElementById('toast-container');
function showToast(message){
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    toastContainer.appendChild(toast);
    setTimeout(()=>toast.classList.add('show'),50);
    setTimeout(()=>{
        toast.classList.remove('show');
        setTimeout(()=>toast.remove(),500);
    },3000);
}

document.querySelectorAll('.follow-btn').forEach(btn => {
    btn.addEventListener('click', function(){
        const userId = this.dataset.userId;
        const userName = this.dataset.userName;
        const button = this;

        button.disabled = true; // Prevent double-clicks

        fetch('follow_unfollow.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'following_id=' + encodeURIComponent(userId)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (data.status === 'followed') {
                    button.textContent = 'Unfollow';
                    button.classList.add('following');
                    showToast(`You started following ${userName}!`);
                } else if (data.status === 'unfollowed') {
                    button.textContent = 'Follow';
                    button.classList.remove('following');
                    showToast(`You unfollowed ${userName}.`);
                }
            } else {
                showToast(data.message || 'Something went wrong.');
            }
        })
        .catch(() => showToast('⚠️ Server error. Please try again.'))
        .finally(() => button.disabled = false);
    });
});
</script>

</body>
</html>
