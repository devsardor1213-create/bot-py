<?php
if (!isset($_SESSION['admin_id'])) exit;

$pdo = getPDO();

if (isset($_GET['block'])) {
    $id = (int)$_GET['block'];
    $pdo->query("UPDATE users SET is_blocked = 1 WHERE id = $id");
    header("Location: ?page=users");
    exit;
}
if (isset($_GET['unblock'])) {
    $id = (int)$_GET['unblock'];
    $pdo->query("UPDATE users SET is_blocked = 0 WHERE id = $id");
    header("Location: ?page=users");
    exit;
}

$search = $_GET['search'] ?? '';
$where = "1=1";
if ($search) {
    $where .= " AND (first_name LIKE '%$search%' OR username LIKE '%$search%' OR telegram_id LIKE '%$search%')";
}

$page_num = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = 20;
$offset = ($page_num - 1) * $limit;

$users = $pdo->query("SELECT * FROM users WHERE $where ORDER BY id DESC LIMIT $limit OFFSET $offset")->fetchAll();
$total = $pdo->query("SELECT COUNT(*) FROM users WHERE $where")->fetchColumn();
$pages = ceil($total / $limit);
?>
<h2 class="mb-4">Foydalanuvchilar (<?= $total ?>)</h2>

<form method="GET" class="mb-3 d-flex w-50">
    <input type="hidden" name="page" value="users">
    <input type="text" name="search" class="form-control me-2" placeholder="Qidirish (ism, username, id)..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn btn-primary">Izlash</button>
</form>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>TG ID</th>
                <th>Ism</th>
                <th>Username</th>
                <th>XP / Daraja</th>
                <th>Ro'yxatdan o'tgan</th>
                <th>Oxirgi faollik</th>
                <th>Harakatlar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><?= $u['telegram_id'] ?></td>
                <td><?= htmlspecialchars($u['first_name']) ?></td>
                <td><?= $u['username'] ? '@'.$u['username'] : '-' ?></td>
                <td><span class="badge bg-success"><?= $u['xp'] ?> XP</span> <span class="badge bg-info"><?= $u['level'] ?></span></td>
                <td><?= $u['registered_at'] ?></td>
                <td><?= $u['last_activity'] ?></td>
                <td>
                    <?php if ($u['is_blocked']): ?>
                        <a href="?page=users&unblock=<?= $u['id'] ?>" class="btn btn-sm btn-success">Blokdan yechish</a>
                    <?php else: ?>
                        <a href="?page=users&block=<?= $u['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Rostdan ham bloklaysizmi?')">Bloklash</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-4">
    <ul class="pagination">
        <?php for($i=1; $i<=$pages; $i++): ?>
            <li class="page-item <?= $i == $page_num ? 'active' : '' ?>"><a class="page-link" href="?page=users&p=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>
