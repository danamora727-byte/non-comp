<?php
require 'db.php';
$active = 'students';

$where = ['removed_at IS NULL']; $types = ''; $params = [];
addFilter('search', "(student_id LIKE ? OR CONCAT(first_name, ' ', last_name) LIKE ?)", 2, true);
addFilter('course', 'course = ?');
addFilter('year', 'year_level = ?');
addFilter('block', 'block = ?');
$w = implode(' AND ', $where);

$page = max(1, (int)($_GET['page'] ?? 1));
$total = q("SELECT COUNT(*) c FROM students WHERE $w", $types, ...$params)->fetch_assoc()['c'];
$rows = q("SELECT *, " . FULL_NAME . " full_name FROM students WHERE $w
           ORDER BY last_name, first_name LIMIT " . PER_PAGE . " OFFSET " . ($page - 1) * PER_PAGE, $types, ...$params);

include 'header.php';
?>
<div class="top">
  <div><h1>Students</h1><p class="sub">Find a student or add a new one.</p></div>
  <a class="btn" href="student_form.php">+ Add New Student</a>
</div>

<!-- onchange: the page reloads with the new filter as soon as one is changed -->
<form class="card filters" onchange="this.submit()">
  <label class="wide">Search <input name="search" placeholder="Student name or ID" value="<?= e($_GET['search'] ?? '') ?>"></label>
  <label>Course <select name="course"><option value="">All courses</option><?php opts($courses, $_GET['course'] ?? '') ?></select></label>
  <label>Year level <select name="year"><option value="">All years</option><?php opts($years, $_GET['year'] ?? '') ?></select></label>
  <label>Block <select name="block"><option value="">All blocks</option><?php opts($blocks, $_GET['block'] ?? '') ?></select></label>
</form>

<div class="card table">
  <table>
    <tr><th>Student ID</th><th>Full Name</th><th>Course / Program</th><th>Year</th><th>Block</th><th>Email</th><th>Action</th></tr>
        <?php if ($rows->num_rows): ?>
      <?php foreach ($rows as $s): ?>
      <tr>
        <td class="muted"><?= e($s['student_id']) ?></td>
        <td><b><?= e($s['full_name']) ?></b></td>
        <td><?= e($s['course']) ?></td>
        <td><?= $years[$s['year_level']] ?></td>
        <td><?= e($s['block']) ?></td>
        <td class="muted"><?= e($s['email']) ?></td>
        <td><a href="student.php?id=<?= urlencode($s['student_id']) ?>">View Profile</a> <span class="muted">|</span> <a href="student_form.php?id=<?= urlencode($s['student_id']) ?>">Edit</a></td>
      </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="7" class="empty-state">No students yet.</td></tr>
    <?php endif; ?>
  </table>
  <div class="foot"><span class="muted"><?= showing($total, 'students') ?></span><span class="pager"><?= pager($total) ?></span></div>
</div>
<?php include 'footer.php'; ?>
