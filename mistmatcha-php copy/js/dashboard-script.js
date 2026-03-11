/* MistMatcha - Dashboard Script */

// Dashboard Navigation
document.addEventListener('DOMContentLoaded', function() {
    
    // Navigation links
    const navLinks = document.querySelectorAll('.mm-nav-link');
    const sections = document.querySelectorAll('.dashboard-section');
    
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            
            if (targetId.startsWith('#')) {
                e.preventDefault();
                
                // Remove active class from all sections
                sections.forEach(section => {
                    section.classList.remove('active');
                });
                
                // Add active class to target section
                const targetSection = document.querySelector(targetId);
                if (targetSection) {
                    targetSection.classList.add('active');
                }
                
                // Update URL without scroll
                history.pushState(null, null, targetId);
            }
        });
    });
    
    // Profile dropdown - Fixed version
    const profileDropdown = document.querySelector('.profile-dropdown');
    const profileBtn = document.getElementById('profileBtn');
    const dropdownMenu = document.getElementById('dropdownMenu');
    
    if (profileBtn && dropdownMenu) {
        // Toggle dropdown on button click
        profileBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (profileDropdown && !profileDropdown.contains(e.target)) {
                dropdownMenu.classList.remove('show');
            }
        });
        
        // Prevent dropdown close when clicking inside
        dropdownMenu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }
    
    // Cart functionality
    const cartBtns = document.querySelectorAll('.js-add-cart');
    const cartCount = document.getElementById('cartCount');
    let cartItems = [];
    
    // Helper to update cart count badge
    function updateCartCount() {
        if (cartCount) {
            const totalItems = cartItems.reduce((sum, item) => sum + (item.qty || 1), 0);
            cartCount.textContent = totalItems;
            cartCount.style.display = totalItems > 0 ? 'flex' : 'none';
        }
    }
    
    cartBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.id;
            const productName = this.dataset.name;
            const productImg = this.dataset.img;
            const productPrice = parseFloat(this.closest('.product-info').querySelector('.product-price').textContent.replace('$', ''));
            
            // Check if item already exists in cart
            const existingItem = cartItems.find(item => item.id === productId);
            
            if (existingItem) {
                existingItem.qty += 1;
            } else {
                // Add to cart with quantity
                cartItems.push({
                    id: productId,
                    name: productName,
                    img: productImg,
                    price: productPrice,
                    qty: 1
                });
            }
            
            // Update cart count
            updateCartCount();
            
            // Show added feedback
            this.textContent = 'Added!';
            this.classList.add('added');
            
            setTimeout(() => {
                this.textContent = 'Add to Cart';
                this.classList.remove('added');
            }, 1500);
            
            updateCartDisplay();
        });
    });
    
    function updateCartDisplay() {
        const cartItemsEl = document.getElementById('cartItems');
        const cartSummary = document.getElementById('cartSummary');
        
        if (!cartItemsEl) return;
        
        if (cartItems.length === 0) {
            cartItemsEl.innerHTML = `
                <div class="empty-cart">
                    <i class="fa-solid fa-shopping-cart"></i>
                    <h3>Your cart is empty</h3>
                    <p>Add some delicious matcha to get started!</p>
                    <a href="#products" class="btn btn-primary mm-nav-link">Browse Products</a>
                </div>
            `;
            if (cartSummary) cartSummary.style.display = 'none';
            return;
        }
        
        if (cartSummary) cartSummary.style.display = 'block';
        
        let subtotal = 0;
        cartItemsEl.innerHTML = cartItems.map((item, index) => {
            const itemQty = item.qty || 1;
            const itemTotal = item.price * itemQty;
            subtotal += itemTotal;
            return `
                <div class="cart-item">
                    <div class="cart-item-img">
                        <img src="${item.img}" alt="${item.name}" onerror="this.src='../image/logo.png'">
                    </div>
                    <div class="cart-item-details">
                        <h4>${item.name}</h4>
                        <p class="item-price">$${item.price.toFixed(2)} <span class="per-item">each</span></p>
                        <div class="cart-item-controls">
                            <div class="quantity-controls">
                                <button class="quantity-btn minus" data-index="${index}" title="Decrease quantity">
                                    <i class="fa-solid fa-minus"></i>
                                </button>
                                <input type="number" class="quantity-input" value="${itemQty}" min="1" data-index="${index}" title="Enter quantity">
                                <button class="quantity-btn plus" data-index="${index}" title="Increase quantity">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="cart-item-right">
                        <div class="cart-item-price">$${itemTotal.toFixed(2)}</div>
                        <button class="remove-item" data-index="${index}" title="Remove item">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
        
        // Calculate totals
        const shipping = subtotal > 50 ? 0 : 5.99;
        const tax = subtotal * 0.08;
        const total = subtotal + shipping + tax;
        
        if (document.getElementById('subtotal')) {
            document.getElementById('subtotal').textContent = '$' + subtotal.toFixed(2);
        }
        if (document.getElementById('shipping')) {
            document.getElementById('shipping').textContent = shipping === 0 ? 'FREE' : '$' + shipping.toFixed(2);
        }
        if (document.getElementById('tax')) {
            document.getElementById('tax').textContent = '$' + tax.toFixed(2);
        }
        if (document.getElementById('total')) {
            document.getElementById('total').textContent = '$' + total.toFixed(2);
        }
        
        // Remove item listeners
        document.querySelectorAll('.remove-item').forEach(btn => {
            btn.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                cartItems.splice(index, 1);
                updateCartDisplay();
                updateCartCount();
            });
        });
        
        // Quantity button listeners (+/-)
        document.querySelectorAll('.quantity-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const index = parseInt(this.dataset.index);
                const isPlus = this.classList.contains('plus');
                
                if (isPlus) {
                    cartItems[index].qty = (cartItems[index].qty || 1) + 1;
                } else {
                    if (cartItems[index].qty > 1) {
                        cartItems[index].qty -= 1;
                    } else {
                        // Remove item if quantity goes below 1
                        cartItems.splice(index, 1);
                    }
                }
                
                updateCartDisplay();
                updateCartCount();
            });
        });
        
        // Quantity input listeners (direct input)
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                const index = parseInt(this.dataset.index);
                let newQty = parseInt(this.value);
                
                if (isNaN(newQty) || newQty < 1) {
                    newQty = 1;
                    this.value = 1;
                }
                
                cartItems[index].qty = newQty;
                updateCartDisplay();
                updateCartCount();
            });
        });
    }
    
    // Initial cart update
    updateCartDisplay();
    updateCartCount();
});
