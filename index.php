<?php
// RideConnect Landing Page
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

// Handle Contact Form Submission
$contact_success = false;
$contact_error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $subject = clean_input($_POST['subject']);
    $message = clean_input($_POST['message']);

    if (empty($name) || empty($email) || empty($message)) {
        $contact_error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $contact_error = "Please enter a valid email address.";
    } else {
        // In a real application, you would mail this or insert it into a contacts table.
        // For a university project, we mock a successful submission:
        $contact_success = true;
        set_flash_message('success', 'Thank you! Your message has been received. Our team will contact you shortly.');
    }
}
?>

<!-- Hero Section -->
<section class="hero-section" id="home">
    <div class="hero-container animate-fade-in-up">
        <div class="hero-content">
            <h1>Your Journey, <br>Our Priority. <br><span>RideConnect.</span></h1>
            <p>Smart, secure, and luxury cab booking system. Tap a button, track your ride in real-time, and commute safely to your destination at affordable rates.</p>
            <div class="hero-cta">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="bookride.php" class="btn btn-primary btn-lg"><i class="fas fa-taxi"></i> Book a Ride</a>
                    <a href="dashboard.php" class="btn btn-secondary btn-lg"><i class="fas fa-desktop"></i> Go to Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-lg"><i class="fas fa-taxi"></i> Book a Ride</a>
                    <a href="register.php?role=driver" class="btn btn-outline btn-lg"><i class="fas fa-car-side"></i> Join as Driver</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-image-wrapper">
            <div class="hero-img-bg"></div>
            <!-- Interactive Simulated Map Inside Hero -->
            <div class="glass-card" style="width: 100%; max-width: 450px; padding: 1.25rem; z-index: 2;">
                <h4 style="margin-bottom: 0.8rem; font-weight: 700; color: var(--primary-blue);"><i class="fas fa-map-marked-alt"></i> Nearby Cabs Tracking</h4>
                <div id="map-container" style="height: 250px;"></div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 0.8rem; font-size: 0.82rem; color: var(--text-muted);">
                    <span><i class="fas fa-circle" style="color: #10b981;"></i> 4 Active Cabs Nearby</span>
                    <button class="btn btn-secondary" onclick="window.appMap.generateNearbyCabs()" style="padding: 0.3rem 0.6rem; font-size: 0.75rem;"><i class="fas fa-sync-alt"></i> Refresh</button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section class="section" id="about">
    <h2 class="section-title">Why Choose RideConnect</h2>
    <div class="services-grid animate-fade-in" style="margin-top: 3rem;">
        <div class="glass-card service-card">
            <div class="service-icon-box">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h3>Safety First</h3>
            <p>All our drivers undergo extensive background screening, and rides are tracked via GPS. Emergency SOS features are active on every ride.</p>
        </div>
        
        <div class="glass-card service-card">
            <div class="service-icon-box">
                <i class="fas fa-tags"></i>
            </div>
            <h3>Transparent Pricing</h3>
            <p>Know exactly what you pay before booking. No surprise surge pricing or hidden service fees. Flat, clean estimations.</p>
        </div>
        
        <div class="glass-card service-card">
            <div class="service-icon-box">
                <i class="fas fa-bolt"></i>
            </div>
            <h3>Instant Booking</h3>
            <p>Smart dispatch algorithms link you to the closest driver immediately. Average arrival times are below 6 minutes.</p>
        </div>
    </div>
</section>

<!-- Services / Vehicle Range Section -->
<section class="section" id="services" style="background-color: var(--card-border); border-radius: 40px; margin-top: 2rem; margin-bottom: 2rem;">
    <h2 class="section-title">Our Fleet Selection</h2>
    <p style="text-align: center; color: var(--text-muted); max-width: 600px; margin: -2rem auto 3rem;">Choose from our diverse fleet options curated for every budget and group size requirement.</p>
    
    <div class="services-grid" style="padding: 0 1.5rem;">
        <div class="glass-card service-card" style="background: var(--card-bg);">
            <div class="service-icon-box"><i class="fas fa-motorcycle"></i></div>
            <h3>Eco Bike</h3>
            <p>Perfect for solo travelers escaping high traffic. Super fast and highly economical.</p>
            <div style="font-weight: 700; margin-top: 1rem; color: var(--primary-blue);">From ₹8 / km</div>
        </div>
        
        <div class="glass-card service-card" style="background: var(--card-bg);">
            <div class="service-icon-box"><i class="fas fa-shuttle-van"></i></div>
            <h3>Auto Cabin</h3>
            <p>The standard local commuter choice. Open-air cooling with ample cabin comfort.</p>
            <div style="font-weight: 700; margin-top: 1rem; color: var(--primary-blue);">From ₹12 / km</div>
        </div>
        
        <div class="glass-card service-card" style="background: var(--card-bg);">
            <div class="service-icon-box"><i class="fas fa-car"></i></div>
            <h3>City Mini</h3>
            <p>Hatchback comfort. Ideal for short quick rides around town with small luggage.</p>
            <div style="font-weight: 700; margin-top: 1rem; color: var(--primary-blue);">From ₹15 / km</div>
        </div>

        <div class="glass-card service-card" style="background: var(--card-bg);">
            <div class="service-icon-box"><i class="fas fa-car-side"></i></div>
            <h3>Premium Sedan</h3>
            <p>High-end comfort. Elite sedans with full air conditioning for business commutes.</p>
            <div style="font-weight: 700; margin-top: 1rem; color: var(--primary-blue);">From ₹18 / km</div>
        </div>
        
        <div class="glass-card service-card" style="background: var(--card-bg);">
            <div class="service-icon-box"><i class="fas fa-truck-monster"></i></div>
            <h3>Luxury SUV</h3>
            <p>Large, spacious SUVs with bulk storage capacity. Ideal for family airport drop-offs.</p>
            <div style="font-weight: 700; margin-top: 1rem; color: var(--primary-blue);">From ₹25 / km</div>
        </div>
    </div>
</section>

<!-- Customer Testimonials -->
<section class="section" id="testimonials">
    <h2 class="section-title">Passenger Experiences</h2>
    <div class="testimonials-grid" style="margin-top: 3rem;">
        <div class="glass-card testimonial-card">
            <div class="testimonial-stars">
                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="testimonial-text">"Booking is incredibly fast. I usually get a cab assigned under a minute. The maps showing the driver approaching is very accurate."</p>
            <div class="testimonial-user">
                <div class="testimonial-avatar" style="background: #3b82f6; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700;">JD</div>
                <div class="testimonial-info">
                    <h4>John Doe</h4>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">Daily Commuter</span>
                </div>
            </div>
        </div>
        
        <div class="glass-card testimonial-card">
            <div class="testimonial-stars">
                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
            </div>
            <p class="testimonial-text">"The dashboard and UI feel extremely premium. Dark mode looks stunning. I highly appreciate the emergency SOS feature during late rides."</p>
            <div class="testimonial-user">
                <div class="testimonial-avatar" style="background: #10b981; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700;">JS</div>
                <div class="testimonial-info">
                    <h4>Jane Smith</h4>
                    <span style="font-size: 0.8rem; color: var(--text-muted);">Corporate Officer</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="section" id="faq">
    <h2 class="section-title">Frequently Asked Questions</h2>
    <div class="faq-grid" style="margin-top: 3rem;">
        <div class="faq-item">
            <button class="faq-question">
                <span>How do I download my booking receipt?</span>
                <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
                You can easily view and download receipts. Go to your User Dashboard, click on "Ride History", locate the completed booking, and click "Download Receipt". It will launch a print dialog styled as a professional invoice.
            </div>
        </div>
        
        <div class="faq-item">
            <button class="faq-question">
                <span>How does the emergency SOS button work?</span>
                <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
                Your safety is paramount. During an active ride, a prominent red "SOS Alert" button is visible in the booking confirmation screen. Clicking it prompts for verification and instantly logs alerts to our systems and police services.
            </div>
        </div>

        <div class="faq-item">
            <button class="faq-question">
                <span>Can I pay with payment methods other than cash?</span>
                <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
                Yes, RideConnect supports multiple mock payment modes including UPI, Debit Card, Credit Cards, and Wallet payments. You can select your preference on checkout.
            </div>
        </div>
    </div>
</section>

<!-- Contact Support Section -->
<section class="section" id="contact">
    <h2 class="section-title">Get in Touch</h2>
    <div class="contact-container" style="margin-top: 3rem;">
        <div class="contact-info">
            <h3>Contact Information</h3>
            <p>Have issues with a ride or questions about pricing? Feel free to contact our support department anytime. We operate 24/7.</p>
            
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-map-marker-alt"></i></div>
                <div class="info-details">
                    <h4>Headquarters</h4>
                    <p>123 RideConnect Plaza, Sector V, New York</p>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-phone-alt"></i></div>
                <div class="info-details">
                    <h4>Phone Support</h4>
                    <p>+1 (800) 555-RIDE (7433)</p>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-icon"><i class="fas fa-envelope"></i></div>
                <div class="info-details">
                    <h4>Support Email</h4>
                    <p>support@rideconnect.com</p>
                </div>
            </div>
        </div>
        
        <div class="glass-card contact-form-card">
            <h3>Send us a Message</h3>
            <?php if ($contact_success): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> Message Sent Successfully!</div>
            <?php endif; ?>
            <?php if (!empty($contact_error)): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $contact_error; ?></div>
            <?php endif; ?>
            <form action="index.php#contact" method="POST" class="validated-form">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <input type="text" name="name" id="name" class="form-control" placeholder="Enter your name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="Enter your email" required>
                </div>
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" name="subject" id="subject" class="form-control" placeholder="What is this regarding?">
                </div>
                <div class="form-group">
                    <label for="message">Message *</label>
                    <textarea name="message" id="message" rows="4" class="form-control" placeholder="Write your message here..." required></textarea>
                </div>
                <button type="submit" name="send_message" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Message</button>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
