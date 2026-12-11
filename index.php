<?php
require 'db.php';
$active = 'dashboard';

$students = q('SELECT COUNT(*) c FROM students')->fetch_assoc()['c'];

$counts = ['Minor' => 0, 'Intermediate' => 0, 'Major' => 0];
$sql = "SELECT t.classification c, COUNT(*) n FROM records r
        JOIN compliance_types t ON t.id = r.type_id
        WHERE r.status = 'Active' GROUP BY t.classification";
foreach (q($sql) as $row) $counts[$row['c']] = $row['n'];
$total = array_sum($counts);

$recent = q("SELECT r.incident_date, s.student_id, t.name type_name, t.classification,
                    " . FULL_NAME . " student_name
             FROM records r
             JOIN students s ON s.student_id = r.student_id
             JOIN compliance_types t ON t.id = r.type_id
             WHERE r.status = 'Active'
             ORDER BY r.incident_date DESC, r.id DESC LIMIT 5");

// Keep the existing breakdown colors and zero-state treatment.
$a = $total ? $counts['Minor'] / $total * 100 : 0;
$b = $total ? $a + $counts['Intermediate'] / $total * 100 : 0;
$bg = $total ? "conic-gradient(#3b82f6 0 {$a}%, #f0a030 {$a}% {$b}%, #d9534f {$b}% 100%)" : '#dbeafe';

include 'header.php';
?>
<section class="welcome">
  <div>
    <h1>Welcome back, Staff!</h1>
    <p>View recent records or record a new student compliance case.</p>
  </div>
  <a class="welcome-action" href="record_form.php">
    <?= icon('plus') ?>
    <span><b>Record Non-Compliance</b><small>Record a new student compliance entry.</small></span>
  </a>
</section>

<div class="stats">
  <div class="card stat"><span class="tile soft"><?= icon('user') ?></span><span><b><?= $students ?></b><small>Total Students</small></span></div>
  <div class="card stat"><span class="tile solid"><?= icon('clipboard') ?></span><span><b><?= $total ?></b><small>Total Non-Compliance Records</small></span></div>
  <div class="card stat"><span class="tile yellow"><?= icon('alert') ?></span><span><b><?= $counts['Intermediate'] ?></b><small>Intermediate</small></span></div>
  <div class="card stat"><span class="tile black"><?= icon('shield') ?></span><span><b><?= $counts['Major'] ?></b><small>Major</small></span></div>
</div>

<div class="dashboard-lower">
  <section class="card recent-list">
    <div class="section-heading"><h2>Recent Records</h2><a href="records.php">View All</a></div>
    <?php if ($recent->num_rows): ?>
      <?php foreach ($recent as $r): ?>
        <div class="recent-entry">
          <span class="recent-student"><b><?= e($r['student_name']) ?></b><small><?= d($r['incident_date']) ?></small></span>
          <span class="recent-type"><?= e($r['type_name']) ?></span>
          <span class="badge <?= strtolower($r['classification']) ?>"><?= e($r['classification']) ?></span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="empty-state">No compliance records yet.</p>
    <?php endif; ?>
  </section>

  <section class="card breakdown-card">
    <div class="section-heading"><div><h2>Compliance Breakdown</h2><p class="muted">Active records by classification.</p></div></div>
    <div class="breakdown-layout">
      <div class="donut" style="background: <?= $bg ?>"><div><span><b><?= $total ?></b><br><small class="muted">Total records</small></span></div></div>
      <div class="breakdown-legend">
        <div class="legend"><span class="dot" style="background: #3b82f6"></span>Minor<b><?= $counts['Minor'] ?></b></div>
        <div class="legend"><span class="dot" style="background: #f0a030"></span>Intermediate<b><?= $counts['Intermediate'] ?></b></div>
        <div class="legend"><span class="dot" style="background: #d9534f"></span>Major<b><?= $counts['Major'] ?></b></div>
      </div>
    </div>
  </section>
</div>
<?php include 'footer.php'; ?>
