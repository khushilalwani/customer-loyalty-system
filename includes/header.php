<?php
$isAdmin=$panel==='admin';
$nav=$isAdmin
 ? [['Overview','dashboard','dashboard.php'],['Products','products','products.php'],['Batches','batches','batches.php'],['QR codes','codes','codes.php'],['Customers','customers','customers.php'],['Rewards','rewards','rewards.php'],['Campaigns','campaigns','campaigns.php'],['Redemptions','redemptions','redemptions.php'],['Reports','reports','reports.php'],['Audit logs','audit','audit.php']]
 : [['Overview','dashboard','dashboard.php'],['Scan product','scan','scan.php'],['My points','points','points.php'],['Rewards','rewards','rewards.php'],['Redemptions','redemptions','redemptions.php'],['My profile','profile','profile.php']];
$displayName=$isAdmin?($_SESSION['admin_name']??'Administrator'):($_SESSION['user_name']??'Customer');
?>
<div class="shell"><aside class="sidebar" id="sidebar">
<a class="brand" href="dashboard.php"><span class="brand-icon"><i class="bi bi-stars"></i></span><span>LOYALTY<small><?= $isAdmin?'CONTROL CENTER':'REWARDS CLUB' ?></small></span></a>
<nav><?php foreach($nav as $n): ?><a class="nav-link <?= $active===$n[1]?'active':'' ?>" href="<?= e($n[2]) ?>"><i class="bi bi-circle"></i><?= e($n[0]) ?></a><?php endforeach; ?></nav>
<div class="mt-auto border-top border-secondary pt-3"><div class="d-flex align-items-center gap-2 p-2"><div class="avatar"><?= e(strtoupper(substr($displayName,0,2))) ?></div><div><b class="d-block small"><?= e($displayName) ?></b><small class="muted"><?= $isAdmin?'Administrator':'Customer account' ?></small></div></div>
<a class="nav-link" href="<?= $isAdmin?'logout.php':'../logout.php' ?>"><i class="bi bi-box-arrow-right"></i>Sign out</a></div></aside>
<div class="main"><header class="topbar"><div class="d-flex align-items-center gap-3"><button class="btn btn-outline-light mobile-toggle" id="menuToggle"><i class="bi bi-list"></i></button><div><h1><?= e($pageTitle) ?></h1><div class="crumb"><?= $isAdmin?'Admin':'Customer' ?> / <?= e($pageTitle) ?></div></div></div><div class="avatar" style="width:32px;height:32px"><?= e(strtoupper(substr($displayName,0,2))) ?></div></header><main class="content">
