<?php
if (!isset($_SESSION['admin_id'])) exit;

$pdo = getPDO();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_test'])) {
        $q = $_POST['question'];
        $level = $_POST['level'];
        
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO tests (question, level) VALUES (?, ?)");
        $stmt->execute([$q, $level]);
        $test_id = $pdo->lastInsertId();
        
        for ($i=1; $i<=4; $i++) {
            $ans = $_POST['ans'.$i];
            $is_correct = ($_POST['correct_ans'] == $i) ? 1 : 0;
            $stmt = $pdo->prepare("INSERT INTO test_answers (test_id, answer_text, is_correct) VALUES (?, ?, ?)");
            $stmt->execute([$test_id, $ans, $is_correct]);
        }
        $pdo->commit();
        header("Location: ?page=tests");
        exit;
    }
    if (isset($_POST['delete_test'])) {
        $id = (int)$_POST['test_id'];
        $pdo->query("DELETE FROM tests WHERE id = $id"); // cascades answers
        header("Location: ?page=tests");
        exit;
    }
}

$tests = $pdo->query("SELECT * FROM tests ORDER BY id DESC")->fetchAll();
?>
<div class="d-flex justify-content-between mb-4">
    <h2>Testlar bazasi (<?= count($tests) ?>)</h2>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTestModal">Yangi test</button>
</div>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>ID</th>
                <th>Savol</th>
                <th>Daraja</th>
                <th>Yaratilgan</th>
                <th>Harakatlar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tests as $t): ?>
            <tr>
                <td><?= $t['id'] ?></td>
                <td><?= htmlspecialchars($t['question']) ?></td>
                <td><span class="badge bg-info"><?= $t['level'] ?></span></td>
                <td><?= $t['created_at'] ?></td>
                <td>
                    <form method="POST" class="d-inline" onsubmit="return confirm('O\'chirilsinmi?');">
                        <input type="hidden" name="test_id" value="<?= $t['id'] ?>">
                        <button type="submit" name="delete_test" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add Test Modal -->
<div class="modal fade" id="addTestModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
          <div class="modal-header">
            <h5 class="modal-title">Yangi test qo'shish</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
              <div class="mb-3">
                  <label>Savol matni</label>
                  <textarea name="question" class="form-control" rows="3" required></textarea>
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
              <hr>
              <p>Javob variantlari:</p>
              <div class="input-group mb-2">
                  <div class="input-group-text"><input type="radio" name="correct_ans" value="1" required></div>
                  <input type="text" name="ans1" class="form-control" placeholder="A varianti" required>
              </div>
              <div class="input-group mb-2">
                  <div class="input-group-text"><input type="radio" name="correct_ans" value="2"></div>
                  <input type="text" name="ans2" class="form-control" placeholder="B varianti" required>
              </div>
              <div class="input-group mb-2">
                  <div class="input-group-text"><input type="radio" name="correct_ans" value="3"></div>
                  <input type="text" name="ans3" class="form-control" placeholder="C varianti" required>
              </div>
              <div class="input-group mb-2">
                  <div class="input-group-text"><input type="radio" name="correct_ans" value="4"></div>
                  <input type="text" name="ans4" class="form-control" placeholder="D varianti" required>
              </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Yopish</button>
            <button type="submit" name="add_test" class="btn btn-primary">Saqlash</button>
          </div>
      </form>
    </div>
  </div>
</div>
