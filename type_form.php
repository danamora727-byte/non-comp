<?php
// Handles both "Add Compliance Type" (no ?id) and "Edit Compliance Type" (?id=...).
require 'db.php';
$active = 'types';
$id = (int)($_GET['id'] ?? 0);
$t = $id ? q('SELECT t.*, (SELECT COUNT(*) FROM records r WHERE r.type_id = t.id) total FROM compliance_types t WHERE t.id = ?', 'i', $id)->fetch_assoc() : [];
if ($id && !$t) { header('Location: types.php'); exit; }
$levels = ['Minor' => 'Minor', 'Intermediate' => 'Intermediate', 'Major' => 'Major'];
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = preg_replace('/\s+/', ' ', trim($_POST['name'] ?? ''));
    $class = $_POST['classification'] ?? '';
    if ($name === '' || clip($name, 100) !== $name) {
        $formError = 'Enter a name of up to 100 characters.';
    } elseif (!isset($levels[$class])) {
        $formError = 'Choose a classification.';
    } elseif (q('SELECT id FROM compliance_types WHERE name = ? AND id <> ?', 'si', $name, $id)->fetch_assoc()) {
        $formError = 'A compliance type with this name already exists.';
    } else {
        if ($id) {
            q('UPDATE compliance_types SET name = ?, classification = ? WHERE id = ?', 'ssi', $name, $class, $id);
        } else {
            q('INSERT INTO compliance_types (name, classification) VALUES (?, ?)', 'ss', $name, $class);
        }
        header('Location: types.php');
        exit;
    }
    $t = array_merge($t, ['name' => $name, 'classification' => $class]); // keep what was typed
}

include 'header.php';
?>
<a class="back" href="types.php"><?= icon('chev-left') ?>Back to Compliance Types</a>
<h1><?= $id ? 'Edit Compliance Type' : 'Add Compliance Type' ?></h1>
<p class="sub">Fill in the details below. Fields marked with * are required.</p>
<?php if ($formError): ?><p class="form-error" role="alert"><?= e($formError) ?></p><?php endif; ?>
<?php if ($id && $t['total']): ?>
  <p class="note spaced"><?= icon('info') ?><span><b><?= (int)$t['total'] ?> existing record<?= $t['total'] == 1 ? ' uses' : 's use' ?> this type.</b> Changing its name or classification also changes how those records appear everywhere, including History.</span></p>
<?php endif; ?>

<form method="post" class="card narrow">
  <label>Name * <input name="name" maxlength="100" placeholder="e.g. Smoking on Campus" value="<?= e($t['name'] ?? '') ?>" required></label>
  <label>Classification * <select name="classification" required><?php opts($levels, $t['classification'] ?? '') ?></select></label>
  <hr>
  <button class="btn">Save Compliance Type</button>
  <a class="btn alt" href="types.php">Cancel</a>
</form>
<?php include 'footer.php'; ?>
