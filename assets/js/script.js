/**
 * Poké Café - Modern Web Interaction Script
 * Premium micro-interactions, spring physics, 3D perspective tilts, click bursts, and scroll trackers.
 */
document.addEventListener("DOMContentLoaded", () => {
    console.log("🐾 Poké Café: Kanto Shift Ready, Trainer!");

    // ==========================================================================
    // 1. DYNAMIC CURSOR INJECTION & LERP ENGINE
    // ==========================================================================
    const isMobile = window.matchMedia("(max-width: 991px)").matches || ('ontouchstart' in window);
    
    let cursorDot = null;
    let cursorRing = null;
    let cursorTooltip = null;

    let mouseX = 0, mouseY = 0;
    let dotX = 0, dotY = 0;
    let ringX = 0, ringY = 0;
    let isCursorActive = false;
    let firstMove = true;

    if (!isMobile) {
        // Inject Custom Cursor Elements
        cursorDot = document.createElement("div");
        cursorDot.className = "custom-cursor cursor-hidden";
        cursorDot.id = "custom-cursor-dot";

        cursorRing = document.createElement("div");
        cursorRing.className = "custom-cursor-ring cursor-hidden";
        cursorRing.id = "custom-cursor-ring";

        cursorTooltip = document.createElement("span");
        cursorTooltip.className = "cursor-tooltip";
        cursorTooltip.id = "cursor-tooltip";

        cursorRing.appendChild(cursorTooltip);
        document.body.appendChild(cursorDot);
        document.body.appendChild(cursorRing);

        // Tracking Mouse Move
        document.addEventListener("mousemove", (e) => {
            mouseX = e.clientX;
            mouseY = e.clientY;

            if (firstMove) {
                dotX = ringX = mouseX;
                dotY = ringY = mouseY;
                firstMove = false;
                // Kick off requestAnimationFrame render loop
                requestAnimationFrame(tick);
            }

            if (!isCursorActive) {
                cursorDot.classList.remove("cursor-hidden");
                cursorRing.classList.remove("cursor-hidden");
                document.body.classList.add("custom-cursor-active");
                isCursorActive = true;
            }
        });

        // Hide Cursor on leaving viewport
        document.addEventListener("mouseleave", () => {
            if (cursorDot && cursorRing) {
                cursorDot.classList.add("cursor-hidden");
                cursorRing.classList.add("cursor-hidden");
                document.body.classList.remove("custom-cursor-active");
                isCursorActive = false;
            }
        });

        // Event Delegation for Cursor Morphing & Contextual Tooltips
        document.addEventListener("mouseover", (e) => {
            const target = e.target.closest("a, button, select, input, textarea, [role='button'], .filter-btn, .cafe-btn, .btn");
            if (!target) {
                document.body.classList.remove("cursor-hover-link", "cursor-hover-order", "cursor-hover-ban", "cursor-hover-cook");
                return;
            }

            const text = (target.innerText || target.value || "").toLowerCase();
            const classes = target.className.toLowerCase();

            // Reset hover states
            document.body.classList.remove("cursor-hover-link", "cursor-hover-order", "cursor-hover-ban", "cursor-hover-cook");

            if (classes.includes("cafe-btn") || text.includes("order")) {
                document.body.classList.add("cursor-hover-order");
                cursorTooltip.innerText = "Order 🥞";
            } else if (classes.includes("danger") || text.includes("delete") || text.includes("ban") || text.includes("hapus") || text.includes("cancel")) {
                document.body.classList.add("cursor-hover-ban");
                cursorTooltip.innerText = "Delete 🗑️";
            } else if (classes.includes("success") || text.includes("cook") || text.includes("add") || text.includes("create") || text.includes("tambah") || text.includes("save")) {
                document.body.classList.add("cursor-hover-cook");
                cursorTooltip.innerText = "Cook 🍳";
            } else if (text.includes("login") || text.includes("register") || text.includes("masuk") || text.includes("daftar")) {
                document.body.classList.add("cursor-hover-cook");
                cursorTooltip.innerText = "Key 🔑";
            } else {
                document.body.classList.add("cursor-hover-link");
            }
        });

        document.addEventListener("mouseout", (e) => {
            const target = e.target.closest("a, button, select, input, textarea, [role='button'], .filter-btn, .cafe-btn, .btn");
            if (target) {
                document.body.classList.remove("cursor-hover-link", "cursor-hover-order", "cursor-hover-ban", "cursor-hover-cook");
            }
        });
    }

    // ==========================================================================
    // 2. HERO SPARKLES INITIALIZATION & CENTRAL RENDER LOOP (LOCKED 60FPS)
    // ==========================================================================
    const heroSection = document.getElementById("hero-section");
    if (heroSection) {
        // Wrap sparkles' contents dynamically in a child span to avoid conflicts with CSS keyframes
        const sparkles = document.querySelectorAll(".hero-sparkle");
        sparkles.forEach(sparkle => {
            const content = sparkle.innerHTML;
            sparkle.innerHTML = `<span class="sparkle-inner" style="display:inline-block;will-change:transform;transition:transform 0.1s ease-out;">${content}</span>`;
        });
    }

    function tick() {
        // A. Custom Spring Cursor Lerp Calculations
        if (!isMobile && !firstMove) {
            dotX += (mouseX - dotX) * 0.4;
            dotY += (mouseY - dotY) * 0.4;
            ringX += (mouseX - ringX) * 0.16;
            ringY += (mouseY - ringY) * 0.16;

            if (cursorDot && cursorRing) {
                cursorDot.style.transform = `translate3d(${dotX}px, ${dotY}px, 0)`;
                cursorRing.style.transform = `translate3d(${ringX}px, ${ringY}px, 0)`;
            }
        }

        // B. Hero Background Parallax Displacement Calculations
        if (heroSection && !firstMove) {
            const centerX = window.innerWidth / 2;
            const centerY = window.innerHeight / 2;
            const displaceX = mouseX - centerX;
            const displaceY = mouseY - centerY;

            const innerSparkles = document.querySelectorAll(".hero-sparkle .sparkle-inner");
            const factors = [0.03, -0.05, 0.04, -0.02]; // subtle layered depths
            innerSparkles.forEach((inner, idx) => {
                const factor = factors[idx % factors.length];
                const tx = displaceX * factor;
                const ty = displaceY * factor;
                inner.style.transform = `translate3d(${tx}px, ${ty}px, 0)`;
            });
        }

        requestAnimationFrame(tick);
    }

    // ==========================================================================
    // 3. 3D PERSPECTIVE CARD TILT & CURSOR GLARE
    // ==========================================================================
    const cafeCards = document.querySelectorAll(".cafe-card");
    cafeCards.forEach(card => {
        // Inject Glare overlay div dynamically
        if (!card.querySelector(".card-glare")) {
            const glare = document.createElement("div");
            glare.className = "card-glare";
            card.appendChild(glare);
        }

        card.addEventListener("mousemove", (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;

            const xPercent = x / rect.width;
            const yPercent = y / rect.height;

            // Compute degrees of tilt (limit to 12 degrees max for elegance)
            const maxTilt = 12;
            const tiltX = (0.5 - yPercent) * maxTilt;
            const tiltY = (xPercent - 0.5) * maxTilt;

            // Apply 3D transform skew
            card.style.transform = `rotateX(${tiltX.toFixed(2)}deg) rotateY(${tiltY.toFixed(2)}deg) translate3d(-1px, -3px, 10px) scale(1.01)`;
            card.style.boxShadow = "10px 10px 0px var(--color-brown-dark)";

            // Shift dynamic glare grad relative to mouse position
            const glare = card.querySelector(".card-glare");
            if (glare) {
                glare.style.background = `radial-gradient(circle at ${xPercent * 100}% ${yPercent * 100}%, rgba(255, 255, 255, 0.22) 0%, rgba(255, 255, 255, 0) 70%)`;
            }
        });

        card.addEventListener("mouseleave", () => {
            // Spring back flat
            card.style.transform = "rotateX(0deg) rotateY(0deg) translate3d(0, 0, 0) scale(1)";
            card.style.boxShadow = "";

            const glare = card.querySelector(".card-glare");
            if (glare) {
                glare.style.background = "";
            }
        });
    });

    // ==========================================================================
    // 4. MAGICAL CLICK-BURST PARTICLE SPARK FACTORY
    // ==========================================================================
    document.addEventListener("click", (e) => {
        // Don't burst on custom cursor components
        if (e.target.closest(".custom-cursor, .custom-cursor-ring")) return;
        createClickBurst(e.clientX, e.clientY);
    });

    function createClickBurst(x, y) {
        const count = 10;
        const starSvg = `<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/></svg>`;
        const bubbleSvg = `<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="10"/></svg>`;
        const colors = ["#FFE277", "#FFC4C4", "#A0E7E5", "#D3ECA7", "#FFFDF9", "#FFE5B4"];

        for (let i = 0; i < count; i++) {
            const particle = document.createElement("div");
            particle.className = "click-particle";
            particle.style.left = `${x}px`;
            particle.style.top = `${y}px`;
            
            // Randomize styling properties
            const color = colors[Math.floor(Math.random() * colors.length)];
            particle.style.color = color;

            const size = Math.random() * 12 + 6;
            particle.style.width = `${size}px`;
            particle.style.height = `${size}px`;

            particle.innerHTML = Math.random() > 0.45 ? starSvg : bubbleSvg;

            // Radially project particle destination coordinates
            const angle = Math.random() * Math.PI * 2;
            const distance = Math.random() * 85 + 40;
            const dx = Math.cos(angle) * distance;
            const dy = Math.sin(angle) * distance;
            const rot = Math.random() * 270 + 90;

            // Feed destination parameters to CSS GPU variables
            particle.style.setProperty("--dx", `${dx}px`);
            particle.style.setProperty("--dy", `${dy}px`);
            particle.style.setProperty("--rot", `${rot}deg`);

            document.body.appendChild(particle);

            // Execute animation transitions
            setTimeout(() => {
                particle.classList.add("animate");
            }, 15);

            // Automatic garbage collection
            setTimeout(() => {
                particle.remove();
            }, 680);
        }
    }

    // ==========================================================================
    // 5. SPINNING POKÉBALL SCROLL PROGRESS BACK-TO-TOP TRACKER
    // ==========================================================================
    let scrollTracker = document.getElementById("scroll-tracker");
    if (!scrollTracker) {
        scrollTracker = document.createElement("div");
        scrollTracker.id = "scroll-tracker";
        scrollTracker.className = "scroll-tracker";
        scrollTracker.style.opacity = "0";
        scrollTracker.style.transform = "scale(0)";
        scrollTracker.style.pointerEvents = "none";
        
        scrollTracker.innerHTML = `
            <svg class="scroll-circle-svg" width="56" height="56" viewBox="0 0 56 56">
                <circle class="scroll-circle-bg" cx="28" cy="28" r="24" fill="none" />
                <circle class="scroll-circle-progress" id="scroll-circle-progress" cx="28" cy="28" r="24" fill="none" />
            </svg>
            <div class="scroll-pokeball" id="scroll-pokeball">
                <div class="pokeball-half top"></div>
                <div class="pokeball-center-band"></div>
                <div class="pokeball-center-button"></div>
            </div>
        `;
        document.body.appendChild(scrollTracker);
    }

    // Smooth scroll to top of the page when clicking Pokéball
    scrollTracker.addEventListener("click", () => {
        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });
    });

    window.addEventListener("scroll", () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const scrollPercent = scrollHeight > 0 ? (scrollTop / scrollHeight) : 0;

        // Circumference of r=24 is 2 * PI * 24 = 150.796
        const circumference = 150.796;
        const offset = circumference - (scrollPercent * circumference);
        
        const progressPath = document.getElementById("scroll-circle-progress");
        if (progressPath) {
            progressPath.style.strokeDashoffset = offset;
        }

        // Spin Pokéball relative to scroll distance (3.5 full rotations)
        const pokeball = document.getElementById("scroll-pokeball");
        if (pokeball) {
            const rotation = scrollPercent * 360 * 3.5;
            pokeball.style.transform = `rotate(${rotation}deg)`;
        }

        // Display/Hide scroll tracker widget
        if (scrollTop > 120) {
            scrollTracker.style.opacity = "1";
            scrollTracker.style.transform = "scale(1)";
            scrollTracker.style.pointerEvents = "auto";
        } else {
            scrollTracker.style.opacity = "0";
            scrollTracker.style.transform = "scale(0)";
            scrollTracker.style.pointerEvents = "none";
        }
    });

    // ==========================================================================
    // 6. LEGACY AND FALLBACK MICRO-INTERACTIONS
    // ==========================================================================
    // Subtle bounce micro-animation for logo cup
    const logoSvg = document.querySelector(".sidebar-brand svg, .navbar-brand svg");
    if (logoSvg) {
        logoSvg.addEventListener("mouseenter", () => {
            logoSvg.style.transform = "scale(1.1) rotate(15deg)";
            logoSvg.style.transition = "transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275)";
        });
        logoSvg.addEventListener("mouseleave", () => {
            logoSvg.style.transform = "scale(1) rotate(0deg)";
        });
    }

    // Auto-fade default alert banners after 5 seconds
    const alerts = document.querySelectorAll(".alert");
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = "0";
            alert.style.transform = "translateY(-10px)";
            alert.style.transition = "opacity 0.5s ease, transform 0.5s ease";
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // Dynamic Neobrutalist Toast Notification system
    window.showPokeToast = function(title, message, icon = "🍳") {
        let container = document.getElementById("poke-toast-container");
        if (!container) {
            container = document.createElement("div");
            container.id = "poke-toast-container";
            container.className = "position-fixed bottom-0 end-0 p-3";
            container.style.zIndex = "9999";
            document.body.appendChild(container);
        }

        const toast = document.createElement("div");
        toast.className = "poke-toast";
        toast.innerHTML = `
            <div class="poke-toast-icon">${icon}</div>
            <div class="poke-toast-body">
                <div class="poke-toast-title">${title}</div>
                <p class="poke-toast-msg">${message}</p>
            </div>
        `;

        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.add("show");
        }, 50);

        setTimeout(() => {
            toast.classList.remove("show");
            toast.style.transform = "translateX(130%) translateY(10px) scale(0.8)";
            toast.style.opacity = "0";
            toast.style.transition = "all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1)";
            setTimeout(() => {
                toast.remove();
            }, 500);
        }, 4000);
    };

    // Welcome toast for visitors to Poké Café
    if (window.location.pathname.endsWith("index.php") || window.location.pathname.includes("poke_coffee") && !window.location.pathname.includes("login") && !window.location.pathname.includes("admin")) {
        if (!sessionStorage.getItem("welcome_toast_shown")) {
            setTimeout(() => {
                showPokeToast("Welcome back, Trainer! ☕", "Explore Kanto's finest coffee recipes and treats.", "☕");
                sessionStorage.setItem("welcome_toast_shown", "true");
            }, 1000);
        }
    }

    // Intersection Observer scroll reveals
    const revealElements = document.querySelectorAll(".scroll-reveal");
    if ('IntersectionObserver' in window && revealElements.length > 0) {
        const observerOptions = {
            root: null,
            threshold: 0.08,
            rootMargin: "0px 0px -40px 0px"
        };

        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("reveal-active");
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);

        revealElements.forEach(el => revealObserver.observe(el));
    } else {
        revealElements.forEach(el => el.classList.add("reveal-active"));
    }

    // Magnetic Buttons Effect
    const magneticBtns = document.querySelectorAll(".btn-warning, .cafe-btn, .filter-btn");
    magneticBtns.forEach(btn => {
        btn.addEventListener("mousemove", (e) => {
            const rect = btn.getBoundingClientRect();
            const x = e.clientX - rect.left - (rect.width / 2);
            const y = e.clientY - rect.top - (rect.height / 2);
            
            btn.style.transform = `translate(${x * 0.22}px, ${y * 0.22}px) scale(1.02)`;
            btn.style.boxShadow = `${6 - (x * 0.1)}px ${6 - (y * 0.1)}px 0px var(--color-brown-dark)`;
        });
        
        btn.addEventListener("mouseleave", () => {
            btn.style.transform = "";
            btn.style.boxShadow = "";
        });
    });
});
