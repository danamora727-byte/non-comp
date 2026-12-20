<?php
// Removes a student from the Students list (they are kept, with their records, and shown in History)
// or restores a removed student from History. Nothing is ever deleted from the database.
require 'db.php';
$id = $_GET['id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== '') {
    if (isset($_POST['remove_student'])) {
        $reason = clip(trim($_POST['removal_reason'] ?? ''), 500);
        q('UPDATE students SET removed_at = CURRENT_TIMESTAMP, removal_reason = ? WHERE student_id = ? AND removed_at IS NULL',
          'ss', $reason === '' ? null : $reason, $id);
        header('Location: history.php');
        exit;
    }
    if (isset($_POST['restore_student'])) {
        q('UPDATE students SET removed_at = NULL, removal_reason = NULL WHERE student_id = ? AND removed_at IS NOT NULL', 's', $id);
        header('Location: student.php?id=' . urlencode($id));
        exit;
    }
}
header('Location: students.php');
