<?php
// php/index.php  (replaces index.html)
require_once __DIR__ . '/../php/config.php';

// If already logged in, redirect appropriately
// Use query string to prevent redirect loop issues
if (isLoggedIn() && !isset($_GET['no_redirect'])) {
    $redirect = isAdmin() ? '/admin/admin.php' : '/php/dashboard.php';
    // Use absolute redirect
    header('Location: ' . $redirect);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mist Matcha Coffee</title>
    <!--link to font awesome for inserting icons-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- lets link google font for inserting font families-->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Montserrat:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
     <!--Header-->
    <header>
        <div class="container header-container">
            <a href="#" class="logo">
                <!-- now insert the cup icon-->
                 <img src="../image/logo.png" alt="MistMatcha Logo" class="logo-icon">
                <div class="logo-text">Mist<span>Matcha</span></div>
            </a>

            <nav>
                <ul>
                    <li><a href="#">Home</a></li>
                    <li><a href="#products">Products</a></li>
                    <li><a href="#location">Location</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </nav>

            <div class="nav-buttons">
                <a href="#" class="btn btn-secondary" id="signInBtn">Sign In</a>
                <a href="#" class="btn btn-primary">Order Online</a>
            </div>
        </div>
    </header>

    <!-- Login Modal -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">
                <img src="../image/logo.png" alt="MistMatcha Logo" class="logo-icon">
                <h2>Sign in to MistMatcha</h2>
            </div>
            
            <div class="modal-body">
                <!-- Flash message display -->
                <?php $flash = getFlash(); if ($flash): ?>
                    <div class="alert alert-<?= h($flash['type']) ?>" style="
                        padding:12px 16px; border-radius:8px; margin-bottom:18px;
                        background:<?= $flash['type']==='success' ? '#d4edda' : '#f8d7da' ?>;
                        color:<?= $flash['type']==='success' ? '#155724' : '#721c24' ?>;
                        font-size:14px; font-weight:600;">
                        <?= h($flash['msg']) ?>
                    </div>
                <?php endif; ?>
                
                <button class="social-btn google-btn" type="button" onclick="alert('Google Sign-In requires OAuth setup.')">
                    <i class="fa-brands fa-google"></i>
                    Sign in with Google
                </button>
                
                <button class="social-btn apple-btn" type="button" onclick="alert('Apple Sign-In requires OAuth setup.')">
                    <i class="fa-brands fa-apple"></i>
                    Sign in with Apple
                </button>
                
                <div class="divider">
                    <span>or</span>
                </div>
                
                <!-- POST to login.php -->
                <form id="loginForm" action="login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                    <div class="form-group">
                        <input type="text" name="username" id="username" placeholder="Phone, email, or username" required>
                    </div>

                    <div class="form-group">
                        <input type="password" name="password" id="password" placeholder="Password" required>
                    </div>

                    <button type="submit" class="btn-next">Sign In</button>

                    <a href="#" class="forgot-password">Forgot password?</a>
                </form>
                
                <div class="signup-link">
                    Don't have an account? <a href="#" id="signUpLink">Sign up</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Sign Up Modal -->
    <div id="signupModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">
                <img src="../image/logo.png" alt="MistMatcha Logo" class="logo-icon">
                <h2>Create your account</h2>
            </div>
            
            <div class="modal-body">
                <form id="signupForm" action="signup.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">
                    <div class="form-group">
                        <input type="text" name="fullname" id="fullname" placeholder="Full Name" required>
                    </div>
                    
                    <div class="form-group">
                        <input type="email" name="email" id="email" placeholder="Email" required>
                    </div>

                    <div class="form-group">
                        <input type="text" name="username" id="username" placeholder="Username" required>
                    </div>
                    
                    <div class="form-group">
                        <input type="password" name="password" id="newpassword" placeholder="Password" required>
                    </div>
                    
                    <button type="submit" class="btn-next">Sign Up</button>
                </form>
                
                <div class="signup-link">
                    Already have an account? <a href="#" id="backToLogin">Sign in</a>
                </div>
            </div>
        </div>
    </div>

    <!--hero section-->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <div class="hero-subtitle">
                    <i class="fa-solid fa-seedling"></i>
                    Green Tea Leaves From Japan
                </div>
                <h1 class="hero-title">Mist Matcha <br><span>Life is so Matcha Better</span></h1>
                <p class="hero-text">Discover Matcha is a nutrient-dense, powdered green tea originating from China (Tang Dynasty) and perfected in Japan.</p>
                <div class="hero-buttons">
                    <a href="#products" class="btn btn-primary">Explore Our Blends</a>
                    <a href="#" class="btn btn-secondary">Visit Our Cafe</a>
                </div>
            </div>
            <img src="../image/matcha nbg.png" alt="Coffee" width="500px">
        </div>
    </section>

    <!-- product section-->
    <section class="products" id="products">
        <div class="container">
            <div class="section-header">
                <div class="section-subtitle">Our Selection</div>
                <h2 class="section-title">Signature Mist Matcha</h2>
                <p class="section-desc">The region's climate, fertile volcanic soil and gentle morning mist create ideal conditions for growing tea leaves with a naturally rich umami flavor.</p>
            </div>

            <div class="product-grid">

                <!-- Card 1: Mango Matcha Latte -->
                <div class="product-card">
                    <div class="product-img">
                        <img src="../image/mango.png" alt="Mango Matcha Latte" width="100px">
                    </div>
                    <div class="product-info">
                        <div class="product-tag">BESTSELLER</div>
                        <h3 class="product-title">Mango Matcha Latte</h3>
                        <p class="product-desc">Never thought to mix mango and matcha, but now I'm hooked.</p>
                        <p class="size-label">Select Size</p>
                        <div class="size-selector">
                            <button class="size-btn active" data-price="14.99">S — $14.99</button>
                            <button class="size-btn"        data-price="18.22">M — $18.22</button>
                            <button class="size-btn"        data-price="21.99">L — $21.99</button>
                        </div>
                        <div class="product-footer">
                            <div class="product-price">$14.99</div>
                            <div class="rating">
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star-half-stroke"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Oreo Matcha Latte -->
                <div class="product-card">
                    <div class="product-img">
                        <img src="../image/oreo.png" alt="Oreo Matcha Latte">
                    </div>
                    <div class="product-info">
                        <h3 class="product-title">Oreo Matcha Latte</h3>
                        <p class="product-desc">The power of changing your life is all in your hands.</p>
                        <p class="size-label">Select Size</p>
                        <div class="size-selector">
                            <button class="size-btn active" data-price="14.99">S — $14.99</button>
                            <button class="size-btn"        data-price="18.22">M — $18.22</button>
                            <button class="size-btn"        data-price="21.99">L — $21.99</button>
                        </div>
                        <div class="product-footer">
                            <div class="product-price">$14.99</div>
                            <div class="rating">
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star-half-stroke"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Dark Roast Espresso -->
                <div class="product-card">
                    <div class="product-img">
                        <img src="../image/sensu.jpg" alt="Dark Roast Espresso">
                    </div>
                    <div class="product-info">
                        <div class="product-tag">NEW</div>
                        <h3 class="product-title">Dark Roast Espresso</h3>
                        <p class="product-desc">Bold chocolate notes with a smooth finish. Dark roast.</p>
                        <p class="size-label">Select Size</p>
                        <div class="size-selector">
                            <button class="size-btn active" data-price="14.99">S — $14.99</button>
                            <button class="size-btn"        data-price="18.22">M — $18.22</button>
                            <button class="size-btn"        data-price="21.99">L — $21.99</button>
                        </div>
                        <div class="product-footer">
                            <div class="product-price">$14.99</div>
                            <div class="rating">
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star-half-stroke"></i>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!--footer-->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column" id="location">
                    <h3>About MistMatcha</h3>
                    <p style="color: var(--coffee-accent); margin-bottom: 20px;">A high-grade, finely ground powder made from specially grown and processed green tea leaves (Camellia sinensis), historically rooted in Chinese and Japanese culture.</p>
                    <div class="social-links">
                        <a href="https://www.facebook.com/profile.php?id=61578968074183" target="_blank"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="https://www.instagram.com/YourUsername" target="_blank"><i class="fa-brands fa-instagram"></i></a>
                        <a href="https://www.twitter.com/YourUsername" target="_blank"><i class="fa-brands fa-twitter"></i></a>
                        <a href="https://www.pinterest.com/YourUsername" target="_blank"><i class="fa-brands fa-pinterest"></i></a>
                    </div>
                </div>

                <div class="footer-column">
                    <h3>Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="#">Matcha Blends</a></li>
                        <li><a href="#">Brewing Guides</a></li>
                        <li><a href="#">Sustainability</a></li>
                        <li><a href="#">Wholesale</a></li>
                    </ul>
                </div>

                <div class="footer-column" id="contact">
                    <h3>Contact Us</h3>
                    <ul class="footer-links">
                        <li><i class="fa-solid fa-location-dot"></i> 2125 MOLAVE ST TONDO MANILA, Manila, Philippines, 1013</li>
                        <li><i class="fa-solid fa-phone"></i> (+36) 123 4567 234</li>
                        <li><i class="fa-solid fa-envelope"></i> info@mistmatcha.com</li>
                        <li><i class="fa-solid fa-clock"></i> Open Everyday Thursday to Sunday
                                                              Online Order: Monday to Wednesday 
                                                              4:00 PM – 11:00 PM</li>
                    </ul>
                </div>
            </div>

            <div class="copyright">
                &copy; 2026 Mist Matcha Shop. All Rights Reserved.
            </div>
        </div>
    </footer>

    <!--link to the javascript file-->
    <script src="../js/script.js"></script>
</body>
</html>
