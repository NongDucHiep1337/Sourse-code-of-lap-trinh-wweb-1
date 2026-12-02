<?php
require_once 'config/db.php';

$flight_id = (int)($_GET['id'] ?? 0);

// Lấy thông tin chuyến bay
$stmt = $pdo->prepare("SELECT f.*, a.name AS airline_name, a.code AS airline_code, a.logo_color 
                       FROM flights f 
                       JOIN airlines a ON f.airline_id = a.id 
                       WHERE f.id = ?");
$stmt->execute([$flight_id]);
$flight = $stmt->fetch();

if (!$flight) {
    die("Không tìm thấy chuyến bay này.");
}

$message = '';

// Xử lý gửi bình luận hoặc trả lời bình luận
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $author_name = isset($_SESSION['user']) ? $_SESSION['user']['full_name'] : trim($_POST['author_name'] ?? '');
    $user_id     = $_SESSION['user']['id'] ?? null;
    $parent_id   = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $rating      = ($parent_id === null) ? (int)($_POST['rating'] ?? 5) : null;
    $content     = trim($_POST['content'] ?? '');

    if ($author_name !== '' && $content !== '') {
        // Từ khóa nhạy cảm cơ bản sẽ chuyển sang 'pending' để Admin duyệt
        $badWords = ['lừa đảo', 'rác rưởi', 'ngu', 'spam'];
        $status = 'approved';
        foreach ($badWords as $word) {
            if (mb_stripos($content, $word) !== false) {
                $status = 'pending';
                break;
            }
        }

        $insert = $pdo->prepare("INSERT INTO comments (flight_id, user_id, author_name, parent_id, rating, content, status) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->execute([$flight_id, $user_id, $author_name, $parent_id, $rating, $content, $status]);

        if ($status === 'pending') {
            $message = '<div class="alert alert-warning">Bình luận của bạn chứa từ khóa cần kiểm duyệt và đang chờ Quản trị viên phê duyệt.</div>';
        } else {
            header("Location: flight_detail.php?id=$flight_id&success=1#comments-section");
            exit;
        }
    }
}

if (isset($_GET['success'])) {
    $message = '<div class="alert alert-success">Cảm ơn bạn! Đánh giá/bình luận đã được đăng tải.</div>';
}

// Lấy thống kê sao của chuyến bay
$statStmt = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(ROUND(AVG(rating), 1), 0) AS avg_star 
                           FROM comments 
                           WHERE flight_id = ? AND parent_id IS NULL AND status = 'approved'");
$statStmt->execute([$flight_id]);
$stats = $statStmt->fetch();

// Lấy toàn bộ bình luận đã duyệt của chuyến bay này
$cStmt = $pdo->prepare("SELECT * FROM comments WHERE flight_id = ? AND status = 'approved' ORDER BY created_at DESC");
$cStmt->execute([$flight_id]);
$allComments = $cStmt->fetchAll();

// Phân tách bình luận gốc (parent_id IS NULL) và bình luận trả lời (replies)
$rootComments = [];
$replies = [];
foreach ($allComments as $c) {
    if ($c['parent_id'] === null) {
        $rootComments[] = $c;
    } else {
        $replies[$c['parent_id']][] = $c;
    }
}

include 'includes/header.php';
$dep = new DateTime($flight['departure_time']);
$arr = new DateTime($flight['arrival_time']);
?>

<div class="container my-4">
    <a href="index.php" class="text-decoration-none small fw-semibold"><i class="bi bi-arrow-left"></i> Quay lại danh sách chuyến bay</a>

    <!-- Thông tin chi tiết chuyến bay -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mt-2 mb-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge px-3 py-2" style="background-color: <?= e($flight['logo_color']) ?>"><?= e($flight['airline_name']) ?></span>
                    <span class="badge bg-secondary-subtle text-dark">Số hiệu: <?= e($flight['flight_code']) ?></span>
                    <span class="badge bg-light text-dark border">Tàu bay: <?= e($flight['aircraft']) ?></span>
                </div>
                <h4 class="fw-bold mb-3">
                    <?= e($flight['origin']) ?> (<?= e($flight['origin_code']) ?>) 
                    <i class="bi bi-arrow-right text-primary mx-2"></i> 
                    <?= e($flight['destination']) ?> (<?= e($flight['destination_code']) ?>)
                </h4>
                <div class="row g-3 text-muted small">
                    <div class="col-sm-4">
                        <div class="fw-bold text-dark">Khởi hành</div>
                        <div><?= $dep->format('H:i - d/m/Y') ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div class="fw-bold text-dark">Hạ cánh</div>
                        <div><?= $arr->format('H:i - d/m/Y') ?></div>
                    </div>
                    <div class="col-sm-4">
                        <div class="fw-bold text-dark">Hành lý & Tiện ích</div>
                        <div>7kg xách tay • Đổi vé linh hoạt</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0 border-start-md">
                <div class="text-muted small">Giá vé Phổ thông</div>
                <div class="fs-3 fw-bold text-danger"><?= formatVND($flight['base_price']) ?></div>
                <div class="small text-success mb-3">Còn <?= $flight['seats_available'] ?> ghế trống</div>
                <a href="booking.php?flight_id=<?= $flight['id'] ?>" class="btn btn-orange btn-lg w-100">Tiến hành đặt vé</a>
            </div>
        </div>
    </div>

    <!-- KHU VỰC HỆ THỐNG BÌNH LUẬN & ĐÁNH GIÁ CHUYẾN BAY -->
    <div id="comments-section" class="row g-4">
        <!-- Cột trái: Tổng quan đánh giá & Form gửi đánh giá mới -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-3 text-center">
                <div class="text-muted small fw-bold text-uppercase">Đánh giá chuyến bay</div>
                <div class="display-4 fw-bold text-primary my-1"><?= $stats['avg_star'] ?><span class="fs-4 text-muted">/5</span></div>
                <div class="mb-1">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="bi bi-star<?= $i <= round($stats['avg_star']) ? '-fill star-gold' : ' text-muted' ?>"></i>
                    <?php endfor; ?>
                </div>
                <div class="small text-muted">Dựa trên <?= $stats['total'] ?> đánh giá thực tế</div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="fw-bold mb-3"><i class="bi bi-pencil-square text-primary me-1"></i>Viết đánh giá chuyến bay</h6>
                <form method="POST">
                    <input type="hidden" name="submit_comment" value="1">
                    <?php if (!isset($_SESSION['user'])): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tên của bạn *</label>
                            <input type="text" name="author_name" class="form-control" required placeholder="Nhập họ tên...">
                        </div>
                    <?php else: ?>
                        <div class="mb-2 small text-muted">Đăng với tư cách: <strong><?= e($_SESSION['user']['full_name']) ?></strong></div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Chất lượng trải nghiệm</label>
                        <select name="rating" class="form-select">
                            <option value="5">⭐⭐⭐⭐⭐ (5/5 - Tuyệt vời)</option>
                            <option value="4">⭐⭐⭐⭐ (4/5 - Rất tốt)</option>
                            <option value="3">⭐⭐⭐ (3/5 - Bình thường)</option>
                            <option value="2">⭐⭐ (2/5 - Chưa hài lòng)</option>
                            <option value="1">⭐ (1/5 - Tệ)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nhận xét chi tiết *</label>
                        <textarea name="content" rows="3" class="form-control" required placeholder="Chia sẻ về giờ bay, tiếp viên, chỗ ngồi..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Gửi đánh giá</button>
                </form>
            </div>
        </div>

        <!-- Cột phải: Danh sách bình luận & Trả lời lồng nhau -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-3">Bình luận & Thảo luận từ hành khách (<?= count($allComments) ?>)</h5>
                <?= $message ?>

                <?php if (empty($rootComments)): ?>
                    <p class="text-muted text-center py-4">Chưa có đánh giá nào cho chuyến bay này. Hãy là người đầu tiên chia sẻ!</p>
                <?php else: ?>
                    <?php foreach ($rootComments as $c): ?>
                        <div class="border-bottom pb-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="fw-bold"><?= e($c['author_name']) ?></span>
                                    <span class="ms-2 small">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <i class="bi bi-star<?= $s <= $c['rating'] ? '-fill star-gold' : ' text-muted' ?>"></i>
                                        <?php endfor; ?>
                                    </span>
                                </div>
                                <span class="small text-muted"><?= date('d/m/Y H:i', strtotime($c['created_at'])) ?></span>
                            </div>
                            <p class="mt-2 mb-2"><?= nl2br(e($c['content'])) ?></p>

                            <!-- Nút mở form trả lời -->
                            <button class="btn btn-link btn-sm p-0 text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#replyForm<?= $c['id'] ?>">
                                <i class="bi bi-reply"></i> Trả lời
                            </button>

                            <!-- Form trả lời nhanh -->
                            <div class="collapse mt-2" id="replyForm<?= $c['id'] ?>">
                                <form method="POST" class="bg-light p-3 rounded-3">
                                    <input type="hidden" name="submit_comment" value="1">
                                    <input type="hidden" name="parent_id" value="<?= $c['id'] ?>">
                                    <?php if (!isset($_SESSION['user'])): ?>
                                        <input type="text" name="author_name" class="form-control form-control-sm mb-2" required placeholder="Tên của bạn...">
                                    <?php endif; ?>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="content" class="form-control" required placeholder="Nhập nội dung phản hồi...">
                                        <button class="btn btn-primary" type="submit">Gửi</button>
                                    </div>
                                </form>
                            </div>

                            <!-- Hiển thị các bình luận con (Replies) -->
                            <?php if (!empty($replies[$c['id']])): ?>
                                <div class="comment-reply mt-3">
                                    <?php foreach (array_reverse($replies[$c['id']]) as $rep): ?>
                                        <div class="bg-light rounded-3 p-2 px-3 mb-2">
                                            <div class="d-flex justify-content-between">
                                                <span class="fw-semibold small text-primary"><?= e($rep['author_name']) ?></span>
                                                <span class="text-muted" style="font-size: 0.75rem;"><?= date('d/m/Y H:i', strtotime($rep['created_at'])) ?></span>
                                            </div>
                                            <div class="small mt-1"><?= nl2br(e($rep['content'])) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>