<?php
require_once 'config/db.php';

$keyword = trim($_GET['code'] ?? $_POST['code'] ?? ($_SESSION['user']['email'] ?? ''));
$bookings = [];
$flashMsg = '';
$flashType = 'success';

// Xử lý khách hàng hủy đặt chỗ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_my_booking') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $lookupCode = trim($_POST['lookup_code'] ?? $keyword);

    if ($bookingId > 0) {
        $pdo->beginTransaction();
        try {
            $bStmt = $pdo->prepare("SELECT id, booking_code, flight_id, passengers_count, status 
                                    FROM bookings 
                                    WHERE id = ? FOR UPDATE");
            $bStmt->execute([$bookingId]);
            $booking = $bStmt->fetch();

            if (!$booking) {
                throw new Exception("Không tìm thấy đơn đặt vé.");
            }
            if ($booking['status'] === 'cancelled') {
                throw new Exception("Đơn đặt vé này đã được hủy trước đó.");
            }

            $updBooking = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            $updBooking->execute([$bookingId]);

            $updFlight = $pdo->prepare("UPDATE flights SET seats_available = seats_available + ? WHERE id = ?");
            $updFlight->execute([(int)$booking['passengers_count'], (int)$booking['flight_id']]);

            $pdo->commit();
            $flashMsg = "Đã hủy vé mã <strong>" . e($booking['booking_code']) . "</strong> và hoàn lại " . (int)$booking['passengers_count'] . " ghế trống.";
            $flashType = 'success';
            if ($lookupCode === '') {
                $keyword = $booking['booking_code'];
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $flashMsg = $e->getMessage();
            $flashType = 'danger';
        }
    }
}

if ($keyword !== '') {
    $stmt = $pdo->prepare("SELECT b.*, f.flight_code, f.origin, f.origin_code, f.destination, f.destination_code, f.departure_time, a.name AS airline_name
                           FROM bookings b
                           JOIN flights f ON b.flight_id = f.id
                           JOIN airlines a ON f.airline_id = a.id
                           WHERE b.booking_code = ? OR b.passenger_phone = ? OR b.passenger_email = ?
                           ORDER BY b.created_at DESC");
    $stmt->execute([$keyword, $keyword, $keyword]);
    $bookings = $stmt->fetchAll();
}

include 'includes/header.php';
?>

<div class="container my-4">
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
        <h4 class="fw-bold mb-3">Tra cứu & quản lý đặt chỗ của tôi</h4>
        <form method="GET" class="row g-2">
            <div class="col-md-9">
                <input type="text" name="code" class="form-control form-control-lg" placeholder="Nhập Mã đặt chỗ (VD: SKY...), Số điện thoại hoặc Email..." value="<?= e($keyword) ?>">
            </div>
            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-brand btn-lg">Tra cứu vé</button>
            </div>
        </form>
    </div>

    <?php if ($flashMsg !== ''): ?>
        <div class="alert alert-<?= $flashType ?> rounded-3"><?= $flashMsg ?></div>
    <?php endif; ?>

    <?php if ($keyword !== '' && empty($bookings)): ?>
        <div class="alert alert-warning">Không tìm thấy đơn đặt vé nào khớp với thông tin <strong><?= e($keyword) ?></strong>.</div>
    <?php endif; ?>

    <?php foreach ($bookings as $b): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-3">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3 flex-wrap gap-2">
                <div>
                    <span class="badge bg-primary fs-6">Mã PNR: <?= e($b['booking_code']) ?></span>
                    <span class="ms-2 fw-bold"><?= e($b['airline_name']) ?> (<?= e($b['flight_code']) ?>)</span>
                </div>
                <span class="badge <?= $b['status'] === 'confirmed' ? 'bg-success' : 'bg-secondary' ?>">
                    <?= $b['status'] === 'confirmed' ? 'Đã xuất vé' : 'Đã hủy' ?>
                </span>
            </div>
            <div class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="small text-muted">Hành trình</div>
                    <div class="fw-bold"><?= e($b['origin']) ?> (<?= e($b['origin_code']) ?>) → <?= e($b['destination']) ?> (<?= e($b['destination_code']) ?>)</div>
                    <div class="small text-primary"><?= date('H:i - d/m/Y', strtotime($b['departure_time'])) ?></div>
                </div>
                <div class="col-md-4">
                    <div class="small text-muted">Hành khách</div>
                    <div class="fw-bold"><?= e($b['passenger_name']) ?> (<?= (int)$b['passengers_count'] ?> khách)</div>
                    <div class="small text-muted">Hạng ghế: <?= e($b['seat_class']) ?> • Thanh toán: <?= e($b['payment_method']) ?></div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="small text-muted">Tổng thanh toán</div>
                    <div class="fs-5 fw-bold text-danger mb-2"><?= formatVND($b['total_price']) ?></div>
                    <div class="d-flex gap-2 justify-content-md-end flex-wrap">
                        <a href="flight_detail.php?id=<?= $b['flight_id'] ?>#comments-section" class="btn btn-outline-primary btn-sm">
                            Đánh giá chuyến bay
                        </a>
                        <?php if ($b['status'] === 'confirmed'): ?>
                            <form method="POST" onsubmit="return confirm('Bạn chắc chắn muốn hủy vé <?= e($b['booking_code']) ?>? Số ghế sẽ được hoàn lại.');">
                                <input type="hidden" name="action" value="cancel_my_booking">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <input type="hidden" name="code" value="<?= e($keyword) ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-x-circle me-1"></i>Hủy vé
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>