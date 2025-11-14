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

$user_email = $_SESSION['user_email'];
$sql = $conn->prepare("SELECT * FROM users WHERE email = ?");
$sql->bind_param("s", $user_email);
$sql->execute();
$user = $sql->get_result()->fetch_assoc();
$sql->close();
$uid = $user['id'];

// Fetch all posts with user info, like count, comment count
$posts = $conn->query("
    SELECT p.*, u.name, u.profile_pic,
    (SELECT COUNT(*) FROM likes WHERE post_id = p.post_id) AS like_count,
    (SELECT COUNT(*) FROM comments WHERE post_id = p.post_id) AS comment_count
    FROM posts p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ConnectSphere | Feed</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Poppins',sans-serif; background:#121212; color:#fff; margin:0; }
header { background: rgba(255,255,255,0.08); text-align:center; padding:20px; font-size:28px; color:#ff3b3f; box-shadow:0 4px 15px rgba(0,0,0,0.3); }
.feed-container { width:90%; max-width:650px; margin:40px auto; }
.post { background: rgba(255,255,255,0.08); border-radius:18px; padding:20px; margin-bottom:25px; box-shadow:0 4px 20px rgba(0,0,0,0.4); }
.post-header { display:flex; align-items:center; gap:12px; margin-bottom:10px; }
.post-header img { width:50px; height:50px; border-radius:50%; border:2px solid #FFD700; object-fit:cover; }
.post-content img { width:100%; border-radius:12px; margin-top:10px; }
.post-actions { margin-top:12px; display:flex; gap:10px; }
.like-btn, .comment-btn { background:transparent; border:1px solid #FFD700; color:#FFD700; border-radius:20px; padding:6px 14px; cursor:pointer; transition:0.3s; }
.like-btn:hover, .comment-btn:hover { background:#ff3b3f; color:#fff; border-color:#ff3b3f; }
.comment-box { margin-top:10px; display:flex; gap:8px; align-items:center; }
.comment-box textarea { width:95%; border-radius:12px; border:none; padding:10px; background: rgba(255,255,255,0.1); color:#fff; resize:none; }
.comment-list { margin-top:10px; }
.comment-list p { margin:4px 0; font-size:14px; color:#ccc; }
.comment-list strong { color:#FFD700; }
footer { text-align:center; padding:15px; margin-top:40px; background: rgba(255,255,255,0.05); }
</style>
</head>
<body>

<header>📰 ConnectSphere Feed</header>

<div class="feed-container">
<?php while ($post = $posts->fetch_assoc()):
    $post_id = $post['post_id'];
    $comments = $conn->query("SELECT c.*, u.name FROM comments c JOIN users u ON c.user_id=u.id WHERE c.post_id=$post_id ORDER BY c.created_at DESC LIMIT 3");
?>
<div class="post" data-post-id="<?php echo $post_id; ?>">
    <div class="post-header">
        <?php
        $display_pic = 'uploads/default.svg';
        if (!empty($post['profile_pic']) && file_exists(__DIR__ . DIRECTORY_SEPARATOR . $post['profile_pic'])) {
            $display_pic = $post['profile_pic'];
        }
        ?>
        <img src="<?php echo htmlspecialchars($display_pic, ENT_QUOTES); ?>" alt="User">
        <strong><?php echo htmlspecialchars($post['name']); ?></strong>
    </div>

    <div class="post-content">
        <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
        <?php if ($post['image']): ?>
            <img src="<?php echo htmlspecialchars($post['image']); ?>" alt="Post Image">
        <?php endif; ?>
        <small>🕒 <?php echo $post['created_at']; ?></small>
    </div>

    <div class="post-actions">
        <button class="like-btn"><?php echo "🤍 Like ({$post['like_count']})"; ?></button>
    </div>

    <div class="comment-list" id="comments-<?php echo $post_id; ?>">
        <small>💭 <?php echo $post['comment_count']; ?> comments total</small>
    </div>

    <div class="comment-box">
        <textarea placeholder="Write a comment..." rows="2"></textarea>
        <button class="comment-btn">💬 Comment</button>
    </div>
</div>
<?php endwhile; ?>
</div>

<footer>
    <a href="user_dashboard.php" class="btn" style="background: #ff3b3f; padding: 8px 20px; border-radius:25px;">🏠 Back to Dashboard</a>
    <a href="user_logout.php" class="btn" style="background: #ff6b6b; padding: 8px 20px; border-radius:25px;">🚪 Logout</a>
</footer>

<script>
// Function to load comments from server
function loadCommentsForPost(postId) {
    fetch('fetch_comments.php?post_id=' + encodeURIComponent(postId))
    .then(res => res.json())
    .then(data => {
        const list = document.getElementById('comments-' + postId);
        if (!list) return;
        const totalComments = list.querySelector('small');
        list.innerHTML = '';
        if (totalComments) list.appendChild(totalComments);
        if (data.success && Array.isArray(data.comments)) {
            data.comments.forEach(c => {
                const p = document.createElement('p');
                p.innerHTML = `<strong>${c.user_name}:</strong> ${c.comment}`;
                if (totalComments) {
                    list.insertBefore(p, totalComments);
                } else {
                    list.appendChild(p);
                }
            });
        }
    })
    .catch(err => console.error('Error loading comments:', err));
}

// Load all comments on page load
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.comment-list').forEach(list => {
        const postId = list.id.replace('comments-', '');
        if (postId) loadCommentsForPost(postId);
    });
});

// === AJAX Like & Comment ===
document.querySelectorAll('.post').forEach(post => {
    const postId = post.dataset.postId;

    // Like button
    const likeBtn = post.querySelector('.like-btn');
    likeBtn.addEventListener('click', () => {
        const formData = new FormData();
        formData.append('post_id', postId);

        fetch('ajax_like.php', { method:'POST', body:formData })
        .then(res => res.json())
        .then(data => {
            if(data.success){
                likeBtn.innerHTML = `${data.liked ? "❤️ Unlike" : "🤍 Like"} (${data.count})`;
            } else alert('Failed to update like.');
        }).catch(console.error);
    });

    // Comment button
    const commentBtn = post.querySelector('.comment-btn');
    const textarea = post.querySelector('textarea');
    const commentList = post.querySelector('.comment-list');

    commentBtn.addEventListener('click', () => {
        const comment = textarea.value.trim();
        if(comment==='') return;

        const formData = new FormData();
        formData.append('post_id', postId);
        formData.append('comment', comment);

        fetch('ajax_comment.php', { method:'POST', body:formData })
        .then(res => res.json())
        .then(data => {
            if(data.success){
                textarea.value = '';
                loadCommentsForPost(postId);
            } else alert('Failed to post comment.');
        }).catch(console.error);
    });
});
</script>

</body>
</html>
