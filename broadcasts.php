<?php
if (!isset($_SESSION['admin_id'])) exit;

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_broadcast'])) {
    $text = trim($_POST['message_text']);
    
    if (!empty($text)) {
        // Simple immediate broadcast
        $users = $pdo->query("SELECT telegram_id FROM users")->fetchAll(PDO::FETCH_COLUMN);
        $success = 0;
        foreach ($users as $tg_id) {
            $res = apiRequest("sendMessage", [
                "chat_id" => $tg_id,
                "text" => $text,
                "parse_mode" => "HTML"
            ]);
            if ($res) $success++;
        }
        
        $stmt = $pdo->prepare("INSERT INTO broadcasts (admin_id, content_type, content_data, status, sent_at) VALUES (?, 'text', ?, 'sent', NOW())");
        $stmt->execute([$_SESSION['admin_id'], $text]);
        
        $msg = "Xabar $success ta foydalanuvchiga muvaffaqiyatli yuborildi!";
    }
}

$history = $pdo->query("SELECT * FROM broadcasts ORDER BY id DESC LIMIT 10")->fetchAll();
?>
<h2 class="mb-4">Xabar Yuborish</h2>

<?php if(isset($msg)): ?>
<div class="alert alert-success"><?= $msg ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Xabar matni (HTML ruxsat etiladi)</label>
                        <textarea name="message_text" class="form-control" rows="6" required></textarea>
                    </div>
                    <button type="submit" name="send_broadcast" class="btn btn-primary"><i class="bi bi-send"></i> Barchaga yuborish</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">Oxirgi yuborilgan xabarlar</div>
            <ul class="list-group list-group-flush">
                <?php foreach($history as $h): ?>
                <li class="list-group-item">
                    <small class="text-muted"><?= $h['sent_at'] ?></small><br>
                    <?= htmlspecialchars(mb_substr($h['content_data'], 0, 100)) ?>...
                </li>
                <?php endforeach; ?>
                <?php if(empty($history)): ?>
                <li class="list-group-item text-muted">Tarix bo'sh</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
