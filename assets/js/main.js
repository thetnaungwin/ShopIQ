// Main JavaScript file for LuxeLane eCommerce
document.addEventListener("DOMContentLoaded", function () {
  // Initialize all components
  initAuth();
  initHeroSlider();
  initCart();
  initWishlist();
  initSearch();
  initModals();
  initCategories();
  loadFeaturedProducts();
  loadCategories();
  updateCartCount();
  updateWishlistCount();
  initMobileNav();
});

// Authentication System
function initAuth() {
  const loginBtn = document.getElementById("loginBtn");
  const logoutBtn = document.getElementById("logoutBtn");
  const loginForm = document.getElementById("loginForm");
  const registerForm = document.getElementById("registerForm");
  const switchToLogin = document.getElementById("switchToLogin");
  const switchToRegister = document.getElementById("switchToRegister");

  if (loginBtn) {
    loginBtn.addEventListener("click", () => openModal("loginModal"));
  }

  if (logoutBtn) {
    logoutBtn.addEventListener("click", function (e) {
      e.preventDefault();
      // Clear session and redirect
      if (confirm("Are you sure you want to logout?")) {
        handleLogoutRedirect();
      } else {
        return;
      }
    });
  }

  if (loginForm) {
    loginForm.addEventListener("submit", handleLogin);
  }

  if (registerForm) {
    registerForm.addEventListener("submit", handleRegister);
  }

  if (switchToLogin) {
    switchToLogin.addEventListener("click", (e) => {
      e.preventDefault();
      closeModal("registerModal");
      openModal("loginModal");
    });
  }

  if (switchToRegister) {
    switchToRegister.addEventListener("click", (e) => {
      e.preventDefault();
      closeModal("loginModal");
      openModal("registerModal");
    });
  }

  // Handle admin dropdown
  initAdminDropdown();

  // Initialize Google Sign-In button into the login and register modals
  initGoogleSignIn();
}

// Initialize admin dropdown functionality
function initAdminDropdown() {
  const adminDropdown = document.querySelector(".dropdown");
  const adminToggle = document.querySelector(".dropdown-toggle");
  const adminMenu = document.querySelector(".dropdown-menu");

  if (adminDropdown && adminToggle && adminMenu) {
    // Toggle dropdown on click
    adminToggle.addEventListener("click", (e) => {
      e.preventDefault();
      e.stopPropagation();
      adminMenu.classList.toggle("active");
    });

    // Keep dropdown open when clicking inside
    adminMenu.addEventListener("click", (e) => {
      e.stopPropagation();
    });

    // Close dropdown when clicking outside
    document.addEventListener("click", (e) => {
      if (!adminDropdown.contains(e.target)) {
        adminMenu.classList.remove("active");
      }
    });
  }
}

// Handle Login
async function handleLogin(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  formData.append("action", "login");

  showLoading(true);

  try {
    const response = await fetch("auth.php", {
      method: "POST",
      headers: {
        "X-Requested-With": "XMLHttpRequest", // Corrected typo
      },
      body: formData,
    });

    // Read as text first to diagnose any HTML/notices, then parse JSON
    const rawText = await response.text();
    if (!response.ok) {
      console.error("Login HTTP error raw:", rawText);
      throw new Error(`HTTP error! Status: ${response.status}`);
    }

    let result;
    try {
      result = JSON.parse(rawText);
    } catch (err) {
      console.error("Login non-JSON response:", rawText);
      throw new Error("Invalid JSON response from server");
    }
    console.log("Login response:", result); // Log the entire result for debugging

    if (result.success) {
      // Check for success explicitly
      showToast("success", "Login Successful", "Welcome back!");
      setTimeout(() => {
        window.location.replace("https://php-d5b13.wasmer.app/"); // Added trailing slash
      }, 1000);
    } else {
      console.log("Login failed, result:", result); // Log the result object if login fails
      showToast(
        "error",
        "Login Failed",
        result.message || "Unknown error occurred"
      );
    }
  } catch (error) {
    console.error("Error during login:", error);
    showToast("error", "Error", "Something went wrong. Please try again.");
  } finally {
    showLoading(false);
  }
}

// Handle Register
async function handleRegister(e) {
  e.preventDefault();
  const formData = new FormData(e.target);
  formData.append("action", "register");

  showLoading(true);

  try {
    const response = await fetch("auth.php", {
      method: "POST",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
      body: formData,
    });

    const rawText = await response.text();
    if (!response.ok) {
      console.error("Register HTTP error raw:", rawText);
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    let result;
    try {
      result = JSON.parse(rawText);
    } catch (err) {
      console.error("Register non-JSON response:", rawText);
      throw new Error("Invalid JSON response from server");
    }
    console.log("Register response:", result); // Log the entire result for debugging

    if (result.success) {
      showToast(
        "success",
        "Registration Successful",
        "Account created successfully!"
      );
      setTimeout(() => {
        closeModal("registerModal");
        openModal("loginModal");
      }, 1500);
    } else {
      showToast("error", "Registration Failed", result.message || "Unknown error occurred");
    }
  } catch (error) {
    showToast("error", "Error", "Something went wrong. Please try again.");
  } finally {
    showLoading(false);
  }
}

// Handle Logout with Redirect
async function handleLogoutRedirect() {
  showLoading(true);

  try {
    const formData = new FormData();
    formData.append("action", "logout");

    const response = await fetch("auth.php", {
      method: "POST",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
      body: formData,
    });

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const responseText = await response.text();

    let result;
    try {
      result = JSON.parse(responseText);
    } catch (parseError) {
      console.error("JSON parse error:", parseError);
      throw new Error("Invalid JSON response from server");
    }

    if (result.success) {
      // Clear JavaScript user data immediately
      window.user = null;
      document.body.classList.remove("logged-in");

      // Update UI to reflect logged-out state
      updateUIAfterLogout();

      // Show success message and redirect
      showToast("success", "Logged Out", "You have been logged out successfully.");
      setTimeout(() => {
        window.location.replace("https://php-d5b13.wasmer.app/");
      }, 1000);
    } else {
      showToast(
        "error",
        "Logout Failed",
        result.message || "Unknown error occurred"
      );
    }
  } catch (error) {
    console.error("Logout error:", error);
    // Even if there's an error, redirect to homepage
    window.location.replace("https://php-d5b13.wasmer.app/");
  } finally {
    showLoading(false);
  }
}

// Handle Logout (original function for backward compatibility)
async function handleLogout() {
  showLoading(true);

  try {
    const formData = new FormData();
    formData.append("action", "logout");

    const response = await fetch("auth.php", {
      method: "POST",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
      body: formData,
    });

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const responseText = await response.text();
    console.log("Raw response:", responseText);

    let result;
    try {
      result = JSON.parse(responseText);
    } catch (parseError) {
      console.error("JSON parse error:", parseError);
      throw new Error("Invalid JSON response from server");
    }

    console.log("Logout response:", result);

    if (result.success) {
      // Clear JavaScript user data immediately
      window.user = null;
      document.body.classList.remove("logged-in");

      // Update UI to reflect logged-out state
      updateUIAfterLogout();

      showToast(
        "success",
        "Logged Out",
        "You have been logged out successfully."
      );
      setTimeout(() => {
        window.location.replace("https://php-d5b13.wasmer.app/");
      }, 1000);
    } else {
      showToast(
        "error",
        "Logout Failed",
        result.message || "Unknown error occurred"
      );
    }
  } catch (error) {
    console.error("Logout error:", error);
    showToast("error", "Error", "Something went wrong. Please try again.");
  } finally {
    showLoading(false);
  }
}

// Update UI after logout
function updateUIAfterLogout() {
  // Hide user menu and show auth buttons
  const userMenu = document.querySelector(".user-menu");
  if (userMenu) {
    userMenu.innerHTML = `
            <div class="auth-buttons">
                <button class="btn btn-icon btn-primary" id="loginBtn" aria-label="Login" title="Login">
                    <img src="https://cdn-icons-png.flaticon.com/512/6681/6681204.png" alt="Login" width="20" height="20">
                </button>
            </div>
        `;

    // Re-attach event listeners to new buttons
    const loginBtn = document.getElementById("loginBtn");

    if (loginBtn) {
      loginBtn.addEventListener("click", () => openModal("loginModal"));
    }
  }

  // Update wishlist and cart counts
  const wishlistCount = document.getElementById("wishlistCount");
  const cartCount = document.getElementById("cartCount");

  if (wishlistCount) wishlistCount.textContent = "0";
  if (cartCount) cartCount.textContent = "0";
}

// Hero Slider
function initHeroSlider() {
  const slides = document.querySelectorAll(".hero-slide");
  const indicators = document.querySelectorAll(".indicator");
  const prevBtn = document.querySelector(".hero-prev");
  const nextBtn = document.querySelector(".hero-next");
  let currentSlide = 0;

  function showSlide(index) {
    slides.forEach((slide, i) => {
      slide.classList.toggle("active", i === index);
    });

    indicators.forEach((indicator, i) => {
      indicator.classList.toggle("active", i === index);
    });
  }

  function nextSlide() {
    currentSlide = (currentSlide + 1) % slides.length;
    showSlide(currentSlide);
  }

  function prevSlide() {
    currentSlide = (currentSlide - 1 + slides.length) % slides.length;
    showSlide(currentSlide);
  }

  if (prevBtn) prevBtn.addEventListener("click", prevSlide);
  if (nextBtn) nextBtn.addEventListener("click", nextSlide);

  indicators.forEach((indicator, index) => {
    indicator.addEventListener("click", () => {
      currentSlide = index;
      showSlide(currentSlide);
    });
  });

  // Auto-slide every 5 seconds
  setInterval(nextSlide, 5000);
}

// Cart System
function initCart() {
  // Add to cart buttons
  document.addEventListener("click", async (e) => {
    if (
      e.target.classList.contains("add-to-cart") ||
      e.target.closest(".add-to-cart")
    ) {
      e.preventDefault();
      const button = e.target.classList.contains("add-to-cart")
        ? e.target
        : e.target.closest(".add-to-cart");
      const productId = button.dataset.productId;

      if (productId) {
        await addToCart(productId, 1);
      }
    }
  });
}

// Add to Cart
async function addToCart(productId, quantity = 1) {
  showLoading(true);

  try {
    const formData = new FormData();
    formData.append("action", "add_to_cart");
    formData.append("product_id", productId);
    formData.append("quantity", quantity);
    formData.append("session_id", getSessionId());

    const response = await fetch("cart.php", {
      method: "POST",
      body: formData,
    });

    const result = await response.json();

    if (result.success) {
      showToast(
        "success",
        "Added to Cart",
        "Item added to your cart successfully!"
      );
      updateCartCount();
    } else {
      if (result.require_login) {
        showToast(
          "warning",
          "Login Required",
          "Please login to add items to your cart"
        );
        // Show login modal
        openModal("loginModal");
      } else {
        showToast("error", "Error", result.message);
      }
    }
  } catch (error) {
    showToast("error", "Error", "Something went wrong. Please try again.");
  } finally {
    showLoading(false);
  }
}

// Update Cart Count
async function updateCartCount() {
  try {
    const sessionId = getSessionId();
    const response = await fetch(
      `cart.php?action=get_count&session_id=${sessionId}`
    );
    const result = await response.json();

    const cartCount = document.getElementById("cartCount");
    if (cartCount) {
      cartCount.textContent = result.count || 0;
      cartCount.style.display = result.count > 0 ? "block" : "none";
    }
  } catch (error) {
    console.error("Error updating cart count:", error);
  }
}

// Wishlist System
function initWishlist() {
  document.addEventListener("click", async (e) => {
    if (
      e.target.classList.contains("wishlist-btn") ||
      e.target.closest(".wishlist-btn")
    ) {
      e.preventDefault();
      const button = e.target.classList.contains("wishlist-btn")
        ? e.target
        : e.target.closest(".wishlist-btn");
      const productId = button.dataset.productId;

      if (productId) {
        await toggleWishlist(productId);
      }
    }
  });
}

// Toggle Wishlist
async function toggleWishlist(productId) {
  console.log("toggleWishlist called for product:", productId);
  console.log("isLoggedIn():", isLoggedIn());

  if (!isLoggedIn()) {
    console.log("User not logged in, showing login modal");
    showToast(
      "warning",
      "Login Required",
      "Please login to add items to your wishlist."
    );
    openModal("loginModal");
    return;
  }

  console.log("User is logged in, proceeding with wishlist toggle");
  showLoading(true);

  try {
    const formData = new FormData();
    formData.append("action", "toggle_wishlist");
    formData.append("product_id", productId);

    console.log("Sending wishlist request...");
    const response = await fetch("wishlist.php", {
      method: "POST",
      body: formData,
    });

    const result = await response.json();
    console.log("Wishlist response:", result);

    if (result.success) {
      showToast("success", "Wishlist Updated", result.message);
      updateWishlistCount();
      updateWishlistButtons(productId, result.in_wishlist);
    } else {
      showToast("error", "Error", result.message);
    }
  } catch (error) {
    console.error("Wishlist error:", error);
    showToast("error", "Error", "Something went wrong. Please try again.");
  } finally {
    showLoading(false);
  }
}

// Update Wishlist Count
async function updateWishlistCount() {
  if (!isLoggedIn()) return;

  try {
    const response = await fetch("wishlist.php?action=get_count");
    const result = await response.json();

    const wishlistCount = document.getElementById("wishlistCount");
    if (wishlistCount) {
      wishlistCount.textContent = result.count || 0;
      wishlistCount.style.display = result.count > 0 ? "block" : "none";
    }
  } catch (error) {
    console.error("Error updating wishlist count:", error);
  }
}

// Update Wishlist Buttons
function updateWishlistButtons(productId, inWishlist) {
  const buttons = document.querySelectorAll(
    `[data-product-id="${productId}"].wishlist-btn`
  );
  buttons.forEach((button) => {
    const icon = button.querySelector("i");
    if (icon) {
      icon.className = inWishlist ? "fas fa-heart" : "far fa-heart";
    }
    button.classList.toggle("active", inWishlist);
  });
}

// Search System
function initSearch() {
  const searchForm = document.getElementById("searchForm");
  const searchInput = document.getElementById("searchInput");

  if (searchForm) {
    searchForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const query = searchInput.value.trim();
      if (query) {
        window.location.href = `products.php?search=${encodeURIComponent(
          query
        )}`;
      }
    });
  }
}

// Modal System
function initModals() {
  const modals = document.querySelectorAll(".modal");
  const closeButtons = document.querySelectorAll(".modal-close");

  closeButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const modal = button.closest(".modal");
      closeModal(modal.id);
    });
  });

  modals.forEach((modal) => {
    modal.addEventListener("click", (e) => {
      if (e.target === modal) {
        closeModal(modal.id);
      }
    });
  });

  // Close modal on Escape key
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      const activeModal = document.querySelector(".modal.active");
      if (activeModal) {
        closeModal(activeModal.id);
      }
    }
  });
}

// Open Modal
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add("active");
    document.body.style.overflow = "hidden";

    // When opening auth modals, (re)render Google Sign-In button
    if (modalId === "loginModal" || modalId === "registerModal") {
      renderGoogleButton();
    }
  }
}

// Close Modal
function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove("active");
    document.body.style.overflow = "";
  }
}

// Categories System
function initCategories() {
  const categoriesToggle = document.querySelector(".categories-toggle");
  const categoriesDropdown = document.getElementById("categoriesDropdown");

  if (categoriesToggle && categoriesDropdown) {
    categoriesToggle.addEventListener("click", () => {
      categoriesDropdown.classList.toggle("active");
    });

    // Close dropdown when clicking outside
    document.addEventListener("click", (e) => {
      if (
        !categoriesToggle.contains(e.target) &&
        !categoriesDropdown.contains(e.target)
      ) {
        categoriesDropdown.classList.remove("active");
      }
    });
  }
}

// Load Featured Products
async function loadFeaturedProducts() {
  try {
    const response = await fetch("api/products.php?featured=1&limit=8");
    const products = await response.json();

    const container = document.getElementById("featuredProducts");
    if (container && products.length > 0) {
      container.innerHTML = products
        .map((product) => createProductCard(product))
        .join("");
    }
  } catch (error) {
    console.error("Error loading featured products:", error);
  }
}

// Load Categories
async function loadCategories() {
  try {
    const response = await fetch("api/categories.php");
    const categories = await response.json();

    const container = document.getElementById("categoriesGrid");
    const dropdown = document.getElementById("categoriesDropdown");

    if (container && categories.length > 0) {
      container.innerHTML = categories
        .map((category) => createCategoryCard(category))
        .join("");
    }

    if (dropdown && categories.length > 0) {
      dropdown.innerHTML = categories
        .map((category) => createCategoryDropdownItem(category))
        .join("");
    }
  } catch (error) {
    console.error("Error loading categories:", error);
  }
}

// Mobile Navigation Toggle
function initMobileNav() {
  const toggleButton = document.querySelector(".mobile-menu-toggle");
  const navMenu = document.querySelector(".nav-menu");

  if (!toggleButton || !navMenu) return;

  toggleButton.addEventListener("click", function () {
    const isOpen = navMenu.classList.toggle("open");
    toggleButton.setAttribute("aria-expanded", isOpen ? "true" : "false");
  });

  // Optional: close menu when clicking outside on mobile
  document.addEventListener("click", function (e) {
    const navContent = document.querySelector(".nav-content");
    if (!navContent) return;
    const clickedOutside = !navContent.contains(e.target);
    if (clickedOutside && navMenu.classList.contains("open")) {
      navMenu.classList.remove("open");
      toggleButton.setAttribute("aria-expanded", "false");
    }
  });
}

// Create Product Card
function createProductCard(product) {
  const discount = product.discount_price
    ? calculateDiscount(product.price, product.discount_price)
    : 0;
  const currentPrice = product.discount_price || product.price;

  return `
        <div class="product-card fade-in">
            <div class="product-image">
                <img src="${
                  product.primary_image || "assets/images/placeholder.jpg"
                }" alt="${product.name}">
                ${
                  discount > 0
                    ? `<div class="product-badge">-${discount}%</div>`
                    : ""
                }
                <div class="product-actions">
                    <button class="action-btn wishlist-btn" data-product-id="${
                      product.id
                    }" title="Add to Wishlist">
                        <i class="far fa-heart"></i>
                    </button>
                    <button class="action-btn" title="Quick View">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="product-info">
                <div class="product-category">${
                  product.category_name || "Uncategorized"
                }</div>
                <h3 class="product-title">${product.name}</h3>
                <div class="product-price">
                    <span class="price-current">$${currentPrice.toFixed(
                      2
                    )}</span>
                    ${
                      product.discount_price
                        ? `<span class="price-original">$${product.price.toFixed(
                            2
                          )}</span>`
                        : ""
                    }
                </div>
                <div class="product-rating">
                    <div class="stars">★★★★★</div>
                    <span class="rating-text">(4.5)</span>
                </div>
                <button class="add-to-cart" data-product-id="${product.id}">
                    Add to Cart
                </button>
            </div>
        </div>
    `;
}

// Create Category Card
function createCategoryCard(category) {
  return `
        <div class="category-card fade-in">
            <div class="category-image">
                <i class="fas fa-${getCategoryIcon(category.name)}"></i>
            </div>
            <div class="category-info">
                <h3 class="category-title">${category.name}</h3>
                <div class="category-count">${
                  category.product_count || 0
                } products</div>
                <a href="products.php?category=${
                  category.id
                }" class="btn btn-outline">Shop Now</a>
            </div>
        </div>
    `;
}

// Create Category Dropdown Item
function createCategoryDropdownItem(category) {
  return `
        <a href="products.php?category=${category.id}" class="dropdown-item">
            <i class="fas fa-${getCategoryIcon(category.name)}"></i>
            ${category.name}
        </a>
    `;
}

// Get Category Icon
function getCategoryIcon(categoryName) {
  const icons = {
    Furniture: "couch",
    Clothing: "tshirt",
    Shoes: "shoe-prints",
    Accessories: "bag",
    Electronics: "laptop",
    "Men's Clothing": "male",
    "Women's Clothing": "female",
    Backpacks: "backpack",
    Hats: "hat-cowboy",
    Jewelry: "gem",
  };

  return icons[categoryName] || "tag";
}

// Calculate Discount Percentage
function calculateDiscount(originalPrice, discountPrice) {
  return Math.round(((originalPrice - discountPrice) / originalPrice) * 100);
}

// Utility Functions
function getSessionId() {
  let sessionId = sessionStorage.getItem("session_id");
  if (!sessionId) {
    sessionId =
      "sess_" + Date.now() + "_" + Math.random().toString(36).substr(2, 9);
    sessionStorage.setItem("session_id", sessionId);
  }
  return sessionId;
}

function isLoggedIn() {
  return (
    document.body.classList.contains("logged-in") ||
    (typeof window.user !== "undefined" && window.user.id)
  );
}

// Show Loading Spinner
function showLoading(show) {
  const spinner = document.getElementById("loadingSpinner");
  if (spinner) {
    spinner.classList.toggle("active", show);
  }
}

// Show Toast Notification
function showToast(type, title, message) {
  const container = document.getElementById("toastContainer");
  if (!container) return;

  const toast = document.createElement("div");
  toast.className = `toast ${type}`;

  const icon =
    type === "success"
      ? "check-circle"
      : type === "error"
      ? "exclamation-circle"
      : type === "warning"
      ? "exclamation-triangle"
      : "info-circle";

  toast.innerHTML = `
        <i class="fas fa-${icon} toast-icon"></i>
        <div class="toast-content">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close">&times;</button>
    `;

  container.appendChild(toast);

  // Show toast
  setTimeout(() => toast.classList.add("show"), 100);

  // Close button
  const closeBtn = toast.querySelector(".toast-close");
  closeBtn.addEventListener("click", () => removeToast(toast));

  // Auto remove after 5 seconds
  setTimeout(() => removeToast(toast), 5000);
}

// Remove Toast
function removeToast(toast) {
  toast.classList.remove("show");
  setTimeout(() => {
    if (toast.parentNode) {
      toast.parentNode.removeChild(toast);
    }
  }, 300);
}

// Newsletter Form
document.addEventListener("DOMContentLoaded", function () {
  const newsletterForm = document.getElementById("newsletterForm");
  if (newsletterForm) {
    newsletterForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const email = e.target.querySelector('input[type="email"]').value;

      if (email) {
        showToast(
          "success",
          "Subscribed!",
          "Thank you for subscribing to our newsletter."
        );
        e.target.reset();
      }
    });
  }
});

// Smooth scrolling for anchor links
document.addEventListener("click", function (e) {
  if (e.target.matches('a[href^="#"]')) {
    e.preventDefault();
    const target = document.querySelector(e.target.getAttribute("href"));
    if (target) {
      target.scrollIntoView({ behavior: "smooth" });
    }
  }
});

// Lazy loading for images
function initLazyLoading() {
  const images = document.querySelectorAll("img[data-src]");
  const imageObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        const img = entry.target;
        img.src = img.dataset.src;
        img.classList.remove("lazy");
        imageObserver.unobserve(img);
      }
    });
  });

  images.forEach((img) => imageObserver.observe(img));
}

// Initialize lazy loading when DOM is ready
document.addEventListener("DOMContentLoaded", initLazyLoading);

// =====================
// Google Sign-In (GIS)
// =====================
let googleScriptLoaded = false;
let googleInitQueued = false;

function initGoogleSignIn() {
  // Create container near login form if not exists
  const loginForm = document.getElementById("loginForm");
  if (loginForm && !document.getElementById("googleSignInContainer")) {
    const container = document.createElement("div");
    container.id = "googleSignInContainer";
    container.style.marginTop = "12px";
    loginForm.parentNode.insertBefore(container, loginForm.nextSibling);
  }

  // Create container near register form if not exists
  const regForm = document.getElementById("registerForm");
  if (regForm && !document.getElementById("googleRegisterContainer")) {
    const divider = document.createElement("div");
    divider.className = "auth-divider";
    divider.style.margin = "12px 0";
    divider.innerHTML = "<span>or</span>";

    const regContainer = document.createElement("div");
    regContainer.id = "googleRegisterContainer";
    regContainer.style.marginTop = "12px";

    regForm.parentNode.insertBefore(divider, regForm.nextSibling);
    regForm.parentNode.insertBefore(regContainer, divider.nextSibling);
  }

  // Load GIS script once
  if (!document.getElementById("google-gis-sdk")) {
    const s = document.createElement("script");
    s.id = "google-gis-sdk";
    s.src = "https://accounts.google.com/gsi/client";
    s.async = true;
    s.defer = true;
    s.onload = () => {
      googleScriptLoaded = true;
      renderGoogleButton();
    };
    document.head.appendChild(s);
  } else {
    googleScriptLoaded = true;
    renderGoogleButton();
  }
}

function renderGoogleButton() {
  if (
    !googleScriptLoaded ||
    !window.google ||
    !google.accounts ||
    !google.accounts.id
  ) {
    return;
  }

  const containers = [
    document.getElementById("googleSignInContainer"),
    document.getElementById("googleRegisterContainer"),
  ].filter(Boolean);

  if (containers.length === 0) return;

  // Initialize with your client ID (keep in sync with config/google.php)
  const clientId =
    "320429457040-o3pv01e3ma0bojek4oicr4e93618br35.apps.googleusercontent.com";
  try {
    google.accounts.id.initialize({
      client_id: clientId,
      callback: handleGoogleResponse,
      ux_mode: "popup",
    });

    containers.forEach((container) => {
      // Clear existing
      container.innerHTML = "";
      google.accounts.id.renderButton(container, {
        theme: "outline",
        size: "large",
        text: "signup_with",
        shape: "rectangular",
        logo_alignment: "left",
      });
    });
    // Optionally: google.accounts.id.prompt();
  } catch (e) {
    // no-op
  }
}

async function handleGoogleResponse(resp) {
  if (!resp || !resp.credential) {
    showToast("error", "Google Sign-In", "No credential received.");
    return;
  }
  showLoading(true);
  try {
    const body = new URLSearchParams({
      action: "google_login",
      id_token: resp.credential,
    });
    const response = await fetch("auth.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-Requested-With": "XMLHttpRequest",
      },
      body,
    });
    const result = await response.json();
    if (result.success) {
      showToast("success", "Login Successful", "Signed in with Google.");
      setTimeout(() => window.location.reload(), 800);
    } else {
      showToast(
        "error",
        "Google Sign-In Failed",
        result.message || "Try again."
      );
    }
  } catch (e) {
    showToast("error", "Google Sign-In", "Network error.");
  } finally {
    showLoading(false);
  }
}
