<?php
// Start PHP session
session_start();

// Access control: Ensure user is logged in and has 'admin' role
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login/login.php");
    exit;
}

// Include database connection
include_once '../config/koneksi.php';

$success_msg = '';
$error_msg = '';

// Target upload directory relative to this file
$target_dir = "../assets/images/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// 1. HANDLE DELETE OPERATION
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Fetch product details first to get the image filename for deletion
    $stmt = @mysqli_prepare($conn, "SELECT `image` FROM `products` WHERE `id` = ? LIMIT 1");
    if ($stmt) {
        @mysqli_stmt_bind_param($stmt, "i", $id);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $prod = @mysqli_fetch_assoc($res);
        @mysqli_stmt_close($stmt);
        
        if ($prod) {
            $image_name = $prod['image'];
            
            // Delete product record
            $delete_stmt = @mysqli_prepare($conn, "DELETE FROM `products` WHERE `id` = ?");
            if ($delete_stmt) {
                @mysqli_stmt_bind_param($delete_stmt, "i", $id);
                if (@mysqli_stmt_execute($delete_stmt)) {
                    // Try to physically delete the file if it exists and is NOT a default seeded asset
                    $default_seeds = ['pikachu_latte.jpg', 'jigglypuff_crepe.jpg', 'bulbasaur_cake.jpg', 'eevee_macchiato.jpg', 'snorlax_toast.jpg', 'charmander_chai.jpg'];
                    if (!in_array($image_name, $default_seeds)) {
                        $physical_file = $target_dir . $image_name;
                        if (file_exists($physical_file)) {
                            @unlink($physical_file);
                        }
                    }
                    $success_msg = "Successfully deleted Poké Café dish! 🐾";
                } else {
                    $error_msg = "Failed to remove product from database.";
                }
                @mysqli_stmt_close($delete_stmt);
            }
        }
    }
}

// 2. HANDLE CREATE (ADD) OPERATION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] == 'create') {
    $name = trim($_POST['name']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    
    if (empty($name) || empty($category) || empty($price) || empty($description)) {
        $error_msg = "Trainer, please fill in all the details! 🐾";
    } else {
        $image_name = "";
        
        // Handle file upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $file_name = basename($_FILES['image']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (!in_array($file_ext, $allowed_exts)) {
                $error_msg = "Invalid file type. Please upload a JPG, JPEG, PNG, or WEBP image! 🐾";
            } else {
                // Generate a unique clean name
                $image_name = time() . '_' . rand(100, 999) . '.' . $file_ext;
                $upload_path = $target_dir . $image_name;
                
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $error_msg = "Failed to upload image file to assets directory.";
                    $image_name = "";
                }
            }
        } else {
            $error_msg = "Please select a cute product image to upload! 🐾";
        }
        
        // Save to database
        if (empty($error_msg) && !empty($image_name)) {
            $stmt = @mysqli_prepare($conn, "INSERT INTO `products` (`name`, `price`, `description`, `image`, `category`) VALUES (?, ?, ?, ?, ?)");
            if ($stmt) {
                @mysqli_stmt_bind_param($stmt, "sdsss", $name, $price, $description, $image_name, $category);
                if (@mysqli_stmt_execute($stmt)) {
                    $success_msg = "Yum! Added '$name' to the café menu! 🐾";
                } else {
                    $error_msg = "Failed to save product in database: " . mysqli_error($conn);
                }
                @mysqli_stmt_close($stmt);
            }
        }
    }
}

// 3. HANDLE UPDATE (EDIT) OPERATION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] == 'update') {
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $category = trim($_POST['category']);
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    $current_image = $_POST['current_image'];
    
    if (empty($name) || empty($category) || empty($price) || empty($description)) {
        $error_msg = "Trainer, please fill in all the details! 🐾";
    } else {
        $image_name = $current_image; // default to old image
        
        // Handle new image upload if selected
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $file_name = basename($_FILES['image']['name']);
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (!in_array($file_ext, $allowed_exts)) {
                $error_msg = "Invalid file type. Please upload a JPG, JPEG, PNG, or WEBP image! 🐾";
            } else {
                $new_image_name = time() . '_' . rand(100, 999) . '.' . $file_ext;
                $upload_path = $target_dir . $new_image_name;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image_name = $new_image_name;
                    
                    // Delete old physical file if it exists and isn't a seeded image
                    $default_seeds = ['pikachu_latte.jpg', 'jigglypuff_crepe.jpg', 'bulbasaur_cake.jpg', 'eevee_macchiato.jpg', 'snorlax_toast.jpg', 'charmander_chai.jpg'];
                    if (!in_array($current_image, $default_seeds)) {
                        $old_physical_file = $target_dir . $current_image;
                        if (file_exists($old_physical_file)) {
                            @unlink($old_physical_file);
                        }
                    }
                } else {
                    $error_msg = "Failed to upload new image file.";
                }
            }
        }
        
        // Update database record
        if (empty($error_msg)) {
            $stmt = @mysqli_prepare($conn, "UPDATE `products` SET `name` = ?, `price` = ?, `description` = ?, `image` = ?, `category` = ? WHERE `id` = ?");
            if ($stmt) {
                @mysqli_stmt_bind_param($stmt, "sdsssi", $name, $price, $description, $image_name, $category, $id);
                if (@mysqli_stmt_execute($stmt)) {
                    $success_msg = "Successfully updated '$name' details! 🐾";
                } else {
                    $error_msg = "Failed to update product details in database: " . mysqli_error($conn);
                }
                @mysqli_stmt_close($stmt);
            }
        }
    }
}

// Fetch all active products in descending order
$products = [];
if (isset($conn) && $conn) {
    $res = @mysqli_query($conn, "SELECT * FROM `products` ORDER BY `id` DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $products[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poké Café - Menu Management</title>
    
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
        
        /* Neobrutalism Admin Table Card */
        .table-card {
            background-color: var(--bg-light-yellow);
            border: var(--border-thick);
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-flat);
            margin-top: 1.5rem;
        }
        .table-cozy {
            border-collapse: separate;
            border-spacing: 0 0.5rem;
        }
        .table-cozy th {
            font-family: var(--font-title);
            font-weight: 700;
            color: var(--color-brown-dark);
            border-bottom: 3px solid var(--color-brown-dark);
            padding: 1rem;
        }
        .table-cozy td {
            background-color: var(--bg-cream);
            border-top: 2px solid var(--color-brown-dark);
            border-bottom: 2px solid var(--color-brown-dark);
            padding: 1rem;
            vertical-align: middle;
        }
        .table-cozy td:first-child {
            border-left: 2px solid var(--color-brown-dark);
            border-radius: var(--radius-sm) 0 0 var(--radius-sm);
        }
        .table-cozy td:last-child {
            border-right: 2px solid var(--color-brown-dark);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
        }
        .img-preview-table {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border: var(--border-thin);
            border-radius: var(--radius-sm);
            box-shadow: 2px 2px 0px var(--color-brown-dark);
        }
        
        .modal-cozy .modal-content {
            background-color: var(--bg-light-yellow);
            border: var(--border-thick);
            border-radius: var(--radius-lg);
        }
        .modal-cozy .modal-header {
            border-bottom: 2px dashed var(--color-cream-dark);
            padding: 1.5rem 1.5rem 1rem;
        }
        .modal-cozy .modal-footer {
            border-top: 2px dashed var(--color-cream-dark);
            padding: 1rem 1.5rem 1.5rem;
        }
        .modal-cozy .modal-title {
            font-family: var(--font-title);
            font-weight: 700;
            color: var(--color-brown-dark);
        }
        .form-control-cozy, .form-select-cozy {
            border: var(--border-thin);
            border-radius: var(--radius-sm);
            padding: 0.6rem 1rem;
            font-family: var(--font-body);
            background-color: var(--bg-cream);
        }
        .form-control-cozy:focus, .form-select-cozy:focus {
            background-color: #FFFDF9;
            border-color: var(--color-primary);
            box-shadow: none;
            outline: none;
        }
        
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
                    <a href="../admin/index.php" class="sidebar-link">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="index.php" class="sidebar-link active">
                        <i class="bi bi-egg-fried"></i> Manage Menu
                    </a>
                </li>
                <li>
                    <a href="../admin/users.php" class="sidebar-link">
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
        
        <!-- MAIN PANEL -->
        <main class="main-content">
            
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <div>
                    <span class="hero-subtitle">Products and Seeding Console 🐾</span>
                    <h1 class="display-6 fw-bold mt-1">Manage Café Menu</h1>
                </div>
                <button class="btn btn-warning border-3 border-dark fw-bold px-4 py-2" data-bs-toggle="modal" data-bs-target="#modal-add-product" style="font-family: var(--font-title); box-shadow: 3px 3px 0px var(--color-brown-dark); border-radius: var(--radius-sm);">
                    <i class="bi bi-plus-circle-fill me-1"></i> Add New Product
                </button>
            </div>
            
            <!-- Success/Error Banner -->
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success border-2 border-success d-flex align-items-center gap-2 py-3 mb-4" role="alert" style="border-radius: var(--radius-md);">
                    <i class="bi bi-check-circle-fill text-success fs-5"></i>
                    <div class="fw-bold"><?php echo htmlspecialchars($success_msg); ?></div>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger border-2 border-danger d-flex align-items-center gap-2 py-3 mb-4" role="alert" style="border-radius: var(--radius-md);">
                    <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                    <div class="fw-bold"><?php echo htmlspecialchars($error_msg); ?></div>
                </div>
            <?php endif; ?>

            <!-- Table Card -->
            <div class="table-card">
                <?php if (empty($products)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-inboxes display-4 text-muted"></i>
                        <p class="mt-3 lead text-muted" style="font-family: var(--font-title);">No café products found in the database!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-cozy text-nowrap w-100">
                            <thead>
                                <tr>
                                    <th style="width: 10%;">Image</th>
                                    <th style="width: 25%;">Product Name</th>
                                    <th style="width: 15%;">Category</th>
                                    <th style="width: 15%;">Price</th>
                                    <th style="width: 25%;">Description</th>
                                    <th style="width: 10%;" class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $row): ?>
                                    <tr>
                                        <td>
                                            <img src="<?php echo getProductImage($row['image'], 1); ?>" alt="Preview" class="img-preview-table">
                                        </td>
                                        <td class="fw-bold text-dark" style="font-family: var(--font-title);">
                                            <?php echo htmlspecialchars($row['name']); ?>
                                        </td>
                                        <td>
                                            <span class="badge py-2 px-3 border border-dark text-dark badge-<?php echo strtolower($row['category']); ?>" style="font-family: var(--font-title); font-size: 0.85rem; box-shadow: 1px 1px 0px var(--color-brown-dark);">
                                                <?php echo htmlspecialchars($row['category']); ?>
                                            </span>
                                        </td>
                                        <td class="fw-bold text-brown-medium" style="font-family: var(--font-title);">
                                            Rp <?php echo number_format($row['price'], 0, ',', '.'); ?>
                                        </td>
                                        <td class="text-wrap small text-muted" style="max-width: 250px;">
                                            <?php echo htmlspecialchars($row['description']); ?>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-2">
                                                <!-- Dynamic Edit Button -->
                                                <button class="btn btn-sm btn-outline-dark border-2" onclick="openEditModal(
                                                    '<?php echo $row['id']; ?>',
                                                    '<?php echo addslashes($row['name']); ?>',
                                                    '<?php echo addslashes($row['category']); ?>',
                                                    '<?php echo $row['price']; ?>',
                                                    '<?php echo addslashes($row['description']); ?>',
                                                    '<?php echo $row['image']; ?>',
                                                    '<?php echo getProductImage($row['image'], 1); ?>'
                                                )" title="Edit item">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <!-- Delete button -->
                                                <a href="index.php?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger border-2 border-dark" onclick="return confirm('Trainer, are you sure you want to delete this delicious item from the menu? 🐾');" title="Delete item" style="box-shadow: 2px 2px 0px var(--color-brown-dark);">
                                                    <i class="bi bi-trash3-fill"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <!-- MODAL 1: ADD PRODUCT -->
    <div class="modal fade modal-cozy" id="modal-add-product" tabindex="-1" aria-labelledby="modalAddTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalAddTitle"><i class="bi bi-plus-circle-fill text-warning me-1"></i> Add Café Recipe</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="index.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action_type" value="create">
                    <div class="modal-body py-3">
                        <div class="mb-3">
                            <label for="create-name" class="form-label fw-bold small" style="font-family: var(--font-title);">Product Name</label>
                            <input type="text" name="name" id="create-name" class="form-control form-control-cozy border-2 border-dark" placeholder="e.g. Snorlax Pancake" required>
                        </div>
                        <div class="mb-3">
                            <label for="create-category" class="form-label fw-bold small" style="font-family: var(--font-title);">Category</label>
                            <select name="category" id="create-category" class="form-select form-select-cozy border-2 border-dark" required>
                                <option value="Drinks">Drinks</option>
                                <option value="Desserts">Desserts</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="create-price" class="form-label fw-bold small" style="font-family: var(--font-title);">Price (Rupiah)</label>
                            <input type="number" name="price" id="create-price" class="form-control form-control-cozy border-2 border-dark" placeholder="e.g. 50000" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="create-description" class="form-label fw-bold small" style="font-family: var(--font-title);">Description</label>
                            <textarea name="description" id="create-description" rows="3" class="form-control form-control-cozy border-2 border-dark" placeholder="Describe the flavors..." required></textarea>
                        </div>
                        <div class="mb-2">
                            <label for="create-image" class="form-label fw-bold small" style="font-family: var(--font-title);">Upload Recipe Image</label>
                            <input type="file" name="image" id="create-image" class="form-control form-control-cozy border-2 border-dark" accept="image/*" required>
                            <small class="text-muted">Allowed types: JPG, JPEG, PNG, WEBP.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning border-2 border-dark fw-bold px-4" style="font-family: var(--font-title); box-shadow: 2px 2px 0px var(--color-brown-dark);">Cook Recipe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: EDIT PRODUCT -->
    <div class="modal fade modal-cozy" id="modal-edit-product" tabindex="-1" aria-labelledby="modalEditTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditTitle"><i class="bi bi-pencil-square text-warning me-1"></i> Edit Café Recipe</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="index.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action_type" value="update">
                    <input type="hidden" name="id" id="edit-id">
                    <input type="hidden" name="current_image" id="edit-current-image">
                    
                    <div class="modal-body py-3">
                        <div class="mb-3">
                            <label for="edit-name" class="form-label fw-bold small" style="font-family: var(--font-title);">Product Name</label>
                            <input type="text" name="name" id="edit-name" class="form-control form-control-cozy border-2 border-dark" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit-category" class="form-label fw-bold small" style="font-family: var(--font-title);">Category</label>
                            <select name="category" id="edit-category" class="form-select form-select-cozy border-2 border-dark" required>
                                <option value="Drinks">Drinks</option>
                                <option value="Desserts">Desserts</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit-price" class="form-label fw-bold small" style="font-family: var(--font-title);">Price (Rupiah)</label>
                            <input type="number" name="price" id="edit-price" class="form-control form-control-cozy border-2 border-dark" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit-description" class="form-label fw-bold small" style="font-family: var(--font-title);">Description</label>
                            <textarea name="description" id="edit-description" rows="3" class="form-control form-control-cozy border-2 border-dark" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small d-block" style="font-family: var(--font-title);">Current Image Preview</label>
                            <img id="edit-preview-img-tag" src="" alt="Preview" class="border border-2 border-dark rounded mb-2" style="width: 100px; height: 100px; object-fit: cover;">
                        </div>
                        <div class="mb-2">
                            <label for="edit-image" class="form-label fw-bold small" style="font-family: var(--font-title);">Upload New Image (Optional)</label>
                            <input type="file" name="image" id="edit-image" class="form-control form-control-cozy border-2 border-dark" accept="image/*">
                            <small class="text-muted">Leave empty to keep current image. Allowed: JPG, JPEG, PNG, WEBP.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning border-2 border-dark fw-bold px-4" style="font-family: var(--font-title); box-shadow: 2px 2px 0px var(--color-brown-dark);">Save Recipe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom Poké Café JS -->
    <script src="../assets/js/script.js"></script>
    
    <script>
        // Modal Helper Function to dynamically fill and open the edit Modal
        function openEditModal(id, name, category, price, description, currentImage, resolvedImgPath) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-name').value = name;
            document.getElementById('edit-category').value = category;
            document.getElementById('edit-price').value = price;
            document.getElementById('edit-description').value = description;
            document.getElementById('edit-current-image').value = currentImage;
            document.getElementById('edit-preview-img-tag').src = resolvedImgPath;
            
            // Trigger Edit Modal using Bootstrap
            const editModal = new bootstrap.Modal(document.getElementById('modal-edit-product'));
            editModal.show();
        }
    </script>
</body>
</html>
