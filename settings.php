<?php
if (!isset($_SESSION['admin_id'])) exit;

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_channel'])) {
        $username = trim($_POST['channel_username']);
        if (!empty($username)) {
            $stmt = $pdo->prepare("INSERT INTO channels (channel_username, channel_name) VALUES (?, ?)");
            $stmt->execute([$username, $_POST['channel_name']]);
        }
        header("Location: ?page=settings");
        exit;
    }
    if (isset($_POST['delete_channel'])) {
        $id = (int)$_POST['channel_id'];
        $pdo->query("DELETE FROM channels WHERE id = $id");
        header("Location: ?page=settings");
        exit;
    }
}

$channels = $pdo->query("SELECT * FROM channels")->fetchAll();
?>
<h2 class="mb-4">Sozlamalar</h2>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">Majburiy obuna kanallari</div>
            <div class="card-body">
                <form method="POST" class="mb-4">
                    <div class="row g-2">
                        <div class="col-sm-5">
                            <input type="text" name="channel_username" class="form-control" placeholder="@username" required>
                        </div>
                        <div class="col-sm-5">
                            <input type="text" name="channel_name" class="form-control" placeholder="Kanal nomi" required>
                        </div>
                        <div class="col-sm-2">
                            <button type="submit" name="add_channel" class="btn btn-primary w-100">Qo'shish</button>
                        </div>
                    </div>
                </form>
                
                <ul class="list-group">
                    <?php foreach($channels as $ch): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?= htmlspecialchars($ch['channel_name']) ?></strong><br>
                            <small class="text-muted"><?= htmlspecialchars($ch['channel_username']) ?></small>
                        </div>
                        <form method="POST" onsubmit="return confirm('O\'chirilsinmi?');">
                            <input type="hidden" name="channel_id" value="<?= $ch['id'] ?>">
                            <button type="submit" name="delete_channel" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </li>
                    <?php endforeach; ?>
                    <?php if(empty($channels)): ?>
                    <li class="list-group-item text-muted">Kanallar qo'shilmagan</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
