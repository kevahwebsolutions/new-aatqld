// Andrew's Airport Transfers - Main JavaScript
// With Leaflet.js Maps Integration

// Configuration - Auto-detect API base URL
const API_BASE_URL = (function() {
    // Fixed API URL for XAMPP
    const url = 'http://localhost/airport-transfer-system/backend';
    console.log('Using API URL:', url);
    return url;
})();

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initNavigation();
    initHero();
    initFleet();
    initTestimonials();
    initFAQ();
    initForms();
    initMap();
    initBookingForm();
    animateStats();
});

// Navigation
function initNavigation() {
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    const navLinks = document.querySelectorAll('.nav-link');

    if (navToggle) {
        navToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            navMenu.classList.toggle('active');
            navToggle.classList.toggle('active');
        });
    }

    // Close menu when clicking outside
    document.addEventListener('click', (e) => {
        if (!navMenu.contains(e.target) && !navToggle.contains(e.target)) {
            navMenu.classList.remove('active');
            if (navToggle) navToggle.classList.remove('active');
        }
    });
    
    // Close menu when clicking a nav link
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            navMenu.classList.remove('active');
            if (navToggle) navToggle.classList.remove('active');
        });
    });

    // Active link on scroll
    window.addEventListener('scroll', () => {
        let current = '';
        const sections = document.querySelectorAll('section');

        sections.forEach(section => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.clientHeight;
            if (window.pageYOffset >= sectionTop - 100) {
                current = section.getAttribute('id');
            }
        });

        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href') === `#${current}`) {
                link.classList.add('active');
            }
        });

        // Header shadow on scroll
        const header = document.getElementById('header');
        if (window.scrollY > 50) {
            header.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
        } else {
            header.style.boxShadow = '0 2px 4px rgba(0,0,0,0.08)';
        }
    });

    // Smooth scroll
    navLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = link.getAttribute('href').substring(1);
            const targetSection = document.getElementById(targetId);
            if (targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth' });
                navMenu.classList.remove('active');
            }
        });
    });
}

// Hero Quick Booking
function initHero() {
    const tabs = document.querySelectorAll('.tab-btn');
    const quickForm = document.getElementById('quickBookingForm');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
        });
    });

    if (quickForm) {
        quickForm.addEventListener('submit', (e) => {
            e.preventDefault();
            // Scroll to full booking form
            document.getElementById('booking').scrollIntoView({ behavior: 'smooth' });
        });
    }

    // Set minimum date to tomorrow
    const pickupDate = document.getElementById('pickupDate');
    if (pickupDate) {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        pickupDate.min = tomorrow.toISOString().split('T')[0];
    }
}

// Fleet Section with Carousel
function initFleet() {
    const fleetGrid = document.querySelector('.fleet-grid');
    if (!fleetGrid) return;

    const vehicles = [
        {
            name: 'Tesla Model 3',
            type: 'Luxury Sedan',
            category: 'Electric',
            passengers: 4,
            luggage: '2 Large + 1 Small',
            images: ['tesla-model-3.jpg', 'placeholder-vehicle.jpg', 'placeholder-vehicle.jpg']
        },
        {
            name: 'KIA EV 9',
            type: 'Luxury SUV',
            category: 'Electric',
            passengers: 6,
            luggage: '1 Large + 2 Medium',
            images: ['kia-ev-9.jpg', 'placeholder-vehicle.jpg', 'placeholder-vehicle.jpg']
        },
        {
            name: 'Kia Carnival',
            type: 'Luxury People Mover',
            category: 'People Mover',
            passengers: 6,
            luggage: '2 Large + 2 Medium',
            images: ['placeholder-vehicle.jpg', 'placeholder-vehicle.jpg', 'placeholder-vehicle.jpg']
        },
        {
            name: 'Hyundai Palisade',
            type: 'Luxury SUV',
            category: 'SUV',
            passengers: 6,
            luggage: '2 Large + 2 Medium',
            images: ['hyundai-palisade.jpg', 'placeholder-vehicle.jpg', 'placeholder-vehicle.jpg']
        },
        {
            name: 'Toyota Kluger',
            type: 'Luxury SUV',
            category: 'Hybrid',
            passengers: 6,
            luggage: '1 Large + 2 Medium',
            images: ['toyota-kluger.jpg', 'toyota-kluger - Copy (3).jpg', 'toyota-kluger - Copy (4).jpg']
        },
        {
            name: 'Toyota Camry',
            type: 'Luxury Sedan',
            category: 'Hybrid',
            passengers: 4,
            luggage: '2 Large + 1 Small',
            images: ['toyota-camry.jpg', 'placeholder-vehicle.jpg', 'placeholder-vehicle.jpg']
        }
    ];

    fleetGrid.innerHTML = vehicles.map((vehicle, index) => `
        <div class="vehicle-card" data-vehicle-id="${index}">
            <div class="vehicle-badge">${vehicle.category}</div>
            <div class="vehicle-images">
                <div class="vehicle-carousel" id="carousel-${index}">
                    ${vehicle.images.map(img => `
                        <img src="images/${img}" alt="${vehicle.name}" class="vehicle-image">
                    `).join('')}
                </div>
                <div class="carousel-controls">
                    ${vehicle.images.map((_, i) => `
                        <span class="carousel-dot ${i === 0 ? 'active' : ''}" data-index="${i}"></span>
                    `).join('')}
                </div>
            </div>
            <div class="vehicle-info">
                <h3>${vehicle.name}</h3>
                <p class="vehicle-type">${vehicle.type}</p>
                <div class="vehicle-specs">
                    <span class="spec-item">
                        <i class="fas fa-users"></i> ${vehicle.passengers} Passengers
                    </span>
                    <span class="spec-item">
                        <i class="fas fa-suitcase"></i> ${vehicle.luggage}
                    </span>
                </div>
                <button class="select-vehicle-btn" onclick="selectVehicle(${index})">
                    <i class="fas fa-check"></i> Select Vehicle
                </button>
            </div>
        </div>
    `).join('');

    // Initialize carousels
    document.querySelectorAll('.vehicle-card').forEach((card, vehicleIndex) => {
        const carousel = card.querySelector('.vehicle-carousel');
        const dots = card.querySelectorAll('.carousel-dot');
        let currentIndex = 0;

        // Auto-rotate carousel
        setInterval(() => {
            currentIndex = (currentIndex + 1) % dots.length;
            updateCarousel(carousel, dots, currentIndex);
        }, 3000);

        // Manual control
        dots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                currentIndex = index;
                updateCarousel(carousel, dots, currentIndex);
            });
        });
    });
}

function updateCarousel(carousel, dots, index) {
    carousel.style.transform = `translateX(-${index * 100}%)`;
    dots.forEach((dot, i) => {
        dot.classList.toggle('active', i === index);
    });
}

function selectVehicle(vehicleId) {
    // Scroll to booking section
    document.getElementById('booking').scrollIntoView({ behavior: 'smooth' });
    // Pre-select vehicle in booking form
    setTimeout(() => {
        const vehicleInputs = document.querySelectorAll('input[name="vehicle"]');
        if (vehicleInputs[vehicleId]) {
            vehicleInputs[vehicleId].checked = true;
        }
    }, 500);
}

// Testimonials Slider
function initTestimonials() {
    const slider = document.getElementById('testimonialsSlider');
    const cards = slider.querySelectorAll('.testimonial-card');
    const navBtns = document.querySelectorAll('.testimonial-nav-btn');
    let currentSlide = 0;

    function showSlide(index) {
        cards.forEach(card => card.classList.remove('active'));
        navBtns.forEach(btn => btn.classList.remove('active'));
        cards[index].classList.add('active');
        navBtns[index].classList.add('active');
    }

    // Auto-rotate
    setInterval(() => {
        currentSlide = (currentSlide + 1) % cards.length;
        showSlide(currentSlide);
    }, 5000);

    // Manual control
    navBtns.forEach((btn, index) => {
        btn.addEventListener('click', () => {
            currentSlide = index;
            showSlide(currentSlide);
        });
    });
}

// FAQ Accordion
function initFAQ() {
    const faqItems = document.querySelectorAll('.faq-item');

    faqItems.forEach(item => {
        const question = item.querySelector('.faq-question');
        question.addEventListener('click', () => {
            const isActive = item.classList.contains('active');
            
            // Close all items
            faqItems.forEach(i => i.classList.remove('active'));
            
            // Open clicked item if it wasn't active
            if (!isActive) {
                item.classList.add('active');
            }
        });
    });
}

// Animated Statistics
function animateStats() {
    const stats = document.querySelectorAll('.stat-number');
    
    const observerOptions = {
        threshold: 0.5
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const stat = entry.target;
                const target = parseInt(stat.getAttribute('data-count'));
                animateValue(stat, 0, target, 2000);
                observer.unobserve(stat);
            }
        });
    }, observerOptions);

    stats.forEach(stat => observer.observe(stat));
}

function animateValue(element, start, end, duration) {
    const range = end - start;
    const increment = range / (duration / 16);
    let current = start;

    const timer = setInterval(() => {
        current += increment;
        if (current >= end) {
            element.textContent = end.toLocaleString();
            clearInterval(timer);
        } else {
            element.textContent = Math.floor(current).toLocaleString();
        }
    }, 16);
}

// Leaflet Map Integration
let map;
let pickupMarker;
let dropoffMarker;
let routeLine;

function initMap() {
    const mapContainer = document.getElementById('mapContainer');
    if (!mapContainer) return;

    // Initialize Leaflet map
    map = L.map('mapContainer').setView([-26.6508, 153.0603], 10); // Sunshine Coast

    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(map);

    // Custom marker icons
    const blueIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    const redIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    window.blueIcon = blueIcon;
    window.redIcon = redIcon;
}

async function calculateRoute() {
    const pickup = document.getElementById('calcPickup').value;
    const dropoff = document.getElementById('calcDropoff').value;

    if (!pickup || !dropoff) {
        alert('Please enter both pickup and dropoff locations');
        return;
    }

    try {
        // Geocode pickup location
        const pickupCoords = await geocodeLocation(pickup);
        const dropoffCoords = await geocodeLocation(dropoff);

        if (!pickupCoords || !dropoffCoords) {
            alert('Could not find one or both locations');
            return;
        }

        // Clear previous markers and route
        if (pickupMarker) map.removeLayer(pickupMarker);
        if (dropoffMarker) map.removeLayer(dropoffMarker);
        if (routeLine) map.removeLayer(routeLine);

        // Add markers
        pickupMarker = L.marker([pickupCoords.lat, pickupCoords.lon], { icon: window.blueIcon })
            .addTo(map)
            .bindPopup('Pickup: ' + pickup);

        dropoffMarker = L.marker([dropoffCoords.lat, dropoffCoords.lon], { icon: window.redIcon })
            .addTo(map)
            .bindPopup('Dropoff: ' + dropoff);

        // Get route from OSRM
        const routeData = await fetch(`https://router.project-osrm.org/route/v1/driving/${pickupCoords.lon},${pickupCoords.lat};${dropoffCoords.lon},${dropoffCoords.lat}?overview=full&geometries=geojson`);
        const routeJson = await routeData.json();

        if (routeJson.code === 'Ok') {
            const route = routeJson.routes[0];
            const distance = parseFloat((route.distance / 1000).toFixed(2)); // km
            const duration = Math.round(route.duration / 60); // minutes
            
            // Calculate price using API
            const priceData = await calculatePrice(distance, null, pickup, dropoff);

            // Draw route
            const coordinates = route.geometry.coordinates.map(coord => [coord[1], coord[0]]);
            routeLine = L.polyline(coordinates, {
                color: '#0000ff',
                weight: 4,
                opacity: 0.7
            }).addTo(map);

            // Fit map to route
            map.fitBounds(routeLine.getBounds(), { padding: [50, 50] });

            // Show results
            document.getElementById('routeDistance').textContent = distance.toFixed(2) + ' km';
            document.getElementById('routeDuration').textContent = duration + ' mins';
            document.getElementById('routePrice').textContent = '$' + priceData.total_price.toFixed(2);
            document.getElementById('calcResults').style.display = 'grid';
        }

    } catch (error) {
        console.error('Route calculation error:', error);
        alert('Error calculating route. Please try again.');
    }
}

async function geocodeLocation(location) {
    try {
        const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(location)}, Queensland, Australia&limit=1`, {
            headers: {
                'Accept': 'application/json',
                'User-Agent': 'AndrewsAirportTransfers/1.0'
            }
        });
        const data = await response.json();
        if (data && data.length > 0) {
            return { lat: parseFloat(data[0].lat), lon: parseFloat(data[0].lon) };
        }
        return null;
    } catch (error) {
        console.error('Geocoding error:', error);
        return null;
    }
}

async function calculatePrice(distance, vehicleId = null, pickup = '', dropoff = '') {
    try {
        const response = await fetch(`${API_BASE_URL}/api/pricing/?action=calculate`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                distance_km: distance,
                vehicle_id: vehicleId,
                pickup_location: pickup,
                dropoff_location: dropoff
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            return {
                base_price: parseFloat(data.base_price),
                extras_price: parseFloat(data.extras_price),
                total_price: parseFloat(data.total_price)
            };
        } else {
            // Fallback to basic pricing
            const baseRate = 20;
            const perKm = 2;
            const total = baseRate + (distance * perKm);
            return {
                base_price: total,
                extras_price: 0,
                total_price: total
            };
        }
    } catch (error) {
        console.error('Price calculation error:', error);
        // Fallback to basic pricing
        const baseRate = 20;
        const perKm = 2;
        const total = baseRate + (distance * perKm);
        return {
            base_price: total,
            extras_price: 0,
            total_price: total
        };
    }
}

// Forms
function initForms() {
    // Contact Form
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(contactForm);
            
            // Show loading
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<span class="loading"></span> Sending...';
            submitBtn.disabled = true;

            try {
                // Simulate API call (replace with actual endpoint)
                await new Promise(resolve => setTimeout(resolve, 1500));
                
                showAlert('success', 'Message sent successfully! We\'ll get back to you soon.');
                contactForm.reset();
            } catch (error) {
                showAlert('error', 'Failed to send message. Please try again.');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
    }

    // Track Form
    const trackForm = document.getElementById('trackForm');
    if (trackForm) {
        trackForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const reference = document.getElementById('bookingReference').value;
            const email = document.getElementById('bookingEmail').value;

            try {
                const response = await fetch(`${API_BASE_URL}/api/bookings/?action=track&reference=${encodeURIComponent(reference)}&email=${encodeURIComponent(email)}`, {
                    method: 'GET',
                    headers: { 'Content-Type': 'application/json' }
                });

                const data = await response.json();

                if (data.found && data.booking) {
                    displayTrackingResult(data.booking);
                } else {
                    showAlert('error', data.message || 'Booking not found');
                }
            } catch (error) {
                showAlert('error', 'Error tracking booking. Please try again.');
            }
        });
    }
}

function displayTrackingResult(booking) {
    const resultDiv = document.getElementById('trackingResult');
    resultDiv.innerHTML = `
        <h3>Booking Details</h3>
        <div class="booking-details">
            <div class="detail-row">
                <strong>Reference:</strong> ${booking.booking_reference}
            </div>
            <div class="detail-row">
                <strong>Status:</strong> 
                <span class="status-badge status-${booking.booking_status}">${booking.booking_status}</span>
            </div>
            <div class="detail-row">
                <strong>Pickup:</strong> ${booking.pickup_location}
            </div>
            <div class="detail-row">
                <strong>Dropoff:</strong> ${booking.dropoff_location}
            </div>
            <div class="detail-row">
                <strong>Date & Time:</strong> ${booking.pickup_date} at ${booking.pickup_time}
            </div>
            <div class="detail-row">
                <strong>Total:</strong> $${booking.total_price}
            </div>
        </div>
    `;
    resultDiv.style.display = 'block';
}

// Booking Form Multi-step
let currentStep = 1;
const totalSteps = 5;

function initBookingForm() {
    const bookingForm = document.getElementById('fullBookingForm');
    if (!bookingForm) return;

    // Set minimum date
    const pickupDateInput = bookingForm.querySelector('input[name="pickupDate"]');
    if (pickupDateInput) {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        pickupDateInput.min = tomorrow.toISOString().split('T')[0];
    }

    bookingForm.addEventListener('submit', handleBookingSubmit);
    
    // Add event listeners for real-time price calculation
    setupPriceCalculation();
    
    // Load vehicles for selection
    loadVehiclesForBooking();
}

// Setup real-time price calculation
function setupPriceCalculation() {
    const form = document.getElementById('fullBookingForm');
    if (!form) return;
    
    // Fields that affect pricing
    const priceAffectingFields = [
        'pickupLocation', 'dropoffLocation', 'adults', 'children',
        'frontFacingSeats', 'rearFacingSeats', 'boosterSeats', 'luggageLarge'
    ];
    
    priceAffectingFields.forEach(fieldName => {
        const field = form.querySelector(`[name="${fieldName}"]`);
        if (field) {
            field.addEventListener('change', debounce(calculateBookingPrice, 500));
            field.addEventListener('input', debounce(calculateBookingPrice, 500));
        }
    });
    
    // Also listen for vehicle selection changes
    form.addEventListener('change', (e) => {
        if (e.target.name === 'vehicle') {
            calculateBookingPrice();
        }
    });
}

// Debounce function to limit API calls
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Calculate booking price in real-time
async function calculateBookingPrice() {
    const form = document.getElementById('fullBookingForm');
    if (!form) return;
    
    const formData = new FormData(form);
    const pickup = formData.get('pickupLocation') || '';
    const dropoff = formData.get('dropoffLocation') || '';
    const vehicleId = form.querySelector('input[name="vehicle"]:checked')?.value || null;
    
    if (!pickup || !dropoff) {
        updatePriceDisplay(0, 0, 0);
        return;
    }
    
    try {
        // Get distance first
        const pickupCoords = await geocodeLocation(pickup);
        const dropoffCoords = await geocodeLocation(dropoff);
        
        if (!pickupCoords || !dropoffCoords) {
            updatePriceDisplay(0, 0, 0);
            return;
        }
        
        // Calculate route distance
        const routeData = await fetch(`https://router.project-osrm.org/route/v1/driving/${pickupCoords.lon},${pickupCoords.lat};${dropoffCoords.lon},${dropoffCoords.lat}?overview=full`);
        const routeJson = await routeData.json();
        
        if (routeJson.code === 'Ok') {
            const distance = parseFloat((routeJson.routes[0].distance / 1000).toFixed(2));
            
            // Get pricing from API
            const pricingData = {
                distance_km: distance,
                vehicle_id: vehicleId ? parseInt(vehicleId) : null,
                pickup_location: pickup,
                dropoff_location: dropoff,
                adults: parseInt(formData.get('adults') || 1),
                children: parseInt(formData.get('children') || 0),
                front_facing_seats: parseInt(formData.get('frontFacingSeats') || 0),
                rear_facing_seats: parseInt(formData.get('rearFacingSeats') || 0),
                booster_seats: parseInt(formData.get('boosterSeats') || 0),
                luggage_large: parseInt(formData.get('luggageLarge') || 0)
            };
            
            const response = await fetch(`${API_BASE_URL}/api/pricing/?action=calculate`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(pricingData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                updatePriceDisplay(
                    parseFloat(data.base_price),
                    parseFloat(data.extras_price),
                    parseFloat(data.total_price)
                );
            }
        }
    } catch (error) {
        console.error('Price calculation error:', error);
    }
}

// Update price display in booking form
function updatePriceDisplay(basePrice, extrasPrice, totalPrice) {
    const basePriceEl = document.getElementById('basePrice');
    const extrasPriceEl = document.getElementById('extrasPrice');
    const totalPriceEl = document.getElementById('totalPrice');
    
    if (basePriceEl) basePriceEl.textContent = '$' + basePrice.toFixed(2);
    if (extrasPriceEl) extrasPriceEl.textContent = '$' + extrasPrice.toFixed(2);
    if (totalPriceEl) totalPriceEl.textContent = '$' + totalPrice.toFixed(2);
}

// Load vehicles for booking form
async function loadVehiclesForBooking() {
    try {
        console.log('Loading vehicles from:', `${API_BASE_URL}/api/vehicles/`);
        const response = await fetch(`${API_BASE_URL}/api/vehicles/`).catch(err => {
            console.error('Error fetching vehicles:', err);
            showAlert('error', 'Cannot connect to server. Please check your internet connection.');
            return null;
        });
        
        if (!response) {
            return;
        }
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (data.success && data.vehicles) {
            const vehicleSelection = document.getElementById('vehicleSelection');
            if (vehicleSelection) {
                vehicleSelection.innerHTML = data.vehicles
                    .filter(v => v.is_available)
                    .map((vehicle, index) => `
                        <label class="vehicle-option">
                            <input type="radio" name="vehicle" value="${vehicle.id}" ${index === 0 ? 'checked' : ''}>
                            <div class="vehicle-card">
                                <h4>${vehicle.name}</h4>
                                <p>${vehicle.type} - ${vehicle.category}</p>
                                <div class="vehicle-specs">
                                    <span><i class="fas fa-users"></i> ${vehicle.max_passengers} Passengers</span>
                                    <span><i class="fas fa-suitcase"></i> ${vehicle.max_luggage_large} Large + ${vehicle.max_luggage_medium} Medium</span>
                                </div>
                            </div>
                        </label>
                    `).join('');
                
                // Recalculate price after vehicles are loaded
                calculateBookingPrice();
            }
        }
    } catch (error) {
        console.error('Error loading vehicles:', error);
    }
}

function nextStep() {
    if (validateStep(currentStep)) {
        currentStep++;
        if (currentStep > totalSteps) currentStep = totalSteps;
        updateStepDisplay();
    }
}

function previousStep() {
    currentStep--;
    if (currentStep < 1) currentStep = 1;
    updateStepDisplay();
}

function updateStepDisplay() {
    const steps = document.querySelectorAll('.form-step');
    steps.forEach((step, index) => {
        step.classList.toggle('active', index + 1 === currentStep);
    });

    // Update buttons
    document.querySelector('.btn-prev').style.display = currentStep === 1 ? 'none' : 'flex';
    document.querySelector('.btn-next').style.display = currentStep === totalSteps ? 'none' : 'flex';
    document.querySelector('.btn-submit').style.display = currentStep === totalSteps ? 'flex' : 'none';
}

function validateStep(step) {
    const currentStepEl = document.querySelector(`.form-step[data-step="${step}"]`);
    const inputs = currentStepEl.querySelectorAll('input[required], select[required]');
    
    for (let input of inputs) {
        if (!input.value) {
            input.focus();
            showAlert('warning', 'Please fill in all required fields');
            return false;
        }
    }
    return true;
}

async function handleBookingSubmit(e) {
    e.preventDefault();
    
    if (!validateStep(currentStep)) return;

    const formData = new FormData(e.target);
    const formDataObj = Object.fromEntries(formData);
    
    // Map form field names to API field names
    const bookingData = {
        booking_type: formDataObj.serviceType || 'Airport Transfer',
        pickup_location: formDataObj.pickupLocation,
        dropoff_location: formDataObj.dropoffLocation,
        pickup_date: formDataObj.pickupDate,
        pickup_time: formDataObj.pickupTime,
        flight_number: formDataObj.flightNumber || null,
        vehicle_id: parseInt(formDataObj.vehicle) || 1,
        adults: parseInt(formDataObj.adults) || 1,
        children: parseInt(formDataObj.children) || 0,
        front_facing_seats: parseInt(formDataObj.frontFacingSeats) || 0,
        rear_facing_seats: parseInt(formDataObj.rearFacingSeats) || 0,
        booster_seats: parseInt(formDataObj.boosterSeats) || 0,
        luggage_large: parseInt(formDataObj.luggageLarge) || 0,
        customer_name: formDataObj.customerName,
        customer_email: formDataObj.customerEmail,
        customer_phone: formDataObj.customerPhone,
        payment_method: formDataObj.paymentMethod || 'Cash',
        special_requirements: formDataObj.specialRequirements || null,
        terms_accepted: formDataObj.termsAccepted === 'on',
        create_account: formDataObj.createAccount === 'on'
    };
    
    // Get current price from display
    const totalPriceEl = document.getElementById('totalPrice');
    if (totalPriceEl) {
        const totalPriceText = totalPriceEl.textContent.replace('$', '').replace(',', '');
        bookingData.base_price = parseFloat(totalPriceText) || 0;
    }

    const submitBtn = document.querySelector('.btn-submit');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="loading"></span> Processing...';
    submitBtn.disabled = true;

    try {
        console.log('Submitting booking to:', `${API_BASE_URL}/api/bookings/?action=create`);
        console.log('Booking data:', bookingData);
        
        const response = await fetch(`${API_BASE_URL}/api/bookings/?action=create`, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(bookingData)
        });

        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers.get('content-type'));

        // Check content type before parsing
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response:', text.substring(0, 500));
            throw new Error(`Server returned HTML instead of JSON. Status: ${response.status}`);
        }

        if (!response.ok) {
            const errorData = await response.json().catch(() => ({ error: `HTTP ${response.status}` }));
            throw new Error(errorData.error || errorData.message || `HTTP ${response.status}`);
        }
        
        const data = await response.json();

        if (data.success) {
            showAlert('success', `Booking confirmed! Reference: ${data.booking_reference}`);
            e.target.reset();
            currentStep = 1;
            updateStepDisplay();
            updatePriceDisplay(0, 0, 0);
        } else {
            showAlert('error', data.message || data.error || 'Booking failed. Please try again.');
        }
    } catch (error) {
        console.error('Booking error:', error);
        showAlert('error', `Error processing booking: ${error.message}. Please check your connection and try again.`);
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}

// Modal Functions
function showLoginModal() {
    document.getElementById('loginModal').classList.add('active');
}

function showRegisterModal() {
    closeModal('loginModal');
    showAlert('info', 'Registration feature coming soon!');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

// Alert System
function showAlert(type, message) {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(alert);
    alert.style.position = 'fixed';
    alert.style.top = '100px';
    alert.style.right = '20px';
    alert.style.zIndex = '10001';
    alert.style.animation = 'slideIn 0.3s ease';

    setTimeout(() => {
        alert.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => alert.remove(), 300);
    }, 4000);
}

// Add animation keyframes
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(400px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(400px); opacity: 0; }
    }
`;
document.head.appendChild(style);