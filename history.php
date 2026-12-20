<?php
require 'db.php';
$active = 'history';

// History holds three kinds of rows: resolved records, voided records and removed students.
$status = in_array($_GET['status'] ?? '', ['Resolved', 'Voided', 'Removed'], true) ? $_GET['status'] : '';
$types = ''; $params = []; $parts = [];

if ($status !== 'Removed') {
    $cond = "r.status IN ('Resolved', 'Voided')";
    if ($status !== '') { $cond = 'r.status = ?'; $types .= 's'; $params[] = $status; }
    $parts[] = "SELECT 'record' kind, r.id ref_id, r.incident_date, COALESCE(r.resolved_at, r.voided_at) event_at, r.status,
                       r.student_id, " . FULL_NAME . " student_name, t.name type_name, t.classification, r.reported_by,
                       r.details, r.resolution_note note, 0 active_count, (s.removed_at IS NOT NULL) student_removed
                FROM records r
                JOIN students s ON s.student_id = r.student_id
                JOIN compliance_types t ON t.id = r.type_id
                WHERE $cond";
}
if ($status === '' || $status === 'Removed') {
    // (same column names as above, so this part also works on its own when only removed students are shown)
    $parts[] = "SELECT 'student' kind, NULL ref_id, NULL incident_date, s.removed_at event_at, 'Removed' status, s.student_id,
                       " . FULL_NAME . " student_name, NULL type_name, NULL classification, NULL reported_by,
                       s.removal_reason details, NULL note,
                       (SELECT COUNT(*) FROM records x WHERE x.student_id = s.student_id AND x.status = 'Active') active_count, 1 student_removed
                FROM students s WHERE s.removed_at IS NOT NULL";
}
$union = implode(' UNION ALL ', array_map(fn($p) => "($p)", $parts));

$page = max(1, (int)($_GET['page'] ?? 1));
$total = q("SELECT COUNT(*) c FROM ($union) h", $types, ...$params)->fetch_assoc()['c'];
$rows = q("SELECT * FROM ($union) h ORDER BY event_at DESC, incident_date DESC, ref_id DESC
           LIMIT " . PER_PAGE . " OFFSET " . ($page - 1) * PER_PAGE, $types, ...$params);

include 'header.php';
?>
<div class="top">
  <div><h1>History</h1><p class="sub">Resolved and voided compliance records, and removed students, are kept here for reference.</p></div>
  <a class="btn alt" href="records.php">Back to Compliance Records</a>
</div>

<!-- onchange: the page reloads with the new filter as soon as one is changed -->
<form class="card filters" onchange="this.submit()">
  <label>Status <select name="status"><option value="">All</option><?php opts(['Resolved' => 'Resolved', 'Voided' => 'Voided', 'Removed' => 'Removed students'], $status) ?></select></label>
</form>

<div class="card table">
  <table>
    <tr><th>Incident Date</th><th>History Date</th><th>Status</th><th>Student ID</th><th>Student Name</th><th>Compliance Type</th><th>Classification</th><th>Reported By</th><th>Details</th><th>Action</th></tr>
    <?php if ($rows->num_rows): ?>
      <?php foreach ($rows as $r): ?>
        <?php $isStudent = $r['kind'] === 'student'; ?>
        <tr>
          <td><?= $isStudent ? '—' : d($r['incident_date']) ?></td>
          <td><?= $r['event_at'] ? d($r['event_at']) : '—' ?></td>
          <td><span class="badge <?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></td>
          <td class="muted"><?= e($r['student_id']) ?></td>
          <td><b><?= e($r['student_name']) ?></b></td>
          <?php if ($isStudent): ?>
            <td class="muted">Student removed</td>
            <td class="muted">—</td>
            <td class="muted">—</td>
            <td class="history-details">
              <?= $r['details'] ? e($r['details']) : '<span class="muted">No reason given</span>' ?>
              <?php if ($r['active_count']): ?><div class="history-note muted"><?= (int)$r['active_count'] ?> active record<?= $r['active_count'] == 1 ? '' : 's' ?> kept with the student</div><?php endif; ?>
            </td>
          <?php else: ?>
            <td><?= e($r['type_name']) ?></td>
            <td><span class="badge <?= strtolower($r['classification']) ?>"><?= e($r['classification']) ?></span></td>
            <td class="muted"><?= e($r['reported_by']) ?></td>
            <td class="history-details">
              <?= ($r['details'] ?? '') !== '' ? e($r['details']) : '<span class="muted">No details</span>' ?>
              <?php if ($r['status'] === 'Resolved' && $r['note']): ?><div class="history-note"><b>Resolution:</b> <?= e($r['note']) ?></div><?php endif; ?>
            </td>
          <?php endif; ?>
          <td class="record-actions">
            <?php if ($isStudent): ?>
              <form method="post" action="student_status.php?id=<?= urlencode($r['student_id']) ?>" class="inline-resolve">
                <button name="restore_student" value="1" class="btn alt">Restore</button>
              </form>
            <?php elseif ($r['status'] === 'Resolved' && !$r['student_removed']): ?>
              <form method="post" action="record_form.php?id=<?= (int)$r['ref_id'] ?>" class="inline-resolve">
                <button name="reopen" value="1" class="btn alt">Reopen</button>
              </form>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="10" class="empty-state">No history records yet.</td></tr>
    <?php endif; ?>
  </table>
  <div class="foot"><span class="muted"><?= showing($total, 'history records') ?></span><span class="pager"><?= pager($total) ?></span></div>
</div>
<?php include 'footer.php'; ?>
