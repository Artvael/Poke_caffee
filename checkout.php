<?php
/**
 * Poké Café - Checkout Transaction Processor
 * Handles incoming order posts, parses cart JSON, and commits them to MySQL database.
 * Extremely clean and secure route checking (Middleware).
 */

// 1. Establish PHP Session Security Middleware
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Redirect to Login if Guest tries to access checkout
if (!isset($_SESSION['username'])) {
    header("Location: login/login.php");
    exit();
}

// 3. Connect to Database Automatically
$dir_level = 0;
include_once 'config/koneksi.php';

// Verify POST request and cart data presence
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['cart_data'])) {
    header("Location: index.php");
    exit();
}

$cart_json = $_POST['cart_data'];
$cart_items = json_decode($cart_json, true);

if (empty($cart_items) || !is_array($cart_items)) {
    header("Location: index.php");
    exit();
}

// 4. Calculate Subtotals and Total Price (including 10% Poké-Tax)
$subtotal = 0;
foreach ($cart_items as $item) {
    $price = floatval($item['price']);
    $qty = intval($item['quantity']);
    $subtotal += ($price * $qty);
}
$tax = $subtotal * 0.1;
$total_price = $subtotal + $tax;

$user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
$customer_name = $_SESSION['username'];

// Start transactional safety block
$success = true;
mysqli_begin_transaction($conn);

// 5. Insert Order Entry into `orders` Table
$order_query = "INSERT INTO `orders` (`user_id`, `customer_name`, `total_price`, `status`, `payment_status`) VALUES (?, ?, ?, 'Pending', 'Unpaid')";
$stmt_order = mysqli_prepare($conn, $order_query);

if ($stmt_order) {
    mysqli_stmt_bind_param($stmt_order, "isd", $user_id, $customer_name, $total_price);
    if (!mysqli_stmt_execute($stmt_order)) {
        $success = false;
    }
    $order_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt_order);
} else {
    $success = false;
}

if ($success && isset($order_id)) {
    // 6. Insert Order Items into `order_items` Table
    foreach ($cart_items as $item) {
        $prod_name = $item['name'];
        $prod_price = floatval($item['price']);
        $prod_qty = intval($item['quantity']);
        
        // Find matching product ID to keep relational link intact
        $prod_id = null;
        $stmt_find = mysqli_prepare($conn, "SELECT `id` FROM `products` WHERE `name` = ? LIMIT 1");
        if ($stmt_find) {
            mysqli_stmt_bind_param($stmt_find, "s", $prod_name);
            mysqli_stmt_execute($stmt_find);
            mysqli_stmt_bind_result($stmt_find, $found_id);
            if (mysqli_stmt_fetch($stmt_find)) {
                $prod_id = $found_id;
            }
            mysqli_stmt_close($stmt_find);
        }
        
        $item_query = "INSERT INTO `order_items` (`order_id`, `product_id`, `product_name`, `price`, `quantity`) VALUES (?, ?, ?, ?, ?)";
        $stmt_item = mysqli_prepare($conn, $item_query);
        if ($stmt_item) {
            mysqli_stmt_bind_param($stmt_item, "iisdi", $order_id, $prod_id, $prod_name, $prod_price, $prod_qty);
            if (!mysqli_stmt_execute($stmt_item)) {
                $success = false;
            }
            mysqli_stmt_close($stmt_item);
        } else {
            $success = false;
        }
    }
}

// 7. Commit or rollback transaction depending on execution outcome
if ($success) {
    mysqli_commit($conn);
} else {
    mysqli_rollback($conn);
    die("Gagal memproses transaksi pesanan: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Processing Order - Poké Café</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background-color: var(--bg-cream) !important;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        .processing-card {
            background-color: var(--bg-light-yellow);
            border: var(--border-thick);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-flat);
            padding: 3rem;
            max-width: 500px;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="processing-card animate-card">
        <!-- Cozy CSS Steaming Cup Animation -->
        <div class="steam-container" style="justify-content: center; margin-bottom: -15px;">
            <div class="steam-line"></div>
            <div class="steam-line"></div>
            <div class="steam-line"></div>
        </div>
        <div class="cup-wrapper" style="transform: scale(0.85); margin: 0 auto 1.5rem;">
            <div class="cup-ear-left"></div>
            <div class="cup-ear-right"></div>
            <div class="cup-body">
                <div class="cup-face">
                    <div class="cup-eye"></div>
                    <div class="cup-eye"></div>
                </div>
                <div class="cup-blush cup-blush-left"></div>
                <div class="cup-blush cup-blush-right"></div>
                <div class="cup-smile"></div>
            </div>
            <div class="cup-handle"></div>
            <div class="cup-saucer"></div>
        </div>

        <h3 class="fw-bold" style="font-family: var(--font-title); color: var(--color-brown-dark);">Sending to Kanto Kitchen...</h3>
        <p class="text-muted mb-0">Connecting with our helper Pikachus to place your treats. Please wait a second!</p>
    </div>

    <!-- Client-Side Basket Eraser and Order Portal Router -->
    <script>
        // 8. Safely clear the local storage cart and route to receipt list
        localStorage.removeItem('poke_cart');
        setTimeout(() => {
            window.location.href = "orders.php";
        }, 1200);
    </script>
</body>
</html>
