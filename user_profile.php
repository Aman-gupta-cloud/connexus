<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    header("Location: user_login.php");
    exit;
}

// Database connection
$conn = new mysqli("localhost", "root", "", "simpleform_db", 3307);
if ($conn->connect_error) die("Database Connection Failed: " . $conn->connect_error);

// Determine which profile to view
$view_user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : $_SESSION['user_id'];
$logged_in_id = $_SESSION['user_id'];

// Fetch user info
$stmt_user = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt_user->bind_param("i", $view_user_id);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

if (!$user) die("User not found!");

// Check if viewing own profile
$viewing_self = ($view_user_id === $logged_in_id);

// Check follow status (for other users)
$isFollowing = false;
if (!$viewing_self) {
    $stmt_follow = $conn->prepare("SELECT id FROM follows WHERE follower_id=? AND following_id=?");
    $stmt_follow->bind_param("ii", $logged_in_id, $view_user_id);
    $stmt_follow->execute();
    $isFollowing = $stmt_follow->get_result()->num_rows > 0;
    $stmt_follow->close();
}

// Handle profile update (self only)
$msg = "";
if ($viewing_self && $_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['name']);
        $bio = trim($_POST['bio']);
        $profile_pic = $user['profile_pic'];

        if (!empty($_FILES['profile_pic']['name'])) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
            $profile_pic = $target_dir . time() . "_" . basename($_FILES['profile_pic']['name']);
            move_uploaded_file($_FILES['profile_pic']['tmp_name'], $profile_pic);
        }

        $stmt = $conn->prepare("UPDATE users SET name=?, bio=?, profile_pic=? WHERE id=?");
        $stmt->bind_param("sssi", $name, $bio, $profile_pic, $logged_in_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['user_name'] = $name;
        header("Location: user_profile.php?user_id=".$logged_in_id."&updated=true");
        exit;
    }

    if (isset($_POST['change_password'])) {
        $old_pass = $_POST['old_pass'];
        $new_pass = $_POST['new_pass'];
        $confirm_pass = $_POST['confirm_pass'];

        if ($new_pass === $confirm_pass) {
            if (password_verify($old_pass, $user['password'])) {
                $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->bind_param("si", $hashed, $logged_in_id);
                $stmt->execute();
                $stmt->close();
                $msg = "✅ Password changed successfully!";
            } else {
                $msg = "❌ Incorrect old password!";
            }
        } else {
            $msg = "⚠️ New passwords do not match!";
        }
    }
}

// Fetch posts of viewed user
$stmt_posts = $conn->prepare("
    SELECT p.*, 
        (SELECT COUNT(*) FROM likes WHERE post_id=p.post_id) AS like_count,
        (SELECT COUNT(*) FROM comments WHERE post_id=p.post_id) AS comment_count
    FROM posts p 
    WHERE p.user_id=? 
    ORDER BY p.created_at DESC
");
$stmt_posts->bind_param("i", $view_user_id);
$stmt_posts->execute();
$posts = $stmt_posts->get_result();
$stmt_posts->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo htmlspecialchars($user['name']); ?> | Profile</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
/* --- CSS --- */
body { font-family:'Poppins',sans-serif; background:linear-gradient(135deg,#0a0a23,#1b1f4a,#2b2e63); color:#fff; margin:0; text-align:center; }
header { background:rgba(255,255,255,0.08); padding:20px; font-size:28px; color:#ff3b3f; box-shadow:0 4px 15px rgba(0,0,0,0.3); }
.profile-container { background: rgba(255,255,255,0.1); border-radius: 18px; width:90%; max-width:600px; margin:40px auto; padding:30px; box-shadow:0 10px 35px rgba(0,0,0,0.5); text-align:center; }
.profile-pic { width:120px; height:120px; border-radius:50%; border:3px solid #FFD700; object-fit:cover; }
input[type="text"], input[type="password"], textarea { width:85%; padding:10px; border-radius:10px; border:2px solid rgba(255,255,255,0.3); background:rgba(255,255,255,0.1); color:#fff; font-size:15px; margin-bottom:12px; }
textarea { resize: vertical; }
input[type="file"] { color:#FFD700; }
.btn { background:linear-gradient(to right,#ff3b3f,#c41427); color:#fff; padding:10px 25px; border:none; border-radius:25px; font-weight:600; cursor:pointer; transition:0.3s; }
.btn:hover { background:#fff; color:#c41427; transform:scale(1.05); }
.post { background:rgba(255,255,255,0.08); border-radius:12px; padding:15px; margin:15px auto; width:90%; max-width:500px; box-shadow:0 4px 15px rgba(0,0,0,0.4); text-align:left; }
.post-actions { margin-top:10px; display:flex; justify-content:flex-end; gap:10px; }
.post-actions a, .like-btn, .comment-btn { cursor:pointer; text-decoration:none; padding:5px 12px; border-radius:20px; border:1px solid #FFD700; color:#FFD700; transition:0.3s; background:transparent; }
.post-actions a:hover, .like-btn:hover, .comment-btn:hover { background:#ff3b3f; color:#fff; border-color:#ff3b3f; }
.edit-form textarea, .comment-form textarea { width:95%; border-radius:10px; border:none; padding:10px; background:rgba(255,255,255,0.1); color:#fff; margin-top:10px; resize:none; }
.comment-list p { font-size:14px; color:#ccc; margin:5px 0; }
.comment-list strong { color:#FFD700; }

/* --- Chat & Modal --- */
#chat-floating-btn { position:fixed; bottom:15px; right:25px; width:60px; height:60px; background:#ff4b5c; border-radius:50%; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:0 4px 15px rgba(255,75,92,0.4); z-index:999; font-size:28px; }
#chat-box { display:none; position:fixed; bottom:85px; right:25px; width:320px; height:420px; background:rgba(27,38,59,0.95); border:2px solid #ff4b5c; border-radius:12px; padding:10px; color:#fff; z-index:999; }
#chat-box h4 { margin:0; display:inline-block; }
#chat-close { float:right; cursor:pointer; font-size:20px; }
#chat-messages { height:320px; overflow-y:auto; margin-bottom:10px; padding-right:5px; border-radius:8px; background:rgba(0,0,0,0.1); }
#chat-input { width:78%; padding:5px; border-radius:8px; border:none; }
#chat-send { width:20%; background:#ff4b5c; color:#fff; border:none; border-radius:8px; }
#user-select-modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:1000; justify-content:center; align-items:center; }
#user-select-modal div { background:#1b1f4a; padding:20px; border-radius:12px; max-width:400px; width:90%; }
#user-select-modal h3 { margin-top:0; color:#FFD700; }
#user-list div:hover { background:rgba(255,255,255,0.1); }
.notifications { position:fixed; bottom:85px; right:25px; background:#1c1f4a; border:2px solid #FFD700; border-radius:12px; padding:10px 15px; max-width:250px; overflow-y:auto; max-height:300px; z-index:998; }
.toast-container { position:fixed; bottom:80px; right:25px; z-index:9999; }
.toast { background:linear-gradient(to right, #ff4b5c, #ff6b6b); color:#fff; padding:10px 20px; margin-top:10px; border-radius:10px; box-shadow:0 4px 10px rgba(0,0,0,0.3); opacity:0; transition:0.5s; }
</style>
</head>
<body>
    <div id="toast" style="
    visibility: hidden;
    min-width: 250px;
    background-color: #333;
    color: #fff;
    text-align: center;
    border-radius: 8px;
    padding: 12px;
    position: fixed;
    z-index: 9999;
    left: 50%;
    bottom: 30px;
    transform: translateX(-50%);
    font-size: 16px;
    opacity: 0;
    transition: opacity 0.5s, bottom 0.5s;
"></div>


<header>👤 <?php echo htmlspecialchars($user['name']); ?>'s Profile</header>

<div class="profile-container">
<img src="<?php echo $user['profile_pic'] ?: 'default_user.png'; ?>" class="profile-pic" alt="Profile Picture">
<h2><?php echo htmlspecialchars($user['name']); ?></h2>
<p><?php echo htmlspecialchars($user['email']); ?></p>
<p><?php echo htmlspecialchars($user['bio'] ?? ''); ?></p>

<?php if (!$viewing_self): ?>
<button id="follow-btn" class="btn" data-user-id="<?php echo $user['id']; ?>">
    <?php echo $isFollowing ? "Unfollow" : "Follow"; ?>
</button>
<button class="btn" onclick="openChat(<?php echo $user['id']; ?>)">💬 Chat</button>
<?php endif; ?>

<?php if ($viewing_self): ?>
<form method="POST" enctype="multipart/form-data">
<input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required><br>
<textarea name="bio" placeholder="Your bio"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea><br>
<input type="file" name="profile_pic" accept="image/*"><br>
<br><button type="submit" name="update_profile" class="btn">💾 Update Profile</button>
</form>

<hr style="margin:25px 0; border-color:rgba(255,255,255,0.2);">

<h3>🔒 Change Password</h3>
<?php if (!empty($msg)) echo "<p style='color:#FFD700;'>$msg</p>"; ?>
<form method="POST">
<input type="password" name="old_pass" placeholder="Old Password" required><br>
<input type="password" name="new_pass" placeholder="New Password" required><br>
<input type="password" name="confirm_pass" placeholder="Confirm New Password" required><br>
<button type="submit" name="change_password" class="btn">🔑 Change Password</button>
</form>
<?php endif; ?>
</div>

<h2>📰 Posts</h2>
<?php while ($post = $posts->fetch_assoc()): 
    $post_id = $post['post_id'];
?>
<div class="post" id="post-<?php echo $post_id; ?>">
<p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
<?php if ($post['image']): ?>
<img src="<?php echo htmlspecialchars($post['image']); ?>" style="width:100%; border-radius:10px; margin-top:10px;">
<?php endif; ?>
<small>🕒 <?php echo $post['created_at']; ?></small>

<div class="post-actions">
<a href="#" class="like-btn" data-post-id="<?php echo $post_id; ?>">🤍 Like (<?php echo $post['like_count']; ?>)</a>
<a href="#" class="comment-btn" data-post-id="<?php echo $post_id; ?>">💬 Comment (<?php echo $post['comment_count']; ?>)</a>
<?php if ($viewing_self): ?>
<a href="#" class="edit-post" data-post-id="<?php echo $post_id; ?>">✏️ Edit</a>
<a href="#" class="delete-post" data-post-id="<?php echo $post_id; ?>">🗑️ Delete</a>
<?php endif; ?>
</div>

<form class="comment-form" data-post-id="<?php echo $post_id; ?>">
<textarea name="comment" placeholder="Write a comment..." rows="2"></textarea>
<button type="submit" class="btn">💬 Comment</button>
</form>
<div class="comment-list" id="comments-<?php echo $post_id; ?>"></div>
</div>
<?php endwhile; ?>

<div class="notifications" id="notifications"><h4>🔔 Notifications</h4><p>Loading...</p></div>
<div class="toast-container" id="toast-container"></div>
<div id="chat-floating-btn">💬</div>
<div id="chat-box">
    <div>
        <h4>Chat</h4>
        <span id="chat-close">&times;</span>
    </div>
    <div id="chat-messages"></div>
    <input type="text" id="chat-input" placeholder="Type a message...">
    <button id="chat-send">Send</button>
</div>
<div id="user-select-modal">
    <div>
        <h3>Select User to Chat</h3>
        <div id="user-list"></div>
        <button onclick="closeUserModal()" class="btn" style="margin-top:10px;">Cancel</button>
    </div>
</div>

<footer>
<a href="user_dashboard.php" class="btn">🏠 Back to Dashboard</a>
<a href="user_logout.php" class="btn" style="background:#ff6b6b;">🚪 Logout</a>
</footer>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const followBtn = document.getElementById("follow-btn");

    function showToast(message, color = "#333") {
        const toast = document.getElementById("toast");
        toast.textContent = message;
        toast.style.backgroundColor = color;
        toast.style.visibility = "visible";
        toast.style.opacity = "1";
        toast.style.bottom = "50px";

        setTimeout(() => {
            toast.style.opacity = "0";
            toast.style.bottom = "30px";
            setTimeout(() => { toast.style.visibility = "hidden"; }, 500);
        }, 2000);
    }

    if (followBtn) {
        followBtn.addEventListener("click", function () {
            const followingId = this.dataset.userId;

            fetch("follow_unfollow.php", {
                method: "POST",
                body: new URLSearchParams({ following_id: followingId })
            })
            .then(response => response.json())
            .then(data => {
                console.log("Follow response:", data);

                if (data.success) {
                    if (data.status === "followed") {
                        followBtn.textContent = "Unfollow";
                        showToast("✅ You started following this user!", "green");
                    } else if (data.status === "unfollowed") {
                        followBtn.textContent = "Follow";
                        showToast("❌ You unfollowed this user.", "crimson");
                    }
                } else {
                    showToast("⚠️ " + (data.error || "Something went wrong"), "orange");
                }
            })
            .catch(err => {
                console.error(err);
                showToast("❌ Error connecting to server.", "red");
            });
        });
    }
});


document.addEventListener("DOMContentLoaded", function() {
    const followBtn = document.getElementById("follow-btn");
    const msgBox = document.getElementById("follow-message");

    if (followBtn) {
        followBtn.addEventListener("click", function () {
            const followingId = this.dataset.userid;

            fetch("follow_unfollow.php", {
                method: "POST",
                body: new URLSearchParams({ following_id: followingId })
            })
            .then(response => response.json())
            .then(data => {
                console.log("Follow response:", data);

                if (data.success) {
                    if (data.status === "followed") {
                        followBtn.textContent = "Unfollow";
                        msgBox.textContent = "✅ You started following this user!";
                        msgBox.style.color = "green";
                    } else if (data.status === "unfollowed") {
                        followBtn.textContent = "Follow";
                        msgBox.textContent = "❌ You unfollowed this user.";
                        msgBox.style.color = "red";
                    }
                } else {
                    msgBox.textContent = "⚠️ " + (data.error || "Something went wrong");
                    msgBox.style.color = "orange";
                }
            })
            .catch(err => {
                console.error(err);
                msgBox.textContent = "❌ Error connecting to server.";
                msgBox.style.color = "red";
            });
        });
    }

    // Load comments for all posts on page load
    function loadCommentsForPost(postId) {
        fetch('fetch_comments.php?post_id=' + encodeURIComponent(postId))
        .then(res => res.json())
        .then(data => {
            const list = document.getElementById('comments-' + postId);
            if (!list) return;
            list.innerHTML = '';
            if (data.success && Array.isArray(data.comments)) {
                data.comments.forEach(c => {
                    const p = document.createElement('p');
                    p.innerHTML = `<strong>${c.user_name}:</strong> ${c.comment}`;
                    list.appendChild(p);
                });
            }
        })
        .catch(err => console.error('Error loading comments:', err));
    }

    // Load all comments on page load
    document.querySelectorAll('.comment-list').forEach(list => {
        const postId = list.id.replace('comments-', '');
        if (postId) loadCommentsForPost(postId);
    });
});


// --- Posts: Like, Comment, Edit, Delete ---
document.querySelectorAll('.like-btn').forEach(btn=>{
    btn.addEventListener('click', function(e){
        e.preventDefault();
        const postId = this.dataset.postId;
        fetch('like_post.php',{method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'post_id='+postId})
        .then(res=>res.json())
        .then(data=>{ if(data.success) this.textContent = `🤍 Like (${data.like_count})`; });
    });
});

document.querySelectorAll('.comment-form').forEach(form=>{
    form.addEventListener('submit', function(e){
        e.preventDefault();
        const postId=this.dataset.postId;
        const comment=this.querySelector('textarea').value.trim();
        if(!comment) return;
        fetch('add_comment.php',{method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`post_id=${postId}&comment=${encodeURIComponent(comment)}`})
        .then(res=>res.json())
        .then(data=>{
            if(data.success){
                const list=document.getElementById('comments-'+postId);
                const p=document.createElement('p');
                p.innerHTML=`<strong>${data.user_name}:</strong> ${comment}`;
                list.appendChild(p);
                this.querySelector('textarea').value='';
            }
        });
    });
});

document.querySelectorAll('.edit-post').forEach(btn=>{
    btn.addEventListener('click', function(e){
        e.preventDefault();
        const postId=this.dataset.postId;
        const postDiv=document.getElementById('post-'+postId);
        const contentP=postDiv.querySelector('p'); if(!contentP) return;
        const currentContent=contentP.textContent;
        const textarea=document.createElement('textarea'); textarea.value=currentContent; textarea.style.width='95%';
        contentP.replaceWith(textarea);
        const saveBtn=document.createElement('button'); saveBtn.textContent='💾 Save'; saveBtn.className='btn'; postDiv.appendChild(saveBtn);
        btn.style.display='none';
        const delBtn=postDiv.querySelector('.delete-post'); if(delBtn) delBtn.style.display='none';
        saveBtn.addEventListener('click',function(){
            const newContent=textarea.value.trim(); if(newContent==='') return;
            fetch('edit_post.php',{method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`post_id=${postId}&content=${encodeURIComponent(newContent)}`})
            .then(res=>res.json())
            .then(data=>{
                if(data.success){
                    const newP=document.createElement('p'); newP.textContent=newContent; textarea.replaceWith(newP); saveBtn.remove();
                    btn.style.display='inline-block'; if(delBtn) delBtn.style.display='inline-block';
                }
            });
        });
    });
});

document.querySelectorAll('.delete-post').forEach(btn=>{
    btn.addEventListener('click', function(e){
        e.preventDefault(); if(!confirm('Are you sure you want to delete this post?')) return;
        const postId=this.dataset.postId;
        fetch('delete_post.php',{method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`post_id=${postId}`})
        .then(res=>res.json())
        .then(data=>{ if(data.success) document.getElementById('post-'+postId).remove(); });
    });
});

// --- Chat ---
const chatBtn = document.getElementById('chat-floating-btn');
const chatBox = document.getElementById('chat-box');
const chatClose = document.getElementById('chat-close');
const chatMessages = document.getElementById('chat-messages');
const chatInput = document.getElementById('chat-input');
const chatSend = document.getElementById('chat-send');
let chatWithUserId = null;

chatBtn.addEventListener('click', () => openUserModal());
chatClose.addEventListener('click', () => { chatBox.style.display = 'none'; });

// Open chat with a user
function openChat(userId) {
    chatWithUserId = userId;
    chatBox.style.display = 'block';
    loadMessages();
}

// --- User selection modal ---
function openUserModal() {
    fetch('fetch_users.php')
        .then(res => res.json())
        .then(data => {
            const userList = document.getElementById('user-list');
            userList.innerHTML = '';
            data.forEach(u => {
                const div = document.createElement('div');
                div.textContent = u.name;
                div.style.padding = '8px';
                div.style.cursor = 'pointer';
                div.style.borderBottom = '1px solid rgba(255,255,255,0.2)';
                div.addEventListener('click', () => {
                    openChat(u.id);
                    closeUserModal();
                });
                userList.appendChild(div);
            });
        });
    document.getElementById('user-select-modal').style.display = 'flex';
}

function closeUserModal() {
    document.getElementById('user-select-modal').style.display = 'none';
}

// --- Real-Time Chat (Long Polling) ---
let chatPolling = false;
let lastMessageCount = 0;

function loadMessagesRealtime() {
    if (!chatWithUserId || chatPolling) return;
    chatPolling = true;

    fetch(`fetch_messages.php?chat_with=${chatWithUserId}`)
        .then(res => res.json())
        .then(data => {
            if (Array.isArray(data)) {
                if (data.length !== lastMessageCount) {
                    chatMessages.innerHTML = '';
                    data.forEach(m => {
                        const div = document.createElement('div');
                        div.style.margin = '4px 0';
                        div.style.padding = '4px 6px';
                        div.style.borderRadius = '6px';
                        div.style.background = (m.sender_id == <?php echo $logged_in_id; ?>)
                            ? '#ff4b5c'
                            : 'rgba(255,255,255,0.1)';
                        div.style.color = '#fff';
                        div.textContent = `${m.sender_name}: ${m.message}`;
                        chatMessages.appendChild(div);
                    });
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                    lastMessageCount = data.length;
                }
            }
            chatPolling = false;
            setTimeout(loadMessagesRealtime, 1000); // recheck every 1s
        })
        .catch(() => {
            chatPolling = false;
            setTimeout(loadMessagesRealtime, 2000);
        });
}

chatSend.addEventListener('click', () => {
    if (!chatWithUserId) return;
    const msg = chatInput.value.trim();
    if (msg === '') return;
    fetch('send_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `receiver_id=${chatWithUserId}&message=${encodeURIComponent(msg)}`
    }).then(res => res.json())
    .then(data => {
        if (data.success) {
            chatInput.value = '';
            loadMessagesRealtime(); // instantly refresh after send
        }
    });
});

// Start live chat when chat opens
function openChat(userId) {
    chatWithUserId = userId;
    chatBox.style.display = 'block';
    lastMessageCount = 0;
    loadMessagesRealtime();
}


// --- Auto-refresh messages every 3 seconds ---
setInterval(() => {
    if (chatBox.style.display === 'block') loadMessages();
}, 3000);


</script>
</body>
</html>
