<?php
require_once 'dbconnection.php';
session_start();
$topic_id = $_GET['id'];
// Fetch topic with course
$stmt = $conn->prepare("SELECT forum_topics.*, students.St_FirstName, courses.Co_ClassName, courses.In_id FROM forum_topics JOIN students ON forum_topics.student_id = students.St_id JOIN courses ON forum_topics.course_id = courses.Co_id WHERE forum_topics.id=?");
$stmt->bind_param("i", $topic_id);
$stmt->execute();
$topic = $stmt->get_result()->fetch_assoc();
$stmt->close();
$course_id = $topic['course_id'];
$instructor_id = $topic['In_id'];
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$can_access = false;
if ($role === 'instructor' && $user_id == $instructor_id) {
    $can_access = true;
} elseif ($role === 'student') {
    $stmt = $conn->prepare("SELECT 1 FROM enrollments WHERE St_id = ? AND Co_id = ?");
    $stmt->bind_param("ii", $user_id, $course_id);
    $stmt->execute();
    $can_access = $stmt->get_result()->num_rows > 0;
    $stmt->close();
}
if (!$can_access) {
    die('<div class="alert alert-danger m-5">You are not allowed to view this forum topic.</div>');
}
// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reply = trim($_POST['reply']);
    $quoted_reply_id = isset($_POST['quoted_reply_id']) ? intval($_POST['quoted_reply_id']) : null;
    $quoted_author = isset($_POST['quoted_author']) ? trim($_POST['quoted_author']) : null;
    $quoted_text = isset($_POST['quoted_text']) ? trim($_POST['quoted_text']) : null;
    if ($quoted_reply_id && $quoted_author && $quoted_text) {
        $stmt = $conn->prepare("INSERT INTO forum_replies (topic_id, student_id, content, quoted_reply_id, quoted_author, quoted_text) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisiss", $topic_id, $user_id, $reply, $quoted_reply_id, $quoted_author, $quoted_text);
    } else {
        $stmt = $conn->prepare("INSERT INTO forum_replies (topic_id, student_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $topic_id, $user_id, $reply);
    }
    $stmt->execute();
    header("Location: forum_topic.php?id=$topic_id");
    exit();
}
// Fetch replies
$stmt = $conn->prepare("SELECT forum_replies.*, students.St_FirstName FROM forum_replies JOIN students ON forum_replies.student_id = students.St_id WHERE topic_id=? ORDER BY created_at ASC");
$stmt->bind_param("i", $topic_id);
$stmt->execute();
$replies = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($topic['title']) ?> - Forum</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body {
            background: #f8f9fa;
        }
        .forum-container {
            max-width: 700px;
            margin: 0 auto;
        }
        .forum-topic-card {
            border-radius: 18px;
            box-shadow: 0 2px 16px rgba(60,60,120,0.07);
            margin-bottom: 2rem;
        }
        .forum-topic-card .card-body {
            padding: 2rem 2rem 1.2rem 2rem;
        }
        .forum-topic-card .card-title {
            font-size: 2rem;
            font-weight: 700;
            color: #23235b;
        }
        .forum-topic-card .card-text {
            font-size: 1.1rem;
            color: #444;
            margin-bottom: 1.2rem;
        }
        .forum-topic-card small {
            font-size: 0.97rem;
        }
        .forum-reply-card {
            border-radius: 14px;
            box-shadow: 0 1px 8px rgba(60,60,120,0.06);
            margin-bottom: 1rem;
            background: #fff;
        }
        .forum-reply-card .card-body {
            padding: 1.1rem 1.3rem;
        }
        .forum-reply-card b {
            color: #6C5CE7;
        }
        .forum-reply-card small {
            color: #888;
        }
        .forum-reply-form {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 1px 8px rgba(60,60,120,0.06);
            padding: 1.5rem 1.3rem;
            margin-top: 2rem;
        }
        .forum-reply-form label {
            font-weight: 600;
            color: #23235b;
        }
        @media (max-width: 767.98px) {
            .forum-container {
                padding: 0 0.5rem;
            }
            .forum-topic-card .card-body {
                padding: 1.2rem 0.7rem 0.7rem 0.7rem;
            }
            .forum-reply-card .card-body {
                padding: 0.8rem 0.7rem;
            }
            .forum-reply-form {
                padding: 1rem 0.7rem;
            }
        }
        .custom-context-menu {
            display: none;
            position: absolute;
            z-index: 9999;
            background: #232a31;
            color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.18);
            min-width: 160px;
            padding: 8px 0;
        }
        .custom-context-menu .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 18px;
            cursor: pointer;
            font-size: 1.08rem;
            border: none;
            background: none;
            color: #fff;
            width: 100%;
            transition: background 0.15s;
        }
        .custom-context-menu .menu-item:hover {
            background: #2e353c;
        }
        .custom-context-menu .menu-item i {
            font-size: 1.2rem;
        }
        .reply-quote-box {
            background: #f6f6ff;
            border-left: 4px solid #6C5CE7;
            border-radius: 8px;
            padding: 0.7rem 1rem;
            margin-bottom: 0.7rem;
            position: relative;
            font-size: 0.98rem;
            color: #23235b;
            box-shadow: 0 1px 4px rgba(60,60,120,0.06);
        }
        .reply-quote-author {
            font-weight: 600;
            color: #6C5CE7;
            margin-bottom: 2px;
        }
        .reply-quote-close {
            position: absolute;
            top: 7px;
            right: 10px;
            color: #888;
            font-size: 1.1rem;
            cursor: pointer;
            background: none;
            border: none;
        }
    </style>
</head>
<body>
<div class="container py-5 forum-container" style="max-width: 1200px;">
    <div class="card forum-topic-card mb-4" style="box-shadow: 0 4px 24px rgba(60,60,120,0.10); border-radius: 22px;">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center mb-3" style="gap: 1rem;">
                <h2 class="mb-0" style="font-weight: 700; color: #23235b; font-size: 2rem;">Forum Topic :</h2>
                <h3 class="card-title mb-0" style="font-size: 1.7rem; color: #6C5CE7; font-weight: 600; letter-spacing: 0.5px; word-break: break-word;"> <?= htmlspecialchars($topic['title']) ?></h3>
            </div>
            <p class="card-text mb-2" style="font-size: 1.1rem; color: #444;"><?= nl2br(htmlspecialchars($topic['content'])) ?></p>
            <small class="text-muted d-block mb-2">Course: <?= htmlspecialchars($topic['Co_ClassName']) ?> | By <?= htmlspecialchars($topic['St_FirstName']) ?> at <?= $topic['created_at'] ?></small>
        </div>
    </div>
    <div class="card forum-topic-card mb-4" style="box-shadow: 0 4px 24px rgba(60,60,120,0.10); border-radius: 22px;">
        <div class="card-body">
            <h5 class="mb-3" style="font-weight:600; color:#23235b;">Replies</h5>
            <?php while($row = $replies->fetch_assoc()):
                $is_own_reply = isset($_SESSION['user_id']) && $row['student_id'] == $_SESSION['user_id'];
                // Fetch profile image for each student
                $profile_img = '../assets/img/download.jpg';
                $stmt_img = $conn->prepare('SELECT St_ProfileImage FROM students WHERE St_id = ?');
                $stmt_img->bind_param('i', $row['student_id']);
                $stmt_img->execute();
                $img_result = $stmt_img->get_result();
                if ($img_row = $img_result->fetch_assoc()) {
                    if (!empty($img_row['St_ProfileImage'])) {
                        $profile_img = $img_row['St_ProfileImage'];
                        if (strpos($profile_img, 'uploads/') === false) {
                            $profile_img = 'uploads/profile_images/' . $profile_img;
                        }
                        $profile_img = '../' . ltrim($profile_img, '/');
                    }
                }
                $stmt_img->close();
            ?>
              <div class="card forum-reply-card mb-2 reply-message" 
                   data-reply-id="<?= $row['id'] ?>" 
                   data-reply-text="<?= htmlspecialchars(str_replace('"', '&quot;', $row['content'])) ?>"
                   data-reply-author="<?= htmlspecialchars($row['St_FirstName']) ?>"
                   data-is-own="<?= $is_own_reply ? '1' : '0' ?>">
                <div class="card-body d-flex align-items-start position-relative">
                  <img src="<?= htmlspecialchars($profile_img) ?>" alt="Profile" style="width: 44px; height: 44px; object-fit: cover; border-radius: 50%; margin-right: 1rem; border: 2px solid #eee;">
                  <div style="flex:1;">
                    <?php if (!empty($row['quoted_reply_id']) && !empty($row['quoted_author']) && !empty($row['quoted_text'])): ?>
                      <div style="background: #232a31; border-left: 4px solid #6C5CE7; border-radius: 8px; padding: 0.5rem 1rem; margin-bottom: 0.5rem; color: #fff;">
                        <span style="color:#6CACE7; font-weight:600; display:block; margin-bottom:2px;"> <?= htmlspecialchars($row['quoted_author']) ?> </span>
                        <span style="color:#fff;"> <?= nl2br(htmlspecialchars($row['quoted_text'])) ?> </span>
                      </div>
                    <?php endif; ?>
                    <b><?= htmlspecialchars($row['St_FirstName']) ?>:</b>
                    <?= nl2br(htmlspecialchars($row['content'])) ?>
                    <br><small class="text-muted">(<?= $row['created_at'] ?>)</small>
                  </div>
                  <?php if ($is_own_reply): ?>
                    <button class="btn btn-link p-0 ms-2 text-danger btn-delete-reply" data-reply-id="<?= $row['id'] ?>" title="Delete" style="position:absolute; top:10px; right:10px;"><i class="bi bi-trash"></i></button>
                  <?php endif; ?>
                </div>
              </div>
            <?php endwhile; ?>
            <form method="post" class="forum-reply-form mt-4" id="replyForm">
              <div id="replyQuoteBox" style="display:none;"></div>
              <input type="hidden" name="quoted_reply_id" id="quoted_reply_id">
              <input type="hidden" name="quoted_author" id="quoted_author">
              <input type="hidden" name="quoted_text" id="quoted_text">
              <div class="mb-3">
                <label class="form-label">Your Reply</label>
                <textarea name="reply" class="form-control" required></textarea>
              </div>
              <button type="submit" class="btn btn-primary">Reply</button>
            </form>
            <div class="text-center mt-4">
                <a href="forum.php" class="btn btn-secondary">&larr; Back to Forum</a>
            </div>
        </div>
    </div>
</div>

<!-- Custom Context Menu -->
<div id="customContextMenu" class="custom-context-menu">
    <button class="menu-item" id="menuReply"><i class="bi bi-reply"></i> Reply</button>
    <button class="menu-item" id="menuCopy"><i class="bi bi-clipboard"></i> Copy Text</button>
    <button class="menu-item" id="menuDelete" style="display:none;"><i class="bi bi-trash"></i> Delete</button>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.js"></script>
<script>
    let currentReply = null;
    document.querySelectorAll('.reply-message').forEach(function(card) {
        card.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            currentReply = card;
            // Show delete only if own reply
            document.getElementById('menuDelete').style.display = card.dataset.isOwn === '1' ? 'flex' : 'none';
            const menu = document.getElementById('customContextMenu');
            menu.style.display = 'block';
            menu.style.left = e.pageX + 'px';
            menu.style.top = e.pageY + 'px';
        });
    });
    document.body.addEventListener('click', function() {
        document.getElementById('customContextMenu').style.display = 'none';
    });
    // Reply action
    document.getElementById('menuReply').onclick = function() {
        document.getElementById('customContextMenu').style.display = 'none';
        const textarea = document.querySelector('textarea[name="reply"]');
        const quoteBox = document.getElementById('replyQuoteBox');
        if (textarea && currentReply && quoteBox) {
            quoteBox.innerHTML =
                '<div class="reply-quote-author">' +
                '<i class="bi bi-reply"></i> ' +
                currentReply.dataset.replyAuthor +
                '</div>' +
                '<div>' + currentReply.dataset.replyText + '</div>' +
                '<button type="button" class="reply-quote-close" title="Cancel reply">&times;</button>';
            quoteBox.style.display = '';
            document.getElementById('quoted_reply_id').value = currentReply.dataset.replyId;
            document.getElementById('quoted_author').value = currentReply.dataset.replyAuthor;
            document.getElementById('quoted_text').value = currentReply.dataset.replyText;
            textarea.focus();
        }
    };
    // Remove quote box
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('reply-quote-close')) {
            document.getElementById('replyQuoteBox').style.display = 'none';
            document.getElementById('quoted_reply_id').value = '';
            document.getElementById('quoted_author').value = '';
            document.getElementById('quoted_text').value = '';
        }
    });
    // Copy Text action
    document.getElementById('menuCopy').onclick = function() {
        document.getElementById('customContextMenu').style.display = 'none';
        if (currentReply) {
            navigator.clipboard.writeText(currentReply.dataset.replyText.replace(/<br\s*\/>/gi, '\n'));
        }
    };
    // Delete action
    document.getElementById('menuDelete').onclick = function() {
        document.getElementById('customContextMenu').style.display = 'none';
        if (currentReply) {
            deleteReply(currentReply.dataset.replyId);
        }
    };

    // Delete button on reply
    document.querySelectorAll('.btn-delete-reply').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const replyId = btn.getAttribute('data-reply-id');
            if (confirm('Are you sure you want to delete this reply?')) {
                deleteReply(replyId);
            }
        });
    });

    function deleteReply(replyId) {
        fetch('delete_forum_reply.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'reply_id=' + encodeURIComponent(replyId)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.querySelectorAll('.reply-message[data-reply-id="' + replyId + '"]').forEach(function(el) {
                    el.remove();
                });
            } else {
                alert('Failed to delete reply.');
            }
        });
    }

    // Prevent menu from going off screen
    window.addEventListener('resize', function() {
        document.getElementById('customContextMenu').style.display = 'none';
    });
</script>
</body>
</html> 