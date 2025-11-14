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

// Get logged-in user
$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    $_SESSION['user_logged_in'] = false;
    header("Location: user_login.php");
    exit;
}
$user_id = $user['id'];

// Handle New Post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $content = trim($_POST['content']);
    $image_path = null;

    if (!empty($_FILES['image']['name'])) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $image_path = $target_dir . time() . "_" . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
    }

    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO posts (user_id, content, image) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $content, $image_path);
        $stmt->execute();
        $stmt->close();
    }
    // Set a one-time flash message so the user sees confirmation after redirect
    $_SESSION['flash_message'] = "✅ Post published successfully!";
    header("Location: user_dashboard.php");
    exit;
}

// Fetch All Users
$stmt = $conn->prepare("SELECT id, name, profile_pic FROM users WHERE id != ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$all_users = $stmt->get_result();

// Fetch Posts
$posts = $conn->query("
    SELECT p.*, u.name, u.profile_pic,
        (SELECT COUNT(*) FROM likes WHERE post_id=p.post_id) AS like_count,
        (SELECT COUNT(*) FROM comments WHERE post_id=p.post_id) AS comment_count
    FROM posts p
    JOIN users u ON p.user_id=u.id
    ORDER BY p.created_at DESC
");

// Total Likes
$result = $conn->query("SELECT COUNT(*) AS total FROM likes WHERE post_id IN (SELECT post_id FROM posts WHERE user_id=$user_id)");
$likes_data = $result->fetch_assoc();
$total_likes = $likes_data ? $likes_data['total'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard | Connexus</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=3">
</head>
<body>

<header>
<h1>🤝 Connexus - Connect & Share</h1>
<nav>
<a href="user_dashboard.php">Dashboard</a>
<a href="user_profile.php">Profile</a>
<a href="feed.php">Feed</a>
<a href="#" id="chat-nav-link" style="cursor:pointer;">💬 Chat</a>
<a href="user_logout.php" style="color:#ff6b6b;">Logout</a>
<button class="dark-mode-toggle" id="darkModeToggle">🌙 Dark Mode</button>
</nav>
</header>

<div class="dashboard">
<h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?> 👋</h2>
<?php if (!empty($_SESSION['flash_message'])): ?>
    <div class="flash-message" style="background:#e6ffed;color:#055a2b;border:1px solid #b7f5c9;padding:10px;border-radius:8px;margin:10px 0;">
        <?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?>
    </div>
<?php endif; ?>
<p>⭐ Total Likes You’ve Received: <strong><?php echo $total_likes; ?></strong></p>

<form class="post-form" method="POST" enctype="multipart/form-data">
<textarea name="content" placeholder="What's on your mind?" required></textarea>
<input type="file" name="image" accept="image/*">
<button type="submit" class="btn">📤 Post</button>
</form>
</div>

<!-- FOLLOW USERS SECTION -->
<div class="feed">
<h2>👥 People You May Know</h2>
<?php while ($u = $all_users->fetch_assoc()):
    $stmt = $conn->prepare("SELECT 1 FROM follows WHERE follower_id=? AND following_id=?");
    $stmt->bind_param("ii", $user_id, $u['id']);
    $stmt->execute();
    $following = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    $pic = (!empty($u['profile_pic']) && file_exists($u['profile_pic'])) ? $u['profile_pic'] : 'default_user.png';
?>
<div class="post">
    <div style="display:flex;align-items:center;gap:10px;">
        <img src="<?php echo $pic; ?>" width="40" height="40" style="border-radius:50%; border:2px solid #FFD700;">
        <strong><?php echo htmlspecialchars($u['name']); ?></strong>
    </div>
    <button class="follow-btn <?php echo $following ? 'unfollow-active' : ''; ?>" data-user-id="<?php echo $u['id']; ?>">
        <?php echo $following ? 'Unfollow' : 'Follow'; ?>
    </button>
</div>
<?php endwhile; ?>
</div>

<!-- NOTIFICATIONS SECTION -->
<div class="notifications" id="notifications">
<h4>🔔 Notifications</h4>
<p>Loading notifications...</p>
</div>

<div class="toast-container" id="toast-container"></div>

<!-- Chat UI -->
<div id="chat-floating-btn" style="position:fixed;bottom:15px;right:25px;width:60px;height:60px;background:#ff4b5c;border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 4px 15px rgba(255,75,92,0.4);z-index:999;font-size:28px;font-weight:bold;">💬</div>
<div id="chat-box" style="display:none;position:fixed;bottom:85px;right:25px;width:320px;height:420px;background:rgba(27,38,59,0.95);border:2px solid #ff4b5c;border-radius:12px;padding:12px;color:#fff;z-index:999;flex-direction:column;flex:1;overflow:hidden;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;border-bottom:1px solid rgba(255,75,92,0.3);padding-bottom:8px;">
        <h4 style="margin:0;color:#FFD700;">💬 Chat</h4>
        <span id="chat-close" style="cursor:pointer;font-size:20px;font-weight:bold;color:#ff4b5c;">&times;</span>
    </div>
    <div id="chat-messages" style="flex:1;overflow-y:auto;margin-bottom:10px;padding:8px;border-radius:8px;background:rgba(0,0,0,0.2);display:flex;flex-direction:column;gap:6px;"></div>
    <div style="display:flex;gap:5px;align-items:center;">
        <input id="chat-input" type="text" placeholder="Type a message..." style="flex:1;padding:8px;border-radius:6px;border:none;color:#000;font-size:13px;">
        <button id="chat-send" style="background:#ff4b5c;color:#fff;border:none;border-radius:6px;padding:8px 12px;cursor:pointer;font-weight:bold;white-space:nowrap;">Send</button>
    </div>
</div>

<div id="user-select-modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:1000;justify-content:center;align-items:center;">
    <div style="background:#1b1f4a;padding:20px;border-radius:12px;max-width:400px;width:90%;">
        <h3 style="margin-top:0;color:#FFD700;">Select User to Chat</h3>
        <div id="user-list" style="max-height:300px;overflow-y:auto;margin-bottom:15px;"></div>
        <button onclick="closeUserModal()" class="btn" style="width:100%;padding:10px;">Close</button>
    </div>
</div>

<footer>© 2025 Connexus | Built with ❤️ Navy & Red Theme</footer>

<script>
// === Dark Mode Toggle ===
const toggleBtn = document.getElementById('darkModeToggle');
const body = document.body;

if(localStorage.getItem('darkMode') === 'enabled'){
    body.classList.add('dark-mode');
    toggleBtn.textContent = '☀️ Light Mode';
}

toggleBtn.addEventListener('click', () => {
    body.classList.toggle('dark-mode');
    if(body.classList.contains('dark-mode')){
        toggleBtn.textContent = '☀️ Light Mode';
        localStorage.setItem('darkMode', 'enabled');
    } else {
        toggleBtn.textContent = '🌙 Dark Mode';
        localStorage.setItem('darkMode', 'disabled');
    }
});

// === Toast System ===
const toastContainer = document.getElementById('toast-container');
let seenNotifications = new Set();

function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'toast';
    toast.textContent = message;
    toastContainer.appendChild(toast);
    setTimeout(() => toast.style.opacity = '1', 50);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 500);
    }, 4000);
}

// === Load Notifications ===
function renderNotifications(list, all=false) {
    const notifDiv = document.getElementById('notifications');
    if (!list || list.length === 0) {
        notifDiv.innerHTML = '<h4>🔔 Notifications</h4><p>No new notifications</p><button id="clear-all-btn" class="btn" style="padding:6px 10px;font-size:13px;margin-top:8px;background:#666;">Clear All</button>';
        return;
    }
    let html = '<h4>🔔 Notifications</h4>';
    html += '<div style="margin-bottom:8px;display:flex;gap:8px;"><button id="show-old-btn" class="btn" style="padding:6px 10px;font-size:13px;">Show Older</button><button id="clear-all-btn" class="btn" style="padding:6px 10px;font-size:13px;background:#666;">Clear All</button></div>';
    list.forEach(n => {
        html += '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">';
        html += `<div style="flex:1;">• ${n.message}</div>`;
        if (all) {
            html += `<div><button class="del-notif btn" data-id="${n.id}" style="padding:6px 8px;font-size:12px;background:#333;border:1px solid #ff4b5c;">Delete</button></div>`;
        }
        html += '</div>';
    });
    notifDiv.innerHTML = html;
}

function loadNotifications() {
    fetch('fetch_notifications.php')
    .then(res => res.json())
    .then(data => {
        if (!data.success) return renderNotifications([]);
        renderNotifications(data.notifications || [], false);

        // mark these as read so they won't appear next login
        const ids = (data.notifications || []).map(n => n.id).filter(Boolean);
        if (ids.length > 0) {
            // send ids to mark as read (fire-and-forget)
            fetch('mark_notifications_read.php', {
                method: 'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'},
                body: 'ids=' + encodeURIComponent(JSON.stringify(ids))
            }).catch(()=>{});
        }

        // show toast for new notifications
        (data.notifications || []).forEach(n => {
            if (!seenNotifications.has(n.id)) {
                showToast(n.message);
                seenNotifications.add(n.id);
            }
        });
    })
    .catch(err => console.error("Notification Fetch Error:", err));
}

function showAllNotifications() {
    fetch('fetch_notifications.php?all=1')
    .then(res => res.json())
    .then(data => {
        if (!data.success) return renderNotifications([]);
        renderNotifications(data.notifications || [], true);
    })
    .catch(err => console.error('Show All Notifications Error:', err));
}

// Delegate delete and show-old button clicks
document.addEventListener('click', function(e){
    if (e.target && e.target.id === 'show-old-btn') {
        showAllNotifications();
    }
    if (e.target && e.target.id === 'clear-all-btn') {
        if (confirm('Are you sure you want to delete ALL notifications?')) {
            fetch('clear_all_notifications.php', {
                method: 'POST',
                headers: {'Content-Type':'application/x-www-form-urlencoded'}
            })
            .then(res=>res.json())
            .then(d=>{
                if (d.success) {
                    loadNotifications();
                    showToast('✅ All notifications cleared');
                } else alert('Could not clear notifications');
            });
        }
    }
    if (e.target && e.target.classList && e.target.classList.contains('del-notif')) {
        const id = e.target.getAttribute('data-id');
        if (!id) return;
        fetch('delete_notification.php', {
            method: 'POST',
            headers: {'Content-Type':'application/x-www-form-urlencoded'},
            body: 'id=' + encodeURIComponent(id)
        })
        .then(res=>res.json())
        .then(d=>{
            if (d.success) {
                // remove the notification element by reloading older list
                showAllNotifications();
            } else alert('Could not delete notification');
        });
    }
});

loadNotifications();
setInterval(loadNotifications, 10000);

// === Chat System ===
const chatBtn = document.getElementById('chat-floating-btn');
const chatNav = document.getElementById('chat-nav-link');
const chatBox = document.getElementById('chat-box');
const chatClose = document.getElementById('chat-close');
const chatMessages = document.getElementById('chat-messages');
const chatInput = document.getElementById('chat-input');
const chatSend = document.getElementById('chat-send');
let chatWithUserId = null;
let chatPolling = false;
let lastMessageCount = 0;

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
            div.addEventListener('click', () => { openChat(u.id); closeUserModal(); });
            userList.appendChild(div);
        });
    });
    document.getElementById('user-select-modal').style.display = 'flex';
}

function closeUserModal() {
    document.getElementById('user-select-modal').style.display = 'none';
}

function openChat(userId) {
    chatWithUserId = userId;
    chatBox.style.display = 'flex';
    lastMessageCount = 0;
    loadMessagesRealtime();
}

function loadMessagesRealtime() {
    if (!chatWithUserId || chatPolling) return;
    chatPolling = true;
    fetch('fetch_messages.php?chat_with=' + encodeURIComponent(chatWithUserId))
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
                    div.style.background = (m.sender_id == <?php echo $user_id; ?>) ? '#ff4b5c' : 'rgba(255,255,255,0.1)';
                    div.style.color = '#fff';
                    div.textContent = `${m.sender_name}: ${m.message}`;
                    chatMessages.appendChild(div);
                });
                chatMessages.scrollTop = chatMessages.scrollHeight;
                lastMessageCount = data.length;
            }
        }
        chatPolling = false;
        setTimeout(loadMessagesRealtime, 1000);
    })
    .catch(() => { chatPolling = false; setTimeout(loadMessagesRealtime, 2000); });
}

chatBtn.addEventListener('click', () => openUserModal());
chatNav.addEventListener('click', (e) => { e.preventDefault(); openUserModal(); });
chatClose.addEventListener('click', () => { chatBox.style.display = 'none'; });

chatSend.addEventListener('click', () => {
    if (!chatWithUserId) return;
    const msg = chatInput.value.trim();
    if (msg === '') return;
    fetch('send_message.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `receiver_id=${chatWithUserId}&message=${encodeURIComponent(msg)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            chatInput.value = '';
            loadMessagesRealtime();
        }
    });
});

setInterval(() => {
    if (chatBox.style.display === 'flex') loadMessagesRealtime();
}, 3000);

// === Follow / Unfollow AJAX ===
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('follow-btn')) {
        const button = e.target;
        const targetId = button.getAttribute('data-user-id');
        button.disabled = true; 
        button.textContent = '...';
        
        fetch('follow_unfollow.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'following_id=' + targetId
        })
        .then(res => res.json())
        .then(data => {
            button.disabled = false;
            if (data.success) {
                if (data.status === 'followed') {
                    button.textContent = 'Unfollow';
                    button.classList.add('unfollow-active');
                } else {
                    button.textContent = 'Follow';
                    button.classList.remove('unfollow-active');
                }
                showToast(data.message);
                loadNotifications();
            } else {
                alert(data.message || 'Something went wrong.');
            }
        })
        .catch(err => {
            button.disabled = false;
            console.error('Follow Action Error:', err);
            alert('⚠️ Server error! Try again.');
        });
    }
});
</script>

</body>
</html>
