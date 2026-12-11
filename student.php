<?php
require 'db.php';
$active = 'students';

$s = q('SELECT *, ' . FULL_NAME . ' full_name FROM students WHERE student_id = ?', 's', $_GET['id'])->fetch_assoc();
$records = q("SELECT r.*, t.name type_name, t.classification FROM records r
              JOIN compliance_types t ON t.id = r.type_id
              WHERE r.student_id = ? AND r.status = 'Active'
              ORDER BY r.incident_date DESC, r.id DESC", 's', $s['student_id'])->fetch_all(MYSQLI_ASSOC);

$id = urlencode($s['student_id']);
$initials = strtoupper($s['first_name'][0] . $s['last_name'][0]);

include 'header.php';
?>
<a class="back" href="students.php"><?= icon('chev-left') ?>Back to Students</a>

<div class="card">
  <div class="profile">
    <span class="initials"><?= e($initials) ?></span>
    <span style="flex: 1"><h1><?= e($s['first_name'] . ' ' . $s['last_name']) ?></h1><span class="muted"><?= e($s['student_id']) ?></span></span>
    <span>
      <a class="btn alt" href="student_form.php?id=<?= $id ?>">Edit Student</a>
      <a class="btn" href="record_form.php?student_id=<?= $id ?>">Record Non-Compliance</a>
    </span>
  </div>
  <hr>
  <div class="meta">
    <span><small>COURSE / PROGRAM</small><b><?= e($s['course']) ?></b></span>
    <span><small>YEAR LEVEL</small><b><?= $years[$s['year_level']] ?> year</b></span>
    <span><small>BLOCK</small><b><?= e($s['block']) ?></b></span>
    <span><small>SCHOOL EMAIL</small><b><?= e($s['email']) ?></b></span>
    <span><small>TOTAL RECORDS</small><b><?= count($records) ?></b></span>
  </div>
</div>

<div class="card">
  <h2>Compliance History</h2>
  <p class="sub muted">Newest first.</p>
  <?php foreach ($records as $r): ?>
    <div class="item">
      <div class="case">
        <div class="row"><b><?= e($r['type_name']) ?></b><span class="badge <?= strtolower($r['classification']) ?>"><?= $r['classification'] ?></span></div>
        <small class="muted"><?= d($r['incident_date']) ?> &middot; Reported by <?= e($r['reported_by']) ?></small>
        <p><?= e($r['details']) ?></p>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php include 'footer.php'; ?>
