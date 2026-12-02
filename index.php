<?php
require_once 'config/db.php';

// Lấy tham số tìm kiếm
$flight_type = $_GET['flight_type'] ?? '';
$origin      = trim($_GET['origin'] ?? '');
$destination = trim($_GET['destination'] ?? '');
$date        = $_GET['date'] ?? '';

// Xây dựng câu truy vấn kèm tính trung bình sao & số bình luận đã duyệt
$sql = "SELECT f.*, a.name AS airline_name, a.code AS airline_code, a.logo_color,
               COALESCE(ROUND(AVG(c.rating), 1), 0) AS avg_rating,
               COUNT(c.id) AS total_reviews
        FROM flights f
        JOIN airlines a ON f.airline_id = a.id
        LEFT JOIN comments c ON f.id = c.flight_id AND c.parent_id IS NULL AND c.status = 'approved'
        WHERE 1=1";
$params = [];

if ($flight_type !== '') {
    $sql .= " AND f.flight_type = ?";
    $params[] = $flight_type;
}
if ($origin !== '') {
    $sql .= " AND (f.origin LIKE ? OR f.origin_code LIKE ?)";
    $params[] = "%$origin%";
    $params[] = "%$origin%";
}
if ($destination !== '') {
    $sql .= " AND (f.destination LIKE ? OR f.destination_code LIKE ?)";
    $params[] = "%$destination%";
    $params[] = "%$destination%";
}
if ($date !== '') {
    $sql .= " AND DATE(f.departure_time) = ?";
    $params[] = $date;
}

$sql .= " GROUP BY f.id ORDER BY f.departure_time ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$flights = $stmt->fetchAll();

// Dữ liệu cho phần Top Flight Deals 
$dealTabs = ['Hà Nội', 'TP. Hồ Chí Minh', 'Đà Nẵng'];
$defaultDealOrigin = $dealTabs[0];

$allDealsStmt = $pdo->query("SELECT f.*, a.name AS airline_name, a.code AS airline_code
                              FROM flights f
                              JOIN airlines a ON f.airline_id = a.id
                              ORDER BY f.base_price ASC");
$allDeals = $allDealsStmt->fetchAll();

$dealsByTab = [];
foreach ($dealTabs as $tabCity) {
    $matched = array_values(array_filter($allDeals, function ($item) use ($tabCity) {
        return mb_stripos($item['origin'], $tabCity) !== false;
    }));
    $dealsByTab[$tabCity] = array_slice(!empty($matched) ? $matched : $allDeals, 0, 4);
}

include 'includes/header.php';
?>

<div class="hero-banner">
    <div class="container">
        <h2 class="fw-bold mb-2">Khám phá bầu trời cùng SkyBooking</h2>
        <p class="opacity-90 mb-0">Đặt vé máy bay nội địa & quốc tế giá tốt — Xem đánh giá thực tế từ hành khách trước khi bay</p>
    </div>
</div>

<div class="container">
    <!-- Thanh tìm kiếm -->
    <div class="search-card mb-5">
        <form method="GET" action="index.php#flight-results" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">Loại hành trình</label>
                <select name="flight_type" class="form-select">
                    <option value="">Tất cả chuyến</option>
                    <option value="domestic" <?= $flight_type === 'domestic' ? 'selected' : '' ?>>Trong nước</option>
                    <option value="international" <?= $flight_type === 'international' ? 'selected' : '' ?>>Quốc tế</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Điểm khởi hành</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-geo-alt text-primary"></i></span>
                    <input type="text" name="origin" class="form-control" placeholder="VD: Hà Nội, HAN..." value="<?= e($origin) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold text-muted">Điểm đến</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-pin-map text-danger"></i></span>
                    <input type="text" name="destination" class="form-control" placeholder="VD: Singapore, SGN..." value="<?= e($destination) ?>">
                </div>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold text-muted">Ngày khởi hành</label>
                <input type="date" name="date" class="form-control" value="<?= e($date) ?>">
            </div>
            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-orange py-2">
                    <i class="bi bi-search me-1"></i>Tìm chuyến bay
                </button>
            </div>
        </form>
    </div>

    <!-- Khu vực Top Flight Deals -->
    <section id="top-flight-deals" class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="fw-bold mb-0"><i class="bi bi-tags-fill text-warning me-2"></i>Chuyến bay giá tốt (Top Flight Deals)</h5>
            <a id="dealViewAllLink" href="index.php?origin=<?= urlencode($defaultDealOrigin) ?>#flight-results" class="small text-decoration-none fw-semibold">
                Xem tất cả <i class="bi bi-chevron-right"></i>
            </a>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3" role="tablist">
            <?php foreach ($dealTabs as $index => $tabCity):
                $tabSlug = 'deal-panel-' . $index;
            ?>
                <button type="button"
                        class="deal-pill <?= $index === 0 ? 'active' : '' ?>"
                        data-deal-target="#<?= $tabSlug ?>"
                        data-deal-origin="<?= e($tabCity) ?>">
                    <?= e($tabCity) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <?php foreach ($dealTabs as $index => $tabCity):
            $tabSlug = 'deal-panel-' . $index;
            $panelFlights = $dealsByTab[$tabCity];
        ?>
            <div id="<?= $tabSlug ?>" class="deal-panel <?= $index === 0 ? '' : 'd-none' ?>">
                <div class="row g-3">
                    <?php foreach ($panelFlights as $df):
                        $depDate = new DateTime($df['departure_time']);
                        $originalPrice = round($df['base_price'] * 1.25);
                        $destCode = strtoupper(preg_replace('/[^A-Za-z]/', '', $df['destination_code']));
                        $imgRelPath = 'assets/images/' . $destCode . '.jpg';
                        $hasImg = ($destCode !== '' && file_exists(__DIR__ . '/' . $imgRelPath));
                    ?>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <a href="flight_detail.php?id=<?= $df['id'] ?>" class="deal-card">
                                <div class="deal-img-wrap">
                                    <?php if ($hasImg): ?>
                                        <img src="<?= e($imgRelPath) ?>" alt="<?= e($df['destination']) ?>">
                                    <?php endif; ?>
                                    <span class="deal-badge-type">ONE-WAY</span>
                                    <span class="deal-badge-price">Giá tốt chỉ từ</span>
                                </div>
                                <div class="p-3 d-flex flex-column justify-content-between flex-grow-1">
                                    <div>
                                        <div class="fw-bold text-dark">
                                            <?= e($df['origin']) ?> - <?= e($df['destination']) ?>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            <i class="bi bi-calendar3 text-warning me-1"></i>
                                            <?= $depDate->format('d M Y') ?> • <?= e($df['airline_code']) ?>
                                        </div>
                                    </div>
                                    <div class="mt-3 pt-2 border-top">
                                        <div class="price-strike"><?= formatVND($originalPrice) ?></div>
                                        <div class="fw-bold fs-6" style="color: var(--brand-orange);">
                                            <?= formatVND($df['base_price']) ?>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- Kết quả chuyến bay -->
    <div id="flight-results" class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Danh sách chuyến bay </h5>
        <?php if ($flight_type || $origin || $destination || $date): ?>
            <a href="index.php#flight-results" class="btn btn-sm btn-outline-secondary">Xóa bộ lọc</a>
        <?php endif; ?>
    </div>

    <?php if (empty($flights)): ?>
        <div class="alert alert-light border text-center py-5 rounded-4">
            <i class="bi bi-airplane display-5 text-muted"></i>
            <p class="mt-3 mb-1 fw-semibold">Không tìm thấy chuyến bay phù hợp</p>
            <p class="text-muted small">Vui lòng thử thay đổi điểm đi, điểm đến hoặc xóa bộ lọc ngày.</p>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($flights as $f):
                $dep = new DateTime($f['departure_time']);
                $arr = new DateTime($f['arrival_time']);
                $diff = $dep->diff($arr);
                $duration = ($diff->days * 24 + $diff->h) . 'g ' . $diff->i . 'p';
            ?>
            <div class="flight-card p-3 p-md-4">
                <div class="row align-items-center g-3">
                    <!-- Cột 1: Hãng hàng không -->
                    <div class="col-md-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-3 px-2 py-2 fs-6" style="background-color: <?= e($f['logo_color']) ?>">
                                <?= e($f['airline_code']) ?>
                            </span>
                            <div>
                                <div class="fw-bold"><?= e($f['airline_name']) ?></div>
                                <div class="small text-muted"><?= e($f['flight_code']) ?> • <?= e($f['aircraft']) ?></div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <?php if ($f['flight_type'] === 'domestic'): ?>
                                <span class="badge bg-info-subtle text-info-emphasis">Nội địa</span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning-emphasis">Quốc tế</span>
                            <?php endif; ?>
                            <span class="ms-2 small">
                                <i class="bi bi-star-fill star-gold"></i>
                                <strong><?= $f['avg_rating'] > 0 ? $f['avg_rating'] : 'Mới' ?></strong>
                                <span class="text-muted">(<?= $f['total_reviews'] ?> đánh giá)</span>
                            </span>
                        </div>
                    </div>

                    <!-- Cột 2: Giờ bay & Hành trình -->
                    <div class="col-md-5">
                        <div class="d-flex align-items-center justify-content-between text-center">
                            <div>
                                <div class="fs-4 fw-bold"><?= $dep->format('H:i') ?></div>
                                <div class="badge bg-light text-dark border"><?= e($f['origin_code']) ?></div>
                                <div class="small text-muted mt-1"><?= e($f['origin']) ?></div>
                            </div>
                            <div class="flex-grow-1 px-3">
                                <div class="small text-muted"><?= $duration ?></div>
                                <div class="border-top border-2 my-1 position-relative">
                                    <i class="bi bi-airplane-fill text-primary position-absolute top-50 start-50 translate-middle bg-white px-1"></i>
                                </div>
                                <div class="small text-success fw-semibold">Bay thẳng • <?= $dep->format('d/m/Y') ?></div>
                            </div>
                            <div>
                                <div class="fs-4 fw-bold"><?= $arr->format('H:i') ?></div>
                                <div class="badge bg-light text-dark border"><?= e($f['destination_code']) ?></div>
                                <div class="small text-muted mt-1"><?= e($f['destination']) ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Cột 3: Giá vé & Nút thao tác -->
                    <div class="col-md-4 text-md-end border-start-md">
                        <div class="small text-muted">Giá từ (Phổ thông)</div>
                        <div class="fs-4 fw-bold text-danger mb-2"><?= formatVND($f['base_price']) ?><span class="fs-6 text-muted fw-normal">/khách</span></div>
                        <div class="d-flex gap-2 justify-content-md-end">
                            <a href="flight_detail.php?id=<?= $f['id'] ?>" class="btn btn-outline-primary btn-sm px-3">
                                <i class="bi bi-chat-dots me-1"></i>Chi tiết & Đánh giá
                            </a>
                            <a href="booking.php?flight_id=<?= $f['id'] ?>" class="btn btn-orange btn-sm px-3">
                                Chọn vé
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('[data-deal-target]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const targetSelector = this.getAttribute('data-deal-target');
        const originName = this.getAttribute('data-deal-origin');

        document.querySelectorAll('[data-deal-target]').forEach(function (el) {
            el.classList.remove('active');
        });
        this.classList.add('active');

        document.querySelectorAll('.deal-panel').forEach(function (panel) {
            panel.classList.add('d-none');
        });
        const activePanel = document.querySelector(targetSelector);
        if (activePanel) {
            activePanel.classList.remove('d-none');
        }

        const viewAll = document.getElementById('dealViewAllLink');
        if (viewAll && originName) {
            viewAll.href = 'index.php?origin=' + encodeURIComponent(originName) + '#flight-results';
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>