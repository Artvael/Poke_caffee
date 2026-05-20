<?php
/**
 * Poké Café - Reusable Footer Component
 * Modular and highly documented for clear school review and easy color/styling edits.
 */

// Compute Relative Paths for Subdirectories
$dir_level = isset($dir_level) ? $dir_level : 0;
$prefix = str_repeat('../', $dir_level);
?>

    <!-- ========================================================= -->
    <!-- FOOTER SECTION (Pallet Town Address & Hours)              -->
    <!-- ========================================================= -->
    <footer id="footer-section" class="py-5" style="background-color: var(--color-brown-medium); border-top: var(--border-thick);">
        <div class="container text-center">
            <h3 class="footer-logo mb-3" style="font-family: var(--font-title); color: var(--color-brown-dark);">
                <i class="bi bi-lightning-charge-fill text-warning"></i> Poké Café
            </h3>
            <p class="mb-4 text-muted" style="max-width: 600px; margin: 0 auto;">
                The ultimate cozy retreat for trainers and their Pokémon companions. Stop by for coffee and stay for the magic.
            </p>
            
            <div class="row justify-content-center g-4 my-2 text-start" style="max-width: 800px; margin: 0 auto;">
                <div class="col-md-4">
                    <h5 class="fw-bold" style="font-family: var(--font-title); color: var(--color-brown-dark);"><i class="bi bi-geo-alt-fill text-danger me-1"></i> Address</h5>
                    <p class="text-muted small">
                        12 Poké-Ball Way,<br>
                        Pallet Town, Kanto Region
                    </p>
                </div>
                <div class="col-md-4">
                    <h5 class="fw-bold" style="font-family: var(--font-title); color: var(--color-brown-dark);"><i class="bi bi-telephone-fill text-primary me-1"></i> Phone</h5>
                    <p class="text-muted small">
                        Kanto: +62 812-3456-7890<br>
                        Oak Lab: Extension 151
                    </p>
                </div>
                <div class="col-md-4">
                    <h5 class="fw-bold" style="font-family: var(--font-title); color: var(--color-brown-dark);"><i class="bi bi-envelope-fill text-warning me-1"></i> Email</h5>
                    <p class="text-muted small">
                        hello@pokecafe.com<br>
                        order@pokecafe.com
                    </p>
                </div>
            </div>
            
            <div class="mx-auto mt-5" style="max-width: 600px; border-top: 1.5px dashed var(--color-brown-dark); padding-top: 1.5rem;">
                <p class="small mb-0 text-muted">
                    &copy; 2026 Poké Café. Handcrafted with love. Pokémon is a trademark of Nintendo/Game Freak/Creatures.
                </p>
            </div>
        </div>
    </footer>

    <!-- ========================================================= -->
    <!-- FLOATING POKÉ-BASKET BUTTON                               -->
    <!-- ========================================================= -->
    <div class="floating-cart-container" id="floating-cart" style="display: none;">
        <button class="btn btn-warning border-3 border-dark rounded-circle shadow-flat position-fixed p-0 d-flex align-items-center justify-content-center" 
                style="bottom: 30px; right: 30px; width: 65px; height: 65px; z-index: 1050; border: 3px solid var(--color-brown-dark); transition: transform 0.2s ease;"
                data-bs-toggle="modal" data-bs-target="#cartModal" id="cart-button">
            <i class="bi bi-cart-fill fs-3 text-dark"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-circle bg-danger border border-light" 
                  id="cart-badge" style="font-size: 0.85rem; padding: 0.4em 0.6em; border: 2px solid var(--color-brown-dark) !important; color: white;">
                0
            </span>
        </button>
    </div>

    <!-- ========================================================= -->
    <!-- SHOPPING CART MODAL (Poké-Basket Drawer)                  -->
    <!-- ========================================================= -->
    <div class="modal fade modal-cozy" id="cartModal" tabindex="-1" aria-labelledby="cartModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background-color: var(--bg-light-yellow); border: var(--border-thick); border-radius: var(--radius-lg); box-shadow: var(--shadow-flat);">
                <div class="modal-header" style="border-bottom: 2px dashed var(--color-cream-dark); padding: 1.5rem 1.5rem 1rem;">
                    <h5 class="modal-title fw-bold" id="cartModalLabel" style="font-family: var(--font-title); color: var(--color-brown-dark);">
                        <i class="bi bi-basket3-fill text-warning me-2"></i> Your Poké-Basket
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="border: 2px solid var(--color-brown-dark); border-radius: 50%; opacity: 1; padding: 0.5em; background-color: var(--bg-cream);"></button>
                </div>
                <div class="modal-body" style="padding: 2rem;">
                    <!-- Cart Items Container -->
                    <div id="cart-items-list" class="d-flex flex-column gap-3 mb-4" style="max-height: 350px; overflow-y: auto; padding-right: 5px;">
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-shop fs-1 d-block mb-2"></i>
                            Your basket is empty, Trainer! Grab some coffee.
                        </div>
                    </div>

                    <!-- Receipt Summary -->
                    <div id="receipt-summary" class="p-3 mb-4" style="background-color: var(--bg-cream); border: var(--border-thin); border-radius: var(--radius-md);">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Subtotal</span>
                            <span class="fw-bold text-dark small" id="cart-subtotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">Poké Tax (10%)</span>
                            <span class="fw-bold text-dark small" id="cart-tax">Rp 0</span>
                        </div>
                        <hr style="border-top: 2px dashed var(--color-cream-dark); margin: 0.8rem 0;">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">Total Bill</span>
                            <span class="fs-4 fw-bold text-success" id="cart-total" style="font-family: var(--font-title);">Rp 0</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top: 2px dashed var(--color-cream-dark); padding: 1rem 1.5rem 1.5rem;" id="cart-footer">
                    <button type="button" class="btn btn-outline-dark border-2 font-weight-bold" data-bs-dismiss="modal" style="border-radius: var(--radius-sm); font-family: var(--font-title);">
                        Keep Browsing
                    </button>
                    <!-- Form-based Checkout Processor -->
                    <form id="checkout-form" method="POST" action="<?php echo $prefix; ?>checkout.php" class="d-inline">
                        <input type="hidden" name="cart_data" id="cart-hidden-input">
                        <button type="button" class="btn btn-warning border-3 border-dark fw-bold px-4" id="btn-pay" onclick="handlePayCheckout()" style="border-radius: var(--radius-sm); font-family: var(--font-title); box-shadow: 3px 3px 0px var(--color-brown-dark);">
                            Pay with Poké-Gold 🪙
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- JAVASCRIPT IMPORTS & CLIENT-SIDE CORE CONTROLLER          -->
    <!-- ========================================================= -->
    
    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom animations and scroll controller -->
    <script src="<?php echo $prefix; ?>assets/js/script.js"></script>
    
    <script>
        // Check if user session exists (passed securely from PHP to JS context)
        const isTrainerLoggedIn = <?php echo isset($_SESSION['username']) ? 'true' : 'false'; ?>;
        
        document.addEventListener('DOMContentLoaded', function () {
            // Cart loading triggers
            updateCartUI();
        });

        // Initialize Basket Cart Array from Local Storage
        let cart = JSON.parse(localStorage.getItem('poke_cart')) || [];

        /**
         * Re-renders the shopping cart drawer, badges, taxes and totals.
         */
        function updateCartUI() {
            const listContainer = document.getElementById('cart-items-list');
            const badge = document.getElementById('cart-badge');
            const floatingCart = document.getElementById('floating-cart');
            const subtotalEl = document.getElementById('cart-subtotal');
            const taxEl = document.getElementById('cart-tax');
            const totalEl = document.getElementById('cart-total');
            const payBtn = document.getElementById('btn-pay');
            
            // Save current cart status locally to browser storage
            localStorage.setItem('poke_cart', JSON.stringify(cart));
            
            // Recalculate quantity badges
            const totalCount = cart.reduce((sum, item) => sum + item.quantity, 0);
            if (badge) badge.innerText = totalCount;
            
            // Show/Hide Floating Poké-Basket Button depending on item count
            if (totalCount > 0) {
                if (floatingCart) floatingCart.style.display = 'block';
                if (payBtn) payBtn.disabled = false;
            } else {
                if (floatingCart) floatingCart.style.display = 'none';
                if (payBtn) payBtn.disabled = true;
            }
            
            if (!listContainer) return;
            
            if (totalCount === 0) {
                listContainer.innerHTML = `
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-basket-fill fs-1 d-block mb-2"></i>
                        Your basket is empty, Trainer!<br>Order some treats.
                    </div>
                `;
                if (subtotalEl) subtotalEl.innerText = "Rp 0";
                if (taxEl) taxEl.innerText = "Rp 0";
                if (totalEl) totalEl.innerText = "Rp 0";
                return;
            }
            
            // Render items in list container
            let html = '';
            let subtotal = 0;
            
            cart.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                subtotal += itemTotal;
                html += `
                    <div class="d-flex align-items-center justify-content-between p-2 mb-2" style="background-color: var(--bg-cream); border: var(--border-thin); border-radius: var(--radius-sm);">
                        <div class="d-flex align-items-center gap-2">
                            <img src="${item.image}" alt="${item.name}" style="width: 45px; height: 45px; object-fit: cover; border: 2px solid var(--color-brown-dark); border-radius: var(--radius-sm);">
                            <div>
                                <div class="fw-bold text-dark small text-truncate" style="max-width: 140px;" title="${item.name}">${item.name}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">Rp ${numberFormat(item.price)}</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="d-flex align-items-center border border-2 border-dark rounded bg-light" style="padding: 1px 3px;">
                                <button class="btn btn-sm p-0 px-1 border-0 fw-bold" onclick="changeQty(${index}, -1)"><i class="bi bi-minus"></i></button>
                                <span class="px-2 fw-bold text-dark" style="font-size: 0.85rem;">${item.quantity}</span>
                                <button class="btn btn-sm p-0 px-1 border-0 fw-bold" onclick="changeQty(${index}, 1)"><i class="bi bi-plus"></i></button>
                            </div>
                            <button class="btn btn-link text-danger p-0 border-0 ms-1" onclick="removeItem(${index})"><i class="bi bi-trash-fill fs-5"></i></button>
                        </div>
                    </div>
                `;
            });
            
            listContainer.innerHTML = html;
            
            // Tax is set at 10% for cozy Pallet Town upkeep!
            const tax = subtotal * 0.1;
            const total = subtotal + tax;
            
            if (subtotalEl) subtotalEl.innerText = "Rp " + numberFormat(subtotal);
            if (taxEl) taxEl.innerText = "Rp " + numberFormat(tax);
            if (totalEl) totalEl.innerText = "Rp " + numberFormat(total);
        }

        // Formats large integer numbers into dotted rupiah format (e.g. 45000 -> 45.000)
        function numberFormat(num) {
            return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        /**
         * Triggered when a Trainer clicks 'Order' on any product card on the home page.
         */
        function orderItem(name, price, image) {
            const existing = cart.find(item => item.name === name);
            if (existing) {
                existing.quantity += 1;
            } else {
                cart.push({ name, price, image, quantity: 1 });
            }
            
            updateCartUI();
            
            // Alert with a cute toast or standard popup fallback
            if (typeof showPokeToast === "function") {
                showPokeToast(
                    "Added to Basket! 🥞",
                    `1x "${name}" has been placed in your Poké-Basket. Click the floating cart button to view and pay!`,
                    "🥞"
                );
            } else {
                alert(`🎉 Added to Basket, Trainer!\n1x "${name}" has been placed in your Poké-Basket.`);
            }
        }

        // Quantity modifier controls (+ / - buttons)
        function changeQty(index, delta) {
            cart[index].quantity += delta;
            if (cart[index].quantity <= 0) {
                cart.splice(index, 1);
            }
            updateCartUI();
        }

        // Removes item entirely from basket
        function removeItem(index) {
            cart.splice(index, 1);
            updateCartUI();
        }

        /**
         * Validates login state and submits the checkout form.
         * Saves database transactions securely.
         */
        function handlePayCheckout() {
            if (!isTrainerLoggedIn) {
                alert("✨ Trainer, Please Log In First! ✨\n\nWe need to register your Kanto trainer ID to place your order. Don't worry, your basket is saved!");
                // Store relative route back to login securely
                window.location.href = "<?php echo $prefix; ?>login/login.php";
                return;
            }
            
            if (cart.length === 0) {
                alert("Your basket is empty, Trainer!");
                return;
            }
            
            // Write JSON structure into the hidden input and submit the form to checkout.php
            document.getElementById('cart-hidden-input').value = JSON.stringify(cart);
            document.getElementById('checkout-form').submit();
        }
    </script>
</body>
</html>
