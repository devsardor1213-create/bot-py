<?php
session_start();
require_once '../config.php';

// Create a default admin if none exists
$pdo = getPDO();
$stmt = $pdo->query("SELECT COUNT(*) FROM admins");
if ($stmt->fetchColumn() == 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->query("INSERT INTO admins (name, role, password_hash) VALUES ('Super Admin', 'admin', '$hash')");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $name = $_POST['username'];
    $pass = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE name = ?");
    $stmt->execute([$name]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($pass, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['id'];
        header("Location: index.php");
        exit;
    } else {
        $error = "Noto'g'ri login yoki parol!";
    }
}

if (!isset($_SESSION['admin_id'])) {
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Kirish</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .login-box { background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h3 class="text-center mb-4">Admin Panel</h3>
        <?php if(isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label>Login (name)</label>
                <input type="text" name="username" class="form-control" required value="Super Admin">
            </div>
            <div class="mb-3">
                <label>Parol</label>
                <input type="password" name="password" class="form-control" required value="admin123">
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Kirish</button>
        </form>
    </div>
</body>
</html>
<?php
    exit;
}

$page = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        .sidebar { min-height: 100vh; background: #343a40; color: #fff; }
        .sidebar a { color: #ccc; text-decoration: none; display: block; padding: 10px 20px; }
        .sidebar a:hover, .sidebar a.active { background: #495057; color: #fff; }
        .content { padding: 20px; background: #f8f9fa; min-height: 100vh; }
    </style>
</head>
<body>
    <div class="d-flex">
        <div class="sidebar flex-shrink-0" style="width: 250px;">
            <div class="p-3 fs-4 fw-bold border-bottom border-secondary text-center">English Bot</div>
            <div class="mt-3">
                <a href="?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                <a href="?page=users" class="<?= $page == 'users' ? 'active' : '' ?>"><i class="bi bi-people me-2"></i>Foydalanuvchilar</a>
                <a href="?page=words" class="<?= $page == 'words' ? 'active' : '' ?>"><i class="bi bi-book me-2"></i>So'zlar</a>
                <a href="?page=tests" class="<?= $page == 'tests' ? 'active' : '' ?>"><i class="bi bi-ui-checks me-2"></i>Testlar</a>
                <a href="?page=broadcasts" class="<?= $page == 'broadcasts' ? 'active' : '' ?>"><i class="bi bi-send me-2"></i>Xabarlar</a>
                <a href="?page=settings" class="<?= $page == 'settings' ? 'active' : '' ?>"><i class="bi bi-gear me-2"></i>Sozlamalar</a>
                <a href="logout.php" class="text-danger mt-5"><i class="bi bi-box-arrow-right me-2"></i>Chiqish</a>
            </div>
        </div>
        <div class="content flex-grow-1">
            <?php
            $file = $page . '.php';
            if (file_exists($file)) {
                include $file;
            } else {
                echo "<h2>404 - Sahifa topilmadi</h2>";
            }
            ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
