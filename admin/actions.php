<?php
require_once '../config/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    die("Truy cập bị từ chối.");
}

$action = $_REQUEST['action'] ?? '';

// 1. Thêm chuyến bay mới
if ($action === 'add_flight' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO flights (flight_code, airline_id, flight_type, origin, origin_code, destination, destination_code, departure_time, arrival_time, base_price, seats_available, aircraft) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        strtoupper(trim($_POST['flight_code'])),
        (int)$_POST['airline_id'],
        $_POST['flight_type'],
        trim($_POST['origin']),
        strtoupper(trim($_POST['origin_code'])),
        trim($_POST['destination']),
        strtoupper(trim($_POST['destination_code'])),
        $_POST['departure_time'],
        $_POST['arrival_time'],
        (float)$_POST['base_price'],
        (int)$_POST['seats_available'],
        trim($_POST['aircraft'])
    ]);
    header("Location: index.php?tab=flights&msg=added");
    exit;
}

// 2. Xóa chuyến bay
if ($action === 'delete_flight') {
    $id = (int)$_GET['id'];
    $pdo->prepare("DELETE FROM flights WHERE id = ?")->execute([$id]);
    header("Location: index.php?tab=flights&msg=deleted");
    exit;
}

// 3. Duyệt / Ẩn / Xóa bình luận
if ($action === 'comment_status') {
    $id = (int)$_GET['id'];
    $status = in_array($_GET['status'], ['approved', 'hidden']) ? $_GET['status'] : 'approved';
    $pdo->prepare("UPDATE comments SET status = ? WHERE id = ?")->execute([$status, $id]);
    header("Location: index.php?tab=comments&msg=updated");
    exit;
}

if ($action === 'delete_comment') {
    $id = (int)$_GET['id'];
    $pdo->prepare("DELETE FROM comments WHERE id = ?")->execute([$id]);
    header("Location: index.php?tab=comments&msg=deleted");
    exit;
}

// 4. Hủy đơn đặt vé
if ($action === 'cancel_booking') {
    $id = (int)$_GET['id'];
    $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$id]);
    header("Location: index.php?tab=bookings&msg=cancelled");
    exit;
}