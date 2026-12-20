<?php
// XAMPP MySQL runs on port 3307; change the user/password if yours differ.
$db = new mysqli('127.0.0.1', 'root', '', 'student_compliance', 3307);

// Placeholder lists for the dropdowns: edit to match your school.
$courses = [
    'BSIT' => 'BSIT - Information Technology',
    'BSBA' => 'BSBA - Business Administration',
    'BSEd' => 'BSEd - Secondary Education',
    'BEEd' => 'BEEd - Elementary Education',
];
$blocks = [1 => 1, 2 => 2, 3 => 3];
$reporters = array_combine(['Rules Committee', 'SAO'], ['Rules Committee', 'SAO']);
$years = [1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th'];

const PER_PAGE = 6;
const EVIDENCE_TYPES = ['webp'];
const MAX_PHOTOS = 5;               // per record
const MAX_PHOTO_BYTES = 5 * 1024 * 1024; // 5 MB each
const REPEAT_THRESHOLD = 2;           // a student with this many active records counts as a repeat offender
const FULL_NAME = "CONCAT(last_name, ', ', first_name, IF(middle_name <> '', CONCAT(' ', LEFT(middle_name, 1), '.'), ''))";

// Runs a prepared statement so typed text is never run as SQL.
function q($sql, $types = '', ...$params) {
    global $db;
    $stmt = $db->prepare($sql);
    if ($types) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result(); // false for INSERT/UPDATE, which is fine
}

// Escapes text so it can't run as HTML/JS.
function e($text) { return htmlspecialchars($text ?? ''); }

// Cuts text to at most $max characters (works with accents and emoji, and needs no extra PHP extension).
function clip($text, $max) { return preg_match('/^.{0,' . (int)$max . '}/us', (string)$text, $m) ? $m[0] : ''; }

function d($date) { return date('M d, Y', strtotime($date)); }

function opts($list, $selected = '') {
    foreach ($list as $value => $label) {
        $sel = (string)$value === (string)$selected ? ' selected' : '';
        echo '<option value="' . e($value) . '"' . $sel . '>' . e($label) . '</option>';
    }
}

// Adds a filter from the URL (?key=value) to the query being built, if it was filled in.
function addFilter($key, $condition, $count = 1, $like = false) {
    global $where, $types, $params;
    $value = $_GET[$key] ?? '';
    if ($value === '') return;
    $where[] = $condition;
    for ($i = 0; $i < $count; $i++) {
        $types .= 's';
        $params[] = $like ? "%$value%" : $value;
    }
}

// Stops with a message (before anything is saved) if the chosen photos aren't allowed.
// (Only image types are accepted so nobody can upload a script to the server.)
function checkEvidence($recordId = '') {
    $upload = $_FILES['evidence'] ?? null;
    $names = $upload['name'] ?? [];
    $chosen = array_filter($names, fn($name) => $name !== ''); // an empty field is valid
    if (!$chosen) return;
    $stop = fn($message) => exit(e($message) . ' <a href="javascript:history.back()">Go back</a>');

    $already = $recordId ? count(evidenceFiles($recordId)) : 0;
    if (count($chosen) + $already > MAX_PHOTOS) $stop('A record can have up to ' . MAX_PHOTOS . ' photos.');

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($chosen as $i => $name) {
        $path = $upload['tmp_name'][$i] ?? '';
        $mime = $path && is_file($path) ? $finfo->file($path) : false;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (($upload['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !in_array($ext, EVIDENCE_TYPES, true)
            || $mime !== 'image/webp'
            || ($upload['size'][$i] ?? PHP_INT_MAX) > MAX_PHOTO_BYTES) {
            $stop('"' . $name . '" could not be uploaded. Choose a JPG, PNG or WEBP photo up to 5 MB.');
        }
    }
}

// Saves the chosen photos in the uploads folder and links them to the record.
function saveEvidence($recordId) {
    $upload = $_FILES['evidence'] ?? null;
    if (!$upload || empty($upload['name'])) return;
    if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0755, true);
    foreach ($upload['name'] as $i => $name) {
        if ($name === '') continue;
        // The browser converts selected photos to WebP before the form is submitted.
        $saved = bin2hex(random_bytes(8)) . '.webp';
        if (!move_uploaded_file($upload['tmp_name'][$i], __DIR__ . '/uploads/' . $saved)) {
            exit('A photo could not be saved. Please try again. <a href="javascript:history.back()">Go back</a>');
        }
        q('INSERT INTO evidence (record_id, original_name, saved_name) VALUES (?, ?, ?)', 'sss', $recordId, $name, $saved);
    }
}

function evidenceFiles($recordId) {
    return q('SELECT * FROM evidence WHERE record_id = ? ORDER BY id', 's', $recordId)->fetch_all(MYSQLI_ASSOC);
}

// Small clickable previews of a record's photos.
function evidenceHtml($files) {
    $out = '';
    foreach ($files as $f) {
        $url = e('uploads/' . $f['saved_name']);
        $out .= '<a class="evidence" href="' . $url . '" target="_blank"><img src="' . $url . '" alt="">' . e($f['original_name']) . '</a>';
    }
    return $out;
}

// Prints the compliance types as <option>s grouped under Minor / Intermediate / Major.
// Archived types are hidden unless $includeArchived is true (filters) or one is already selected (editing an old record).
function typeOptions($selected = '', $includeArchived = false) {
    $group = '';
    $sql = "SELECT * FROM compliance_types" . ($includeArchived ? '' : ' WHERE is_active = 1 OR id = ?')
         . " ORDER BY FIELD(classification, 'Minor', 'Intermediate', 'Major'), name";
    $types = $includeArchived ? q($sql) : q($sql, 'i', (int)$selected);
    foreach ($types as $t) {
        if ($t['classification'] != $group) {
            if ($group) echo '</optgroup>';
            $group = $t['classification'];
            echo '<optgroup label="' . e($group) . '">';
        }
        echo '<option value="' . $t['id'] . '" data-class="' . $t['classification'] . '"'
            . ($t['id'] == $selected ? ' selected' : '') . '>' . e($t['name']) . ($t['is_active'] ? '' : ' (archived)') . '</option>';
    }
    if ($group) echo '</optgroup>';
}

function pager($total) {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $last = max(1, (int)ceil($total / PER_PAGE));
    $link = fn($n, $text) => '<a href="' . e('?' . http_build_query(array_merge($_GET, ['page' => $n]))) . '"'
        . ($n == $page && is_numeric($text) ? ' class="on"' : '') . '>' . $text . '</a>';
    $out = $link(max(1, $page - 1), 'Prev');
    for ($i = 1; $i <= $last; $i++) $out .= $link($i, $i);
    return $out . $link(min($last, $page + 1), 'Next');
}

function showing($total, $label) {
    if (!$total) return "No " . $label . " yet.";
    $page = max(1, (int)($_GET['page'] ?? 1));
    $from = ($page - 1) * PER_PAGE + 1;
    return "Showing " . $from . "–" . min($total, $page * PER_PAGE) . " of $total $label";
}

// Inline SVG icons (so no icon library is needed).
function icon($name) {
    $paths = [
        'cap' => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'menu' => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'alert' => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
        'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'chev-right' => '<polyline points="9 18 15 12 9 6"/>',
        'chev-left' => '<polyline points="15 18 9 12 15 6"/>',
        'tag' => '<path d="M20.59 13.41l-7.18 7.18a2 2 0 0 1-2.82 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}
