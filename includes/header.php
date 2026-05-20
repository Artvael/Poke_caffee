<?php
/**
 * Poké Café - Reusable Header Component
 * Modular and highly documented for clear school review and easy color/styling edits.
 */

// 1. Establish PHP Session Security Middleware
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Compute Relative Paths for Subdirectories (Self-Healing Directory Router)
// $dir_level = 0 (root pages like index.php, orders.php)
// $dir_level = 1 (subfolder pages like admin/index.php, login/login.php)
$dir_level = isset($dir_level) ? $dir_level : 0;
$prefix = str_repeat('../', $dir_level);

// 3. Connect to Database Automatically
include_once $prefix . 'config/koneksi.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Welcome to Poké Café! Enjoy custom-themed coffees, pastries, and treats brewed with Pokémon magic in the heart of Pallet Town.">
    <title>Poké Café - Cozy Kanto Retreat</title>
    
    <!-- Bootstrap 5 CSS (Premium Cozy layout engine) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons (Visual badges & details) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Custom Cozy CSS Stylesheet -->
    <link rel="stylesheet" href="<?php echo $prefix; ?>assets/css/style.css">
    
    <!-- 
      🎨 QUICK EDIT GUIDE FOR TEACHERS / STUDENTS:
      --------------------------------------------------------------------
      To change colors, background grids, fonts, or styling metrics:
      Go directly to 'assets/css/style.css' and modify the :root variables
      defined right at the top of the file!
      --------------------------------------------------------------------
    -->
</head>
<body>

    <!-- ========================================================= -->
    <!-- FIXED TOP NAVBAR SECTION                                  -->
    <!-- ========================================================= -->
    <nav class="navbar navbar-expand-lg navbar-cozy sticky-top shadow-sm">
        <div class="container">
            <!-- Brand Logo with animated rotation -->
            <a class="navbar-brand navbar-brand-cozy" href="<?php echo $prefix; ?>index.php" id="nav-logo">
                <!-- Check if the logo exists locally on disk -->
                <?php if (file_exists($prefix . 'assets/images/logo.png')): ?>
                    <img src="<?php echo $prefix; ?>assets/images/logo.png" alt="Poké Café Logo" width="40" height="40" class="d-inline-block align-text-top me-2" style="border-radius: 8px; border: 2px solid var(--color-brown-dark);">
                <?php else: ?>
                    <!-- Elegant SVG fallback in case logo image is missing -->
                    <svg width="40" height="40" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" class="d-inline-block align-text-top me-1">
                        <path d="M 68,35 A 15,15 0 0,1 68,65" fill="none" stroke="#3C2C20" stroke-width="8" stroke-linecap="round"/>
                        <rect x="12" y="22" width="56" height="56" rx="16" fill="#FFE277" stroke="#3C2C20" stroke-width="6"/>
                        <path d="M 15,50 A 25,25 0 0,1 65,50 Z" fill="#FFC4C4" stroke="#3C2C20" stroke-width="4"/>
                        <path d="M 15,50 A 25,25 0 0,0 65,50 Z" fill="#FFFDF9" stroke="#3C2C20" stroke-width="4"/>
                        <line x1="12" y1="50" x2="68" y2="50" stroke="#3C2C20" stroke-width="6"/>
                        <circle cx="40" cy="50" r="10" fill="#FFFDF9" stroke="#3C2C20" stroke-width="4"/>
                        <circle cx="40" cy="50" r="4" fill="#3C2C20"/>
                    </svg>
                <?php endif; ?>
                <span>Poké Café</span>
            </a>
            
            <!-- Mobile Menu Toggle Button -->
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <li class="nav-item">
                        <a class="nav-link nav-link-cozy <?php echo ($dir_level === 0 && basename($_SERVER['PHP_SELF']) === 'index.php') ? 'active' : ''; ?>" href="<?php echo $prefix; ?>index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-cozy" href="<?php echo $prefix; ?>index.php#menu">Menu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-cozy" href="<?php echo $prefix; ?>index.php#about">About</a>
                    </li>
                    
                    <!-- DYNAMIC USER SESSIONS & PERMISSIONS MIDDLEWARE -->
                    <?php if (isset($_SESSION['username'])): ?>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <!-- Admin specific layout links -->
                            <li class="nav-item">
                                <a class="nav-link nav-link-cozy bg-warning text-dark border border-dark rounded fw-bold px-3 py-2" href="<?php echo $prefix; ?>admin/index.php" id="nav-admin" style="box-shadow: 2px 2px 0 var(--color-brown-dark);">
                                    <i class="bi bi-shield-lock-fill me-1"></i> Admin Panel
                                </a>
                            </li>
                        <?php else: ?>
                            <!-- Customer specific layout links -->
                            <li class="nav-item">
                                <a class="nav-link nav-link-cozy <?php echo (basename($_SERVER['PHP_SELF']) === 'orders.php') ? 'active' : ''; ?>" href="<?php echo $prefix; ?>orders.php" id="nav-orders">
                                    <i class="bi bi-receipt-cutoff me-1"></i> My Orders
                                </a>
                            </li>
                            <li class="nav-item ms-lg-2">
                                <span class="nav-link text-dark fw-bold" style="font-family: var(--font-title);">
                                    <i class="bi bi-person-fill text-warning me-1"></i> Hi, <?php echo htmlspecialchars($_SESSION['username']); ?>!
                                </span>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Logout Button -->
                        <li class="nav-item ms-lg-2">
                            <a class="btn btn-outline-dark border-2 font-weight-bold" href="<?php echo $prefix; ?>login/logout.php" style="border-radius: var(--radius-sm); font-family: var(--font-title); transition: var(--transition-bounce);">
                                <i class="bi bi-box-arrow-right me-1"></i> Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <!-- Guest State: Show Login link -->
                        <li class="nav-item">
                            <a class="btn btn-outline-dark border-2 font-weight-bold px-4 py-2" href="<?php echo $prefix; ?>login/login.php" style="border-radius: var(--radius-sm); font-family: var(--font-title); background-color: var(--color-primary); box-shadow: 3px 3px 0px var(--color-brown-dark); transition: var(--transition-bounce);">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Login
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <!-- ========================================================= -->
    <!-- MAIN CONTAINER BODY WRAPPER                               -->
    <!-- ========================================================= -->
