<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=0.5, user-scalable=yes">
    <title>IntelliCook System | Advanced Food Analysis System</title>
    <link rel="icon" type="image/png" href="images/Food Lens First Logo.png">
    <link rel="stylesheet" href="css/style.css?v=1.1">
    <link rel="stylesheet" href="login/login.css">
    <link rel="stylesheet" href="css/loader.css"> <!-- Added loader CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Pre-loader Screen -->
    <div id="pre-loader-screen">
        <div class="loader-container">
            <div class="loader">
              <div class="panWrapper">
                <div class="pan">
                  <div class="food"></div>
                  <div class="panBase"></div>
                  <div class="panHandle"></div>
                </div>
                <div class="panShadow"></div>
              </div>
            </div>
            <div class="progress-text">0%</div>
            <div class="loader-text">Preparing System Core</div>
        </div>
        <!-- Video element that will be shown during fade-out -->
        <video id="intro-video" class="intro-video" preload="auto" muted playsinline>
            <source src="images/FOOD LENS WEBSITE INTRO 1.mp4" type="video/mp4">
            <!-- Additional formats for better browser compatibility (to be created) -->
            <!-- <source src="images/FOOD LENS WEBSITE INTRO 1.webm" type="video/webm"> -->
            <!-- <source src="images/FOOD LENS WEBSITE INTRO 1.ogv" type="video/ogg"> -->
            Your browser does not support the video tag.
        </video>
    </div>

    <!-- Login/Register Modal -->
    <div id="authModal" class="modal">
        <div class="modal-content">
            <div class="wrapper">
                <div class="card-switch">
                    <label class="switch">
                       <input type="checkbox" class="toggle">
                       <span class="slider"></span>
                       <span class="card-side"></span>
                       <div class="flip-card__inner">
                          <div class="flip-card__front">
                             <div class="title">Log in</div>
                             <form class="flip-card__form" action="">
                                <input class="flip-card__input" name="email" placeholder="Email" type="email">
                                <input class="flip-card__input" name="password" placeholder="Password" type="password">
                                <button class="flip-card__btn" type="submit">Let`s go!</button>
                             </form>
                          </div>
                          <div class="flip-card__back">
                             <div class="title">Sign up</div>
                             <form class="flip-card__form" action="">
                                <input class="flip-card__input" name="name" placeholder="Name" type="text">
                                <input class="flip-card__input" name="email" placeholder="Email" type="email">
                                <input class="flip-card__input" name="password" placeholder="Password" type="password">
                                <button class="flip-card__btn" type="submit">Confirm!</button>
                             </form>
                          </div>
                       </div>
                    </label>
                </div>   
           </div>
        </div>
    </div>

    <!-- QR Code Info Modal -->
    <div id="qrInfoModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>IntelliCook System QR Code Features</h2>
            <div class="feature-info">
                <div class="feature-item">
                    <i class="fas fa-barcode"></i>
                    <h3>Scan Food Products</h3>
                    <p>Scan QR codes on food packaging to instantly get nutritional information and ingredient analysis.</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-share-alt"></i>
                    <h3>Share Analyses</h3>
                    <p>Generate QR codes to easily share your food analyses with friends and family.</p>
                </div>
                <div class="feature-item">
                    <i class="fas fa-utensils"></i>
                    <h3>Restaurant Menus</h3>
                    <p>Scan restaurant QR menus for detailed nutritional breakdowns of menu items.</p>
                </div>
                <div class="note">
                    <p><i class="fas fa-info-circle"></i> Coming soon: Full QR code scanning capabilities will be added in the next update!</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Header / Navbar -->
    <div class="navbar-container">
        <header class="navbar">
            <div class="container">
                <div class="logo">
                    <h2>Intelli<span>Cook</span></h2>
                </div>
                <nav class="nav-menu">
                    <ul>
                        <li><a href="#"><i class="fas fa-qrcode"></i> QR Code</a></li>
                        <li><a href="#" class="btn-login" id="loginBtn" style="display: block;"><i class="fas fa-user"></i> Login</a></li>
                        <li id="userMenu" style="display: none;">
                            <a href="#" class="btn-login" id="userDropdown">
                                <i class="fas fa-user-circle"></i> <span id="usernameDisplay"></span>
                            </a>
                            <div class="dropdown-content" id="userDropdownContent">
                                <a href="#" id="profileLink"><i class="fas fa-user"></i> Profile</a>
                                <a href="#" id="logoutLink"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </li>
                    </ul>
                </nav>
            </div>
        </header>
    </div>

    <main class="main-content">
        <div class="container">
            
            <!-- Custom Notification System -->
            <div id="notificationContainer" style="position: fixed; top: 20px; right: 20px; z-index: 9999; width: 320px;"></div>
            
            <!-- Chat Container -->
            <div class="chat-container">
                <!-- Chat Messages Area -->
                <div class="chat-messages" id="chatMessages">
                    <!-- Hero Section -->
                    <div class="message ai-message intro-section">
                        <div class="message-avatar">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="message-content">
                            <div class="hero-badge">Introducing IntelliCook</div>
                            <h3>AI-powered food image analysis</h3>
                            <p>IntelliCook analyzes food images to identify dishes and ingredients.</p>
                        </div>
                    </div>
                    
                    <!-- Capability Blocks -->
                    <div class="message ai-message intro-section">
                        <div class="message-avatar">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="message-content">
                            <h3>What you can do with IntelliCook</h3>
                            <div class="capabilities-list">
                                <div class="capability-item">
                                    <strong>Food Recognition:</strong> Identify dishes from images
                                </div>
                                <div class="capability-item">
                                    <strong>Ingredient Detection:</strong> See visible components
                                </div>
                                <div class="capability-item">
                                    <strong>Nutrition Estimates:</strong> Get nutritional context
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Welcome message -->
                    <div class="message ai-message">
                        <div class="message-avatar">
                            <i class="fas fa-robot"></i>
                        </div>
                        <div class="message-content">
                            <p>Welcome to IntelliCook System! Send me a food image and I'll analyze it for you.</p>
                            <p>You can upload an image, take a photo, or paste an image URL using the + button below.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Chat Input Area -->
                <div class="chat-input-container">
                    <button class="action-button" id="actionButton">
                        <i class="fas fa-plus"></i>
                    </button>
                    
                    <!-- Action Menu -->
                    <div class="action-menu" id="actionMenu">
                        <div class="menu-option" id="uploadOption">
                            <i class="fas fa-upload"></i>
                            <span>Upload Image</span>
                        </div>
                        <div class="menu-option" id="cameraOption">
                            <i class="fas fa-camera"></i>
                            <span>Take Photo</span>
                        </div>
                        <div class="menu-option" id="pasteOption">
                            <i class="fas fa-paste"></i>
                            <span>Paste Image URL</span>
                        </div>
                    </div>
                    
                    <!-- Hidden file input -->
                    <input type="file" id="fileInput" accept="image/*" style="display: none;">
                    
                    <!-- Camera container (hidden by default) -->
                    <div class="camera-container" id="cameraContainer" style="display: none;">
                        <div class="camera-preview-container">
                            <video id="video" width="100%" height="auto"></video>
                        </div>
                        <div class="camera-controls">
                            <button class="btn btn-secondary" id="cancelCapture">Cancel</button>
                            <button class="btn btn-primary" id="captureButton">Capture</button>
                        </div>
                    </div>
                    
                    <!-- Paste URL container (hidden by default) -->
                    <div class="url-container" id="urlContainer" style="display: none;">
                        <input type="text" id="imageUrlInput" placeholder="Paste image URL here..." />
                        <div class="url-controls">
                            <button class="btn btn-secondary" id="cancelUrl">Cancel</button>
                            <button class="btn btn-primary" id="setUrlButton">Set URL</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- You May Also Like Section -->
            <section class="section" id="related-tools">
                <h2>IntelliCook Ecosystem</h2>
                <div class="card-grid">
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-calculator"></i>
                        </div>
                        <h3>Nutrition Analyzer</h3>
                        <p>Get detailed nutritional breakdowns including calories, macronutrients, and micronutrients for any food item</p>
                    </div>
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h3>Recipe Finder</h3>
                        <p>Discover recipes based on ingredients you have or dishes you've analyzed with IntelliCook System</p>
                    </div>
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h3>Food Database</h3>
                        <p>Access comprehensive information about thousands of food items and their properties</p>
                    </div>
                </div>
            </section>

            <!-- Key Features Section -->
            <section class="section" id="features">
                <h2>IntelliCook System Capabilities</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-camera"></i>
                        </div>
                        <h3>Advanced Analysis</h3>
                        <p>Proprietary System identifies food items and provides detailed analysis within seconds</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-list"></i>
                        </div>
                        <h3>Comprehensive Details</h3>
                        <p>Receive complete ingredient lists, nutritional information, and dietary considerations for each food item</p>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-sync"></i>
                        </div>
                        <h3>Smart Research Engine</h3>
                        <p>Cross-references multiple authoritative sources to ensure accurate and up-to-date food information</p>
                    </div>
                </div>
            </section>

            <!-- How to Use Section -->
            <section class="section" id="how-to-use">
                <h2>Using IntelliCook System</h2>
                <div class="steps-container">
                    <div class="step">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <h3>Upload Food Image</h3>
                            <p>Take a clear photo of your food or upload an existing image from your device</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <h3>Analyze with IntelliCook System</h3>
                            <p>Click the "Scan with IntelliCook System" button to process your image using our proprietary System</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <h3>Review Detailed Report</h3>
                            <p>Get comprehensive information about your food including ingredients and nutrition</p>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <div class="step-content">
                            <h3>Save or Share Results</h3>
                            <p>Save your analysis to your account or share results with friends and family</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Who Can Benefit Section -->
            <section class="section" id="benefits">
                <h2>Who Can Benefit From IntelliCook System</h2>
                <div class="benefits-grid">
                    <div class="benefit-card">
                        <div class="benefit-icon">
                            <i class="fas fa-utensil-spoon"></i>
                        </div>
                        <h3>Food Enthusiasts</h3>
                        <p>Discover new dishes, learn about ingredients, and explore culinary traditions from around the world</p>
                    </div>
                </div>
            </section>

            <!-- FAQ Section -->
            <section class="section" id="faq">
                <h2>IntelliCook System FAQ</h2>
                <div class="faq-container">
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>How accurate is the food identification?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Our proprietary system achieves approximately 90-95% accuracy for common dishes. For best results, ensure your food image is well-lit and fills most of the frame. Accuracy may vary for complex dishes with multiple ingredients.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>What types of food can be identified?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>IntelliCook System can identify thousands of food items including fruits, vegetables, meats, grains, prepared dishes, and beverages. Our system continuously expands its database of recognizable foods.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>Is my data private and secure?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Absolutely. We prioritize your privacy. All uploaded images are automatically deleted after processing and are never stored or shared with third parties. Your analysis results are only saved if you choose to save them to your account.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <div class="faq-question">
                            <h3>How does the nutritional information work?</h3>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>Based on the identified food, we provide estimated nutritional values including calories, protein, carbohydrates, fats, and other key nutrients per standard serving size. These values are derived from authoritative nutritional databases and may vary based on preparation method and portion size.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Popular Searches Section -->
            <section class="section" id="popular-searches">
                <h2>Popular Food Categories</h2>
                <div class="tags-container">
                    <span class="tag">Italian Cuisine</span>
                    <span class="tag">Asian Dishes</span>
                    <span class="tag">Healthy Salads</span>
                    <span class="tag">Comfort Food</span>
                    <span class="tag">Vegetarian Options</span>
                    <span class="tag">Protein Rich</span>
                    <span class="tag">Low Calorie</span>
                    <span class="tag">Gluten Free</span>
                    <span class="tag">Quick Meals</span>
                    <span class="tag">Desserts</span>
                </div>
            </section>

            <!-- Removed promotional section as per user preferences -->
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-column">
                    <h3>IntelliCook System</h3>
                    <ul>
                        <li><a href="#">Food Image Analyzer</a></li>
                        <li><a href="#">Nutrition Information</a></li>
                        <li><a href="#">Ingredient Detection</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>About</h3>
                    <ul>
                        <li><a href="#">Documentation</a></li>
                        <li><a href="#">How It Works</a></li>
                        <li><a href="#">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Legal</h3>
                    <ul>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Data Protection</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 IntelliCook System. All rights reserved. Empowering healthier food choices through innovative System.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="js/config.js"></script>
        <script src="js/script.js"></script>
</body>
</html>