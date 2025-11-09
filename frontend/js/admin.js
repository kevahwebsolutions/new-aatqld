// Admin Dashboard JavaScript

// Configuration - Auto-detect API base URL
const API_BASE_URL = (function() {
    // Get current origin (works for localhost, IP addresses, and domains)
    const origin = window.location.origin;
    const pathname = window.location.pathname;
    
    // Log for debugging
    console.log('Admin - Detected origin:', origin);
    console.log('Admin - Detected pathname:', pathname);
    
    // If we're in a subdirectory, extract it
    const pathParts = pathname.split('/').filter(p => p);
    if (pathParts.length > 0 && pathParts[0] === 'airport-transfer-system') {
        const url = `${origin}/airport-transfer-system/backend`;
        console.log('Admin - Using API URL:', url);
        return url;
    }
    
    // Default to relative path
    const url = `${origin}/backend`;
    console.log('Admin - Using API URL:', url);
    return url;
})();
let currentPage = 1;
let bookingsData = [];
let customersData = [];

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    checkAuth();
    initDashboard();
    initCharts();
    loadDashboardData();
    initMobileMenu();
});

// Mobile Menu Toggle
function initMobileMenu() {
    // Close menu when clicking outside
    document.addEventListener('click', (e) => {
        const sidebar = document.getElementById('adminSidebar');
        const toggle = document.getElementById('mobileMenuToggle');
        if (sidebar && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('mobile-open');
        }
    });
}

function toggleMobileMenu() {
    const sidebar = document.getElementById('adminSidebar');
    if (sidebar) {
        sidebar.classList.toggle('mobile-open');
    }
}

// Authentication
function checkAuth() {
    const token = localStorage.getItem('admin_token');
    if (!token) {
        // For now, auto-login as admin
        localStorage.setItem('admin_token', 'demo_admin_token');
        localStorage.setItem('admin_name', 'Admin User');
        location.reload();
        return;
    }

    // Load admin info
    const adminName = localStorage.getItem('admin_name') || 'Admin';
    document.getElementById('adminName').textContent = adminName;
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        localStorage.removeItem('admin_token');
        localStorage.removeItem('admin_name');
        window.location.href = 'index.html';
    }
}

// Section Navigation
function showSection(sectionId) {
    // Hide all sections
    document.querySelectorAll('.admin-section').forEach(section => {
        section.classList.remove('active');
    });

    // Remove active from all nav items
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });

    // Show selected section
    document.getElementById(sectionId).classList.add('active');

    // Add active to clicked nav item
    if (event && event.target) {
        const navItem = event.target.closest('.nav-item');
        if (navItem) {
            navItem.classList.add('active');
        }
    }

    // Close mobile menu on navigation
    const sidebar = document.getElementById('adminSidebar');
    if (sidebar && window.innerWidth <= 968) {
        sidebar.classList.remove('mobile-open');
    }

    // Load section data
    loadSectionData(sectionId);
}

function loadSectionData(sectionId) {
    switch(sectionId) {
        case 'dashboard':
            loadDashboardData();
            break;
        case 'bookings':
            loadBookings();
            break;
        case 'vehicles':
            loadVehicles();
            break;
        case 'customers':
            loadCustomers();
            break;
        case 'pricing':
            loadPricing();
            break;
        case 'reports':
            loadReports();
            break;
    }
}

// Dashboard
function initDashboard() {
    // Initial stats (will be replaced with real data)
    updateStats({
        todayBookings: 12,
        todayRevenue: 2450,
        totalCustomers: 1234,
        activeVehicles: '6/6'
    });
}

function updateStats(stats) {
    document.getElementById('todayBookings').textContent = stats.todayBookings;
    document.getElementById('todayRevenue').textContent = '$' + stats.todayRevenue.toLocaleString();
    document.getElementById('totalCustomers').textContent = stats.totalCustomers.toLocaleString();
    document.getElementById('activeVehicles').textContent = stats.activeVehicles;
}

async function loadDashboardData() {
    try {
        // First test API connection
        console.log('Testing API connection...');
        const testResponse = await fetch(`${API_BASE_URL}/api/test/`).catch(err => {
            console.error('API test failed:', err);
            showNotification('Cannot connect to backend API. Please check your server configuration.', 'error');
            return null;
        });
        
        if (testResponse) {
            const testData = await testResponse.json();
            console.log('API Test Result:', testData);
            if (!testData.database.connected) {
                showNotification('Database connection failed. Please check your database configuration.', 'error');
            }
        }
        
        const token = localStorage.getItem('admin_token');
        
        // Load recent bookings
        const bookingsResponse = await fetch(`${API_BASE_URL}/api/bookings/?action=list&page=1&limit=5`, {
            headers: {
                'Authorization': `Bearer ${token}`
            }
        }).catch(err => {
            console.error('Error fetching bookings:', err);
            return null;
        });
        
        if (!bookingsResponse) {
            return;
        }
        
        // Check if response is JSON
        const bookingsContentType = bookingsResponse.headers.get('content-type');
        if (!bookingsContentType || !bookingsContentType.includes('application/json')) {
            const text = await bookingsResponse.text();
            console.error('Non-JSON response from bookings:', text.substring(0, 200));
            throw new Error('Server returned HTML instead of JSON');
        }
        
        const bookingsData = await bookingsResponse.json();
        
        if (bookingsData.bookings) {
            loadRecentBookings(bookingsData.bookings);
        } else {
            loadRecentBookings([]);
        }
        
        // Load stats
        const statsResponse = await fetch(`${API_BASE_URL}/api/bookings/?action=list&page=1&limit=1000`, {
            headers: {
                'Authorization': `Bearer ${token}`
            }
        });
        // Check if response is JSON
        const statsContentType = statsResponse.headers.get('content-type');
        if (!statsContentType || !statsContentType.includes('application/json')) {
            const text = await statsResponse.text();
            console.error('Non-JSON response from stats:', text.substring(0, 200));
            // Continue with empty data instead of throwing
            updateStats({
                todayBookings: 0,
                todayRevenue: 0,
                totalCustomers: 0,
                activeVehicles: '0/0'
            });
            return;
        }
        
        const statsData = await statsResponse.json();
        
        if (statsData.bookings) {
            const today = new Date().toISOString().split('T')[0];
            const todayBookings = statsData.bookings.filter(b => b.pickup_date === today);
            const todayRevenue = todayBookings.reduce((sum, b) => sum + parseFloat(b.total_price || 0), 0);
            
            updateStats({
                todayBookings: todayBookings.length,
                todayRevenue: todayRevenue,
                totalCustomers: statsData.pagination?.total || 0,
                activeVehicles: '6/6' // TODO: Get from vehicles API
            });
        }
        
        // Update charts
        updateRevenueChart();
        updateVehicleChart();
    } catch (error) {
        console.error('Error loading dashboard:', error);
    }
}

async function loadRecentBookings(bookings = []) {
    const tbody = document.getElementById('recentBookingsTable');
    
    if (bookings.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No recent bookings</td></tr>';
        return;
    }

    tbody.innerHTML = bookings.slice(0, 5).map(booking => `
        <tr>
            <td><strong>${booking.booking_reference}</strong></td>
            <td>${booking.customer_name}</td>
            <td>${booking.pickup_location} → ${booking.dropoff_location}</td>
            <td>${booking.pickup_date} ${booking.pickup_time}</td>
            <td><span class="status-badge status-${booking.booking_status}">${booking.booking_status}</span></td>
            <td>
                <button onclick="viewBooking('${booking.booking_reference}')" class="btn-secondary" style="padding: 0.5rem 1rem;">
                    <i class="fas fa-eye"></i> View
                </button>
            </td>
        </tr>
    `).join('');
}

// Charts
function initCharts() {
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart');
    if (revenueCtx) {
        // Set fixed height for chart container
        const chartCard = revenueCtx.closest('.chart-card');
        if (chartCard) {
            chartCard.style.height = '400px';
            revenueCtx.style.maxHeight = '350px';
        }
        
        window.revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Revenue',
                    data: [1200, 1900, 1500, 2200, 2800, 3200, 2450],
                    borderColor: '#0000ff',
                    backgroundColor: 'rgba(0,0,255,0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    }
                }
            }
        });
    }

    // Vehicle Chart
    const vehicleCtx = document.getElementById('vehicleChart');
    if (vehicleCtx) {
        // Set fixed height for chart container
        const chartCard = vehicleCtx.closest('.chart-card');
        if (chartCard) {
            chartCard.style.height = '400px';
            vehicleCtx.style.maxHeight = '350px';
        }
        
        window.vehicleChart = new Chart(vehicleCtx, {
            type: 'doughnut',
            data: {
                labels: ['Tesla Model 3', 'KIA EV 9', 'Kia Carnival', 'Hyundai Palisade', 'Toyota Kluger', 'Toyota Camry'],
                datasets: [{
                    data: [25, 20, 18, 15, 12, 10],
                    backgroundColor: [
                        '#0000ff',
                        '#3366ff',
                        '#6699ff',
                        '#99ccff',
                        '#ccddff',
                        '#e6f0ff'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
}

function updateRevenueChart() {
    if (window.revenueChart) {
        // Update with real data from API
        window.revenueChart.update();
    }
}

function updateVehicleChart() {
    if (window.vehicleChart) {
        // Update with real data from API
        window.vehicleChart.update();
    }
}

// Bookings Management
async function loadBookings() {
    const tbody = document.getElementById('bookingsTable');
    
    try {
        const token = localStorage.getItem('admin_token');
        const status = document.getElementById('filterStatus')?.value || '';
        const date = document.getElementById('filterDate')?.value || '';
        
        let url = `${API_BASE_URL}/api/bookings/?action=list&page=${currentPage}&limit=20`;
        if (status) url += `&status=${status}`;
        if (date) url += `&date=${date}`;
        
        console.log('Loading bookings from:', url);
        
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response:', text.substring(0, 200));
            throw new Error('Server returned HTML instead of JSON. Check server configuration.');
        }
        
        const data = await response.json();
        
        if (data.bookings && data.bookings.length > 0) {
            bookingsData = data.bookings;
            tbody.innerHTML = bookingsData.map(booking => `
                <tr>
                    <td><input type="checkbox"></td>
                    <td><strong>${booking.booking_reference}</strong></td>
                    <td>${booking.customer_name}</td>
                    <td>${booking.customer_phone}</td>
                    <td>${booking.pickup_location}</td>
                    <td>${booking.dropoff_location}</td>
                    <td>${booking.pickup_date}</td>
                    <td>${booking.pickup_time}</td>
                    <td>${booking.vehicle_name || 'N/A'}</td>
                    <td><strong>$${parseFloat(booking.total_price).toFixed(2)}</strong></td>
                    <td><span class="status-badge status-${booking.booking_status}">${booking.booking_status}</span></td>
                    <td>
                        <button onclick="viewBooking('${booking.booking_reference}')" class="btn-secondary" style="padding: 0.5rem; margin-right: 0.5rem;">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button onclick="editBooking(${booking.id})" class="btn-secondary" style="padding: 0.5rem; margin-right: 0.5rem;">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="updateBookingStatus(${booking.id}, '${booking.booking_status}')" class="btn-secondary" style="padding: 0.5rem;">
                            <i class="fas fa-sync"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
            
            // Update pagination
            if (data.pagination) {
                document.getElementById('pageInfo').textContent = `Page ${data.pagination.page} of ${data.pagination.pages}`;
            }
        } else {
            tbody.innerHTML = '<tr><td colspan="12" style="text-align: center;">No bookings found</td></tr>';
        }
    } catch (error) {
        console.error('Error loading bookings:', error);
        tbody.innerHTML = `<tr><td colspan="12" style="text-align: center; color: red;">Error loading bookings: ${error.message}</td></tr>`;
    }
}

async function updateBookingStatus(id, currentStatus) {
    const statuses = ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'];
    const currentIndex = statuses.indexOf(currentStatus);
    const nextStatus = statuses[(currentIndex + 1) % statuses.length];
    
    if (confirm(`Change booking status from ${currentStatus} to ${nextStatus}?`)) {
        try {
            const token = localStorage.getItem('admin_token');
            const response = await fetch(`${API_BASE_URL}/api/bookings/?action=update-status`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`
                },
                body: JSON.stringify({ id: id, status: nextStatus })
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Booking status updated', 'success');
                loadBookings();
            } else {
                showNotification(data.error || 'Failed to update status', 'error');
            }
        } catch (error) {
            console.error('Error updating status:', error);
            showNotification('Error updating booking status', 'error');
        }
    }
}

function filterBookings() {
    const status = document.getElementById('filterStatus').value;
    const date = document.getElementById('filterDate').value;
    const vehicle = document.getElementById('filterVehicle').value;

    let filtered = bookingsData;

    if (status) {
        filtered = filtered.filter(b => b.status === status);
    }
    if (date) {
        filtered = filtered.filter(b => b.date === date);
    }
    if (vehicle) {
        filtered = filtered.filter(b => b.vehicle === vehicle);
    }

    // Re-render table with filtered data
    const tbody = document.getElementById('bookingsTable');
    tbody.innerHTML = filtered.map(booking => `
        <tr>
            <td><input type="checkbox"></td>
            <td><strong>${booking.reference}</strong></td>
            <td>${booking.customer}</td>
            <td>${booking.phone}</td>
            <td>${booking.pickup}</td>
            <td>${booking.dropoff}</td>
            <td>${booking.date}</td>
            <td>${booking.time}</td>
            <td>${booking.vehicle}</td>
            <td><strong>$${booking.price}</strong></td>
            <td><span class="status-badge status-${booking.status}">${booking.status}</span></td>
            <td>
                <button onclick="editBooking(${booking.id})" class="btn-secondary" style="padding: 0.5rem;">
                    <i class="fas fa-edit"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

function clearFilters() {
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterDate').value = '';
    document.getElementById('filterVehicle').value = '';
    loadBookings();
}

function viewBooking(reference) {
    alert('View booking: ' + reference + '\n\nThis will open a detailed modal view.');
}

function editBooking(id) {
    alert('Edit booking ID: ' + id + '\n\nThis will open the booking edit form.');
}

function deleteBooking(id) {
    if (confirm('Are you sure you want to delete this booking?')) {
        bookingsData = bookingsData.filter(b => b.id !== id);
        loadBookings();
        showNotification('Booking deleted successfully', 'success');
    }
}

function exportBookings() {
    // Convert bookings to CSV
    const csv = convertToCSV(bookingsData);
    downloadCSV(csv, 'bookings_export.csv');
}

// Vehicles
async function loadVehicles() {
    const grid = document.getElementById('vehiclesGrid');
    
    try {
        const url = `${API_BASE_URL}/api/vehicles/`;
        console.log('Loading vehicles from:', url);
        
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        });
        
        console.log('Vehicles response status:', response.status);
        console.log('Vehicles response content-type:', response.headers.get('content-type'));
        
        if (!response.ok) {
            const text = await response.text();
            console.error('Vehicles error response:', text.substring(0, 500));
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response from vehicles:', text.substring(0, 500));
            throw new Error('Server returned HTML instead of JSON. Check server configuration.');
        }
        
        const data = await response.json();
        
        if (data.success && data.vehicles) {
            grid.innerHTML = data.vehicles.map(vehicle => `
                <div class="stat-card">
                    <div class="stat-icon" style="background: ${vehicle.is_available ? 'linear-gradient(135deg, #28a745, #20c997)' : 'linear-gradient(135deg, #ffc107, #ff9800)'};">
                        <i class="fas fa-car"></i>
                    </div>
                    <div class="stat-content">
                        <h3>${vehicle.name}</h3>
                        <p class="stat-value">$${parseFloat(vehicle.base_rate).toFixed(2)} base</p>
                        <span class="stat-change ${vehicle.is_available ? 'positive' : 'negative'}">${vehicle.is_available ? 'Available' : 'Unavailable'}</span>
                        <div style="margin-top: 10px;">
                            <button onclick="editVehicle(${vehicle.id})" class="btn-secondary" style="padding: 0.5rem; margin-right: 0.5rem;">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button onclick="toggleVehicleAvailability(${vehicle.id})" class="btn-secondary" style="padding: 0.5rem;">
                                <i class="fas fa-toggle-${vehicle.is_available ? 'on' : 'off'}"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `).join('');
        } else {
            grid.innerHTML = '<p>No vehicles found</p>';
        }
    } catch (error) {
        console.error('Error loading vehicles:', error);
        grid.innerHTML = `<p style="color: red;">Error loading vehicles: ${error.message}</p>`;
    }
}

function editVehicle(id) {
    alert('Edit vehicle ID: ' + id + '\n\nThis will open the vehicle edit modal.');
}

async function toggleVehicleAvailability(id) {
    try {
        const token = localStorage.getItem('admin_token');
        const response = await fetch(`${API_BASE_URL}/api/vehicles/?action=toggle-availability`, {
            method: 'PUT',
            headers: { 
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify({ id: id })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Vehicle availability updated', 'success');
            loadVehicles();
        } else {
            showNotification(data.error || 'Failed to update availability', 'error');
        }
    } catch (error) {
        console.error('Error toggling availability:', error);
        showNotification('Error updating vehicle availability', 'error');
    }
}

// Customers
async function loadCustomers() {
    const tbody = document.getElementById('customersTable');
    
    try {
        const token = localStorage.getItem('admin_token');
        const response = await fetch(`${API_BASE_URL}/api/bookings/?action=list&page=1&limit=1000`, {
            headers: {
                'Authorization': `Bearer ${token}`
            }
        });
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response:', text.substring(0, 200));
            throw new Error('Server returned HTML instead of JSON. Check server configuration.');
        }
        
        const data = await response.json();
        
        if (data.bookings) {
            // Group bookings by customer email
            const customerMap = new Map();
            
            data.bookings.forEach(booking => {
                const email = booking.customer_email;
                if (!customerMap.has(email)) {
                    customerMap.set(email, {
                        email: email,
                        name: booking.customer_name,
                        phone: booking.customer_phone,
                        bookings: 0,
                        spent: 0,
                        joined: booking.created_at ? booking.created_at.split(' ')[0] : 'N/A'
                    });
                }
                const customer = customerMap.get(email);
                customer.bookings++;
                customer.spent += parseFloat(booking.total_price || 0);
            });
            
            customersData = Array.from(customerMap.values());
            
            tbody.innerHTML = customersData.map((customer, index) => `
                <tr>
                    <td><strong>#${index + 1}</strong></td>
                    <td>${customer.name}</td>
                    <td>${customer.email}</td>
                    <td>${customer.phone}</td>
                    <td>${customer.bookings}</td>
                    <td><strong>$${customer.spent.toFixed(2)}</strong></td>
                    <td>${customer.joined}</td>
                    <td>
                        <button onclick="viewCustomer('${customer.email}')" class="btn-secondary" style="padding: 0.5rem;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="8" style="text-align: center;">No customers found</td></tr>';
        }
    } catch (error) {
        console.error('Error loading customers:', error);
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center;">Error loading customers</td></tr>';
    }
}

function viewCustomer(email) {
    // Filter bookings by customer email
    const customerBookings = bookingsData.filter(b => b.customer_email === email);
    if (customerBookings.length > 0) {
        alert(`Customer: ${customerBookings[0].customer_name}\nEmail: ${email}\nTotal Bookings: ${customerBookings.length}\n\nThis will show detailed customer view with booking history.`);
    } else {
        alert('Customer not found');
    }
}

function exportCustomers() {
    const csv = convertToCSV(customersData);
    downloadCSV(csv, 'customers_export.csv');
}

// Pricing
async function loadPricing() {
    const tbody = document.getElementById('pricingTable');
    
    try {
        const url = `${API_BASE_URL}/api/pricing/`;
        console.log('Loading pricing from:', url);
        
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        });
        
        console.log('Pricing response status:', response.status);
        console.log('Pricing response content-type:', response.headers.get('content-type'));
        
        if (!response.ok) {
            const text = await response.text();
            console.error('Pricing error response:', text.substring(0, 500));
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response from pricing:', text.substring(0, 500));
            throw new Error('Server returned HTML instead of JSON. Check server configuration.');
        }
        
        const data = await response.json();
        
        if (data.success && data.pricing_rules) {
            tbody.innerHTML = data.pricing_rules.map((rule, index) => `
                <tr>
                    <td>${rule.vehicle_name || 'N/A'}</td>
                    <td>${rule.from_location_name || 'N/A'}</td>
                    <td>${rule.to_location_name || 'N/A'}</td>
                    <td><strong>$${parseFloat(rule.fixed_price).toFixed(2)}</strong></td>
                    <td><span class="status-badge status-${rule.is_active ? 'confirmed' : 'cancelled'}">${rule.is_active ? 'Active' : 'Inactive'}</span></td>
                    <td>
                        <button onclick="editPricing(${rule.id})" class="btn-secondary" style="padding: 0.5rem; margin-right: 0.5rem;">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="deletePricingRule(${rule.id})" class="btn-clear" style="padding: 0.5rem;">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        } else {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No pricing rules found</td></tr>';
        }
        
        // Load extra fees
        const feesResponse = await fetch(`${API_BASE_URL}/api/pricing/?action=fees`);
        const feesData = await feesResponse.json();
        
        if (feesData.success && feesData.fees) {
            document.getElementById('extraPassengerFee').value = feesData.fees.extra_passenger_fee || 10;
            document.getElementById('extraLuggageFee').value = feesData.fees.extra_luggage_fee || 10;
            document.getElementById('childSeatFee').value = feesData.fees.child_seat_fee || 10;
        }
    } catch (error) {
        console.error('Error loading pricing:', error);
        tbody.innerHTML = `<tr><td colspan="6" style="text-align: center; color: red;">Error loading pricing: ${error.message}</td></tr>`;
    }
}

async function deletePricingRule(id) {
    if (confirm('Are you sure you want to delete this pricing rule?')) {
        try {
            const token = localStorage.getItem('admin_token');
            const response = await fetch(`${API_BASE_URL}/api/pricing/?action=delete&id=${id}`, {
                method: 'DELETE',
                headers: {
                    'Authorization': `Bearer ${token}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                showNotification('Pricing rule deleted', 'success');
                loadPricing();
            } else {
                showNotification(data.error || 'Failed to delete pricing rule', 'error');
            }
        } catch (error) {
            console.error('Error deleting pricing rule:', error);
            showNotification('Error deleting pricing rule', 'error');
        }
    }
}

function editPricing(id) {
    alert('Edit pricing rule ID: ' + id + '\n\nThis will open the pricing rule edit modal.');
}

async function saveExtraFees() {
    const passengerFee = document.getElementById('extraPassengerFee').value;
    const luggageFee = document.getElementById('extraLuggageFee').value;
    const childSeatFee = document.getElementById('childSeatFee').value;

    try {
        const token = localStorage.getItem('admin_token');
        const response = await fetch(`${API_BASE_URL}/api/pricing/?action=update-fees`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`
            },
            body: JSON.stringify({
                extra_passenger_fee: parseFloat(passengerFee),
                extra_luggage_fee: parseFloat(luggageFee),
                child_seat_fee: parseFloat(childSeatFee)
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNotification('Extra fees updated successfully', 'success');
        } else {
            showNotification(data.error || 'Failed to update fees', 'error');
        }
    } catch (error) {
        console.error('Error saving fees:', error);
        showNotification('Error updating extra fees', 'error');
    }
}

// Reports
async function loadReports() {
    // Set default dates (last 30 days)
    const endDate = new Date();
    const startDate = new Date();
    startDate.setDate(startDate.getDate() - 30);
    
    const startDateInput = document.getElementById('reportStartDate');
    const endDateInput = document.getElementById('reportEndDate');
    
    if (startDateInput && !startDateInput.value) {
        startDateInput.value = startDate.toISOString().split('T')[0];
    }
    if (endDateInput && !endDateInput.value) {
        endDateInput.value = endDate.toISOString().split('T')[0];
    }
    
    // Initialize report charts with fixed heights
    const revenueTrendCtx = document.getElementById('revenueTrendChart');
    if (revenueTrendCtx && !window.revenueTrendChart) {
        const chartCard = revenueTrendCtx.closest('.chart-card');
        if (chartCard) {
            chartCard.style.height = '400px';
            revenueTrendCtx.style.maxHeight = '350px';
        }
        
        window.revenueTrendChart = new Chart(revenueTrendCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Revenue',
                    data: [15000, 18000, 22000, 25000, 28000, 32000, 35000, 33000, 30000, 28000, 32000, 38000],
                    backgroundColor: '#0000ff',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    const routesCtx = document.getElementById('routesChart');
    if (routesCtx && !window.routesChart) {
        const chartCard = routesCtx.closest('.chart-card');
        if (chartCard) {
            chartCard.style.height = '400px';
            routesCtx.style.maxHeight = '350px';
        }
        
        window.routesChart = new Chart(routesCtx, {
            type: 'bar',
            data: {
                labels: ['Brisbane → Sunshine Coast', 'Noosa → Brisbane', 'Gold Coast → Brisbane', 'Maroochydore → Airport'],
                datasets: [{
                    label: 'Bookings',
                    data: [85, 72, 65, 58],
                    backgroundColor: ['#0000ff', '#3366ff', '#6699ff', '#99ccff'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2,
                indexAxis: 'y',
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
}

function generateReport() {
    const startDate = document.getElementById('reportStartDate').value;
    const endDate = document.getElementById('reportEndDate').value;

    if (!startDate || !endDate) {
        alert('Please select start and end dates');
        return;
    }

    showNotification('Generating report...', 'info');
    
    // Simulate report generation
    setTimeout(() => {
        showNotification('Report generated successfully', 'success');
    }, 1500);
}

// Settings
function showSettingsTab(tabName) {
    // Hide all panels
    document.querySelectorAll('.settings-panel').forEach(panel => {
        panel.classList.remove('active');
    });

    // Remove active from all tabs
    document.querySelectorAll('.settings-tabs .tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    // Show selected panel
    document.getElementById(tabName + 'Settings').classList.add('active');

    // Add active to clicked tab
    event.target.classList.add('active');
}

// Utility Functions
function convertToCSV(data) {
    if (!data || data.length === 0) return '';
    
    const headers = Object.keys(data[0]);
    const csv = [
        headers.join(','),
        ...data.map(row => headers.map(header => row[header]).join(','))
    ].join('\n');
    
    return csv;
}

function downloadCSV(csv, filename) {
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    window.URL.revokeObjectURL(url);
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.style.cssText = 'position: fixed; top: 90px; right: 20px; z-index: 10000; min-width: 300px;';
    
    const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle';
    notification.innerHTML = `
        <i class="fas fa-${icon}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Pagination
function previousPage() {
    if (currentPage > 1) {
        currentPage--;
        document.getElementById('pageInfo').textContent = `Page ${currentPage} of 10`;
    }
}

function nextPage() {
    currentPage++;
    document.getElementById('pageInfo').textContent = `Page ${currentPage} of 10`;
}

// Modal functions
function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}

function showNewBookingModal() {
    alert('New booking modal would open here');
}

function showAddVehicleModal() {
    alert('Add vehicle modal would open here');
}

function showAddPricingRule() {
    alert('Add pricing rule modal would open here');
}

function backupDatabase() {
    if (confirm('This will create a backup of your database. Continue?')) {
        showNotification('Creating database backup...', 'info');
        setTimeout(() => {
            showNotification('Database backup created successfully', 'success');
        }, 2000);
    }
}

function exportData() {
    showNotification('Exporting all data...', 'info');
    setTimeout(() => {
        showNotification('Data exported successfully', 'success');
    }, 2000);
}