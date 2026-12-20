<?php
// Handles both "Add New Student" (no ?id) and "Edit Student" (?id=...).
require 'db.php';
$active = 'students';
$id = $_GET['id'] ?? '';
$s = $id ? q('SELECT * FROM students WHERE student_id = ?', 's', $id)->fetch_assoc() : [];
if ($id && (!$s || $s['removed_at'])) { header('Location: students.php'); exit; } // removed students live in History
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_POST;
    $values = [$f['first_name'], $f['middle_name'], $f['last_name'], $f['course'], $f['year_level'], $f['block'], $f['email']];
    if ($id) {
        q('UPDATE students SET first_name = ?, middle_name = ?, last_name = ?, course = ?, year_level = ?, block = ?, email = ? WHERE student_id = ?',
          'ssssssss', ...array_merge($values, [$id]));
    } else {
        $newId = trim($f['student_id']);
        $existing = q('SELECT removed_at FROM students WHERE student_id = ?', 's', $newId)->fetch_assoc();
        if ($existing) {
            $formError = $existing['removed_at']
                ? 'This student ID belongs to a removed student. Restore them from History instead of adding them again.'
                : 'A student with this ID already exists.';
            $s = $f; // keep what was typed
        } else {
            $id = $newId;
            q('INSERT INTO students (first_name, middle_name, last_name, course, year_level, block, email, student_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
              'ssssssss', ...array_merge($values, [$id]));
        }
    }
    if ($formError === '') {
        header('Location: student.php?id=' . urlencode($id));
        exit;
    }
}

include 'header.php';
?>
<a class="back" href="students.php"><?= icon('chev-left') ?>Back to Students</a>
<h1><?= $id ? 'Edit Student' : 'Add New Student' ?></h1>
<p class="sub">Fill in the details below. Fields marked with * are required.</p>

<?php if ($formError): ?><p class="form-error" role="alert"><?= e($formError) ?></p><?php endif; ?>

<form method="post" class="card form">
  <label>Student ID * <input name="student_id" placeholder="e.g. 2026-00123" value="<?= e($s['student_id'] ?? '') ?>" required <?= $id ? 'readonly' : '' ?>></label>
  <label>First Name * <input name="first_name" placeholder="First name" value="<?= e($s['first_name'] ?? '') ?>" required></label>
  <label>Middle Name (optional) <input name="middle_name" placeholder="Middle name" value="<?= e($s['middle_name'] ?? '') ?>"></label>
  <label>Last Name * <input name="last_name" placeholder="Last name" value="<?= e($s['last_name'] ?? '') ?>" required></label>
  <label>Course / Program * <select name="course" required><?php opts($courses, $s['course'] ?? '') ?></select></label>
  <label>Year Level * <select name="year_level" required><?php opts($years, $s['year_level'] ?? '') ?></select></label>
  <label>Block * <select name="block" required><?php opts($blocks, $s['block'] ?? '') ?></select></label>
  <label>School Email * <input type="email" name="email" placeholder="name@goldenlink.ph" pattern=".+@goldenlink\.ph" title="Use your goldenlink.ph school email" value="<?= e($s['email'] ?? '') ?>" required></label>
  <hr>
  <div style="grid-column: 1 / -1">
    <button class="btn">Save Student</button>
    <a class="btn alt" href="students.php">Cancel</a>
  </div>
</form>
<?php include 'footer.php'; ?>
