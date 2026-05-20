<?php
/**
 * Poké Café - Customer Orders & Payments Portal
 * Displays receipt slips, tracking timelines, and provides simulated gold coin payment actions.
 * Highly documented, modular, and secure.
 */

// 1. Establish PHP Session Security Middleware
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if user is guest
if (!isset($_SESSION['username'])) {
    header("Location: login/login.php");
    exit();
}

// Load database connection early for redirect actions (before HTML output starts)
include_once 'config/koneksi.php';

// 2. Handle simulated payment submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_order_id'])) {
    $pay_id = intval($_POST['pay_order_id']);
    $u_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;
    
    // Update order to Paid and change status to Preparing
    $update_query = "UPDATE `orders` SET `payment_status` = 'Paid', `status` = 'Preparing' WHERE `id` = ? AND `user_id` = ?";
    $stmt_pay = mysqli_prepare($conn, $update_query);
    if ($stmt_pay) {
        mysqli_stmt_bind_param($stmt_pay, "ii", $pay_id, $u_id);
        mysqli_stmt_execute($stmt_pay);
        mysqli_stmt_close($stmt_pay);
        
        // Save flag in session to trigger gold coin explosion on reload!
        $_SESSION['payment_success_trigger'] = true;
    }
    
    header("Location: orders.php");
    exit();
}

// Set directory level to 0 (root folder) and load header layout
$dir_level = 0;
include_once 'includes/header.php';

// 3. Fetch orders for current Trainer
$orders = [];
$u_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? 0;

if (isset($conn) && $conn) {
    $query = "SELECT * FROM `orders` WHERE `user_id` = ? ORDER BY `created_at` DESC";
    $stmt_fetch = mysqli_prepare($conn, $query);
    if ($stmt_fetch) {
        mysqli_stmt_bind_param($stmt_fetch, "i", $u_id);
        mysqli_stmt_execute($stmt_fetch);
        $result = mysqli_stmt_get_result($stmt_fetch);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                // Fetch nested items for each order
                $order_id = $row['id'];
                $items = [];
                $items_query = "SELECT * FROM `order_items` WHERE `order_id` = ?";
                $stmt_items = mysqli_prepare($conn, $items_query);
                if ($stmt_items) {
                    mysqli_stmt_bind_param($stmt_items, "i", $order_id);
                    mysqli_stmt_execute($stmt_items);
                    $items_res = mysqli_stmt_get_result($stmt_items);
                    if ($items_res) {
                        while ($item_row = mysqli_fetch_assoc($items_res)) {
                            $items[] = $item_row;
                        }
                    }
                    mysqli_stmt_close($stmt_items);
                }
                $row['items'] = $items;
                $orders[] = $row;
            }
        }
        mysqli_stmt_close($stmt_fetch);
    }
}
?>

<!-- Full-Screen Canvas Overlay for Golden Coin Burst Particles -->
<canvas id="coinCanvas" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 9999; display: none;"></canvas>

<div class="container my-5">

    <div class="text-center mb-5 scroll-reveal">
        <span class="hero-subtitle">🐾 Kanto Receipt Office 🐾</span>
        <h2 class="display-5 fw-bold mt-2" style="font-family: var(--font-title); color: var(--color-brown-dark);">My Poké-Orders Receipt Portal</h2>
        <p class="text-muted">Track your active orders, pay with Poké-Gold, and monitor Pikachu's kitchen progress in real-time.</p>
        <div class="mx-auto" style="width: 80px; height: 5px; background: var(--color-brown-dark); border-radius: 5px;"></div>
    </div>

    <?php if (empty($orders)): ?>
        <!-- ========================================================= -->
        <!-- EMPTY STATE LAYOUT                                        -->
        <!-- ========================================================= -->
        <div class="card text-center p-5 animate-card border border-3 border-dark mx-auto scroll-reveal" style="max-width: 600px; background-color: var(--bg-light-yellow); border-radius: var(--radius-lg); box-shadow: var(--shadow-flat);">
            <div class="display-1 mb-3">🧺</div>
            <h3 class="fw-bold" style="font-family: var(--font-title); color: var(--color-brown-dark);">No Orders Registered Yet!</h3>
            <p class="text-muted mb-4">Your backpack is empty! Stop by our specialty shop menu to order some delicious pastries and warm lattes.</p>
            <div>
                <a href="index.php#menu" class="btn btn-warning border-3 border-dark fw-bold px-4 py-3" style="font-family: var(--font-title); border-radius: var(--radius-sm); box-shadow: 3px 3px 0px var(--color-brown-dark);">
                    <i class="bi bi-shop me-1"></i> Visit Café Menu
                </a>
            </div>
        </div>
    <?php else: ?>
        
        <!-- ========================================================= -->
        <!-- TRAINER ORDERS RECEIPT VIEW                               -->
        <!-- ========================================================= -->
        <div class="row justify-content-center">
            <div class="col-lg-10 col-xl-9">
                <div class="d-flex flex-column gap-5">
                    <?php foreach ($orders as $order): ?>
                        <div class="card border border-3 border-dark animate-card scroll-reveal" style="background-color: var(--bg-light-yellow); border-radius: var(--radius-lg); box-shadow: var(--shadow-flat); overflow: hidden;">
                            
                            <!-- Card Header (Order Metadata) -->
                            <div class="card-header border-bottom border-3 border-dark d-flex flex-wrap justify-content-between align-items-center p-3 gap-2" style="background-color: var(--color-brown-medium);">
                                <div>
                                    <span class="badge bg-dark border border-light fw-bold" style="font-size: 0.95rem; font-family: var(--font-title);">
                                        Receipt #PC-<?php echo sprintf('%05d', $order['id']); ?>
                                    </span>
                                    <small class="text-muted ms-2 fw-semibold">
                                        <i class="bi bi-clock me-1"></i> <?php echo date('M d, Y, h:i A', strtotime($order['created_at'])); ?>
                                    </small>
                                </div>
                                <div class="d-flex gap-2">
                                    <!-- Payment Status Badge -->
                                    <?php if ($order['payment_status'] === 'Paid'): ?>
                                        <span class="badge bg-success border border-dark text-white fw-bold px-3 py-2" style="font-family: var(--font-title);">Paid 🪙</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger border border-dark text-white fw-bold px-3 py-2" style="font-family: var(--font-title);">Unpaid 🚨</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card-body p-4 p-md-5">
                                <div class="row g-4">
                                    
                                    <!-- Receipt Slip Column -->
                                    <div class="col-md-6 border-end-md" style="border-right: 2px dashed var(--color-cream-dark);">
                                        <h4 class="fw-bold mb-4" style="font-family: var(--font-title); color: var(--color-brown-dark); text-decoration: underline; text-underline-offset: 4px;">
                                            <i class="bi bi-receipt me-1"></i> Trainer Slip
                                        </h4>
                                        
                                        <!-- Items List -->
                                        <div class="d-flex flex-column gap-3 mb-4">
                                            <?php 
                                            $subtotal = 0;
                                            foreach ($order['items'] as $item): 
                                                $item_total = $item['price'] * $item['quantity'];
                                                $subtotal += $item_total;
                                            ?>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <span class="fw-bold text-dark text-truncate d-inline-block" style="max-width: 160px; font-size: 0.95rem;"><?php echo htmlspecialchars($item['product_name']); ?></span>
                                                        <small class="text-muted d-block" style="font-size: 0.8rem;">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?> &times; <?php echo $item['quantity']; ?></small>
                                                    </div>
                                                    <span class="fw-bold text-dark" style="font-size: 0.95rem;">Rp <?php echo number_format($item_total, 0, ',', '.'); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <hr style="border-top: 2px dashed var(--color-cream-dark); margin: 1.5rem 0;">
                                        
                                        <!-- Totals Area -->
                                        <div class="d-flex flex-column gap-2 mb-4">
                                            <div class="d-flex justify-content-between text-muted small">
                                                <span>Subtotal</span>
                                                <span>Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between text-muted small">
                                                <span>Poké-Tax (10%)</span>
                                                <span>Rp <?php echo number_format($subtotal * 0.1, 0, ',', '.'); ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-2">
                                                <span class="fw-bold text-dark fs-5">Grand Total</span>
                                                <span class="fw-bold text-success fs-4" style="font-family: var(--font-title);">Rp <?php echo number_format($order['total_price'], 0, ',', '.'); ?></span>
                                            </div>
                                        </div>
                                        
                                        <!-- Interactive Payment Trigger -->
                                        <?php if ($order['payment_status'] === 'Unpaid'): ?>
                                            <div class="alert alert-warning border border-2 border-warning text-dark d-flex align-items-center gap-2 small p-2" style="border-radius: var(--radius-sm);">
                                                <i class="bi bi-info-circle-fill fs-5"></i>
                                                <span>Orders must be paid to initiate Pikachu's kitchen prep!</span>
                                            </div>
                                            
                                            <!-- Simple Post Form triggered with simulated coin burst delay -->
                                            <form id="pay-form-<?php echo $order['id']; ?>" method="POST" action="orders.php" class="d-grid mt-3">
                                                <input type="hidden" name="pay_order_id" value="<?php echo $order['id']; ?>">
                                                <button type="button" onclick="triggerCoinPayment(<?php echo $order['id']; ?>)" class="btn btn-warning border-3 border-dark fw-bold btn-lg py-3" style="border-radius: var(--radius-sm); font-family: var(--font-title); box-shadow: 4px 4px 0 var(--color-brown-dark); transition: var(--transition-bounce);">
                                                    Pay with Poké-Gold 🪙
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <div class="alert alert-success border border-2 border-success text-success fw-bold d-flex align-items-center justify-content-center gap-2 p-3 mt-3 mb-0" style="border-radius: var(--radius-sm); font-family: var(--font-title);">
                                                <i class="bi bi-check-circle-fill fs-4"></i> Receipt fully paid with Poké-Gold!
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Delivery Timeline Tracking Column -->
                                    <div class="col-md-6 ps-md-4 d-flex flex-column justify-content-between">
                                        <div>
                                            <h4 class="fw-bold mb-4" style="font-family: var(--font-title); color: var(--color-brown-dark); text-decoration: underline; text-underline-offset: 4px;">
                                                <i class="bi bi-truck me-1"></i> Delivery Progress
                                            </h4>
                                            
                                            <!-- Steps Timeline Container -->
                                            <div class="d-flex flex-column gap-4 position-relative py-2" style="padding-left: 2.2rem;">
                                                <!-- Timeline vertical backbone line -->
                                                <div style="position: absolute; left: 13px; top: 15px; bottom: 15px; width: 4px; background-color: var(--color-cream-dark); border-radius: 4px; z-index: 1;"></div>
                                                
                                                <!-- Step 1: Order Registered -->
                                                <div class="d-flex align-items-center position-relative">
                                                    <!-- Circle Marker Indicator -->
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center border border-2 border-dark" style="position: absolute; left: -42px; width: 30px; height: 30px; z-index: 2; background-color: #3C2C20; color: white;">
                                                        <i class="bi bi-file-earmark-text-fill small"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-0 text-dark" style="font-family: var(--font-title);">Order Registered</h6>
                                                        <small class="text-muted small">Slip added in Kanto database.</small>
                                                    </div>
                                                </div>
                                                
                                                <!-- Step 2: Preparing by Pikachu -->
                                                <?php 
                                                $prep_active = ($order['payment_status'] === 'Paid' && ($order['status'] === 'Preparing' || $order['status'] === 'Out for Delivery' || $order['status'] === 'Completed')); 
                                                $is_prep_current = ($order['status'] === 'Preparing');
                                                ?>
                                                <div class="d-flex align-items-center position-relative">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center border border-2 border-dark" 
                                                         style="position: absolute; left: -42px; width: 30px; height: 30px; z-index: 2; background-color: <?php echo $prep_active ? '#FFE277' : 'var(--bg-cream)'; ?>; color: <?php echo $prep_active ? 'black' : 'var(--color-brown-medium)'; ?>;">
                                                        <i class="bi bi-fire small"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-0 <?php echo $prep_active ? 'text-dark' : 'text-muted'; ?>" style="font-family: var(--font-title);">
                                                            Preparing by Pikachu 🍳
                                                        </h6>
                                                        <small class="text-muted small">Our yellow baristas are cooking.</small>
                                                        
                                                        <!-- Fun Cooking Micro-animation if current step -->
                                                        <?php if ($is_prep_current): ?>
                                                            <div class="mt-2 text-warning d-flex align-items-center gap-2 small fw-bold">
                                                                <span class="spinner-grow spinner-grow-sm" role="status" aria-hidden="true"></span>
                                                                <span>Pikachu is baking your sweets! ⚡</span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                
                                                <!-- Step 3: Out for Delivery by Pidgeot -->
                                                <?php 
                                                $deliv_active = ($order['payment_status'] === 'Paid' && ($order['status'] === 'Out for Delivery' || $order['status'] === 'Completed')); 
                                                $is_deliv_current = ($order['status'] === 'Out for Delivery');
                                                ?>
                                                <div class="d-flex align-items-center position-relative">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center border border-2 border-dark" 
                                                         style="position: absolute; left: -42px; width: 30px; height: 30px; z-index: 2; background-color: <?php echo $deliv_active ? '#FFC4C4' : 'var(--bg-cream)'; ?>; color: <?php echo $deliv_active ? 'black' : 'var(--color-brown-medium)'; ?>;">
                                                        <i class="bi bi-send-fill small"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-0 <?php echo $deliv_active ? 'text-dark' : 'text-muted'; ?>" style="font-family: var(--font-title);">
                                                            Out for Delivery by Pidgeot 🦅
                                                        </h6>
                                                        <small class="text-muted small">Helper wings carrying your bag.</small>
                                                        
                                                        <!-- Flying Micro-animation if current step -->
                                                        <?php if ($is_deliv_current): ?>
                                                            <div class="mt-2 text-primary d-flex align-items-center gap-2 small fw-bold animate-pulse">
                                                                <i class="bi bi-airplane-fill rotate-45 d-inline-block"></i> Pidgeot is soaring to your table!
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                
                                                <!-- Step 4: Completed -->
                                                <?php $comp_active = ($order['payment_status'] === 'Paid' && $order['status'] === 'Completed'); ?>
                                                <div class="d-flex align-items-center position-relative">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center border border-2 border-dark" 
                                                         style="position: absolute; left: -42px; width: 30px; height: 30px; z-index: 2; background-color: <?php echo $comp_active ? '#8BE4A0' : 'var(--bg-cream)'; ?>; color: <?php echo $comp_active ? 'black' : 'var(--color-brown-medium)'; ?>;">
                                                        <i class="bi bi-check-lg small"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-0 <?php echo $comp_active ? 'text-dark' : 'text-muted'; ?>" style="font-family: var(--font-title);">
                                                            Completed 🥞
                                                        </h6>
                                                        <small class="text-muted small">Enjoy your delicious café traits!</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Footer Badge displaying current processing stage -->
                                        <div class="mt-4 p-3 d-flex align-items-center justify-content-between" style="background-color: var(--bg-cream); border: var(--border-thin); border-radius: var(--radius-sm);">
                                            <span class="small text-muted fw-semibold">Status:</span>
                                            <?php
                                            $st = $order['status'];
                                            if ($order['payment_status'] === 'Unpaid') {
                                                echo '<span class="badge bg-secondary border border-dark text-white fw-bold">Awaiting Payment 🪙</span>';
                                            } else if ($st === 'Preparing') {
                                                echo '<span class="badge bg-warning border border-dark text-dark fw-bold">Pikachu Cooking 🍳</span>';
                                            } else if ($st === 'Out for Delivery') {
                                                echo '<span class="badge bg-info border border-dark text-white fw-bold">Pidgeot Flying 🦅</span>';
                                            } else if ($st === 'Completed') {
                                                echo '<span class="badge bg-success border border-dark text-white fw-bold">Ready to Eat! 🥞</span>';
                                            } else {
                                                echo '<span class="badge bg-dark border border-dark text-white fw-bold">Pending Approval 🍃</span>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
    <?php endif; ?>

</div>

<!-- ========================================================= -->
<!-- GOLD COIN CANVAS PARTICLE PHYSICS GENERATOR (AESTHETIC)   -->
<!-- ========================================================= -->
<script>
    // Particle Class representing a single falling/spinning Gold Coin
    class CoinParticle {
        constructor(canvasWidth, canvasHeight) {
            this.canvasWidth = canvasWidth;
            this.canvasHeight = canvasHeight;
            this.x = canvasWidth / 2 + (Math.random() - 0.5) * 80;
            this.y = canvasHeight / 2 + 50;
            this.radius = 12 + Math.random() * 8;
            this.vx = (Math.random() - 0.5) * 16;
            this.vy = -18 - Math.random() * 12; // Initial explosive upwards velocity
            this.gravity = 0.55;
            this.rotation = Math.random() * Math.PI * 2;
            this.vRotation = (Math.random() - 0.5) * 0.25;
            this.scaleY = Math.random(); // Used for 3D spin effect
            this.vScale = 0.08 + Math.random() * 0.06;
            this.color = '#FFE277';
            this.border = '#3C2C20';
            this.opacity = 1.0;
            this.decay = 0.008 + Math.random() * 0.005;
        }

        update() {
            this.x += this.vx;
            this.y += this.vy;
            this.vy += this.gravity; // Apply gravitational pull down
            this.rotation += this.vRotation;
            this.scaleY += this.vScale;
            if (this.scaleY > 1 || this.scaleY < 0) {
                this.vScale = -this.vScale; // Spin flip
            }
            this.opacity -= this.decay;
        }

        draw(ctx) {
            ctx.save();
            ctx.translate(this.x, this.y);
            ctx.rotate(this.rotation);
            ctx.scale(1, Math.sin(this.scaleY));
            ctx.globalAlpha = Math.max(0, this.opacity);
            
            // Draw Gold Coin border & body
            ctx.beginPath();
            ctx.arc(0, 0, this.radius, 0, Math.PI * 2);
            ctx.fillStyle = this.color;
            ctx.fill();
            ctx.lineWidth = 3;
            ctx.strokeStyle = this.border;
            ctx.stroke();
            
            // Inner coin details (sparkle ring)
            ctx.beginPath();
            ctx.arc(0, 0, this.radius * 0.6, 0, Math.PI * 2);
            ctx.lineWidth = 1.5;
            ctx.strokeStyle = '#D1A110';
            ctx.stroke();
            
            // Inner 'P' for Poké-Gold symbol
            ctx.font = `bold ${this.radius * 0.9}px 'Courier New', Courier, monospace`;
            ctx.fillStyle = '#3C2C20';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('P', 0, 0);
            
            ctx.restore();
        }
    }

    let canvas, ctx;
    let particles = [];
    let animationFrameId;

    function runCoinShower() {
        canvas = document.getElementById('coinCanvas');
        if (!canvas) return;
        
        ctx = canvas.getContext('2d');
        canvas.style.display = 'block';
        
        // Match canvas physical dimensions to window viewport
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);
        
        // Spawn 45 golden coins exploding outwards!
        for (let i = 0; i < 45; i++) {
            particles.push(new CoinParticle(canvas.width, canvas.height));
        }
        
        animate();
    }

    function resizeCanvas() {
        if (!canvas) return;
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }

    function animate() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        // Update and draw each particle
        particles.forEach((p, idx) => {
            p.update();
            p.draw(ctx);
            // Remove faded out particles
            if (p.opacity <= 0 || p.y > canvas.height + 50) {
                particles.splice(idx, 1);
            }
        });
        
        if (particles.length > 0) {
            animationFrameId = requestAnimationFrame(animate);
        } else {
            canvas.style.display = 'none';
            cancelAnimationFrame(animationFrameId);
        }
    }

    /**
     * Triggered when clicking 'Pay with Poké-Gold' on the order receipt.
     * Fires explosion, delays form action, then triggers post.
     */
    function triggerCoinPayment(orderId) {
        runCoinShower();
        
        // Delay form submission for 900ms to let the player watch the golden coins fly!
        setTimeout(() => {
            document.getElementById(`pay-form-${orderId}`).submit();
        }, 900);
    }
</script>

<?php if (isset($_SESSION['payment_success_trigger'])): ?>
    <!-- Check if a successful payment transaction just completed to run gold burst automatically -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            runCoinShower();
            // Show a cute browser pop-up to reinforce success
            if (typeof showPokeToast === "function") {
                showPokeToast(
                    "Poké-Gold Paid! 🪙",
                    "Payment verified! Pikachu has started cooking your pastries in the Kanto kitchen!",
                    "🪙"
                );
            }
        });
    </script>
    <?php unset($_SESSION['payment_success_trigger']); ?>
<?php endif; ?>

<?php
// 4. Import the Footer (Contains Floating Basket & Modals & Scripts)
include_once 'includes/footer.php';
?>
