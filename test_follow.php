<?php
session_start();

// Simulate logged-in user
if (!isset($_SESSION['user_id'])) {
    // Change this ID to a test user in your database
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'TestUser1';
}

$current_user = $_SESSION['user_id'];

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) die("DB Connection Failed: " . $conn->connect_error);

// Fetch all users except the current user
$users = $conn->query("SELECT id, name FROM users WHERE id != $current_user");

// Fetch users the current user is following
$following = [];
$res = $conn->query("SELECT following_id FROM follows WHERE follower_id = $current_user");
while ($row = $res->fetch_assoc()) {
    $following[] = $row['following_id'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Test Follow/Unfollow</title>
<style>
body { font-family: Arial; background: #f0f0f0; padding: 30px; }
.user-card { background: #fff; padding: 15px; margin-bottom: 10px; border-radius: 10px; display:flex; justify-content:space-between; align-items:center; }
button { padding: 6px 12px; border:none; border-radius:5px; cursor:pointer; }
button.follow { background: green; color:white; }
button.unfollow { background: red; color:white; }
</style>
</head>
<body>

<h2>Logged in as: <?php echo $_SESSION['user_name']; ?></h2>
<h3>Users:</h3>

<?php while ($user = $users->fetch_assoc()): 
    $isFollowing = in_array($user['id'], $following);
?>
<div class="user-card" id="user-<?php echo $user['id']; ?>">
    <span><?php echo htmlspecialchars($user['name']); ?></span>
    <button class="<?php echo $isFollowing ? 'unfollow' : 'follow'; ?>" data-user-id="<?php echo $user['id']; ?>">
        <?php echo $isFollowing ? 'Unfollow' : 'Follow'; ?>
    </button>
</div>
<?php endwhile; ?>

<script>
document.querySelectorAll('button').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.dataset.userId;
        const action = this.classList.contains('follow') ? 'follow' : 'unfollow';
        
        fetch('follow_unfollow.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'user_id=' + userId
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                // Toggle button
                if(action === 'follow'){
                    this.textContent = 'Unfollow';
                    this.classList.remove('follow');
                    this.classList.add('unfollow');
                } else {
                    this.textContent = 'Follow';
                    this.classList.remove('unfollow');
                    this.classList.add('follow');
                }
                alert(data.message);
            } else {
                alert('Error: ' + data.message);
            }
        });
    });
});
</script>

</body>
</html>
