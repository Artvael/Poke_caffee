<?php
// Start PHP session
session_start();

// Include database connection (pointing correctly to config/koneksi.php)
include_once '../config/koneksi.php';

// If already logged in, redirect accordingly
if (isset($_SESSION['username'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ../admin/index.php");
        exit;
    } else {
        header("Location: ../index.php");
        exit;
    }
}

$error_message = '';

// Handle POST login request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error_message = "Trainer, please fill in both username and password! 🐾";
    } else {
        // Query user using prepared statement
        $stmt = @mysqli_prepare($conn, "SELECT * FROM `users` WHERE `username` = ? LIMIT 1");
        if ($stmt) {
            @mysqli_stmt_bind_param($stmt, "s", $username);
            @mysqli_stmt_execute($stmt);
            $result = @mysqli_stmt_get_result($stmt);
            $user = @mysqli_fetch_assoc($result);
            @mysqli_stmt_close($stmt);
            
            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['id'] = $user['id'];
                $_SESSION['user_id'] = $user['id']; // Support both keys across storefront and receipt pages
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: ../admin/index.php");
                    exit;
                } else {
                    header("Location: ../index.php");
                    exit;
                }
            } else {
                $error_message = "Oh no! Double check your username or password. 🐾";
            }
        } else {
            $error_message = "Database query error. Please contact a server admin.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poké Café - Trainer Portal</title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .login-card {
            background-color: var(--bg-light-yellow);
            border: var(--border-thick);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-flat);
            max-width: 450px;
            width: 100%;
            padding: 2.5rem;
            transition: var(--transition-bounce);
        }
        .login-card:hover {
            transform: translate(-3px, -3px);
            box-shadow: var(--shadow-flat-hover);
        }
        .form-control-cozy {
            border: var(--border-thin);
            border-radius: var(--radius-sm);
            padding: 0.75rem 1rem;
            font-family: var(--font-body);
            background-color: var(--bg-cream);
        }
        .form-control-cozy:focus {
            background-color: #FFFDF9;
            border-color: var(--color-primary);
            box-shadow: none;
            outline: none;
        }
        .btn-login {
            background-color: var(--color-primary);
            border: var(--border-thin);
            color: var(--color-brown-dark);
            font-family: var(--font-title);
            font-weight: 700;
            padding: 0.75rem;
            border-radius: var(--radius-sm);
            box-shadow: 3px 3px 0px var(--color-brown-dark);
            transition: var(--transition-bounce);
        }
        .btn-login:hover {
            background-color: var(--color-primary-hover);
            transform: translate(-2px, -2px);
            box-shadow: 5px 5px 0px var(--color-brown-dark);
        }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="login-card">
            
            <!-- Logo -->
            <div class="text-center mb-4">
                <a href="../index.php" class="text-decoration-none">
                    <svg width="60" height="60" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" class="mb-2">
                        <path d="M 68,35 A 15,15 0 0,1 68,65" fill="none" stroke="#3C2C20" stroke-width="8" stroke-linecap="round"/>
                        <rect x="12" y="22" width="56" height="56" rx="16" fill="#FFE277" stroke="#3C2C20" stroke-width="6"/>
                        <path d="M 15,50 A 25,25 0 0,1 65,50 Z" fill="#FFC4C4" stroke="#3C2C20" stroke-width="4"/>
                        <path d="M 15,50 A 25,25 0 0,0 65,50 Z" fill="#FFFDF9" stroke="#3C2C20" stroke-width="4"/>
                        <line x1="12" y1="50" x2="68" y2="50" stroke="#3C2C20" stroke-width="6"/>
                        <circle cx="40" cy="50" r="10" fill="#FFFDF9" stroke="#3C2C20" stroke-width="4"/>
                        <circle cx="40" cy="50" r="4" fill="#3C2C20"/>
                    </svg>
                    <h2 class="fw-bold text-dark mt-1" style="font-family: var(--font-title);">Trainer Login</h2>
                </a>
                <p class="text-muted small">Sign in to order your specialty Poké delicacies!</p>
            </div>
            
            <!-- Error Alert -->
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger border-2 border-danger d-flex align-items-center gap-2 py-2" role="alert" style="border-radius: var(--radius-sm);">
                    <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                    <small class="fw-bold"><?php echo htmlspecialchars($error_message); ?></small>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form action="login.php" method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label fw-bold small" style="font-family: var(--font-title);">Username</label>
                    <div class="input-group">
                        <span class="input-group-text border-2 border-dark" style="background-color: var(--bg-pastel-yellow);"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="username" id="username" class="form-control form-control-cozy border-2 border-dark border-start-0" placeholder="Enter username" required autocomplete="username">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label fw-bold small" style="font-family: var(--font-title);">Password</label>
                    <div class="input-group">
                        <span class="input-group-text border-2 border-dark" style="background-color: var(--bg-pastel-yellow);"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password" class="form-control form-control-cozy border-2 border-dark border-start-0" placeholder="Enter password" required autocomplete="current-password">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-login w-100 mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Enter Cafe
                </button>
                
                <div class="text-center mt-3">
                    <p class="small text-muted mb-0">
                        New Trainer? <a href="register.php" class="fw-bold text-dark text-decoration-underline">Register Account</a>
                    </p>
                    <a href="../index.php" class="d-inline-block mt-3 small text-muted text-decoration-none">
                        <i class="bi bi-arrow-left me-1"></i> Back to Homepage
                    </a>
                </div>
            </form>

        </div>
    </div>

    <!-- Bootstrap 5 Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom script animations -->
    <script src="../assets/js/script.js"></script>
</body>
</html>
