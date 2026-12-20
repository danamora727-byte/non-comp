<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Compliance System</title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
<nav id="primary-nav">
  <div class="brand">
    <img class="logo" src="GLC-LOGO-HIGH-RES.png" alt="Golden Link College logo">
    <span class="label">Student Compliance System</span>
    <button type="button" class="menu" id="menu" aria-label="Collapse sidebar" aria-expanded="true" aria-controls="primary-nav"><?= icon('menu') ?></button>
  </div>
  <a href="index.php" class="<?= $active == 'dashboard' ? 'on' : '' ?>"><?= icon('grid') ?><span class="label">Dashboard</span></a>
  <a href="students.php" class="<?= $active == 'students' ? 'on' : '' ?>"><?= icon('users') ?><span class="label">Students</span></a>
  <a href="records.php" class="<?= $active == 'records' ? 'on' : '' ?>"><?= icon('clipboard') ?><span class="label">Compliance Records</span></a>
  <a href="history.php" class="<?= $active == 'history' ? 'on' : '' ?>"><?= icon('history') ?><span class="label">History</span></a>
  <a href="types.php" class="<?= $active == 'types' ? 'on' : '' ?>"><?= icon('tag') ?><span class="label">Compliance Types</span></a>
</nav>
<main>
