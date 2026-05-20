<?php
/**
 * Poké Café - Admin Trainer Orders Desk
 * Allows staff members to check order contents, mark payments as Paid, and advance the step-by-step progress.
 * Highly secure (admin middleware), documented, and styled.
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

// 2. Handle order state transitions via POST submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);
    $action = $_POST['action'];
    
    if ($action === 'mark_paid') {
        // Mark as paid and advance status to Preparing
        mysqli_query($conn, "UPDATE `orders` SET `payment_status` = 'Paid', `status` = 'Preparing' WHERE `id` = $order_id");
    } else if ($action === 'start_preparing') {
        mysqli_query($conn, "UPDATE `orders` SET `status` = 'Preparing' WHERE `id` = $order_id");
    } else if ($action === 'ship_order') {
        mysqli_query($conn, "UPDATE `orders` SET `status` = 'Out for Delivery' WHERE `id` = $order_id");
    } else if ($action === 'mark_completed') {
        mysqli_query($conn, "UPDATE `orders` SET `status` = 'Completed' WHERE `id` = $order_id");
    } else if ($action === 'delete_order') {
        // Safe cascading delete (foreign keys automatically clean order_items)
        mysqli_query($conn, "DELETE FROM `orders` WHERE `id` = $order_id");
    }
    
    header("Location: orders.php");
    exit();
}

// 3. Fetch all Trainer orders registered in Kanto
$orders = [];
if (isset($conn) && $conn) {
    $res_orders = mysqli_query($conn, "SELECT * FROM `orders` ORDER BY `created_at` DESC");
    if ($res_orders) {
        while ($row = mysqli_fetch_assoc($res_orders)) {
            $order_id = $row['id'];
            $items = [];
            // Fetch nested items for each order
            $items_res = mysqli_query($conn, "SELECT * FROM `order_items` WHERE `order_id` = $order_id");
            if ($items_res) {
                while ($item_row = mysqli_fetch_assoc($items_res)) {
                    $items[] = $item_row;
                }
            }
            $row['items'] = $items;
            $orders[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poké Café - Staff Orders Desk</title>
    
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
        .order-card {
            border: var(--border-thick) !important;
            background-color: var(--bg-light-yellow) !important;
            border-radius: var(--radius-lg) !important;
            box-shadow: var(--shadow-flat);
            overflow: hidden;
            transition: var(--transition-bounce);
        }
        .order-card:hover {
            transform: translateY(-2px);
        }
        
        /* Responsive adjustments */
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
                    <a href="index.php" class="sidebar-link">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="orders.php" class="sidebar-link active">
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
            
            <!-- Desk Header -->
            <div class="d-flex justify-content-between align-items-center flex-wrap mb-4 gap-3">
                <div>
                    <span class="hero-subtitle">Shift Active: Kanto Orders Desk 🍳</span>
                    <h1 class="display-6 fw-bold mt-1">Trainer Order Queue</h1>
                </div>
                <div class="bg-light-yellow px-3 py-2 border border-2 border-dark rounded d-flex align-items-center gap-2" style="box-shadow: 2px 2px 0 var(--color-brown-dark);">
                    <i class="bi bi-bell-fill text-danger animate-pulse"></i>
                    <small class="fw-bold" style="font-family: var(--font-title);">Live Dispatch Desk</small>
                </div>
            </div>
            
            <?php if (empty($orders)): ?>
                <!-- Empty State Layout -->
                <div class="card text-center p-5 border border-3 border-dark mx-auto" style="max-width: 600px; background-color: var(--bg-light-yellow); border-radius: var(--radius-lg); box-shadow: var(--shadow-flat);">
                    <div class="display-1 mb-3">📭</div>
                    <h3 class="fw-bold" style="font-family: var(--font-title); color: var(--color-brown-dark);">Queue is Empty!</h3>
                    <p class="text-muted mb-0">No active trainer receipts were found in the database. When trainers place orders on the home storefront, they will instantly appear here!</p>
                </div>
            <?php else: ?>
                
                <!-- Active Order Cards Grid -->
                <div class="row row-cols-1 g-4">
                    <?php foreach ($orders as $order): ?>
                        <div class="col">
                            <div class="card order-card">
                                
                                <!-- Card Header (Metadata & Status Badges) -->
                                <div class="card-header border-bottom border-3 border-dark d-flex flex-wrap justify-content-between align-items-center p-3 gap-2" style="background-color: var(--color-brown-medium);">
                                    <div>
                                        <span class="badge bg-dark border border-light fw-bold" style="font-size: 0.9rem; font-family: var(--font-title);">
                                            #PC-<?php echo sprintf('%05d', $order['id']); ?>
                                        </span>
                                        <strong class="ms-2 text-dark" style="font-family: var(--font-title);"><i class="bi bi-person me-1"></i> Trainer: <?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                        <small class="text-muted ms-3"><i class="bi bi-clock me-1"></i> <?php echo date('M d, Y, h:i A', strtotime($order['created_at'])); ?></small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <!-- Payment status indicator badge -->
                                        <?php if ($order['payment_status'] === 'Paid'): ?>
                                            <span class="badge bg-success border border-dark text-white fw-bold px-2 py-1">Paid 🪙</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger border border-dark text-white fw-bold px-2 py-1">Unpaid 🚨</span>
                                        <?php endif; ?>

                                        <!-- Processing stage badge -->
                                        <?php
                                        $st = $order['status'];
                                        if ($order['payment_status'] === 'Unpaid') {
                                            echo '<span class="badge bg-secondary border border-dark text-white fw-bold">Awaiting Payment</span>';
                                        } else if ($st === 'Preparing') {
                                            echo '<span class="badge bg-warning border border-dark text-dark fw-bold">Preparing by Pikachu</span>';
                                        } else if ($st === 'Out for Delivery') {
                                            echo '<span class="badge bg-info border border-dark text-white fw-bold">Out by Pidgeot</span>';
                                        } else if ($st === 'Completed') {
                                            echo '<span class="badge bg-success border border-dark text-white fw-bold">Completed</span>';
                                        } else {
                                            echo '<span class="badge bg-dark border border-dark text-white fw-bold">Pending</span>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="card-body p-4">
                                    <div class="row align-items-center g-3">
                                        
                                        <!-- Receipt Slips Detail Column -->
                                        <div class="col-lg-6">
                                            <h6 class="fw-bold text-muted small uppercase tracking-wider mb-2">Order Items:</h6>
                                            <div class="d-flex flex-column gap-2 p-3 rounded" style="background-color: var(--bg-cream); border: var(--border-thin);">
                                                <?php foreach ($order['items'] as $item): ?>
                                                    <div class="d-flex justify-content-between align-items-center small">
                                                        <span><strong class="text-dark"><?php echo htmlspecialchars($item['product_name']); ?></strong> <span class="text-muted">&times; <?php echo $item['quantity']; ?></span></span>
                                                        <span class="fw-bold text-dark">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                                <hr class="my-2" style="border-top: 1.5px dashed var(--color-cream-dark);">
                                                <div class="d-flex justify-content-between align-items-center font-weight-bold">
                                                    <span class="fw-bold text-dark">Total Bill (tax included):</span>
                                                    <span class="fw-bold text-success" style="font-family: var(--font-title);">Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Staff Pipeline Control Panel Column -->
                                        <div class="col-lg-6 d-flex flex-column align-items-lg-end gap-2 justify-content-center">
                                            <h6 class="fw-bold text-muted small uppercase tracking-wider mb-1 w-100 text-lg-end">Staff Actions Desk:</h6>
                                            <div class="d-flex flex-wrap gap-2 justify-content-lg-end w-100">
                                                
                                                <!-- Action 1: Mark as Paid manually if Unpaid -->
                                                <?php if ($order['payment_status'] === 'Unpaid'): ?>
                                                    <form method="POST" action="orders.php">
                                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                        <input type="hidden" name="action" value="mark_paid">
                                                        <button type="submit" class="btn btn-success border-2 border-dark fw-bold shadow-sm" style="border-radius: var(--radius-sm); font-family: var(--font-title);">
                                                            <i class="bi bi-cash-coin me-1"></i> Mark Paid 🪙
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <!-- Action 2: Pipeline State Controller buttons -->
                                                <?php if ($order['payment_status'] === 'Paid'): ?>
                                                    <?php if ($order['status'] === 'Pending'): ?>
                                                        <!-- Trigger Preparing -->
                                                        <form method="POST" action="orders.php">
                                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                            <input type="hidden" name="action" value="start_preparing">
                                                            <button type="submit" class="btn btn-warning border-2 border-dark text-dark fw-bold shadow-sm" style="border-radius: var(--radius-sm); font-family: var(--font-title);">
                                                                <i class="bi bi-fire me-1"></i> Start Preparing 🍳
                                                            </button>
                                                        </form>
                                                    <?php elseif ($order['status'] === 'Preparing'): ?>
                                                        <!-- Trigger Delivery -->
                                                        <form method="POST" action="orders.php">
                                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                            <input type="hidden" name="action" value="ship_order">
                                                            <button type="submit" class="btn btn-info border-2 border-dark text-white fw-bold shadow-sm" style="border-radius: var(--radius-sm); font-family: var(--font-title);">
                                                                <i class="bi bi-send-fill me-1"></i> Ship Order 🦅
                                                            </button>
                                                        </form>
                                                    <?php elseif ($order['status'] === 'Out for Delivery'): ?>
                                                        <!-- Trigger Completed -->
                                                        <form method="POST" action="orders.php">
                                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                            <input type="hidden" name="action" value="mark_completed">
                                                            <button type="submit" class="btn btn-success border-2 border-dark text-white fw-bold shadow-sm" style="border-radius: var(--radius-sm); font-family: var(--font-title);">
                                                                <i class="bi bi-check-lg me-1"></i> Complete Order 🥞
                                                            </button>
                                                        </form>
                                                    <?php elseif ($order['status'] === 'Completed'): ?>
                                                        <!-- Completed Badge -->
                                                        <button type="button" class="btn btn-outline-success border-2 fw-bold" style="border-radius: var(--radius-sm); font-family: var(--font-title);" disabled>
                                                            <i class="bi bi-check-circle-fill me-1"></i> Order Completed! ✅
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>

                                                <!-- Action 3: Archive/Delete Order -->
                                                <form method="POST" action="orders.php" onsubmit="return confirm('Apakah Anda yakin ingin menghapus slip pesanan #PC-<?php echo sprintf('%05d', $order['id']); ?>?');">
                                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                    <input type="hidden" name="action" value="delete_order">
                                                    <button type="submit" class="btn btn-outline-danger border-2 shadow-sm" style="border-radius: var(--radius-sm);" title="Hapus slip pesanan">
                                                        <i class="bi bi-trash-fill"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
            <?php endif; ?>

        </main>
    </div>

    <!-- Bootstrap 5 Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Poké Café JS -->
    <script src="../assets/js/script.js"></script>
</body>
</html>
