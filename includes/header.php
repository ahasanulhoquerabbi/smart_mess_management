<?php
/**
 * Common Header Include
 * Smart House & Mess Management System
 */

use App\Helpers\AuthHelper;
use App\Helpers\Security;

AuthHelper::initSession();

$pageTitle = $pageTitle ?? 'স্মার্ট হাউস & মেস ম্যানেজমেন্ট';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="a3daea7f5d0ff5c3f98df770cc6cee28e02d0be4" content="a3daea7f5d0ff5c3f98df770cc6cee28e02d0be4" />
    <title><?php echo Security::sanitize($pageTitle); ?> - স্মার্ট মেস সিস্টেম</title>

    <!-- CSS Assets -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/custom.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/dark-mode.css">
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="app-wrapper">
