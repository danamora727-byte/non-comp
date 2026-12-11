<?php
// Handles both "Record Non-Compliance" (no ?id) and editing/voiding a record (?id=...).
require 'db.php';
$active = 'records';
$id = $_GET['id'] ?? '';
$r = $id ? q('SELECT * FROM records WHERE id = ?', 's', $id)->fetch_assoc()
         : ['student_id' => $_GET['student_id'] ?? '', 'type_id' => '', 'incident_date' => '', 'details' => '', 'reported_by' => '', 'status' => 'Active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_POST;
    if (isset($f['void'])) {
        q("UPDATE records SET status = 'Voided' WHERE id = ?", 's', $id);
    } elseif ($id) {
        q('UPDATE records SET student_id = ?, type_id = ?, incident_date = ?, details = ?, reported_by = ? WHERE id = ?',
          'ssssss', $f['student_id'], $f['type_id'], $f['incident_date'], $f['details'], $f['reported_by'], $id);
    } else {
        q('INSERT INTO records (student_id, type_id, incident_date, details, reported_by) VALUES (?, ?, ?, ?, ?)',
          'sssss', $f['student_id'], $f['type_id'], $f['incident_date'], $f['details'], $f['reported_by']);
    }
    header('Location: records.php');
    exit;
}

$students = q('SELECT student_id, ' . FULL_NAME . ' full_name FROM students ORDER BY last_name');
include 'header.php';
?>
<h1><?= $id ? 'Edit Record' : 'Record Non-Compliance' ?></h1>
<p class="sub">Add a new student case.</p>

<form method="post" class="card narrow">
  <label>Student *
    <input name="student_id" list="students" placeholder="Search by student ID or name" value="<?= e($r['student_id']) ?>" required>
  </label>
  <!-- datalist = the browser's built-in search-as-you-type dropdown -->
  <datalist id="students">
    <?php foreach ($students as $s): ?><option value="<?= e($s['student_id']) ?>"><?= e($s['full_name']) ?></option><?php endforeach; ?>
  </datalist>

  <label>Compliance Type *
    <select name="type_id" id="type" required>
      <?php typeOptions($r['type_id']) ?>
    </select>
  </label>
  <label>Classification <input id="class" placeholder="Choose a compliance type to see its classification." disabled></label>

  <div class="form two" style="margin-bottom: 16px">
    <div class="date-field">
      <label for="incident-date">Date of Incident *</label>
      <div class="calendar-control">
        <input type="date" name="incident_date" id="incident-date" data-calendar value="<?= e($r['incident_date']) ?>" required>
        <button type="button" class="calendar-toggle" aria-label="Open calendar">
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
        </button>
      </div>
      <small class="field-hint">Select the date the incident occurred.</small>
    </div>
    <label>Reported By * <select name="reported_by" required><?php opts($reporters, $r['reported_by']) ?></select></label>
  </div>

  <label>Specific Details <textarea name="details" rows="4" placeholder="Add anything that helps explain what happened."><?= e($r['details']) ?></textarea></label>

  <hr>
  <button class="btn">Save Record</button>
  <a class="btn alt" href="records.php">Cancel</a>
  <?php if ($id && $r['status'] == 'Active'): ?>
    <button name="void" value="1" class="btn alt" formnovalidate onclick="return confirm('Void this record?')">Void</button>
  <?php endif; ?>
</form>

<script>
// Shows the classification of the selected compliance type.
const type = document.getElementById('type');
function showClass() { document.getElementById('class').value = type.selectedOptions[0]?.dataset.class || ''; }
type.onchange = showClass;
showClass();
</script>

<?php include 'footer.php'; ?>


