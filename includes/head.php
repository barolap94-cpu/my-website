<?php
// includes/head.php  — outputs <html><head>...<body class> + animated bubbles
$theme      = getTheme();
$themeClass = $theme === 'dark' ? 'dark-mode' : '';
$isCustomer = isLoggedIn() && isCustomer();
$cc         = cartCount();
$cur        = basename($_SERVER['PHP_SELF']);
$toggle     = (str_starts_with($cur,'admin') ? '../' : '') . 'toggle_theme.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= clean($pageTitle ?? 'ChimeWorks Creamery') ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= str_starts_with($cur,'admin') ? '../' : '' ?>css/style.css">
</head>
<body class="<?= $themeClass ?>">
<div class="bg-bubbles" aria-hidden="true"><?php for($i=0;$i<12;$i++) echo '<span></span>'; ?></div>
