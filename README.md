# RideConnect – Smart Cab Booking System

**RideConnect** is a premium, modern, responsive Cab Booking Web Application. It features a unique glassmorphism user interface designed with a clean Blue & White theme, smooth micro-animations, robust form validation, secure password encryption, and a simulated real-time tracking map.

## 🚀 Key Features

*   **Premium Glassmorphic UI:** Clean, modern cards with blur backdrops and dark mode toggle capabilities.
*   **Unified Authentication:** Register and log in securely. Passwords are encrypted using bcrypt (`password_hash`).
*   **Smart Fare Estimator:** Calculates distances, estimated ride duration, and fares automatically based on vehicle category.
*   **Simulated Real-time Map:** Interactive canvas-based map rendering route traces, approach animations, and nearby driver movements.
*   **Comprehensive Passenger Dashboard:** Track stats, check booking status, and view alert feeds.
*   **Interactive Driver Console:** Manage status (Online/Busy/Offline), receive notifications, accept orders, update trip states (Arrived, Transit, Completed), and view commission statements.
*   **Administrative Panel:** Monitor metrics, manage customer accounts, assign drivers, register fleet vehicles, audit billing transactions, and view reviews.
*   **Emergency SOS Safety System:** Prominent, pulsing panic button triggers mock support assistance and local dispatch alerts immediately.
*   **PDF Receipts:** Generates professional invoice vouchers printable directly to PDF from the browser.

---

## 🛠️ Technology Stack

*   **Frontend:** HTML5, CSS3 (Vanilla Custom Grid/Variables), JavaScript (ES6, HTML5 Canvas)
*   **Backend:** PHP (PDO API connection)
*   **Database:** MySQL
*   **Icons & Typography:** Font Awesome 6.4.0, Google Fonts (Poppins)

---

## 📂 Project Structure

```
RideConnect/
│── index.php (Home/Landing Page)
│── login.php (Unified Role Login)
│── register.php (User Registration & Driver Partner Registration)
│── dashboard.php (Passenger Dashboard)
│── bookride.php (Booking and Live Tracking Tracker)
│── history.php (Previous Trips Log & Printable Vouchers)
│── profile.php (Account Settings & Uploads)
│── logout.php (Session Destroyer)
│── config.php (PDO Connection & Helper functions)
│── database/
│   └── schema.sql (SQL Database setup and Seed Data)
│── includes/
│   ├── header.php (Sticky navigation bar)
│   └── footer.php (Page footers and scripts)
│── css/
│   └── style.css (Core styles & theme parameters)
│── js/
│   ├── main.js (Validation, dismissal, SOS triggers)
│   └── maps.js (Simulated map engine & fare calculations)
│── admin/
│   ├── login.php (Admin authorization login)
│   ├── dashboard.php (Metrics and admin shortcuts)
│   ├── manage_bookings.php (Ride manager overrides)
│   ├── manage_users.php (Passenger ledger)
│   ├── manage_drivers.php (Driver partner onboarding)
│   ├── manage_vehicles.php (Vehicle fleet registry)
│   └── manage_payments.php (Auditing transaction records)
└── driver/
    ├── login.php (Driver console entry)
    ├── dashboard.php (Console dispatcher)
    └── earnings.php (Driver gross stats ledger)
```

---

## 💻 Local Installation Steps (Using XAMPP)

Follow these directions to configure and run the application locally:

### Step 1: Install XAMPP
Download and install [XAMPP for Windows](https://www.apachefriends.org/index.html) (requires PHP 7.4 or higher).

### Step 2: Download & Extract Files
1.  Copy the `RideConnect/` project directory.
2.  Navigate to your XAMPP installation directory (usually `C:\xampp\htdocs\`).
3.  Paste the project folder inside `htdocs`. The path should look like `C:\xampp\htdocs\RideConnect\`.

### Step 3: Setup the Database
1.  Open the **XAMPP Control Panel** and click **Start** next to the **Apache** and **MySQL** modules.
2.  Open your browser and navigate to `http://localhost/phpmyadmin/`.
3.  Click the **Databases** tab, type `rideconnect_db` in the database name field, and click **Create**.
4.  Select the newly created database `rideconnect_db` from the left sidebar.
5.  Click the **Import** tab on the top navigation bar.
6.  Click **Choose File**, select the `schema.sql` file located in the `RideConnect/database/` directory.
7.  Scroll down and click **Import** or **Go**.

### Step 4: Run the Web App
Open your browser and go to:
[http://localhost/RideConnect/index.php](http://localhost/RideConnect/index.php)

---

## 🔑 Default Testing Credentials

The database import contains default pre-registered accounts seeded with the password **`password123`**:

### 1. Customer Accounts
*   **John Doe:** `john@example.com` (password: `password123`)
*   **Jane Smith:** `jane@example.com` (password: `password123`)

### 2. Driver Partner Accounts
*   **Robert Johnson:** `robert@example.com` (password: `password123`) [Vehicle: Toyota Camry Sedan]
*   **Michael Brown:** `michael@example.com` (password: `password123`) [Vehicle: Ford Explorer SUV]
*   **David Wilson:** `david@example.com` (password: `password123`) [Vehicle: Honda Fit Mini]

### 3. Administrative Portal Account
*   **Admin Username:** `admin` (password: `password123`) [Email: `admin@rideconnect.com`]
