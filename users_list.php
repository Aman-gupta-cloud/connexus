<?php
session_start();
$conn = new mysqli("localhost","root","","simpleform_db",3307);
if($conn->connect_error) die("Connection Failed: ".$conn->connect_error);

$logged_id = $_SESSION['user_id'];

// Fetch all other users
$stmt = $conn->prepare("SELECT id, name, email, profile_pic FROM users WHERE id != ?");
$stmt->bind_param("i",$logged_id);
$stmt->execute();
$users = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>All Users | Connexus</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
body { font-family:'Poppins',sans-serif; background:#1b1f4a; color:#fff; text-align:center; margin:0; }
.user-card { background:rgba(255,255,255,0.1); border-radius:15px; padding:20px; margin:15px auto; width:90%; max-width:400px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 5px 20px rgba(0,0,0,0.4); }
.user-info { display:flex; align-items:center; gap:15px; }
.user-info img { width:60px; height:60px; border-radius:50%; object-fit:cover; border:2px solid #FFD700; }
.btn { background:linear-gradient(to right,#ff3b3f,#c41427); color:#fff; padding:8px 20px; border:none; border-radius:25px; cursor:pointer; font-weight:600; transition:0.3s; margin-left:5px; }
.btn:hover { background:#fff; color:#c41427; transform:scale(1.05); }
.toast-container { position:fixed; bottom:20px; right:20px; z-index:9999; }
.toast { background:linear-gradient(to right,#ff4b5c,#ff6b6b); color:#fff; padding:10px 20px; margin-top:10px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.3); opacity:0; transition:0.5s; }
</style>
</head>
<body>

<h1>👥 All Users</h1>

<?php while($user = $users->fetch_assoc()): 
    $user_id = $user['id'];

    // Check if logged-in user is following this user
    $stmt_follow = $conn->prepare("SELECT id FROM follows WHERE follower_id=? AND following_id=?");
    $stmt_follow->bind_param("ii",$logged_id,$user_id);
    $stmt_follow->execute();
    $isFollowing = $stmt_follow->get_result()->num_rows > 0;
    $stmt_follow->close();
?>
<div class="user-card" id="user-<?php echo $user_id; ?>">
    <div class="user-info">
        <img src="<?php echo $user['profile_pic'] ?: 'default_user.png'; ?>" alt="Profile">
        <div>
            <p><strong><?php echo htmlspecialchars($user['name']); ?></strong></p>
            <p style="font-size:13px;color:#ccc;"><?php echo htmlspecialchars($user['email']); ?></p>
        </div>
    </div>
    <div>
        <a href="user_profile.php?user_id=<?php echo $user_id; ?>" class="btn">View Profile</a>
        <button class="btn follow-btn" data-user-id="<?php echo $user_id; ?>">
            <?php echo $isFollowing ? 'Unfollow' : 'Follow'; ?>
        </button>
    </div>
</div>
<?php endwhile; ?>

<div class="toast-container" id="toast-container"></div>

<script>
// Toast notifications
const toastContainer = document.getElementById('toast-container');
function showToast(message){
    const toast = document.createElement('div');
    toast.className='toast';
    toast.textContent = message;
    toastContainer.appendChild(toast);
    setTimeout(()=>toast.style.opacity='1',50);
    setTimeout(()=>{ toast.style.opacity='0'; setTimeout(()=>toast.remove(),500); },3000);
}

// AJAX Follow/Unfollow
document.querySelectorAll('.follow-btn').forEach(btn=>{
    btn.addEventListener('click', function(){
        const userId = this.dataset.userId;
        const button = this;

        fetch('follow_unfollow.php',{
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'following_id='+userId
        })
        .then(res=>res.json())
        .then(data=>{
            if(data.success){
                button.textContent = data.status==='followed' ? 'Unfollow' : 'Follow';
                showToast(data.status==='followed' ? 'You followed this user!' : 'You unfollowed this user!');
            }
        });
    });
});
</script>

</body>
</html>
