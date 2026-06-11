<?php
if (!isset($_SESSION['admin_id'])) exit;

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_word'])) {
        $en = $_POST['english'];
        $uz = $_POST['uzbek'];
        $ex_en = $_POST['example_en'];
        $ex_uz = $_POST['example_uz'];
        $level = $_POST['level'];
        
        $stmt = $pdo->prepare("INSERT INTO words (english, uzbek, example_en, example_uz, level) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$en, $uz, $ex_en, $ex_uz, $level]);
        header("Location: ?page=words");
        exit;
    }
    if (isset($_POST['delete_word'])) {
        $id = (int)$_POST['word_id'];
        $pdo->query("DELETE FROM words WHERE id = $id");
        header("Location: ?page=words");
        exit;
    }
}

$page_num = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$limit = 20;
$offset = ($page_num - 1) * $limit;

$words = $pdo->query("SELECT * FROM words ORDER BY id DESC LIMIT $limit OFFSET $offset")->fetchAll();
$total = $pdo->query("SELECT COUNT(*) FROM words")->fetchColumn();
$pages = ceil($total / $limit);
?>
<div class="d-flex justify-content-between mb-4">
    <h2>So'zlar bazasi (<?= $total ?>)</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addWordModal">Yangi qo'shish</button>
</div>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Inglizcha</th>
                <th>O'zbekcha</th>
                <th>Daraja</th>
                <th>Qo'shilgan vaqti</th>
                <th>Harakatlar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($words as $w): ?>
            <tr>
                <td><?= $w['id'] ?></td>
                <td><b><?= htmlspecialchars($w['english']) ?></b><br><small class="text-muted"><?= htmlspecialchars($w['example_en']) ?></small></td>
                <td><b><?= htmlspecialchars($w['uzbek']) ?></b><br><small class="text-muted"><?= htmlspecialchars($w['example_uz']) ?></small></td>
                <td><span class="badge bg-info"><?= $w['level'] ?></span></td>
                <td><?= $w['created_at'] ?></td>
                <td>
                    <form method="POST" class="d-inline" onsubmit="return confirm('O\'chirilsinmi?');">
                        <input type="hidden" name="word_id" value="<?= $w['id'] ?>">
                        <button type="submit" name="delete_word" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                    </form>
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
            <li class="page-item <?= $i == $page_num ? 'active' : '' ?>"><a class="page-link" href="?page=words&p=<?= $i ?>"><?= $i ?></a></li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<!-- Add Word Modal -->
<div class="modal fade" id="addWordModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
          <div class="modal-header">
            <h5 class="modal-title">Yangi so'z qo'shish</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
              <div class="mb-3">
                  <label>Inglizcha</label>
                  <input type="text" name="english" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>O'zbekcha</label>
                  <input type="text" name="uzbek" class="form-control" required>
              </div>
              <div class="mb-3">
                  <label>Misol gap (EN)</label>
                  <textarea name="example_en" class="form-control" rows="2"></textarea>
              </div>
              <div class="mb-3">
                  <label>Misol gap (UZ)</label>
                  <textarea name="example_uz" class="form-control" rows="2"></textarea>
              </div>
              <div class="mb-3">
                  <label>Daraja</label>
                  <select name="level" class="form-select">
                      <option value="A1">A1</option>
                      <option value="A2">A2</option>
                      <option value="B1">B1</option>
                      <option value="B2">B2</option>
                      <option value="C1">C1</option>
                      <option value="C2">C2</option>
                  </select>
              </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Yopish</button>
            <button type="submit" name="add_word" class="btn btn-primary">Saqlash</button>
          </div>
      </form>
    </div>
  </div>
</div>
