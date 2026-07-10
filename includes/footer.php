<?php
// RideConnect Footer Component
$is_admin_path = isset($_SESSION['admin_id']) && strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
$is_driver_path = isset($_SESSION['driver_id']) && strpos($_SERVER['PHP_SELF'], '/driver/') !== false;
$js_prefix = ($is_admin_path || $is_driver_path) ? '../' : '';

// Hide standard footer for Driver Console and Admin Panel to maximize working viewport
if (!$is_admin_path && !$is_driver_path):
?>
    <footer class="site-footer">
        <div class="footer-container">
            <div class="footer-col">
                <h3 style="color: var(--primary-blue);"><i class="fas fa-taxi"></i> <?php echo APP_NAME; ?></h3>
                <p>Premium, smart, and reliable taxi booking solutions designed for your comfort and safety. Ride Connect matches you with nearby vetted drivers in seconds.</p>
                <div class="footer-socials">
                    <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            
            <div class="footer-col">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo $js_prefix; ?>index.php#home">Home</a></li>
                    <li><a href="<?php echo $js_prefix; ?>index.php#about">About Us</a></li>
                    <li><a href="<?php echo $js_prefix; ?>index.php#services">Our Services</a></li>
                    <li><a href="<?php echo $js_prefix; ?>index.php#contact">Contact Support</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Our Vehicles</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo $js_prefix; ?>bookride.php">Eco Bike Rides</a></li>
                    <li><a href="<?php echo $js_prefix; ?>bookride.php">Classic Auto Cabin</a></li>
                    <li><a href="<?php echo $js_prefix; ?>bookride.php">City Mini Cabs</a></li>
                    <li><a href="<?php echo $js_prefix; ?>bookride.php">Premium Sedans</a></li>
                    <li><a href="<?php echo $js_prefix; ?>bookride.php">Luxury SUVs</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Support & Legal</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo $js_prefix; ?>index.php#faq">Frequently Asked Questions</a></li>
                    <li><a href="<?php echo $js_prefix; ?>index.php#contact">Report an Issue</a></li>
                    <li><a href="#">Privacy Policy</a></li>
                    <li><a href="#">Terms of Service</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved. Made with <i class="fas fa-heart" style="color: #ef4444;"></i> for university mini-project.</p>
        </div>
    </footer>
<?php endif; ?>

    <!-- Load JavaScript -->
    <script src="<?php echo $js_prefix; ?>js/main.js"></script>
    
    <!-- Load maps simulation selectively on dashboard, bookride, and driver views -->
    <?php 
    $page_name = basename($_SERVER['PHP_SELF']);
    if (in_array($page_name, ['dashboard.php', 'bookride.php', 'index.php'])): 
    ?>
        <script src="<?php echo $js_prefix; ?>js/maps.js"></script>
    <?php endif; ?>

</body>
</html>
