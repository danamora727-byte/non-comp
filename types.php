<?php
require 'db.php';
$active = 'types';

// Archive / restore / delete a type. Types that already have records can only be archived, never deleted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tid = (int)($_GET['id'] ?? 0);
    if (isset($_POST['archive_type'])) {
        q('UPDATE compliance_types SET is_active = 0 WHERE id = ?', 'i', $tid);
    } elseif (isset($_POST['activate_type'])) {
        q('UPDATE compliance_types SET is_active = 1 WHERE id = ?', 'i', $tid);
    } elseif (isset($_POST['delete_type'])) {
        q('DELETE FROM compliance_types WHERE id = ? AND NOT EXISTS (SELECT 1 FROM records WHERE type_id = ?)', 'ii', $tid, $tid);
    }
    header('Location: types.php');
    exit;
}

$rows = q("SELECT t.*, COUNT(r.id) total, COALESCE(SUM(r.status = 'Active'), 0) active_n
           FROM compliance_types t LEFT JOIN records r ON r.type_id = t.id
           GROUP BY t.id
           ORDER BY FIELD(t.classification, 'Minor', 'Intermediate', 'Major'), t.name");
$count = $rows->num_rows;

include 'header.php';
?>
<div class="top">
  <div><h1>Compliance Types</h1><p class="sub">Manage the offense types staff can choose when recording non-compliance.</p></div>
  <a class="btn" href="type_form.php">+ Add Compliance Type</a>
</div>

<div class="card table">
  <table>
    <tr><th>Compliance Type</th><th>Classification</th><th>Active Records</th><th>Total Records</th><th>Status</th><th>Action</th></tr>
    <?php if ($count): ?>
      <?php foreach ($rows as $t): ?>
        <tr>
          <td><b><?= e($t['name']) ?></b></td>
          <td><span class="badge <?= strtolower($t['classification']) ?>"><?= e($t['classification']) ?></span></td>
          <td><?= (int)$t['active_n'] ?></td>
          <td class="muted"><?= (int)$t['total'] ?></td>
          <td><span class="badge <?= $t['is_active'] ? 'active' : 'voided' ?>"><?= $t['is_active'] ? 'Active' : 'Archived' ?></span></td>
          <td class="record-actions">
            <a href="type_form.php?id=<?= (int)$t['id'] ?>">Edit</a>
            <form method="post" action="types.php?id=<?= (int)$t['id'] ?>" class="inline-resolve">
              <?php if ($t['is_active']): ?>
                <button name="archive_type" value="1" class="btn alt">Archive</button>
              <?php else: ?>
                <button name="activate_type" value="1" class="btn alt">Restore</button>
              <?php endif; ?>
            </form>
            <?php if (!$t['total']): ?>
              <form method="post" action="types.php?id=<?= (int)$t['id'] ?>" class="inline-resolve">
                <button name="delete_type" value="1" class="btn void-action">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr><td colspan="6" class="empty-state">No compliance types yet.</td></tr>
    <?php endif; ?>
  </table>
  <div class="foot"><span class="muted"><?= $count ? "$count compliance type" . ($count == 1 ? '' : 's') : 'No compliance types yet.' ?></span></div>
</div>

<p class="note"><?= icon('info') ?><span><b>About archiving:</b> Archived types no longer appear when recording new non-compliance, but they stay on the records that already use them. A type that has records cannot be deleted, so archive it instead.</span></p>
<?php include 'footer.php'; ?>
