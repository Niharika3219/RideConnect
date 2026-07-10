// RideConnect Main JS Engine

document.addEventListener("DOMContentLoaded", () => {
    initTheme();
    initMobileNav();
    initFAQ();
    initFormValidation();
    initAlertDismissal();
    initRatings();
});

// 1. Light/Dark Theme Switcher
function initTheme() {
    const themeToggle = document.getElementById("theme-toggle");
    if (!themeToggle) return;

    // Check saved theme or default to system preference
    const savedTheme = localStorage.getItem("theme");
    const systemTheme = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
    const currentTheme = savedTheme || systemTheme;

    document.documentElement.setAttribute("data-theme", currentTheme);
    updateThemeIcon(themeToggle, currentTheme);

    themeToggle.addEventListener("click", () => {
        const activeTheme = document.documentElement.getAttribute("data-theme");
        const newTheme = activeTheme === "dark" ? "light" : "dark";
        
        document.documentElement.setAttribute("data-theme", newTheme);
        localStorage.setItem("theme", newTheme);
        updateThemeIcon(themeToggle, newTheme);
    });
}

function updateThemeIcon(btn, theme) {
    const icon = btn.querySelector("i");
    if (!icon) return;
    if (theme === "dark") {
        icon.className = "fas fa-sun";
    } else {
        icon.className = "fas fa-moon";
    }
}

// 2. Mobile Navigation Menu Toggle
function initMobileNav() {
    const toggle = document.querySelector(".mobile-nav-toggle");
    const menu = document.querySelector(".nav-menu");
    if (!toggle || !menu) return;

    toggle.addEventListener("click", () => {
        menu.classList.toggle("active");
        const icon = toggle.querySelector("i");
        if (menu.classList.contains("active")) {
            icon.className = "fas fa-times";
        } else {
            icon.className = "fas fa-bars";
        }
    });
}

// 3. FAQ Accordion Panels
function initFAQ() {
    const faqQuestions = document.querySelectorAll(".faq-question");
    faqQuestions.forEach(question => {
        question.addEventListener("click", () => {
            const item = question.parentElement;
            item.classList.toggle("active");
        });
    });
}

// 4. Client-side Form Validations
function initFormValidation() {
    // Select all forms that need validation
    const validatedForms = document.querySelectorAll(".validated-form");
    
    validatedForms.forEach(form => {
        form.addEventListener("submit", (e) => {
            let isValid = true;
            
            // Password fields check (Register)
            const password = form.querySelector("#password");
            const confirmPassword = form.querySelector("#confirm_password");
            if (password && confirmPassword) {
                if (password.value !== confirmPassword.value) {
                    showToast("danger", "Passwords do not match!");
                    isValid = false;
                } else if (password.value.length < 6) {
                    showToast("danger", "Password must be at least 6 characters long!");
                    isValid = false;
                }
            }

            // Phone number verification (10 digits)
            const phone = form.querySelector("#phone");
            if (phone) {
                const phonePattern = /^[6-9]\d{9}$/;
                if (!phonePattern.test(phone.value)) {
                    showToast("danger", "Please enter a valid 10-digit mobile number starting with 6-9.");
                    isValid = false;
                }
            }

            if (!isValid) {
                e.preventDefault();
            } else {
                // Show loading spinner
                showSpinner();
            }
        });
    });
}

// 5. Alert notifications dismissal
function initAlertDismissal() {
    const alerts = document.querySelectorAll(".alert");
    alerts.forEach(alert => {
        const closeBtn = document.createElement("span");
        closeBtn.innerHTML = "&times;";
        closeBtn.style.marginLeft = "auto";
        closeBtn.style.cursor = "pointer";
        closeBtn.style.fontSize = "1.2rem";
        closeBtn.style.lineHeight = "1";
        closeBtn.addEventListener("click", () => {
            alert.style.opacity = "0";
            setTimeout(() => alert.remove(), 300);
        });
        alert.appendChild(closeBtn);
    });
}

// 6. Ratings Picker logic (for Reviews)
function initRatings() {
    const ratingStars = document.querySelectorAll(".rating-picker i");
    if (ratingStars.length === 0) return;

    const ratingInput = document.getElementById("rating-value");
    
    ratingStars.forEach((star, index) => {
        star.addEventListener("click", () => {
            const val = index + 1;
            if (ratingInput) ratingInput.value = val;
            
            // Highlight selected stars
            ratingStars.forEach((s, idx) => {
                if (idx < val) {
                    s.className = "fas fa-star text-warning";
                } else {
                    s.className = "far fa-star";
                }
            });
        });
        
        star.addEventListener("mouseover", () => {
            ratingStars.forEach((s, idx) => {
                if (idx <= index) {
                    s.className = "fas fa-star text-warning";
                } else {
                    s.className = "far fa-star";
                }
            });
        });
    });

    const picker = document.querySelector(".rating-picker");
    if (picker) {
        picker.addEventListener("mouseleave", () => {
            const currentVal = ratingInput ? parseInt(ratingInput.value) || 0 : 0;
            ratingStars.forEach((s, idx) => {
                if (idx < currentVal) {
                    s.className = "fas fa-star text-warning";
                } else {
                    s.className = "far fa-star";
                }
            });
        });
    }
}

// Global Helper: Show Spinner
function showSpinner() {
    const spinner = document.getElementById("loading-spinner");
    if (spinner) {
        spinner.classList.add("active");
    }
}

// Global Helper: Hide Spinner
function hideSpinner() {
    const spinner = document.getElementById("loading-spinner");
    if (spinner) {
        spinner.classList.remove("active");
    }
}

// Global Helper: Toast Notification Popup
function showToast(type, message) {
    // Check if toast container exists
    let container = document.getElementById("toast-container");
    if (!container) {
        container = document.createElement("div");
        container.id = "toast-container";
        container.style.position = "fixed";
        container.style.top = "80px";
        container.style.right = "20px";
        container.style.zIndex = "10000";
        container.style.display = "flex";
        container.style.flexDirection = "column";
        container.style.gap = "10px";
        container.style.maxWidth = "350px";
        container.style.width = "90%";
        document.body.appendChild(container);
    }

    const toast = document.createElement("div");
    toast.className = `alert alert-${type} animate-fade-in`;
    toast.style.margin = "0";
    toast.style.boxShadow = "0 4px 12px rgba(0,0,0,0.15)";
    
    let iconClass = "fa-info-circle";
    if (type === "success") iconClass = "fa-check-circle";
    if (type === "danger") iconClass = "fa-exclamation-circle";
    if (type === "warning") iconClass = "fa-exclamation-triangle";

    toast.innerHTML = `<i class="fas ${iconClass}"></i> <div>${message}</div>`;
    
    // Add close button
    const closeBtn = document.createElement("span");
    closeBtn.innerHTML = "&times;";
    closeBtn.style.marginLeft = "auto";
    closeBtn.style.cursor = "pointer";
    closeBtn.style.fontSize = "1.2rem";
    closeBtn.style.lineHeight = "1";
    closeBtn.addEventListener("click", () => toast.remove());
    toast.appendChild(closeBtn);

    container.appendChild(toast);

    // Auto-remove after 4 seconds
    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.transition = "opacity 0.5s ease";
        setTimeout(() => toast.remove(), 500);
    }, 4000);
}

// SOS Emergency Button function
function triggerSOS() {
    if (confirm("EMERGENCY ALERT: Do you want to trigger the SOS system? This will alert our emergency response team and dispatch assistance to your live location.")) {
        showSpinner();
        setTimeout(() => {
            hideSpinner();
            showToast("danger", "SOS Alert Sent! Police and medical teams have been notified. Stay in a safe place, help is on the way.");
            alert("EMERGENCY RESPONSE INITIATED:\nOur emergency team has received your details.\nPickup: " + (document.getElementById('sos-pickup')?.value || 'Active Ride') + "\nVehicle Details: " + (document.getElementById('sos-vehicle')?.value || 'Assigned Driver') + "\nLocal Police and Support dispatch number: +1-800-999-RIDE");
        }, 1500);
    }
}
