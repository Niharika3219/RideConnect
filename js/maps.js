// RideConnect Interactive Simulated Map Engine
// Uses HTML5 Canvas to render a beautiful, responsive, simulated map with real-time cab movements and route routing animations.

class SimulatedMap {
    constructor(containerId) {
        this.container = document.getElementById(containerId);
        if (!this.container) return;

        this.canvas = document.createElement("canvas");
        this.ctx = this.canvas.getContext("2d");
        this.container.innerHTML = "";
        this.container.appendChild(this.canvas);

        this.cabs = [];
        this.routePoints = [];
        this.currentRouteIndex = 0;
        this.isTracking = false;
        this.carIcon = null;

        // Custom map style settings (similar to light/dark themes)
        this.colors = {
            bg: "#e2e8f0",
            land: "#cbd5e1",
            water: "#93c5fd",
            park: "#a7f3d0",
            road: "#ffffff",
            roadBorder: "#cbd5e1",
            cab: "#2563eb",
            route: "#3b82f6",
            pin: "#ef4444"
        };

        this.resize();
        window.addEventListener("resize", () => this.resize());

        this.generateNearbyCabs();
        this.animate();
    }

    updateTheme() {
        const theme = document.documentElement.getAttribute("data-theme");
        if (theme === "dark") {
            this.colors = {
                bg: "#0f172a",
                land: "#1e293b",
                water: "#1e3a8a",
                park: "#064e3b",
                road: "#334155",
                roadBorder: "#475569",
                cab: "#60a5fa",
                route: "#60a5fa",
                pin: "#ef4444"
            };
        } else {
            this.colors = {
                bg: "#f1f5f9",
                land: "#e2e8f0",
                water: "#93c5fd",
                park: "#ccfbf1",
                road: "#ffffff",
                roadBorder: "#cbd5e1",
                cab: "#2563eb",
                route: "#3b82f6",
                pin: "#ef4444"
            };
        }
    }

    resize() {
        if (!this.canvas) return;
        this.width = this.container.clientWidth;
        this.height = this.container.clientHeight;
        this.canvas.width = this.width;
        this.canvas.height = this.height;
        this.updateTheme();
    }

    generateNearbyCabs() {
        this.cabs = [];
        for (let i = 0; i < 5; i++) {
            this.cabs.push({
                x: Math.random() * this.width,
                y: Math.random() * this.height,
                vx: (Math.random() - 0.5) * 0.6,
                vy: (Math.random() - 0.5) * 0.6,
                angle: Math.random() * Math.PI * 2,
                type: ["Sedan", "SUV", "Mini Cab", "Auto", "Bike"][i % 5]
            });
        }
    }

    drawMapGrid() {
        const ctx = this.ctx;
        this.updateTheme();

        // 1. Draw Base Land
        ctx.fillStyle = this.colors.land;
        ctx.fillRect(0, 0, this.width, this.height);

        // 2. Draw Parks (Green patches)
        ctx.fillStyle = this.colors.park;
        ctx.beginPath();
        ctx.arc(this.width * 0.2, this.height * 0.3, 70, 0, Math.PI * 2);
        ctx.arc(this.width * 0.8, this.height * 0.75, 90, 0, Math.PI * 2);
        ctx.fill();

        // 3. Draw Water body (Blue patch)
        ctx.strokeStyle = this.colors.water;
        ctx.lineWidth = 25;
        ctx.beginPath();
        ctx.moveTo(0, this.height * 0.1);
        ctx.bezierCurveTo(this.width * 0.3, this.height * 0.4, this.width * 0.7, 0, this.width, this.height * 0.3);
        ctx.stroke();

        // 4. Draw Roads (White grid lines)
        ctx.strokeStyle = this.colors.roadBorder;
        ctx.lineWidth = 14;
        this.drawRoadsGrid();

        ctx.strokeStyle = this.colors.road;
        ctx.lineWidth = 10;
        this.drawRoadsGrid();
    }

    drawRoadsGrid() {
        const ctx = this.ctx;
        // Horizontal roads
        for (let y = 50; y < this.height; y += 100) {
            ctx.beginPath();
            ctx.moveTo(0, y);
            ctx.lineTo(this.width, y);
            ctx.stroke();
        }
        // Vertical roads
        for (let x = 60; x < this.width; x += 120) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x, this.height);
            ctx.stroke();
        }
    }

    drawCabs() {
        const ctx = this.ctx;
        this.cabs.forEach(cab => {
            // Update movement
            if (!this.isTracking) {
                cab.x += cab.vx;
                cab.y += cab.vy;
                
                // Boundaries rebound
                if (cab.x < 0 || cab.x > this.width) cab.vx *= -1;
                if (cab.y < 0 || cab.y > this.height) cab.vy *= -1;
                
                // Calculate rotation angle
                cab.angle = Math.atan2(cab.vy, cab.vx);
            }

            ctx.save();
            ctx.translate(cab.x, cab.y);
            ctx.rotate(cab.angle);
            
            // Draw Car body
            ctx.fillStyle = this.colors.cab;
            ctx.beginPath();
            ctx.roundRect(-8, -5, 16, 10, 3);
            ctx.fill();
            
            // Windshield
            ctx.fillStyle = "#ffffff";
            ctx.fillRect(2, -4, 3, 8);
            
            // Tail lights
            ctx.fillStyle = "#ef4444";
            ctx.fillRect(-8, -4, 1, 2);
            ctx.fillRect(-8, 2, 1, 2);
            
            ctx.restore();
        });
    }

    drawRoute() {
        if (this.routePoints.length < 2) return;
        const ctx = this.ctx;

        // Draw route line
        ctx.strokeStyle = this.colors.route;
        ctx.lineWidth = 5;
        ctx.setLineDash([5, 5]);
        ctx.beginPath();
        ctx.moveTo(this.routePoints[0].x, this.routePoints[0].y);
        for (let i = 1; i < this.routePoints.length; i++) {
            ctx.lineTo(this.routePoints[i].x, this.routePoints[i].y);
        }
        ctx.stroke();
        ctx.setLineDash([]); // Reset dash

        // Draw Pickup Pin
        this.drawPin(this.routePoints[0].x, this.routePoints[0].y, "A", "#10b981");

        // Draw Destination Pin
        this.drawPin(this.routePoints[this.routePoints.length - 1].x, this.routePoints[this.routePoints.length - 1].y, "B", "#ef4444");

        // Animating Car
        if (this.isTracking && this.currentRouteIndex < this.routePoints.length) {
            const currentPt = this.routePoints[Math.floor(this.currentRouteIndex)];
            const nextPt = this.routePoints[Math.min(Math.floor(this.currentRouteIndex) + 1, this.routePoints.length - 1)];
            
            const dx = nextPt.x - currentPt.x;
            const dy = nextPt.y - currentPt.y;
            const angle = Math.atan2(dy, dx);

            ctx.save();
            ctx.translate(currentPt.x, currentPt.y);
            ctx.rotate(angle);

            // Animated Cab body
            ctx.fillStyle = "#f59e0b"; // Yellow cab for active tracking
            ctx.beginPath();
            ctx.roundRect(-10, -6, 20, 12, 4);
            ctx.fill();
            
            // Roof sign
            ctx.fillStyle = "#000000";
            ctx.fillRect(-2, -2, 4, 4);
            ctx.fillStyle = "#ffffff";
            ctx.font = "bold 5px sans-serif";
            ctx.fillText("TAXI", -5, 2);

            ctx.restore();

            // Speed step
            this.currentRouteIndex += 0.25;
            if (this.currentRouteIndex >= this.routePoints.length) {
                this.currentRouteIndex = 0; // Loop tracking
            }
        }
    }

    drawPin(x, y, label, color) {
        const ctx = this.ctx;
        ctx.save();
        ctx.translate(x, y);

        // Pin shadow
        ctx.fillStyle = "rgba(0,0,0,0.15)";
        ctx.beginPath();
        ctx.arc(0, 0, 5, 0, Math.PI * 2);
        ctx.fill();

        // Pin Body
        ctx.fillStyle = color;
        ctx.beginPath();
        ctx.arc(0, -15, 8, 0, Math.PI * 2);
        ctx.lineTo(0, 0);
        ctx.closePath();
        ctx.fill();

        // White inner circle
        ctx.fillStyle = "#ffffff";
        ctx.beginPath();
        ctx.arc(0, -15, 4, 0, Math.PI * 2);
        ctx.fill();

        // Label
        ctx.fillStyle = color;
        ctx.font = "bold 7px sans-serif";
        ctx.textAlign = "center";
        ctx.fillText(label, 0, -13);

        ctx.restore();
    }

    animate() {
        this.ctx.clearRect(0, 0, this.width, this.height);
        this.drawMapGrid();
        this.drawCabs();
        this.drawRoute();
        requestAnimationFrame(() => this.animate());
    }

    // Set a mock route between two addresses
    setRoute(pickupAddress, destAddress) {
        if (!pickupAddress || !destAddress) return;

        // Generate semi-random deterministic coordinate nodes based on string hashes
        const pHash = getSimpleHash(pickupAddress);
        const dHash = getSimpleHash(destAddress);

        // Coordinates bounded inside canvas dimensions
        const x1 = 50 + (pHash % (this.width - 100));
        const y1 = 50 + ((pHash >> 3) % (this.height - 100));

        const x2 = 50 + (dHash % (this.width - 100));
        const y2 = 50 + ((dHash >> 3) % (this.height - 100));

        // Create a road-like path with bends
        this.routePoints = [
            { x: x1, y: y1 },
            { x: (x1 + x2) / 2 + (pHash % 40 - 20), y: y1 },
            { x: (x1 + x2) / 2 + (pHash % 40 - 20), y: y2 },
            { x: x2, y: y2 }
        ];

        this.currentRouteIndex = 0;
        this.isTracking = true;
    }
}

// Simple deterministic hash for string
function getSimpleHash(str) {
    let hash = 0;
    for (let i = 0; i < str.length; i++) {
        hash = str.charCodeAt(i) + ((hash << 5) - hash);
    }
    return Math.abs(hash);
}

// Fare & Distance Estimation Simulator
const fareRates = {
    "Bike": { base: 20, perKm: 8, baseKm: 2 },
    "Auto": { base: 35, perKm: 12, baseKm: 2 },
    "Mini Cab": { base: 50, perKm: 15, baseKm: 3 },
    "Sedan": { base: 80, perKm: 18, baseKm: 3 },
    "SUV": { base: 120, perKm: 25, baseKm: 3 }
};

function calculateMockDistance(pickup, dest) {
    if (!pickup || !dest) return 0;
    // Length-based calculation to make it feel responsive but somewhat static
    const len = pickup.length + dest.length;
    const distance = (len * 0.6 + (getSimpleHash(pickup + dest) % 150) / 10).toFixed(1);
    return parseFloat(distance);
}

function updateFareEstimation() {
    const pickup = document.getElementById("pickup_location")?.value;
    const dest = document.getElementById("destination")?.value;
    const vehicleSelect = document.querySelector('input[name="vehicle_type"]:checked')?.value || 'Sedan';
    
    if (!pickup || !dest) return;

    const distance = calculateMockDistance(pickup, dest);
    const duration = Math.ceil(distance * 2 + (getSimpleHash(pickup) % 10)); // 2 min per km + traffic wait
    
    const rate = fareRates[vehicleSelect];
    let fare = rate.base;
    if (distance > rate.baseKm) {
        fare += (distance - rate.baseKm) * rate.perKm;
    }
    fare = Math.round(fare);

    // Update frontend labels
    const distLabel = document.getElementById("est-distance");
    const durLabel = document.getElementById("est-duration");
    const fareLabel = document.getElementById("est-fare");
    
    const hidDist = document.getElementById("hidden-distance");
    const hidDur = document.getElementById("hidden-duration");
    const hidFare = document.getElementById("hidden-fare");

    if (distLabel) distLabel.innerText = distance + " km";
    if (durLabel) durLabel.innerText = duration + " mins";
    if (fareLabel) fareLabel.innerText = "₹" + fare;

    if (hidDist) hidDist.value = distance;
    if (hidDur) hidDur.value = duration;
    if (hidFare) hidFare.value = fare;

    // Trigger map update
    if (window.appMap) {
        window.appMap.setRoute(pickup, dest);
    }
}

// Live Location Detection Simulation
function detectLiveLocation() {
    const pickupInput = document.getElementById("pickup_location");
    if (!pickupInput) return;

    pickupInput.value = "Detecting your live location...";
    showSpinner();

    setTimeout(() => {
        hideSpinner();
        const mockAddresses = [
            "Metro Station Hub, Block 4",
            "Pacific Mall main gate, sector 18",
            "Tech Park Tower C, Sector 62",
            "Green Avenue apartments, lane 3",
            "Railway Station terminal 1"
        ];
        const randomAddress = mockAddresses[Math.floor(Math.random() * mockAddresses.length)];
        pickupInput.value = randomAddress;
        
        // Trigger estimation calculation
        updateFareEstimation();
        showToast("success", "Live location detected successfully!");
    }, 1200);
}

// Wire up events for estimation updates
document.addEventListener("DOMContentLoaded", () => {
    // Initial map setup
    if (document.getElementById("map-container")) {
        window.appMap = new SimulatedMap("map-container");
    }

    const pickup = document.getElementById("pickup_location");
    const dest = document.getElementById("destination");
    
    if (pickup && dest) {
        pickup.addEventListener("change", updateFareEstimation);
        dest.addEventListener("change", updateFareEstimation);
        
        // Bind vehicle options change
        const vehicleOpts = document.querySelectorAll('input[name="vehicle_type"]');
        vehicleOpts.forEach(opt => {
            opt.addEventListener("change", (e) => {
                // visual selection highlight
                document.querySelectorAll('.vehicle-option').forEach(card => card.classList.remove('selected'));
                e.target.closest('.vehicle-option').classList.add('selected');
                updateFareEstimation();
            });
        });
    }
});
