<?php
/**
 * Poké Café - Main Storefront Homepage
 * Upgraded to use extremely clean, modular includes (header/footer architecture).
 * This makes it super easy to edit and explain to your teacher!
 */

// 1. Set directory level (0 means root folder)
$dir_level = 0;

// 2. Import the Header (Contains Sessions, DB Connection, and Fixed Navbar)
include_once 'includes/header.php';

// 3. Fetch products dynamically from the database
$products = [];
if (isset($conn) && $conn) {
    $result = @mysqli_query($conn, "SELECT * FROM `products` ORDER BY id ASC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $products[] = $row;
        }
    }
}

// Fallback mock items in case of connection failure or empty database
if (empty($products)) {
    $products = [
        [
            'id' => 1,
            'name' => 'Pikachu Latte',
            'description' => 'Creamy cafe latte topped with a dusting of cocoa powder in the shape of a happy Pikachu!',
            'price' => 45000,
            'image' => 'pikachu_latte.png',
            'category' => 'Drinks'
        ],
        [
            'id' => 2,
            'name' => 'Jigglypuff Strawberry Crepe',
            'description' => 'A sweet, pink strawberry crepe filled with fresh whipped cream and strawberry slices, topped with a Jigglypuff face.',
            'price' => 55000,
            'image' => 'jigglypuff_crepe.png',
            'category' => 'Desserts'
        ],
        [
            'id' => 3,
            'name' => 'Bulbasaur Matcha Cake',
            'description' => 'Rich and earthy green tea matcha roll cake shaped like Bulbasaur\'s bulb, served with white chocolate drizzle.',
            'price' => 48000,
            'image' => 'bulbasaur_cake.png',
            'category' => 'Desserts'
        ]
    ];
}
?>

<!-- 🎨 QUICK CUSTOMIZATION GUIDE FOR TEACHERS / STUDENTS:
     ========================================================================
     * Main background details, typography, and buttons are set in assets/css/style.css
     * To change background colors: edit ":root" inside style.css
     * This main section handles the storefront grid and Kanto illustrations.
     ========================================================================
-->

<!-- MAIN WRAPPER CONTAINER -->
<div class="container my-5">

    <!-- ========================================================= -->
    <!-- HERO INTRO SECTION                                        -->
    <!-- ========================================================= -->
    <header class="row hero-card scroll-reveal align-items-center mb-5 mx-1" id="hero-section" style="position: relative;">
        <!-- Floating Sparkles for Poké-Magic -->
        <div class="hero-sparkle sparkle-1">⭐</div>
        <div class="hero-sparkle sparkle-2">🍃</div>
        <div class="hero-sparkle sparkle-3">✨</div>
        <div class="hero-sparkle sparkle-4">☕</div>

        <div class="col-lg-7 text-center text-lg-start mb-4 mb-lg-0 pe-lg-5">
            <span class="hero-subtitle">🐾 Kanto's Favorite Rest Stop 🐾</span>
            <h1 class="display-4 my-3 fw-bold" style="line-height: 1.2; font-family: var(--font-title); color: var(--color-brown-dark);">
                Welcome to the Poké Café, Trainer! ☕✨
            </h1>
            <p class="lead mb-4 text-muted">
                Take a break from catching Pokémon! Fuel your journey with our fresh Pikachu lattes, Snorlax honey toasts, and sweet pastries made with authentic Berries. Friendly helper Pokémon are waiting to take your order!
            </p>
            <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3">
                <a href="#menu" class="btn btn-warning border-3 border-dark btn-lg py-3 px-4 fw-bold" style="font-family: var(--font-title); box-shadow: 4px 4px 0px var(--color-brown-dark); border-radius: 12px; transition: var(--transition-bounce);">
                    <i class="bi bi-cup-hot-fill me-2"></i> Browse Cafe Menu
                </a>
                <a href="#about" class="btn btn-outline-dark border-3 btn-lg py-3 px-4 fw-bold" style="font-family: var(--font-title); border-radius: 12px;">
                    Meet the Staff 🐾
                </a>
            </div>
        </div>
        
        <div class="col-lg-5">
            <div class="text-center float-img">
                <div class="steam-container">
                    <div class="steam-line"></div>
                    <div class="steam-line"></div>
                    <div class="steam-line"></div>
                </div>
                
                <!-- Steaming pure CSS Mug (No external image dependency!) -->
                <div class="cup-wrapper">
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
            </div>
        </div>
    </header>

    <!-- ========================================================= -->
    <!-- DYNAMIC CAFE MENU SECTION (Filters & Grid)                 -->
    <!-- ========================================================= -->
    <section class="my-5 py-3 scroll-reveal" id="menu">
        <div class="text-center mb-5">
            <span class="hero-subtitle">Hand-crafted Poké Treats</span>
            <h2 class="display-5 fw-bold mt-2" style="font-family: var(--font-title); color: var(--color-brown-dark);">Poké Café Specialty Menu 🐾</h2>
            <div class="mx-auto" style="width: 80px; height: 5px; background: var(--color-brown-dark); border-radius: 5px;"></div>
            
            <!-- Category Filters -->
            <div class="d-flex justify-content-center flex-wrap gap-3 mt-4" id="category-filters">
                <button class="filter-btn active" data-category="all">
                    <i class="bi bi-grid-fill me-1"></i> All Items
                </button>
                <button class="filter-btn" data-category="drinks">
                    <i class="bi bi-cup-hot-fill me-1"></i> Drinks
                </button>
                <button class="filter-btn" data-category="desserts">
                    <i class="bi bi-cake2-fill me-1"></i> Desserts
                </button>
            </div>
        </div>

        <!-- Product Cards Grid with Relational SQL Database Loop -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="menu-grid">
            <?php foreach ($products as $item): ?>
                <!-- Product Item Card -->
                <div class="col menu-card-item animate-card scroll-reveal" data-category-name="<?php echo strtolower($item['category']); ?>" id="product-card-<?php echo $item['id']; ?>">
                    <div class="cafe-card">
                        <div class="cafe-img-container">
                            <!-- Category Badge -->
                            <span class="cafe-badge badge-<?php echo strtolower($item['category']); ?>">
                                <?php echo htmlspecialchars($item['category']); ?>
                            </span>
                            <!-- Dynamic Local Image Resolver -->
                            <img src="<?php echo getProductImage($item['image'], $dir_level); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="cafe-img">
                        </div>
                        <div class="cafe-card-body">
                            <h3 class="cafe-title text-truncate" title="<?php echo htmlspecialchars($item['name']); ?>">
                                <?php echo htmlspecialchars($item['name']); ?>
                            </h3>
                            <p class="cafe-desc">
                                <?php echo htmlspecialchars($item['description']); ?>
                            </p>
                            <div class="cafe-footer">
                                <span class="cafe-price">
                                    Rp <?php echo number_format($item['price'], 0, ',', '.'); ?>
                                </span>
                                <button class="cafe-btn" onclick="orderItem('<?php echo addslashes($item['name']); ?>', <?php echo $item['price']; ?>, '<?php echo addslashes(getProductImage($item['image'], $dir_level)); ?>')">
                                    Order <i class="bi bi-plus-circle-fill ms-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ========================================================= -->
    <!-- ABOUT COFFEE & PALLET TOWN STORY SECTION                  -->
    <!-- ========================================================= -->
    <section class="row align-items-center py-5 my-5 scroll-reveal" id="about" style="border-top: 2.5px dashed var(--color-cream-dark);">
        <div class="col-lg-6 mb-4 mb-lg-0 text-center float-img">
            <img src="https://images.unsplash.com/photo-1554118811-1e0d58224f24?q=80&w=600&auto=format&fit=crop" class="img-fluid border border-3 border-dark rounded-4 shadow" alt="Cozy Café Interior" style="max-height: 400px; object-fit: cover; box-shadow: 4px 4px 0px var(--color-brown-dark) !important;">
        </div>
        <div class="col-lg-6 ps-lg-5">
            <span class="hero-subtitle">Our Cozy Story</span>
            <h2 class="display-6 fw-bold mt-2" style="font-family: var(--font-title); color: var(--color-brown-dark);">Brewed with Love and Magic ✨</h2>
            <p class="my-4 text-muted">
                Pokémon Café Pallet Town was established to serve baristas and trainers alike. Our cozy shop provides sweet spots where you can interact with wild Pokémon, meet up with local gym trainers, or read your Pokedex over a hot honey-drizzled macchiato.
            </p>
            <div class="row g-3">
                <div class="col-6">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-award-fill fs-3 text-warning"></i>
                        <div>
                            <h5 class="mb-0" style="font-family: var(--font-title);">Pallet Town Best</h5>
                            <small class="text-muted">Certified Cozy Spot</small>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-heart-fill fs-3 text-danger"></i>
                        <div>
                            <h5 class="mb-0" style="font-family: var(--font-title);">Trainer Comfort</h5>
                            <small class="text-muted">Always Welcoming</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div> <!-- END OF MAIN WRAPPER CONTAINER -->

<!-- ========================================================= -->
<!-- CATEGORY FILTER SCRIPTS                                   -->
<!-- ========================================================= -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterButtons = document.querySelectorAll('#category-filters .filter-btn');
        const menuGridItems = document.querySelectorAll('.menu-card-item');

        filterButtons.forEach(button => {
            button.addEventListener('click', function () {
                filterButtons.forEach(btn => btn.classList.remove('active'));
                this.classList.add('active');

                const categoryFilter = this.getAttribute('data-category');

                let visibleIndex = 0;
                menuGridItems.forEach(item => {
                    const itemCategory = item.getAttribute('data-category-name');
                    if (categoryFilter === 'all' || itemCategory === categoryFilter) {
                        item.style.display = 'block';
                        item.style.opacity = 0;
                        item.style.transform = 'translateY(20px) scale(0.96)';
                        setTimeout(() => {
                            item.style.opacity = 1;
                            item.style.transform = 'translateY(0) scale(1)';
                            item.style.transition = 'opacity 0.45s cubic-bezier(0.175, 0.885, 0.32, 1.15), transform 0.45s cubic-bezier(0.175, 0.885, 0.32, 1.15)';
                        }, 50 + (visibleIndex * 60));
                        visibleIndex++;
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        });
    });
</script>

<?php
// 4. Import the Footer (Contains Floating Cart Button, Shopping Cart Modal & Scripts)
include_once 'includes/footer.php';
?>
