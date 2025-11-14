<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: user_login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) die("Database Connection Failed: " . $conn->connect_error);

$user_id = $_SESSION['user_id'];

// === Fetch followers ===
$stmt_followers = $conn->prepare("
    SELECT u.id, u.name, u.profile_pic 
    FROM follows f 
    JOIN users u ON f.follower_id = u.id 
    WHERE f.following_id = ?
");
$stmt_followers->bind_param("i", $user_id);
$stmt_followers->execute();
$followers = $stmt_followers->get_result();
$stmt_followers->close();

// === Fetch following ===
$stmt_following = $conn->prepare("
    SELECT u.id, u.name, u.profile_pic 
    FROM follows f 
    JOIN users u ON f.following_id = u.id 
    WHERE f.follower_id = ?
");
$stmt_following->bind_param("i", $user_id);
$stmt_following->execute();
$following = $stmt_following->get_result();
$stmt_following->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Followers & Following | Simple Social</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Poppins',sans-serif; background:linear-gradient(135deg,#0a0a23,#1b1f4a,#2b2e63); color:#fff; margin:0; text-align:center; }
header { background:rgba(255,255,255,0.08); padding:20px; font-size:28px; color:#ff3b3f; box-shadow:0 4px 15px rgba(0,0,0,0.3); }
.container { width:90%; max-width:800px; margin:40px auto; background:rgba(255,255,255,0.1); padding:20px; border-radius:15px; box-shadow:0 10px 35px rgba(0,0,0,0.5); }
.user-card { display:flex; align-items:center; justify-content:space-between; padding:10px; border-bottom:1px solid rgba(255,255,255,0.2); }
.user-card img { width:50px; height:50px; border-radius:50%; border:2px solid #FFD700; object-fit:cover; }
.btn { background:linear-gradient(to right,#ff3b3f,#c41427); color:#fff; padding:5px 15px; border:none; border-radius:20px; cursor:pointer; transition:0.3s; }
.btn:hover { background:#fff; color:#c41427; transform:scale(1.05); }
</style>
</head>
<body>

<header>🔗 Followers & Following</header>
<div class="container">
<h2>👥 Followers</h2>
<?php if($followers->num_rows === 0) echo "<p>No followers yet.</p>"; ?>
<?php while($f = $followers->fetch_assoc()): ?>
<div class="user-card">
    <div>
        <img src="<?php echo $f['profile_pic'] ?: 'default_user.png'; ?>" alt="Profile">
        <span><?php echo htmlspecialchars($f['name']); ?></span>
    </div>
    <button class="btn follow-btn" data-user-id="<?php echo $f['id']; ?>">Follow</button>
</div>
<?php endwhile; ?>

<h2 style="margin-top:30px;">➡️ Following</h2>
<?php if($following->num_rows === 0) echo "<p>Not following anyone yet.</p>"; ?>
<?php while($f = $following->fetch_assoc()): ?>
<div class="user-card">
    <div>
        <img src="<?php echo $f['profile_pic'] ?: 'default_user.png'; ?>" alt="Profile">
        <span><?php echo htmlspecialchars($f['name']); ?></span>
    </div>
    <button class="btn follow-btn" data-user-id="<?php echo $f['id']; ?>">Unfollow</button>
</div>
<?php endwhile; ?>

</div>

<script>
// AJAX Follow/Unfollow
document.querySelectorAll('.follow-btn').forEach(btn => {
    btn.addEventListener('click', function(){
        const userId = this.dataset.userId;
        fetch('follow_unfollow.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'following_id=' + userId
        }).then(res => res.json())
        .then(data => {
            if(data.success){
                this.textContent = data.status === 'followed' ? 'Unfollow' : 'Follow';
                alert(data.status === 'followed' ? 'You followed this user!' : 'You unfollowed this user!');
            }
        });
    });
});
</script>
</body>
</html>
