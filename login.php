<?php
require_once 'config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if ($action === 'register') {
        $full_name = trim($_POST['full_name']);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$full_name, $email, $hash]);
            $_SESSION['user'] = [
                'id' => $pdo->lastInsertId(),
                'full_name' => $full_name,
                'email' => $email,
                'role' => 'user'
            ];
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $error = "Email này đã được sử dụng!";
        }
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user;
            header("Location: " . ($user['role'] === 'admin' ? 'admin/index.php' : 'index.php'));
            exit;
        } else {
            $error = "Sai email hoặc mật khẩu!";
        }
    }
}

include 'includes/header.php';
?>
<div class="container my-5" style="max-width: 450px;">
    <div class="card border-0 shadow-sm rounded-4 p-4">
        <h4 class="fw-bold text-center mb-3">Tài khoản SkyBooking</h4>
        <?php if ($error): ?><div class="alert alert-danger small"><?= e($error) ?></div><?php endif; ?>

        <ul class="nav nav-pills nav-fill mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tabLogin">Đăng nhập</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tabReg">Đăng ký</button></li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabLogin">
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="mb-3">
                        <label class="form-label small">Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required placeholder="">
                    </div>
                    <button type="submit" class="btn btn-brand w-100">Đăng nhập</button>
                    
                </form>
            </div>
            <div class="tab-pane fade" id="tabReg">
                <form method="POST">
                    <input type="hidden" name="action" value="register">
                    <div class="mb-3">
                        <label class="form-label small">Họ và tên</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-orange w-100">Tạo tài khoản</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>