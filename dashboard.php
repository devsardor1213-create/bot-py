<?php
if (!isset($_SESSION['admin_id'])) exit;

$pdo = getPDO();

$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'words' => $pdo->query("SELECT COUNT(*) FROM words")->fetchColumn(),
    'tests' => $pdo->query("SELECT COUNT(*) FROM tests")->fetchColumn(),
    'active_today' => $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(last_activity) = CURDATE()")->fetchColumn(),
    'regs_today' => $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(registered_at) = CURDATE()")->fetchColumn()
];
?>
<h2 class="mb-4">Dashboard</h2>

<div class="row g-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title">Jami foydalanuvchilar</h5>
                <h2 class="mb-0"><?= $stats['users'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title">Jami so'zlar</h5>
                <h2 class="mb-0"><?= $stats['words'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5 class="card-title">Jami testlar</h5>
                <h2 class="mb-0"><?= $stats['tests'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <h5 class="card-title">Bugungi faollar</h5>
                <h2 class="mb-0"><?= $stats['active_today'] ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title">Bugungi registratsiyalar</h5>
                <h2 class="mb-0"><?= $stats['regs_today'] ?></h2>
            </div>
        </div>
    </div>
</div>
