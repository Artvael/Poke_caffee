<?php
// Start PHP session
session_start();

// Include database connection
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
$success_message = '';

// Handle POST registration request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validations
    if (empty($username) || empty($password) || empty($confirm_password)) {
        $error_message = "Trainer, please fill in all fields! 🐾";
    } elseif (strlen($username) < 3) {
        $error_message = "Username must be at least 3 characters long! 🐾";
    } elseif ($password !== $confirm_password) {
        $error_message = "Oops! Passwords do not match. 🐾";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters for security! 🐾";
    } else {
        // Check if username already exists
        $stmt_check = @mysqli_prepare($conn, "SELECT `id` FROM `users` WHERE `username` = ? LIMIT 1");
        if ($stmt_check) {
            @mysqli_stmt_bind_param($stmt_check, "s", $username);
            @mysqli_stmt_execute($stmt_check);
            @mysqli_stmt_store_result($stmt_check);
            $num_rows = @mysqli_stmt_num_rows($stmt_check);
            @mysqli_stmt_close($stmt_check);
            
            if ($num_rows > 0) {
                $error_message = "Sorry, that username is already taken by another Trainer! 🐾";
            } else {
                // Securely hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $role = 'pelanggan';
                
                // Insert new user into database
                $stmt_insert = @mysqli_prepare($conn, "INSERT INTO `users` (`username`, `password`, `role`) VALUES (?, ?, ?)");
                if ($stmt_insert) {
                    @mysqli_stmt_bind_param($stmt_insert, "sss", $username, $hashed_password, $role);
                    if (@mysqli_stmt_execute($stmt_insert)) {
                        $success_message = "Registration successful! Welcome to the café family! 🎉";
                        // Automatically redirect to login page after 2 seconds
                        header("refresh:2;url=login.php");
                    } else {
                        $error_message = "Something went wrong during registration. Please try again.";
                    }
                    @mysqli_stmt_close($stmt_insert);
                } else {
                    $error_message = "Database query error. Please contact a server admin.";
                }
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
    <title>Poké Café - Trainer Registration</title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .register-card {
            background-color: var(--bg-light-yellow);
            border: var(--border-thick);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-flat);
            max-width: 450px;
            width: 100%;
            padding: 2.5rem;
            transition: var(--transition-bounce);
        }
        .register-card:hover {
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
        .btn-register {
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
        .btn-register:hover {
            background-color: var(--color-primary-hover);
            transform: translate(-2px, -2px);
            box-shadow: 5px 5px 0px var(--color-brown-dark);
        }
    </style>
</head>
<body>

    <div class="register-container">
        <div class="register-card">
            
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
                    <h2 class="fw-bold text-dark mt-1" style="font-family: var(--font-title);">Trainer Register</h2>
                </a>
                <p class="text-muted small">Create your account to join Kanto's finest dining spot!</p>
            </div>
            
            <!-- Success Alert -->
            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success border-2 border-success d-flex align-items-center gap-2 py-2" role="alert" style="border-radius: var(--radius-sm);">
                    <i class="bi bi-patch-check-fill text-success fs-5"></i>
                    <small class="fw-bold"><?php echo htmlspecialchars($success_message); ?></small>
                </div>
            <?php endif; ?>

            <!-- Error Alert -->
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger border-2 border-danger d-flex align-items-center gap-2 py-2" role="alert" style="border-radius: var(--radius-sm);">
                    <i class="bi bi-exclamation-octagon-fill text-danger fs-5"></i>
                    <small class="fw-bold"><?php echo htmlspecialchars($error_message); ?></small>
                </div>
            <?php endif; ?>

            <!-- Register Form -->
            <form action="register.php" method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label fw-bold small" style="font-family: var(--font-title);">Choose Username</label>
                    <div class="input-group">
                        <span class="input-group-text border-2 border-dark" style="background-color: var(--bg-pastel-yellow);"><i class="bi bi-person-plus-fill"></i></span>
                        <input type="text" name="username" id="username" class="form-control form-control-cozy border-2 border-dark border-start-0" placeholder="Username (min 3 chars)" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label fw-bold small" style="font-family: var(--font-title);">Password</label>
                    <div class="input-group">
                        <span class="input-group-text border-2 border-dark" style="background-color: var(--bg-pastel-yellow);"><i class="bi bi-lock-fill"></i></span>
                        <input type="password" name="password" id="password" class="form-control form-control-cozy border-2 border-dark border-start-0" placeholder="Password (min 6 chars)" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label fw-bold small" style="font-family: var(--font-title);">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text border-2 border-dark" style="background-color: var(--bg-pastel-yellow);"><i class="bi bi-check-lg"></i></span>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-cozy border-2 border-dark border-start-0" placeholder="Retype password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-register w-100 mb-3" <?php echo !empty($success_message) ? 'disabled' : ''; ?>>
                    <i class="bi bi-check-circle-fill me-1"></i> Register Journey
                </button>
                
                <div class="text-center mt-3">
                    <p class="small text-muted mb-0">
                        Already registered? <a href="login.php" class="fw-bold text-dark text-decoration-underline">Sign In here</a>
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
