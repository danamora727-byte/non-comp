<?php
require 'db.php';
$active = 'dashboard';

$students = q('SELECT COUNT(*) c FROM students WHERE removed_at IS NULL')->fetch_assoc()['c'];

$counts = ['Minor' => 0, 'Intermediate' => 0, 'Major' => 0];
$sql = "SELECT t.classification c, COUNT(*) n FROM records r
        JOIN students s ON s.student_id = r.student_id
        JOIN compliance_types t ON t.id = r.type_id
        WHERE r.status = 'Active' AND s.removed_at IS NULL GROUP BY t.classification";
foreach (q($sql) as $row) $counts[$row['c']] = $row['n'];
$total = array_sum($counts);

$recent = q("SELECT r.incident_date, s.student_id, t.name type_name, t.classification,
                    " . FULL_NAME . " student_name
             FROM records r
             JOIN students s ON s.student_id = r.student_id
             JOIN compliance_types t ON t.id = r.type_id
             WHERE r.status = 'Active' AND s.removed_at IS NULL
             ORDER BY r.incident_date DESC, r.id DESC LIMIT 5");

// Records per course and per month count active and resolved records (voided ones and removed students are left out).
$byCourse = array_fill_keys(array_keys($courses), 0);
foreach (q("SELECT s.course, COUNT(*) n FROM records r JOIN students s ON s.student_id = r.student_id
            WHERE r.status <> 'Voided' AND s.removed_at IS NULL GROUP BY s.course") as $row) {
    $byCourse[$row['course']] = (int)$row['n'];
}
arsort($byCourse);
$maxCourse = max(1, max($byCourse));

$byMonth = []; // the last 6 months, oldest first
for ($i = 5; $i >= 0; $i--) $byMonth[date('Y-m', mktime(0, 0, 0, date('n') - $i, 1))] = 0;
foreach (q("SELECT DATE_FORMAT(r.incident_date, '%Y-%m') ym, COUNT(*) n FROM records r JOIN students s ON s.student_id = r.student_id
            WHERE r.status <> 'Voided' AND s.removed_at IS NULL AND r.incident_date >= ? GROUP BY ym", 's', array_key_first($byMonth) . '-01') as $row) {
    if (isset($byMonth[$row['ym']])) $byMonth[$row['ym']] = (int)$row['n'];
}
$maxMonth = max(1, max($byMonth));

// Repeat offenses: students with REPEAT_THRESHOLD or more active records.
$repeatFrom = "FROM records r JOIN students s ON s.student_id = r.student_id JOIN compliance_types t ON t.id = r.type_id
               WHERE r.status = 'Active' AND s.removed_at IS NULL GROUP BY s.student_id HAVING COUNT(*) >= " . REPEAT_THRESHOLD;
$repeatTotal = q("SELECT COUNT(*) c FROM (SELECT s.student_id $repeatFrom) x")->fetch_assoc()['c'];
$repeat = q("SELECT s.student_id, s.course, " . FULL_NAME . " student_name, COUNT(*) n, MAX(r.incident_date) last_date,
                    MAX(FIELD(t.classification, 'Minor', 'Intermediate', 'Major')) top
             $repeatFrom ORDER BY n DESC, last_date DESC LIMIT 5");
$levels = ['Minor', 'Intermediate', 'Major'];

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

<div class="dashboard-lower">
  <section class="card recent-list">
    <div class="section-heading"><div><h2>Students with Repeat Offenses</h2><p class="muted"><?= $repeatTotal ? 'Top ' . min(5, $repeatTotal) . ' of ' . $repeatTotal . ' &middot; ' : '' ?>Students with <?= REPEAT_THRESHOLD ?> or more active records.</p></div><a href="students.php">View Students</a></div>
    <?php if ($repeat->num_rows): ?>
      <?php foreach ($repeat as $r): ?>
        <div class="recent-entry">
          <span class="recent-student"><b><a href="student.php?id=<?= urlencode($r['student_id']) ?>"><?= e($r['student_name']) ?></a></b><small><?= e($r['student_id']) ?> &middot; <?= e($r['course']) ?></small></span>
          <span class="recent-type"><b><?= (int)$r['n'] ?></b> active records</span>
          <span class="badge <?= strtolower($levels[$r['top'] - 1]) ?>" title="Highest classification"><?= $levels[$r['top'] - 1] ?></span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <p class="empty-state">No repeat offenses right now.</p>
    <?php endif; ?>
  </section>

  <section class="card breakdown-card">
    <div class="section-heading"><div><h2>Records per Course</h2><p class="muted">Active and resolved records.</p></div></div>
    <div class="bar-list">
      <?php foreach ($byCourse as $code => $n): ?>
        <div class="bar-row" title="<?= e($courses[$code] ?? $code) ?>">
          <span><?= e($code) ?></span>
          <span class="bar-track"><span class="bar-fill" style="width: <?= $n / $maxCourse * 100 ?>%"></span></span>
          <b><?= $n ?></b>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<section class="card">
  <div class="section-heading"><div><h2>Records per Month</h2><p class="muted">Active and resolved records by incident date, last 6 months. Voided records and removed students are left out.</p></div></div>
  <div class="month-chart">
    <?php foreach ($byMonth as $ym => $n): ?>
      <div class="month-col" title="<?= $n ?> record<?= $n == 1 ? '' : 's' ?> in <?= date('F Y', strtotime($ym . '-01')) ?>">
        <b><?= $n ?></b>
        <span class="month-track"><span class="month-bar" style="height: <?= $n ? max(4, $n / $maxMonth * 100) : 0 ?>%"></span></span>
        <small class="muted"><?= date('M Y', strtotime($ym . '-01')) ?></small>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php include 'footer.php'; ?>
