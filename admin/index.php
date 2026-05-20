<?php
/**
 * Poké Café - Admin Dashboard Panel
 * Upgraded to show real-time order statistics, revenue, and link to the Trainer Orders Queue.
 * Beautifully documented for ease of review.
 */

// 1. Establish PHP Session Security Middleware
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Access control: Only allow logged-in administrators
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login/login.php");
    exit;
}

// Include database connection
include_once '../config/koneksi.php';

// Fetch KPIs dynamically from database
$total_products = 0;
$total_trainers = 0;
$active_orders = 0;
$total_revenue = 0;

if (isset($conn) && $conn) {
    // 1. Total products
    $res_prod = @mysqli_query($conn, "SELECT COUNT(*) as total FROM `products`");
    $row_prod = $res_prod ? mysqli_fetch_assoc($res_prod) : ['total' => 0];
    $total_products = $row_prod['total'];
    
    // 2. Total registered trainers (excluding admins)
    $res_trainers = @mysqli_query($conn, "SELECT COUNT(*) as total FROM `users` WHERE `role` = 'pelanggan'");
    $row_trainers = $res_trainers ? mysqli_fetch_assoc($res_trainers) : ['total' => 0];
    $total_trainers = $row_trainers['total'];
    
    // 3. Count of active orders (Pending, Preparing, Out for Delivery)
    $res_active = @mysqli_query($conn, "SELECT COUNT(*) as total FROM `orders` WHERE `status` != 'Completed'");
    $row_active = $res_active ? mysqli_fetch_assoc($res_active) : ['total' => 0];
    $active_orders = $row_active['total'];
    
    // 4. Sum of total revenue from Paid orders
    $res_rev = @mysqli_query($conn, "SELECT SUM(`total_price`) as total FROM `orders` WHERE `payment_status` = 'Paid'");
    $row_rev = $res_rev ? mysqli_fetch_assoc($res_rev) : ['total' => 0];
    $total_revenue = $row_rev['total'] ? floatval($row_rev['total']) : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poké Café - Staff Dashboard</title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 280px;
            background-color: var(--bg-pastel-yellow);
            border-right: var(--border-thick);
            padding: 2rem 1.5rem;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .sidebar-brand {
            font-family: var(--font-title);
            font-size: 1.4rem;
            color: var(--color-brown-dark);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2.5rem;
            text-decoration: none;
        }
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .sidebar-link {
            font-family: var(--font-title);
            font-weight: 600;
            color: var(--color-brown-dark);
            text-decoration: none;
            padding: 0.8rem 1.2rem;
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: var(--transition-bounce);
            border: 2px solid transparent;
        }
        .sidebar-link:hover, .sidebar-link.active {
            background-color: var(--bg-light-yellow);
            border: var(--border-thin);
            transform: translateY(-2px);
            color: var(--color-brown-dark);
        }
        .main-content {
            flex-grow: 1;
            padding: 2.5rem;
            background-color: var(--bg-cream);
            overflow-y: auto;
        }
        .kpi-card {
            border: var(--border-thick);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: 4px 4px 0px var(--color-brown-dark);
            transition: var(--transition-bounce);
            height: 100%;
        }
        .kpi-card:hover {
            transform: translate(-3px, -3px);
            box-shadow: 6px 6px 0px var(--color-brown-dark);
        }
        .kpi-val {
            font-family: var(--font-title);
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--color-brown-dark);
            margin: 0.5rem 0;
        }
        .kpi-title {
            font-family: var(--font-body);
            font-weight: 600;
            color: #6C5B50;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .staff-board {
            background-color: var(--bg-light-yellow);
            border: var(--border-thick);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-flat);
        }
        
        /* Responsive tweaks */
        @media (max-width: 991.98px) {
            .admin-layout {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: var(--border-thick);
                padding: 1.5rem;
            }
            .sidebar-brand {
                margin-bottom: 1.5rem;
            }
            .sidebar-menu {
                flex-direction: row;
                flex-wrap: wrap;
            }
            .main-content {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>

    <div class="admin-layout">
        
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <a href="../index.php" class="sidebar-brand">
                <svg width="35" height="35" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                    <path d="M 68,35 A 15,15 0 0,1 68,65" fill="none" stroke="#3C2C20" stroke-width="8" stroke-linecap="round"/>
                    <rect x="12" y="22" width="56" height="56" rx="16" fill="#FFE277" stroke="#3C2C20" stroke-width="6"/>
                    <path d="M 15,50 A 25,25 0 0,1 65,50 Z" fill="#FFC4C4" stroke="#3C2C20" stroke-width="4"/>
                    <path d="M 15,50 A 25,25 0 0,0 65,50 Z" fill="#FFFDF9" stroke="#3C2C20" stroke-width="4"/>
                    <line x1="12" y1="50" x2="68" y2="50" stroke="#3C2C20" stroke-width="6"/>
                    <circle cx="40" cy="50" r="10" fill="#FFFDF9" stroke="#3C2C20" stroke-width="4"/>
                    <circle cx="40" cy="50" r="4" fill="#3C2C20"/>
                </svg>
                <span>Poké Café Staff</span>
            </a>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="index.php" class="sidebar-link active">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="orders.php" class="sidebar-link" id="btn-manage-orders">
                        <i class="bi bi-receipt-cutoff"></i> Trainer Orders
                    </a>
                </li>
                <li>
                    <a href="../produk/index.php" class="sidebar-link" id="btn-manage-menu">
                        <i class="bi bi-egg-fried"></i> Manage Menu
                    </a>
                </li>
                <li>
                    <a href="users.php" class="sidebar-link" id="btn-manage-users">
                        <i class="bi bi-people-fill"></i> Manage Users
                    </a>
                </li>
                <li>
                    <a href="../index.php" class="sidebar-link">
                        <i class="bi bi-shop"></i> View Website
                    </a>
                </li>
                <li class="mt-lg-auto">
                    <a href="../login/logout.php" class="sidebar-link text-danger">
                        <i class="bi bi-box-arrow-left"></i> Logout Staff
                    </a>
                </li>
            </ul>
        </aside>
        
        <!-- MAIN CONTENT PANEL -->
        <main class="main-content">
            
            <!-- Welcome Header -->
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4 gap-3">
                <div>
                    <span class="hero-subtitle">Staff Member: <?php echo htmlspecialchars($_SESSION['username']); ?> 🐾</span>
                    <h1 class="display-6 fw-bold mt-1">Management Desk</h1>
                </div>
                <div class="bg-light-yellow px-3 py-2 border border-2 border-dark rounded d-flex align-items-center gap-2" style="box-shadow: 2px 2px 0 var(--color-brown-dark);">
                    <span class="pulse-indicator"></span>
                    <small class="fw-bold" style="font-family: var(--font-title);"><i class="bi bi-calendar3 text-warning"></i> 2026 Shift Active</small>
                </div>
            </div>
            
            <!-- KPI Cards Grid (Upgraded to 4 neat KPI sections) -->
            <div class="row g-4 mb-5">
                <!-- KPI 1: Active Orders Queue -->
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card" style="background-color: var(--color-pastel-pink);">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="kpi-title">Active Orders</span>
                            <i class="bi bi-bell-fill fs-3 text-danger"></i>
                        </div>
                        <div class="kpi-val"><?php echo $active_orders; ?></div>
                        <small class="text-muted fw-semibold">
                            <a href="orders.php" class="text-dark text-decoration-underline small">Open Order Queue <i class="bi bi-arrow-right-short"></i></a>
                        </small>
                    </div>
                </div>

                <!-- KPI 2: Total Café Revenue -->
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card" style="background-color: var(--color-pastel-green);">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="kpi-title">Total Revenue</span>
                            <i class="bi bi-cash-coin fs-3 text-success"></i>
                        </div>
                        <div class="kpi-val" style="font-size: 1.7rem; margin: 0.85rem 0;">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
                        <small class="text-muted"><i class="bi bi-shield-check text-success"></i> Verified gold slips</small>
                    </div>
                </div>

                <!-- KPI 3: Products Active count -->
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card" style="background-color: var(--color-pastel-blue);">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="kpi-title">Menu Catalog</span>
                            <i class="bi bi-cup-hot fs-3 text-primary"></i>
                        </div>
                        <div class="kpi-val"><?php echo $total_products; ?></div>
                        <small class="text-muted"><i class="bi bi-check2-circle text-success"></i> Items active on web</small>
                    </div>
                </div>
                
                <!-- KPI 4: Users count -->
                <div class="col-sm-6 col-xl-3">
                    <div class="kpi-card" style="background-color: var(--bg-pastel-yellow);">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="kpi-title">Trainers</span>
                            <i class="bi bi-people fs-3 text-warning"></i>
                        </div>
                        <div class="kpi-val"><?php echo $total_trainers; ?></div>
                        <small class="text-muted"><i class="bi bi-lightning-fill text-warning"></i> Registered trainers</small>
                    </div>
                </div>
            </div>
            
            <!-- Staff Board Section -->
            <div class="staff-board border border-3 border-dark">
                <h3 class="fw-bold mb-3" style="font-family: var(--font-title);"><i class="bi bi-pin-angle-fill text-danger me-1"></i> Shift Notice Board</h3>
                <hr style="border-top: 2px dashed var(--color-cream-dark);">
                <div class="d-flex flex-column gap-3 mt-3">
                    <div class="d-flex align-items-start gap-3 p-3 bg-white rounded border border-2 border-dark">
                        <i class="bi bi-receipt-cutoff fs-3 text-danger"></i>
                        <div>
                            <h5 class="fw-bold mb-1" style="font-family: var(--font-title);">New Order Dispatcher!</h5>
                            <p class="mb-0 text-muted small">
                                We just deployed the visual Poké-Orders pipeline! When a Trainer orders, it is logged immediately. Head over to the <a href="orders.php" class="fw-bold text-dark text-decoration-underline">Manage Orders</a> tab to check the queue and update status from "Preparing by Pikachu" to "Completed"!
                            </p>
                        </div>
                    </div>
                    <div class="d-flex align-items-start gap-3 p-3 bg-white rounded border border-2 border-dark">
                        <i class="bi bi-chat-left-heart-fill fs-3 text-warning"></i>
                        <div>
                            <h5 class="fw-bold mb-1" style="font-family: var(--font-title);">Keep the Cafe Warm!</h5>
                            <p class="mb-0 text-muted small">
                                Ensure Pikachu has clean cocoa powder for stencils. Remember to wipe down the espresso steam nozzle after every Eevee caramel drink!
                            </p>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- Bootstrap 5 Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Poké Café JS -->
    <script src="../assets/js/script.js"></script>
</body>
</html>
