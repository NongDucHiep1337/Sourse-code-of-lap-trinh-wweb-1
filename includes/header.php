<?php
// Xác định đường dẫn gốc tương đối nếu đang đứng trong thư mục admin/
$basePath = (basename(dirname($_SERVER['PHP_SELF'])) === 'admin') ? '../' : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SkyBooking - Đặt vé máy bay trong nước & quốc tế</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= $basePath ?>assets/css/style.css" rel="stylesheet">
    <style>
        :root {
            --brand-blue: #0194F3;
            --brand-dark: #0064D2;
            --brand-orange: #FF5E1F;
            --bg-light: #F4F7FA;
        }
        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1F2937;
        }
        .navbar-custom {
            background: #ffffff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }
        .brand-logo {
            font-weight: 800;
            font-size: 1.45rem;
            color: var(--brand-blue) !important;
            letter-spacing: -0.5px;
        }
        .hero-banner {
            position: relative;
            background: linear-gradient(135deg, rgba(1, 148, 243, 0.76) 0%, rgba(0, 72, 160, 0.82) 100%),
                        url('<?= $basePath ?>assets/images/hero-bg.jpg') center / cover no-repeat;
            color: #ffffff;
            padding: 3.5rem 0 5rem 0;
            border-radius: 0 0 24px 24px;
        }
        .search-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(1, 148, 243, 0.15);
            margin-top: -3.2rem;
            padding: 1.5rem;
        }
        .flight-card {
            background: #ffffff;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            transition: all 0.2s ease;
        }
        .flight-card:hover {
            border-color: var(--brand-blue);
            box-shadow: 0 6px 18px rgba(1, 148, 243, 0.12);
            transform: translateY(-2px);
        }
        .btn-orange {
            background-color: var(--brand-orange);
            color: #fff;
            font-weight: 600;
            border: none;
        }
        .btn-orange:hover {
            background-color: #e04e14;
            color: #fff;
        }
        .btn-brand {
            background-color: var(--brand-blue);
            color: #fff;
            font-weight: 600;
        }
        .btn-brand:hover {
            background-color: var(--brand-dark);
            color: #fff;
        }
        .star-gold { color: #F59E0B; }
        .comment-reply {
            border-left: 3px solid #CBD5E1;
            margin-left: 2rem;
            padding-left: 1rem;
        }
        .deal-pill {
            border: 1px solid #DBEAFE;
            background-color: #F0F7FF;
            color: var(--brand-blue);
            font-weight: 600;
            border-radius: 999px;
            padding: 0.35rem 0.95rem;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .deal-pill:hover,
        .deal-pill.active {
            background-color: var(--brand-blue);
            color: #ffffff;
            border-color: var(--brand-blue);
        }
        .deal-card {
            background: #ffffff;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            overflow: hidden;
            transition: all 0.2s ease;
            height: 100%;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
        }
        .deal-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.08);
            border-color: var(--brand-blue);
        }
        .deal-img-wrap {
            position: relative;
            height: 145px;
            background: linear-gradient(135deg, #0194F3 0%, #0064D2 100%);
            overflow: hidden;
        }
        .deal-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .deal-badge-type {
            position: absolute;
            top: 10px;
            left: 10px;
            background: rgba(15, 23, 42, 0.78);
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            letter-spacing: 0.4px;
        }
        .deal-badge-price {
            position: absolute;
            bottom: 8px;
            right: 8px;
            background: var(--brand-orange);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        }
        .price-strike {
            text-decoration: line-through;
            color: #9CA3AF;
            font-size: 0.8rem;
        }
        @media (min-width: 768px) {
            .border-start-md {
                border-left: 1px solid #E5E7EB;
                padding-left: 1.25rem;
            }
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <a class="navbar-brand brand-logo" href="<?= $basePath ?>index.php">
            <i class="bi bi-airplane-fill me-1"></i>SkyBooking
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link fw-semibold" href="<?= $basePath ?>index.php">Tìm chuyến bay</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold" href="<?= $basePath ?>my_bookings.php">Đặt chỗ của tôi</a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (isset($_SESSION['user'])): ?>
                    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                        <a href="<?= $basePath ?>admin/index.php" class="btn btn-outline-primary btn-sm fw-semibold">
                            <i class="bi bi-speedometer2 me-1"></i>Trang Quản Trị
                        </a>
                    <?php endif; ?>
                    <span class="text-muted small fw-semibold me-2">
                        <i class="bi bi-person-circle text-primary"></i> <?= e($_SESSION['user']['full_name']) ?>
                    </span>
                    <a href="<?= $basePath ?>logout.php" class="btn btn-light btn-sm border">Đăng xuất</a>
                <?php else: ?>
                    <a href="<?= $basePath ?>login.php" class="btn btn-brand btn-sm px-3">Đăng nhập / Đăng ký</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>