<?php
require 'db.php';
$active = 'history';
$from = "FROM records r
         JOIN students s ON s.student_id = r.student_id
         JOIN compliance_types t ON t.id = r.type_id
         WHERE r.status IN ('Resolved', 'Voided')";
$page = max(1, (int)($_GET['page'] ?? 1));
$total = q("SELECT COUNT(*) c $from")->fetch_assoc()['c'];
$rows = q("SELECT r.*, t.name type_name, t.classification, " . FULL_NAME . " student_name $from
           ORDER BY COALESCE(r.resolved_at, r.voided_at) DESC, r.incident_date DESC, r.id DESC
           LIMIT " . PER_PAGE . " OFFSET " . ($page - 1) * PER_PAGE);

include 'header.php';
?>
<div class="top">
  <div><h1>History</h1><p class="sub">Resolved and voided compliance records are kept here for reference.</p></div>
  <a class="btn alt" href="records.php">Back to Compliance Records</a>
</div>

<div class="card table">
  <table>
    <tr><th>Incident Date</th><th>History Date</th><th>Status</th><th>Student ID</th><th>Student Name</th><th>Compliance Type</th><th>Classification</th><th>Reported By</th><th>Details</th></tr>
    <?php if ($rows->num_rows): ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= d($r['incident_date']) ?></td>
          <td><?= ($r['resolved_at'] ?: $r['voided_at']) ? d($r['resolved_at'] ?: $r['voided_at']) : '—' ?></td>
          <td><span class="badge <?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></td>
          <td class="muted"><?= e($r['student_id']) ?></td>
          <td><b><?= e($r['student_name']) ?></b></td>
          <td><?= e($r['type_name']) ?></td>
          <td><span class="badge <?= strtolower($r['classification']) ?>"><?= e($r['classification']) ?></span></td>
          <td class="muted"><?= e($r['reported_by']) ?></td>
          <td class="history-details"><?= $r['details'] !== '' ? e($r['details']) : '<span class="muted">No details</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="9" class="empty-state">No history records yet.</td></tr>
    <?php endif; ?>
  </table>
  <div class="foot"><span class="muted"><?= showing($total, 'history records') ?></span><span class="pager"><?= pager($total) ?></span></div>
</div>
<?php include 'footer.php'; ?>
