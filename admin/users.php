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

// 1. HANDLE DELETE OPERATION
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Fetch user details first to check if they are trying to delete themselves
    $stmt = @mysqli_prepare($conn, "SELECT `username` FROM `users` WHERE `id` = ? LIMIT 1");
    if ($stmt) {
        @mysqli_stmt_bind_param($stmt, "i", $id);
        @mysqli_stmt_execute($stmt);
        $res = @mysqli_stmt_get_result($stmt);
        $user = @mysqli_fetch_assoc($res);
        @mysqli_stmt_close($stmt);
        
        if ($user) {
            $username_to_delete = $user['username'];
            
            if ($username_to_delete === $_SESSION['username']) {
                $error_msg = "Hey! You cannot delete your own logged-in administrator account! 🐾";
            } else {
                // Delete user record
                $delete_stmt = @mysqli_prepare($conn, "DELETE FROM `users` WHERE `id` = ?");
                if ($delete_stmt) {
                    @mysqli_stmt_bind_param($delete_stmt, "i", $id);
                    if (@mysqli_stmt_execute($delete_stmt)) {
                        $success_msg = "Successfully removed Trainer account: '$username_to_delete'! 🐾";
                    } else {
                        $error_msg = "Failed to remove user account from database.";
                    }
                    @mysqli_stmt_close($delete_stmt);
                }
            }
        }
    }
}

// 2. HANDLE CREATE (ADD) OPERATION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] == 'create') {
    $username_new = trim($_POST['username']);
    $role_new = trim($_POST['role']);
    $password_new = $_POST['password'];
    $confirm_password_new = $_POST['confirm_password'];
    
    if (empty($username_new) || empty($role_new) || empty($password_new)) {
        $error_msg = "Trainer, please fill in all the details! 🐾";
    } elseif ($password_new !== $confirm_password_new) {
        $error_msg = "Passwords do not match! Please check again. 🐾";
    } else {
        // Check if username already exists
        $check_stmt = @mysqli_prepare($conn, "SELECT `id` FROM `users` WHERE `username` = ? LIMIT 1");
        if ($check_stmt) {
            @mysqli_stmt_bind_param($check_stmt, "s", $username_new);
            @mysqli_stmt_execute($check_stmt);
            @mysqli_stmt_store_result($check_stmt);
            $num_rows = @mysqli_stmt_num_rows($check_stmt);
            @mysqli_stmt_close($check_stmt);
            
            if ($num_rows > 0) {
                $error_msg = "Username already taken! Choose another cute nickname. 🐾";
            } else {
                $hashed_pw = password_hash($password_new, PASSWORD_DEFAULT);
                $stmt = @mysqli_prepare($conn, "INSERT INTO `users` (`username`, `password`, `role`) VALUES (?, ?, ?)");
                if ($stmt) {
                    @mysqli_stmt_bind_param($stmt, "sss", $username_new, $hashed_pw, $role_new);
                    if (@mysqli_stmt_execute($stmt)) {
                        $success_msg = "Welcome aboard! Added new Trainer '$username_new'! 🐾";
                    } else {
                        $error_msg = "Failed to save user in database: " . mysqli_error($conn);
                    }
                    @mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

// 3. HANDLE UPDATE (EDIT) OPERATION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] == 'update') {
    $id = intval($_POST['id']);
    $username_upd = trim($_POST['username']);
    $role_upd = trim($_POST['role']);
    $new_password_upd = $_POST['new_password'];
    
    if (empty($username_upd) || empty($role_upd)) {
        $error_msg = "Username and role cannot be empty! 🐾";
    } else {
        // Retrieve existing user info to check self-demotion
        $info_stmt = @mysqli_prepare($conn, "SELECT `username`, `role` FROM `users` WHERE `id` = ? LIMIT 1");
        if ($info_stmt) {
            @mysqli_stmt_bind_param($info_stmt, "i", $id);
            @mysqli_stmt_execute($info_stmt);
            $info_res = @mysqli_stmt_get_result($info_stmt);
            $existing_user = @mysqli_fetch_assoc($info_res);
            @mysqli_stmt_close($info_stmt);
            
            if ($existing_user) {
                // If editing ourselves, prevent changing our role to pelanggan
                if ($existing_user['username'] === $_SESSION['username'] && $role_upd !== 'admin') {
                    $error_msg = "Lockout Alert! You cannot demote yourself from Admin to Pelanggan! 🐾";
                } else {
                    // Check if username is taken by someone else
                    $check_stmt = @mysqli_prepare($conn, "SELECT `id` FROM `users` WHERE `username` = ? AND `id` != ? LIMIT 1");
                    if ($check_stmt) {
                        @mysqli_stmt_bind_param($check_stmt, "si", $username_upd, $id);
                        @mysqli_stmt_execute($check_stmt);
                        @mysqli_stmt_store_result($check_stmt);
                        $num_rows = @mysqli_stmt_num_rows($check_stmt);
                        @mysqli_stmt_close($check_stmt);
                        
                        if ($num_rows > 0) {
                            $error_msg = "Username is already taken by another Trainer! 🐾";
                        } else {
                            $execute_success = false;
                            
                            if (!empty($new_password_upd)) {
                                $hashed_pw = password_hash($new_password_upd, PASSWORD_DEFAULT);
                                $upd_stmt = @mysqli_prepare($conn, "UPDATE `users` SET `username` = ?, `role` = ?, `password` = ? WHERE `id` = ?");
                                if ($upd_stmt) {
                                    @mysqli_stmt_bind_param($upd_stmt, "sssi", $username_upd, $role_upd, $hashed_pw, $id);
                                    $execute_success = @mysqli_stmt_execute($upd_stmt);
                                    @mysqli_stmt_close($upd_stmt);
                                }
                            } else {
                                $upd_stmt = @mysqli_prepare($conn, "UPDATE `users` SET `username` = ?, `role` = ? WHERE `id` = ?");
                                if ($upd_stmt) {
                                    @mysqli_stmt_bind_param($upd_stmt, "ssi", $username_upd, $role_upd, $id);
                                    $execute_success = @mysqli_stmt_execute($upd_stmt);
                                    @mysqli_stmt_close($upd_stmt);
                                }
                            }
                            
                            if ($execute_success) {
                                $success_msg = "Successfully updated Trainer details for '$username_upd'! 🐾";
                                // If we just updated ourselves, update the session username
                                if ($existing_user['username'] === $_SESSION['username']) {
                                    $_SESSION['username'] = $username_upd;
                                }
                            } else {
                                $error_msg = "Failed to update user details in database: " . mysqli_error($conn);
                            }
                        }
                    }
                }
            }
        }
    }
}

// Fetch all active users in descending order
$users = [];
if (isset($conn) && $conn) {
    $res = @mysqli_query($conn, "SELECT `id`, `username`, `role`, `created_at` FROM `users` ORDER BY `id` DESC");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $users[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poké Café - Trainer Accounts Management</title>
    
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
                    <a href="index.php" class="sidebar-link">
                        <i class="bi bi-grid-1x2-fill"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="../produk/index.php" class="sidebar-link" id="btn-manage-menu">
                        <i class="bi bi-egg-fried"></i> Manage Menu
                    </a>
                </li>
                <li>
                    <a href="users.php" class="sidebar-link active" id="btn-manage-users">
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
                    <span class="hero-subtitle">Trainer Accounts Panel 🐾</span>
                    <h1 class="display-6 fw-bold mt-1">Manage Users</h1>
                </div>
                <button class="btn btn-warning border-3 border-dark fw-bold px-4 py-2" data-bs-toggle="modal" data-bs-target="#modal-add-user" style="font-family: var(--font-title); box-shadow: 3px 3px 0px var(--color-brown-dark); border-radius: var(--radius-sm);">
                    <i class="bi bi-person-plus-fill me-1"></i> Add New Trainer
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
                <?php if (empty($users)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-people display-4 text-muted"></i>
                        <p class="mt-3 lead text-muted" style="font-family: var(--font-title);">No registered trainers found!</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-cozy text-nowrap w-100">
                            <thead>
                                <tr>
                                    <th style="width: 10%;">ID</th>
                                    <th style="width: 35%;">Username</th>
                                    <th style="width: 20%;">Role</th>
                                    <th style="width: 25%;">Registered At</th>
                                    <th style="width: 10%;" class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $row): ?>
                                    <tr>
                                        <td class="fw-bold text-muted">
                                            #<?php echo $row['id']; ?>
                                        </td>
                                        <td class="fw-bold text-dark" style="font-family: var(--font-title);">
                                            <?php echo htmlspecialchars($row['username']); ?>
                                            <?php if ($row['username'] === $_SESSION['username']): ?>
                                                <span class="badge bg-dark border border-light py-1 px-2 ms-2 small">You</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['role'] === 'admin'): ?>
                                                <span class="badge py-2 px-3 border border-dark text-dark" style="background-color: var(--color-pastel-blue); font-family: var(--font-title); font-size: 0.85rem; box-shadow: 1px 1px 0px var(--color-brown-dark);">
                                                    <i class="bi bi-shield-fill-check text-primary me-1"></i> Admin
                                                </span>
                                            <?php else: ?>
                                                <span class="badge py-2 px-3 border border-dark text-dark" style="background-color: var(--color-pastel-pink); font-family: var(--font-title); font-size: 0.85rem; box-shadow: 1px 1px 0px var(--color-brown-dark);">
                                                    <i class="bi bi-journal-bookmark-fill text-danger me-1"></i> Trainer
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted small">
                                            <?php echo htmlspecialchars($row['created_at']); ?>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-2">
                                                <!-- Edit Button -->
                                                <button class="btn btn-sm btn-outline-dark border-2" onclick="openEditModal(
                                                    '<?php echo $row['id']; ?>',
                                                    '<?php echo addslashes($row['username']); ?>',
                                                    '<?php echo addslashes($row['role']); ?>'
                                                )" title="Edit trainer">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                                <!-- Delete button -->
                                                <?php if ($row['username'] === $_SESSION['username']): ?>
                                                    <button class="btn btn-sm btn-danger border-2 border-dark opacity-50" disabled title="Cannot delete yourself" style="box-shadow: 2px 2px 0px var(--color-brown-dark);">
                                                        <i class="bi bi-trash3-fill"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <a href="users.php?action=delete&id=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger border-2 border-dark" onclick="return confirm('Trainer, are you sure you want to ban/delete this user? 🐾');" title="Delete trainer" style="box-shadow: 2px 2px 0px var(--color-brown-dark);">
                                                        <i class="bi bi-trash3-fill"></i>
                                                    </a>
                                                <?php endif; ?>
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

    <!-- MODAL 1: ADD USER -->
    <div class="modal fade modal-cozy" id="modal-add-user" tabindex="-1" aria-labelledby="modalAddTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalAddTitle"><i class="bi bi-person-plus-fill text-warning me-1"></i> Register New Trainer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="users.php" method="POST">
                    <input type="hidden" name="action_type" value="create">
                    <div class="modal-body py-3">
                        <div class="mb-3">
                            <label for="create-username" class="form-label fw-bold small" style="font-family: var(--font-title);">Trainer Username</label>
                            <input type="text" name="username" id="create-username" class="form-control form-control-cozy border-2 border-dark" placeholder="e.g. red_pallet" required>
                        </div>
                        <div class="mb-3">
                            <label for="create-role" class="form-label fw-bold small" style="font-family: var(--font-title);">Role Privilege</label>
                            <select name="role" id="create-role" class="form-select form-select-cozy border-2 border-dark" required>
                                <option value="pelanggan" selected>Pelanggan (Trainer)</option>
                                <option value="admin">Admin (Staff)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="create-password" class="form-label fw-bold small" style="font-family: var(--font-title);">Password</label>
                            <input type="password" name="password" id="create-password" class="form-control form-control-cozy border-2 border-dark" placeholder="Enter a secure password" required>
                        </div>
                        <div class="mb-2">
                            <label for="create-confirm-password" class="form-label fw-bold small" style="font-family: var(--font-title);">Confirm Password</label>
                            <input type="password" name="confirm_password" id="create-confirm-password" class="form-control form-control-cozy border-2 border-dark" placeholder="Re-enter password" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning border-2 border-dark fw-bold px-4" style="font-family: var(--font-title); box-shadow: 2px 2px 0px var(--color-brown-dark);">Add Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: EDIT USER -->
    <div class="modal fade modal-cozy" id="modal-edit-user" tabindex="-1" aria-labelledby="modalEditTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditTitle"><i class="bi bi-pencil-square text-warning me-1"></i> Edit Trainer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="users.php" method="POST">
                    <input type="hidden" name="action_type" value="update">
                    <input type="hidden" name="id" id="edit-id">
                    
                    <div class="modal-body py-3">
                        <div class="mb-3">
                            <label for="edit-username" class="form-label fw-bold small" style="font-family: var(--font-title);">Trainer Username</label>
                            <input type="text" name="username" id="edit-username" class="form-control form-control-cozy border-2 border-dark" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit-role" class="form-label fw-bold small" style="font-family: var(--font-title);">Role Privilege</label>
                            <select name="role" id="edit-role" class="form-select form-select-cozy border-2 border-dark" required>
                                <option value="pelanggan">Pelanggan (Trainer)</option>
                                <option value="admin">Admin (Staff)</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label for="edit-new-password" class="form-label fw-bold small" style="font-family: var(--font-title);">Reset Password (Optional)</label>
                            <input type="password" name="new_password" id="edit-new-password" class="form-control form-control-cozy border-2 border-dark" placeholder="Leave blank to keep existing password">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning border-2 border-dark fw-bold px-4" style="font-family: var(--font-title); box-shadow: 2px 2px 0px var(--color-brown-dark);">Save Changes</button>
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
        function openEditModal(id, username, role) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-username').value = username;
            document.getElementById('edit-role').value = role;
            document.getElementById('edit-new-password').value = ""; // clear password
            
            // Trigger Edit Modal using Bootstrap
            const editModal = new bootstrap.Modal(document.getElementById('modal-edit-user'));
            editModal.show();
        }
    </script>
</body>
</html>
