<?php
require_once '../config/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$tab = $_GET['tab'] ?? 'flights';
if (!in_array($tab, ['flights', 'bookings', 'comments'], true)) {
    $tab = 'flights';
}

$airlines = $pdo->query("SELECT * FROM airlines")->fetchAll();
$flights  = $pdo->query("SELECT f.*, a.name AS airline_name FROM flights f JOIN airlines a ON f.airline_id = a.id ORDER BY f.id DESC")->fetchAll();
$bookings = $pdo->query("SELECT b.*, f.flight_code FROM bookings b JOIN flights f ON b.flight_id = f.id ORDER BY b.id DESC")->fetchAll();
$comments = $pdo->query("SELECT c.*, f.flight_code FROM comments c JOIN flights f ON c.flight_id = f.id ORDER BY c.created_at DESC")->fetchAll();

include '../includes/header.php';
?>

<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h3 class="fw-bold mb-0"><i class="bi bi-shield-lock text-primary me-2"></i>Bảng điều khiển Quản trị</h3>
        <div class="d-flex gap-2">
            <span class="badge bg-primary p-2">Chuyến bay: <?= count($flights) ?></span>
            <span class="badge bg-success p-2">Đơn vé: <?= count($bookings) ?></span>
            <span class="badge bg-warning text-dark p-2">Bình luận: <?= count($comments) ?></span>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $tab === 'flights' ? 'active' : '' ?>" href="?tab=flights">
                <i class="bi bi-airplane me-1"></i>Quản lý Chuyến bay
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $tab === 'bookings' ? 'active' : '' ?>" href="?tab=bookings">
                <i class="bi bi-ticket-perforated me-1"></i>Quản lý Đơn đặt vé
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-semibold <?= $tab === 'comments' ? 'active' : '' ?>" href="?tab=comments">
                <i class="bi bi-chat-left-text me-1"></i>Kiểm duyệt Bình luận
            </a>
        </li>
    </ul>

    <?php if ($tab === 'flights'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
            <h6 class="fw-bold mb-3">Thêm chuyến bay mới</h6>
            <form method="POST" action="actions.php?action=add_flight" class="row g-2">
                <input type="hidden" name="seats_available" value="50">
                <div class="col-md-2">
                    <input type="text" name="flight_code" class="form-control form-control-sm" placeholder="Mã chuyến (VN123)" required>
                </div>
                <div class="col-md-2">
                    <select name="airline_id" class="form-select form-select-sm">
                        <?php foreach ($airlines as $al): ?>
                            <option value="<?= $al['id'] ?>"><?= e($al['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="flight_type" class="form-select form-select-sm">
                        <option value="domestic">Trong nước</option>
                        <option value="international">Quốc tế</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="text" name="origin" class="form-control form-control-sm" placeholder="Điểm đi (Hà Nội)" required>
                </div>
                <div class="col-md-1">
                    <input type="text" name="origin_code" class="form-control form-control-sm" placeholder="HAN" required>
                </div>
                <div class="col-md-2">
                    <input type="text" name="destination" class="form-control form-control-sm" placeholder="Điểm đến (Tokyo)" required>
                </div>
                <div class="col-md-1">
                    <input type="text" name="destination_code" class="form-control form-control-sm" placeholder="NRT" required>
                </div>
                <div class="col-md-3">
                    <label class="small text-muted">Giờ khởi hành</label>
                    <input type="datetime-local" name="departure_time" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-3">
                    <label class="small text-muted">Giờ hạ cánh</label>
                    <input type="datetime-local" name="arrival_time" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2">
                    <label class="small text-muted">Giá cơ bản (VNĐ)</label>
                    <input type="number" name="base_price" class="form-control form-control-sm" placeholder="1500000" min="0" required>
                </div>
                <div class="col-md-2">
                    <label class="small text-muted">Tàu bay</label>
                    <input type="text" name="aircraft" class="form-control form-control-sm" value="Airbus A321">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-brand btn-sm w-100">+ Thêm chuyến</button>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Mã</th>
                            <th>Hãng</th>
                            <th>Loại</th>
                            <th>Hành trình</th>
                            <th>Khởi hành</th>
                            <th>Giá vé</th>
                            <th>Ghế trống</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($flights as $f): ?>
                        <tr>
                            <td class="fw-bold"><?= e($f['flight_code']) ?></td>
                            <td><?= e($f['airline_name']) ?></td>
                            <td><?= $f['flight_type'] === 'domestic' ? 'Nội địa' : 'Quốc tế' ?></td>
                            <td><?= e($f['origin_code']) ?> → <?= e($f['destination_code']) ?></td>
                            <td><?= date('H:i d/m/Y', strtotime($f['departure_time'])) ?></td>
                            <td class="text-danger fw-bold"><?= formatVND($f['base_price']) ?></td>
                            <td><?= (int)$f['seats_available'] ?></td>
                            <td>
                                <a href="actions.php?action=delete_flight&id=<?= $f['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Xóa chuyến bay này?')">Xóa</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'bookings'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Mã PNR</th>
                            <th>Chuyến bay</th>
                            <th>Hành khách</th>
                            <th>SĐT / Email</th>
                            <th>Hạng & SL</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= e($b['booking_code']) ?></td>
                            <td><?= e($b['flight_code']) ?></td>
                            <td><?= e($b['passenger_name']) ?></td>
                            <td><?= e($b['passenger_phone']) ?><br><span class="text-muted"><?= e($b['passenger_email']) ?></span></td>
                            <td><?= e($b['seat_class']) ?> (x<?= (int)$b['passengers_count'] ?>)</td>
                            <td class="fw-bold text-danger"><?= formatVND($b['total_price']) ?></td>
                            <td>
                                <span class="badge <?= $b['status'] === 'confirmed' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $b['status'] === 'confirmed' ? 'Đã xuất vé' : 'Đã hủy' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($b['status'] === 'confirmed'): ?>
                                    <a href="actions.php?action=cancel_booking&id=<?= $b['id'] ?>" class="btn btn-outline-warning btn-sm" onclick="return confirm('Hủy vé này và hoàn ghế?')">Hủy vé</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'comments'): ?>
        <div class="card border-0 shadow-sm rounded-4 p-3">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Chuyến</th>
                            <th>Người gửi</th>
                            <th>Loại & Sao</th>
                            <th style="width: 35%;">Nội dung bình luận</th>
                            <th>Trạng thái</th>
                            <th>Kiểm duyệt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comments as $c): ?>
                        <tr>
                            <td class="fw-bold"><?= e($c['flight_code']) ?></td>
                            <td><?= e($c['author_name']) ?></td>
                            <td>
                                <?= $c['parent_id'] ? '<span class="badge bg-light text-dark border">Trả lời</span>' : '<span class="badge bg-info text-dark">Đánh giá (' . (int)$c['rating'] . '⭐)</span>' ?>
                            </td>
                            <td><?= e($c['content']) ?></td>
                            <td>
                                <?php if ($c['status'] === 'approved'): ?>
                                    <span class="badge bg-success">Hiển thị</span>
                                <?php elseif ($c['status'] === 'pending'): ?>
                                    <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Đã ẩn</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="actions.php?action=comment_status&id=<?= $c['id'] ?>&status=approved" class="btn btn-outline-success">Duyệt</a>
                                    <a href="actions.php?action=comment_status&id=<?= $c['id'] ?>&status=hidden" class="btn btn-outline-secondary">Ẩn</a>
                                    <a href="actions.php?action=delete_comment&id=<?= $c['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Xóa vĩnh viễn bình luận này?')">Xóa</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>