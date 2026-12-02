<?php
require_once 'config/db.php';

$flight_id = (int)($_GET['flight_id'] ?? $_POST['flight_id'] ?? 0);

$stmt = $pdo->prepare("SELECT f.*, a.name AS airline_name FROM flights f JOIN airlines a ON f.airline_id = a.id WHERE f.id = ?");
$stmt->execute([$flight_id]);
$flight = $stmt->fetch();

if (!$flight) {
    die("Chuyến bay không tồn tại.");
}

$bookingSuccess = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passenger_name  = trim($_POST['passenger_name']);
    $passenger_email = trim($_POST['passenger_email']);
    $passenger_phone = trim($_POST['passenger_phone']);
    $seat_class      = $_POST['seat_class'] === 'Business' ? 'Business' : 'Economy';
    $passengers_count = max(1, (int)$_POST['passengers_count']);
    $payment_method  = $_POST['payment_method'] ?? 'QR_Transfer';

    // Hạng thương gia giá x1.8
    $unit_price  = ($seat_class === 'Business') ? ($flight['base_price'] * 1.8) : $flight['base_price'];
    $total_price = $unit_price * $passengers_count;

    // Tạo mã đặt chỗ PNR ngẫu nhiên 6 ký tự (VD: SKY8A9)
    $booking_code = 'SKY' . strtoupper(substr(md5(uniqid()), 0, 5));

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare("INSERT INTO bookings (booking_code, flight_id, passenger_name, passenger_email, passenger_phone, seat_class, passengers_count, total_price, payment_method) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$booking_code, $flight_id, $passenger_name, $passenger_email, $passenger_phone, $seat_class, $passengers_count, $total_price, $payment_method]);

        // Trừ số ghế trống
        $upd = $pdo->prepare("UPDATE flights SET seats_available = GREATEST(0, seats_available - ?) WHERE id = ?");
        $upd->execute([$passengers_count, $flight_id]);

        $pdo->commit();
        $bookingSuccess = [
            'code' => $booking_code,
            'name' => $passenger_name,
            'total' => $total_price,
            'method' => $payment_method
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Lỗi đặt vé: " . $e->getMessage());
    }
}

include 'includes/header.php';
?>

<div class="container my-4">
    <?php if ($bookingSuccess): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center mx-auto" style="max-width: 600px;">
            <i class="bi bi-check-circle-fill text-success display-1"></i>
            <h3 class="fw-bold mt-3">Đặt vé thành công!</h3>
            <p class="text-muted">Mã đặt chỗ (PNR) của bạn là:</p>
            <div class="bg-light border border-primary border-dashed rounded-3 py-2 px-4 d-inline-block fs-3 fw-bold text-primary mb-3">
                <?= e($bookingSuccess['code']) ?>
            </div>
            <p class="small text-muted">Hành khách: <strong><?= e($bookingSuccess['name']) ?></strong> • Tổng thanh toán: <strong class="text-danger"><?= formatVND($bookingSuccess['total']) ?></strong></p>
            <div class="d-flex gap-2 justify-content-center mt-3">
                <a href="my_bookings.php?code=<?= e($bookingSuccess['code']) ?>" class="btn btn-brand">Xem vé điện tử</a>
                <a href="index.php" class="btn btn-outline-secondary">Về trang chủ</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Form thông tin hành khách -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-person-vcard text-primary me-2"></i>Thông tin hành khách & Hạng vé</h5>
                    <form method="POST">
                        <input type="hidden" name="flight_id" value="<?= $flight['id'] ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Họ và tên (theo CCCD/Hộ chiếu) *</label>
                                <input type="text" name="passenger_name" class="form-control" required value="<?= e($_SESSION['user']['full_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Số điện thoại liên hệ *</label>
                                <input type="text" name="passenger_phone" class="form-control" required placeholder="09xx xxx xxx">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email nhận vé điện tử *</label>
                                <input type="email" name="passenger_email" class="form-control" required value="<?= e($_SESSION['user']['email'] ?? '') ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Hạng ghế</label>
                                <select name="seat_class" id="seatClass" class="form-select" onchange="updateTotal()">
                                    <option value="Economy">Phổ thông (x1)</option>
                                    <option value="Business">Thương gia (x1.8)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Số hành khách</label>
                                <input type="number" name="passengers_count" id="paxCount" class="form-control" value="1" min="1" max="9" onchange="updateTotal()">
                            </div>
                        </div>

                        <hr class="my-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-wallet2 text-primary me-2"></i>Phương thức thanh toán</h6>
                        <div class="d-flex flex-column gap-2 mb-4">
                            <label class="border rounded-3 p-3 d-flex align-items-center gap-2">
                                <input type="radio" name="payment_method" value="QR_Transfer" checked>
                                <span><strong>Chuyển khoản QR / VietQR</strong> (Xác nhận vé tức thì)</span>
                            </label>
                            <label class="border rounded-3 p-3 d-flex align-items-center gap-2">
                                <input type="radio" name="payment_method" value="Card">
                                <span><strong>Thẻ tín dụng / Ghi nợ quốc tế</strong> (Visa, Mastercard)</span>
                            </label>
                            <label class="border rounded-3 p-3 d-flex align-items-center gap-2">
                                <input type="radio" name="payment_method" value="Counter">
                                <span><strong>Thanh toán tại quầy / Cửa hàng tiện lợi</strong></span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-orange btn-lg w-100">Xác nhận & Thanh toán vé</button>
                    </form>
                </div>
            </div>

            <!-- Tóm tắt chuyến bay -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h6 class="fw-bold text-muted text-uppercase">Tóm tắt chuyến bay</h6>
                    <div class="fw-bold fs-5 mt-2"><?= e($flight['origin']) ?> → <?= e($flight['destination']) ?></div>
                    <div class="small text-muted mb-3"><?= e($flight['airline_name']) ?> • <?= e($flight['flight_code']) ?></div>
                    <div class="small mb-2"><strong>Khởi hành:</strong> <?= date('H:i d/m/Y', strtotime($flight['departure_time'])) ?></div>
                    <div class="small mb-3"><strong>Hạ cánh:</strong> <?= date('H:i d/m/Y', strtotime($flight['arrival_time'])) ?></div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Tổng thanh toán:</span>
                        <span class="fs-4 fw-bold text-danger" id="totalDisplay"><?= formatVND($flight['base_price']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
const basePrice = <?= (float)$flight['base_price'] ?>;
function updateTotal() {
    const seatMult = document.getElementById('seatClass').value === 'Business' ? 1.8 : 1;
    const count = parseInt(document.getElementById('paxCount').value) || 1;
    const total = Math.round(basePrice * seatMult * count);
    document.getElementById('totalDisplay').innerText = total.toLocaleString('vi-VN') + ' ₫';
}
</script>

<?php include 'includes/footer.php'; ?>