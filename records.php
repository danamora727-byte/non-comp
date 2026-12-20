<?php
require 'db.php';
$active = 'records';

$where = ["r.status = 'Active'", "s.removed_at IS NULL"]; $types = ''; $params = [];
addFilter('search', "(s.student_id LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ?)", 2, true);
addFilter('class', 't.classification = ?');
addFilter('type', 't.id = ?');
addFilter('from', 'r.incident_date >= ?');
addFilter('to', 'r.incident_date <= ?');
$w = implode(' AND ', $where);

$from = "FROM records r JOIN students s ON s.student_id = r.student_id JOIN compliance_types t ON t.id = r.type_id WHERE $w";
$page = max(1, (int)($_GET['page'] ?? 1));
$total = q("SELECT COUNT(*) c $from", $types, ...$params)->fetch_assoc()['c'];
$rows = q("SELECT r.*, t.name type_name, t.classification, " . FULL_NAME . " student_name $from
           ORDER BY r.incident_date DESC, r.id DESC LIMIT " . PER_PAGE . " OFFSET " . ($page - 1) * PER_PAGE, $types, ...$params);

include 'header.php';
?>
<div class="top">
  <div><h1>Compliance Records</h1><p class="sub">View active cases; resolved and voided records are kept in History.</p></div>
  <a class="btn" href="record_form.php">+ Record Non-Compliance</a>
</div>

<!-- onchange: the page reloads with the new filter as soon as one is changed -->
<form class="card filters" onchange="this.submit()">
  <label class="wide">Search <input name="search" placeholder="Student name or ID" value="<?= e($_GET['search'] ?? '') ?>"></label>
  <label>Classification <select name="class"><option value="">All</option><?php opts(['Minor' => 'Minor', 'Intermediate' => 'Intermediate', 'Major' => 'Major'], $_GET['class'] ?? '') ?></select></label>
  <label>Compliance type <select name="type"><option value="">All types</option>
    <?php typeOptions($_GET['type'] ?? '', true) ?>
  </select></label>
    <div class="calendar-field">
    <label for="record-from">From</label>
    <div class="calendar-control">
      <input type="date" name="from" id="record-from" data-calendar value="<?= e($_GET['from'] ?? '') ?>">
      <button type="button" class="calendar-toggle" aria-label="Choose From date">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
      </button>
    </div>
  </div>
    <div class="calendar-field">
    <label for="record-to">To</label>
    <div class="calendar-control">
      <input type="date" name="to" id="record-to" data-calendar value="<?= e($_GET['to'] ?? '') ?>">
      <button type="button" class="calendar-toggle" aria-label="Choose To date">
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>
      </button>
    </div>
  </div>
</form>

<div class="card table">
  <table>
    <tr><th>Date</th><th>Student ID</th><th>Student Name</th><th>Compliance Type</th><th>Classification</th><th>Reported By</th><th>Status</th><th>Action</th></tr>
        <?php if ($rows->num_rows): ?>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= d($r['incident_date']) ?></td>
        <td class="muted"><?= e($r['student_id']) ?></td>
        <td><b><?= e($r['student_name']) ?></b></td>
        <td><?= e($r['type_name']) ?></td>
        <td><span class="badge <?= strtolower($r['classification']) ?>"><?= $r['classification'] ?></span></td>
        <td class="muted"><?= e($r['reported_by']) ?></td>
        <td><span class="badge <?= strtolower($r['status']) ?>"><?= $r['status'] ?></span></td>
        <td class="record-actions">
          <a href="record_form.php?id=<?= $r['id'] ?>">Edit</a>
          <?php if ($r['status'] === 'Active'): ?>
            <form method="post" action="record_form.php?id=<?= $r['id'] ?>" class="inline-resolve">
              <button name="resolve" value="1" class="btn resolve">Resolve</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="8" class="empty-state">No records yet.</td></tr>
    <?php endif; ?>
  </table>
  <div class="foot"><span class="muted"><?= showing($total, 'records') ?></span><span class="pager"><?= pager($total) ?></span></div>
</div>

<p class="note"><?= icon('info') ?><span><b>About voided records:</b> Voiding marks a record as invalid and moves it to History for reference. It is excluded from dashboard totals and the student's active records. If needed, add a corrected record separately.</span></p>
<?php include 'footer.php'; ?>
