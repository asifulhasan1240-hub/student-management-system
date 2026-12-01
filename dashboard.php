<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$pdo = Database::getConnection();
$noticeError = '';
$noticeSuccess = '';

// Handle new notice post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_notice'])) {
    $title   = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($title === '' || $message === '') {
        $noticeError = "Please enter both notice title and message.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO notices (title, message, created_by) VALUES (:title, :message, :created_by)"
        );
        $stmt->execute([
            ':title'      => $title,
            ':message'    => $message,
            ':created_by' => (int)$_SESSION['user_id'],
        ]);
        $noticeSuccess = "Notice published successfully.";
    }
}

// Summary counts
$totalStudents    = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalCourses     = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalEnrollments = (int)$pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();

// Recent notices
$noticesStmt = $pdo->query(
    "SELECT n.id, n.title, n.message, n.created_at, u.email AS posted_by
     FROM notices n
     JOIN users u ON n.created_by = u.id
     ORDER BY n.id DESC
     LIMIT 10"
);
$notices = $noticesStmt->fetchAll();

$pageTitle = "Admin Dashboard";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="cards-grid">
    <div class="card stat-card">
        <h3>Total Students</h3>
        <p><?= $totalStudents ?></p>
    </div>
    <div class="card stat-card">
        <h3>Total Courses</h3>
        <p><?= $totalCourses ?></p>
    </div>
    <div class="card stat-card">
        <h3>Total Enrollments</h3>
        <p><?= $totalEnrollments ?></p>
    </div>
</div>

<div class="card">
    <h3>Post a Notice</h3>

    <?php if ($noticeError !== ''): ?>
        <div class="alert alert-error"><?= e($noticeError) ?></div>
    <?php endif; ?>

    <?php if ($noticeSuccess !== ''): ?>
        <div class="alert alert-success"><?= e($noticeSuccess) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label>Notice Title *</label>
            <input type="text" name="title" value="<?= e($_POST['title'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label>Notice Message *</label>
            <textarea name="message" rows="3" required><?= e($_POST['message'] ?? '') ?></textarea>
        </div>
        <button type="submit" name="add_notice" class="btn">Publish Notice</button>
    </form>
</div>

<div class="card">
    <h3>Recent Notices</h3>
    <?php if (empty($notices)): ?>
        <p>No notices published yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Message</th>
                    <th>Posted By</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notices as $notice): ?>
                    <tr>
                        <td><strong><?= e($notice['title']) ?></strong></td>
                        <td><?= nl2br(e($notice['message'])) ?></td>
                        <td><?= e($notice['posted_by']) ?></td>
                        <td><?= e($notice['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>