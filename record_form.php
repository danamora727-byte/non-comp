<?php
// Handles both "Record Non-Compliance" (no ?id) and editing, resolving, reopening or voiding a record (?id=...).
require 'db.php';
$active = 'records';
$id = $_GET['id'] ?? '';
$r = $id ? q('SELECT * FROM records WHERE id = ?', 's', $id)->fetch_assoc()
         : ['student_id' => $_GET['student_id'] ?? '', 'type_id' => '', 'incident_date' => '', 'details' => '', 'reported_by' => '', 'status' => 'Active'];
if ($id && !$r) { header('Location: records.php'); exit; }
$origType = $r['type_id']; // an archived type is still allowed on a record that already uses it
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = $_POST;
    if (isset($f['resolve'])) {
        if ($id && $r && $r['status'] === 'Active') {
            $note = clip(trim($f['resolution_note'] ?? ''), 500);
            q("UPDATE records SET status = 'Resolved', resolved_at = CURRENT_TIMESTAMP, resolution_note = ? WHERE id = ? AND status = 'Active'",
              'ss', $note === '' ? null : $note, $id);
        }
        header('Location: history.php');
        exit;
    }
    if (isset($f['reopen'])) {
        // Only resolved records can be reopened, and only while their student is still on the Students list.
        if ($id && $r && $r['status'] === 'Resolved') {
            q("UPDATE records r JOIN students s ON s.student_id = r.student_id
               SET r.status = 'Active', r.resolved_at = NULL, r.reopened_at = CURRENT_TIMESTAMP
               WHERE r.id = ? AND r.status = 'Resolved' AND s.removed_at IS NULL", 's', $id);
        }
        header('Location: records.php');
        exit;
    }
    $f['student_id'] = trim(explode(' - ', $f['student_id'] ?? '')[0]); // the box holds "ID - Name"; keep the ID
    if (!isset($f['void'])) {
        $student = q('SELECT removed_at FROM students WHERE student_id = ?', 's', $f['student_id'])->fetch_assoc();
        $typeOk = q('SELECT id FROM compliance_types WHERE id = ? AND (is_active = 1 OR id = ?)', 'ss', $f['type_id'] ?? '', $origType)->fetch_assoc();
        if (!$student || $student['removed_at']) {
            $formError = $student
                ? 'This student has been removed. Restore them from History before saving records for them.'
                : 'Choose a student who already exists in the Students list. If this is a new student, add them there first.';
            $r = array_merge(is_array($r) ? $r : [], $f);
        } elseif (!$typeOk) {
            $formError = 'Choose an active compliance type.';
            $r = array_merge(is_array($r) ? $r : [], $f);
        } else {
            checkEvidence($id);
        }
    }
    if (isset($f['void'])) {
        q("UPDATE records SET status = 'Voided', voided_at = CURRENT_TIMESTAMP WHERE id = ?", 's', $id);
        header('Location: history.php');
        exit;
    } elseif ($formError === '') {
        if ($id) {
            q('UPDATE records SET student_id = ?, type_id = ?, incident_date = ?, details = ?, reported_by = ? WHERE id = ?',
              'ssssss', $f['student_id'], $f['type_id'], $f['incident_date'], $f['details'], $f['reported_by'], $id);
        } else {
            q('INSERT INTO records (student_id, type_id, incident_date, details, reported_by) VALUES (?, ?, ?, ?, ?)',
              'sssss', $f['student_id'], $f['type_id'], $f['incident_date'], $f['details'], $f['reported_by']);
        }
        saveEvidence($id ?: $db->insert_id);
        header('Location: records.php');
        exit;
    }
}

// "2024-0003 - Jose Reyes" labels for the student box, keyed by student ID.
$labels = [];
foreach (q("SELECT student_id, CONCAT(first_name, ' ', last_name) name FROM students WHERE removed_at IS NULL ORDER BY last_name") as $s) {
    $labels[$s['student_id']] = $s['student_id'] . ' - ' . $s['name'];
}
$photos = $id ? evidenceFiles($id) : [];
$left = MAX_PHOTOS - count($photos); // how many more photos this record can take
include 'header.php';
?>
<h1><?= $id ? 'Edit Record' : 'Record Non-Compliance' ?></h1>
<p class="sub">Add a new student case.</p>
<?php if ($formError): ?><p class="form-error" role="alert"><?= e($formError) ?></p><?php endif; ?>
<?php if ($id && $r['status'] === 'Resolved'): ?>
  <p class="note spaced"><?= icon('info') ?><span><b>Resolved<?= $r['resolved_at'] ? ' on ' . d($r['resolved_at']) : '' ?>.</b>
    <?= $r['resolution_note'] ? 'Resolution note: ' . e($r['resolution_note']) : 'No resolution note was added.' ?> Use Reopen below if it needs more follow-up.</span></p>
<?php elseif ($id && $r['status'] === 'Voided'): ?>
  <p class="note spaced"><?= icon('info') ?><span><b>Voided<?= $r['voided_at'] ? ' on ' . d($r['voided_at']) : '' ?>.</b> Voided records are kept for reference and cannot be reopened. Add a corrected record separately if needed.</span></p>
<?php elseif ($id && !empty($r['reopened_at'])): ?>
  <p class="note spaced"><?= icon('info') ?><span><b>Reopened on <?= d($r['reopened_at']) ?>.</b>
    <?= $r['resolution_note'] ? 'Previous resolution note: ' . e($r['resolution_note']) : '' ?></span></p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card narrow">
  <label>Student *
    <input name="student_id" list="students" placeholder="Search by student ID or name" value="<?= e($labels[$r['student_id']] ?? $r['student_id']) ?>" required>
  </label>
  <!-- datalist = the browser's built-in search-as-you-type dropdown -->
  <datalist id="students">
    <?php foreach ($labels as $label): ?><option value="<?= e($label) ?>"></option><?php endforeach; ?>
  </datalist>

  <label>Compliance Type *
    <select name="type_id" id="type" required>
      <?php typeOptions($r['type_id']) ?>
    </select>
  </label>
  <label>Classification <span class="readonly" id="class"></span></label>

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

  <label>Specific Details <small class="muted">(optional)</small> <textarea name="details" rows="4" placeholder="Add anything that helps explain what happened."><?= e($r['details']) ?></textarea></label>

  <?php if ($left > 0): ?>
    <!-- The real file input sits invisibly over the box, so clicking and dragging files onto it both work. -->
    <label>Evidence photos <small class="muted">(optional)</small>
      <span class="dropzone">
        <input type="file" name="evidence[]" accept="image/jpeg,image/png,image/webp" multiple data-max="<?= $left ?>">
        <?= icon('upload') ?>
        <span><b>Click to upload photos</b> or drag and drop</span>
        <small>JPG, PNG or WEBP &middot; saved as WEBP &middot; up to <?= MAX_PHOTOS ?> photos &middot; 5 MB each</small>
      </span>
    </label>
    <p id="picked" class="picked"></p>
  <?php else: ?>
    <p class="sub">This record already has the maximum of <?= MAX_PHOTOS ?> photos.</p>
  <?php endif; ?>
  <?php if ($photos): ?>
    <p class="sub">Already attached:</p><div class="evidence-list"><?= evidenceHtml($photos) ?></div>
  <?php endif; ?>

  <hr>
  <button class="btn">Save Record</button>
  <a class="btn alt" href="records.php">Cancel</a>
  <?php if ($id && $r['status'] == 'Active'): ?>
    <button name="resolve" value="1" class="btn resolve" formnovalidate>Resolve</button>
    <button name="void" value="1" class="btn alt" formnovalidate>Void</button>
  <?php elseif ($id && $r['status'] == 'Resolved'): ?>
    <button name="reopen" value="1" class="btn resolve" formnovalidate>Reopen</button>
  <?php endif; ?>
</form>

<script>
// Shows the classification of the selected compliance type as the same pill used in the tables.
const type = document.getElementById('type');
function showClass() {
  const c = type.selectedOptions[0]?.dataset.class; // Minor, Intermediate or Major
  document.getElementById('class').innerHTML = c
    ? '<span class="badge ' + c.toLowerCase() + '"><i></i>' + c + '</span>'
    : '<span class="muted">Choose a compliance type to see its classification.</span>';
}
type.onchange = showClass;
showClass();

// Converts selected photos to WebP in the browser before the form is submitted.
const photos = document.querySelector('input[name="evidence[]"]');
const recordForm = photos?.form;
if (photos && recordForm) {
  const toWebp = file => new Promise((resolve, reject) => {
    const image = new Image();
    const url = URL.createObjectURL(file);
    image.onload = () => {
      const canvas = document.createElement('canvas');
      canvas.width = image.naturalWidth;
      canvas.height = image.naturalHeight;
      canvas.getContext('2d').drawImage(image, 0, 0);
      URL.revokeObjectURL(url);
      canvas.toBlob(blob => {
        if (!blob) return reject(new Error('WebP conversion is not supported by this browser.'));
        if (blob.size > 5 * 1024 * 1024) return reject(new Error(file.name + ' is still over 5 MB after conversion. Choose a smaller photo.'));
        resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp' }));
      }, 'image/webp', 0.82);
    };
    image.onerror = () => { URL.revokeObjectURL(url); reject(new Error(file.name + ' is not a readable image.')); };
    image.src = url;
  });

  photos.onchange = () => {
    const files = [...photos.files];
    if (files.length > photos.dataset.max || files.some(f => f.size > 5 * 1024 * 1024)) {
      alert('You can add up to ' + photos.dataset.max + ' more photos, 5 MB each.');
      photos.value = '';
    }
    document.getElementById('picked').textContent = [...photos.files].map(f => f.name).join(', ');
  };

  recordForm.addEventListener('submit', async event => {
    const files = [...photos.files];
    if (!files.length || files.every(file => file.type === 'image/webp')) return;
    event.preventDefault();
    const submit = event.submitter;
    if (submit) submit.disabled = true;
    try {
      const converted = await Promise.all(files.map(toWebp));
      const transfer = new DataTransfer();
      converted.forEach(file => transfer.items.add(file));
      photos.files = transfer.files;
      if (submit) submit.disabled = false;
      recordForm.requestSubmit(submit || undefined);
    } catch (error) {
      alert(error.message || 'Could not convert the photos to WebP.');
      if (submit) submit.disabled = false;
    }
  });
}
</script>

<?php include 'footer.php'; ?>
