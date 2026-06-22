<?php
/* Shared admin top + sidebar. Set $PAGE before including. */
require_once __DIR__ . '/../../config/config.php';
require_login();
$PAGE = $PAGE ?? '';
$current = basename($_SERVER['SCRIPT_NAME']);
function navlink($file, $label, $current) {
    $active = $current === $file ? ' class="active"' : '';
    echo '<a href="' . $file . '"' . $active . '>' . e($label) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin · <?= e($PAGE) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar__brand">
      <span class="sidebar__flame"></span>
      <span>Memorial<br>Admin</span>
    </div>
    <nav class="sidebar__nav">
      <?php
        navlink('dashboard.php', 'Overview', $current);
        navlink('settings.php',  'Profile & Story', $current);
        navlink('timeline.php',  'Life Timeline', $current);
        navlink('gallery.php',   'Photo Gallery', $current);
        navlink('tributes.php',  'Tributes', $current);
        navlink('donations.php', 'Donations', $current);
      ?>
      <div class="sidebar__sep"></div>
      <a href="../index.php" target="_blank">View Site ↗</a>
      <a href="logout.php" class="sidebar__logout">Sign Out</a>
    </nav>
  </aside>
  <main class="main">
    <header class="topbar">
      <h1><?= e($PAGE) ?></h1>
      <span class="topbar__user">Hello, <?= e($_SESSION['admin_name'] ?? 'Admin') ?></span>
    </header>
    <div class="content">
