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

// Prints the compliance types as <option>s grouped under Minor / Intermediate / Major.
function typeOptions($selected = '') {
    $group = '';
    foreach (q("SELECT * FROM compliance_types ORDER BY FIELD(classification, 'Minor', 'Intermediate', 'Major'), name") as $t) {
        if ($t['classification'] != $group) {
            if ($group) echo '</optgroup>';
            $group = $t['classification'];
            echo '<optgroup label="' . e($group) . '">';
        }
        echo '<option value="' . $t['id'] . '" data-class="' . $t['classification'] . '"'
            . ($t['id'] == $selected ? ' selected' : '') . '>' . e($t['name']) . '</option>';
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
        'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'chev-right' => '<polyline points="9 18 15 12 9 6"/>',
        'chev-left' => '<polyline points="15 18 9 12 15 6"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}

