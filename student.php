<?php
require 'db.php';
$active = 'students';

$s = q('SELECT *, ' . FULL_NAME . ' full_name FROM students WHERE student_id = ?', 's', $_GET['id'] ?? '')->fetch_assoc();
if (!$s || $s['removed_at']) { header('Location: students.php'); exit; } // unknown or removed students live in History
$records = q("SELECT r.*, t.name type_name, t.classification FROM records r
              JOIN compliance_types t ON t.id = r.type_id
              WHERE r.student_id = ? AND r.status = 'Active'
              ORDER BY r.incident_date DESC, r.id DESC", 's', $s['student_id'])->fetch_all(MYSQLI_ASSOC);

$id = urlencode($s['student_id']);

include 'header.php';
?>
<a class="back" href="students.php"><?= icon('chev-left') ?>Back to Students</a>

<h1><?= e($s['first_name'] . ' ' . $s['last_name']) ?></h1>
<p class="sub">Student details, actions and compliance history.</p>

<div class="case-layout">
  <div class="card details">
    <div class="kv"><span>Student</span><b><?= e($s['student_id'] . ' - ' . $s['first_name'] . ' ' . $s['last_name']) ?></b></div>
    <div class="kv"><span>Course / Program</span><em><?= e($courses[$s['course']] ?? $s['course']) ?></em></div>
    <div class="kv"><span>Year Level</span><em><?= $years[$s['year_level']] ?> year</em></div>
    <div class="kv"><span>Block</span><em><?= e($s['block']) ?></em></div>
    <div class="kv"><span>School Email</span><em><?= e($s['email']) ?></em></div>
    <div class="kv"><span>Total Records</span><em><?= count($records) ?></em></div>
  </div>

  <div class="card">
    <h2 class="heading"><?= icon('shield') ?>Actions</h2>
    <div class="actions">
      <a class="btn" href="record_form.php?student_id=<?= $id ?>">Record Non-Compliance</a>
      <a class="btn alt" href="student_form.php?id=<?= $id ?>">Edit Student</a>
      <form method="post" action="student_status.php?id=<?= $id ?>">
        <button name="remove_student" value="1" class="btn void-action">Remove Student</button>
      </form>
    </div>
  </div>
</div>

<h2 class="heading"><?= icon('history') ?>Compliance History</h2>
<div class="card">
  <p class="sub muted">Newest first.</p>
  <?php if (!$records): ?><p class="muted">No compliance records yet.</p><?php endif; ?>
  <?php foreach ($records as $r): ?>
    <div class="item">
      <div class="case">
        <div class="row"><b><?= e($r['type_name']) ?></b><span class="badge <?= strtolower($r['classification']) ?>"><?= $r['classification'] ?></span></div>
        <small class="muted"><?= d($r['incident_date']) ?> &middot; Reported by <?= e($r['reported_by']) ?></small>
        <p><?= e($r['details']) ?></p>
        <?= evidenceHtml(evidenceFiles($r['id'])) ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php include 'footer.php'; ?>
