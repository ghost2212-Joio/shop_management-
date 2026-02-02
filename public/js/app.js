// Theme Toggle
const themeToggle = document.getElementById('themeToggle');
const body = document.body;

// Charger le thème sauvegardé
const currentTheme = loadTheme();
if (currentTheme) {
    body.setAttribute('data-theme', currentTheme);
    updateThemeIcon(currentTheme);
}

if (themeToggle) {
    themeToggle.addEventListener('click', () => {
        const currentTheme = body.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        
        body.setAttribute('data-theme', newTheme);
        saveTheme(newTheme);
        updateThemeIcon(newTheme);
    });
}

function updateThemeIcon(theme) {
    if (themeToggle) {
        themeToggle.innerHTML = theme === 'dark' ? '☀️' : '🌙';
    }
}

function saveTheme(theme) {
    const themes = {current: theme};
    document.cookie = `theme=${JSON.stringify(themes)}; path=/; max-age=31536000`;
}

function loadTheme() {
    const cookies = document.cookie.split(';');
    for (let cookie of cookies) {
        const [name, value] = cookie.trim().split('=');
        if (name === 'theme') {
            try {
                const themes = JSON.parse(decodeURIComponent(value));
                return themes.current;
            } catch (e) {
                return null;
            }
        }
    }
    return null;
}

// Sidebar Toggle for Mobile
const menuToggle = document.getElementById('menuToggle');
const sidebar = document.querySelector('.sidebar');

if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', () => {
        sidebar.classList.toggle('active');
    });
}

// Modal Functions
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
    }
}

// Fermer modal en cliquant en dehors
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal')) {
        e.target.classList.remove('active');
    }
});

// Search Functionality
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        const tableRows = document.querySelectorAll('tbody tr');
        
        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    });
}

// Form Validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const inputs = form.querySelectorAll('[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else {
            input.classList.remove('error');
        }
    });
    
    return isValid;
}

// Alert Auto-Hide
const alerts = document.querySelectorAll('.alert');
alerts.forEach(alert => {
    setTimeout(() => {
        alert.style.opacity = '0';
        setTimeout(() => {
            alert.remove();
        }, 300);
    }, 5000);
});

// Confirm Delete
function confirmDelete(message = 'Êtes-vous sûr de vouloir supprimer cet élément ?') {
    return confirm(message);
}

// Format Currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount) + ' FCFA';
}

// Update all currency displays
document.querySelectorAll('.currency').forEach(el => {
    const value = parseFloat(el.textContent);
    if (!isNaN(value)) {
        el.textContent = formatCurrency(value);
    }
});

// POS (Point of Sale) Functions
let cart = [];

function addToCart(productId, name, price) {
    const existingItem = cart.find(item => item.id === productId);
    
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.push({
            id: productId,
            name: name,
            price: price,
            quantity: 1
        });
    }
    
    updateCart();
}

function removeFromCart(productId) {
    cart = cart.filter(item => item.id !== productId);
    updateCart();
}

function updateCartQuantity(productId, quantity) {
    const item = cart.find(item => item.id === productId);
    if (item) {
        item.quantity = parseInt(quantity);
        if (item.quantity <= 0) {
            removeFromCart(productId);
        } else {
            updateCart();
        }
    }
}

function updateCart() {
    const cartBody = document.getElementById('cartBody');
    const cartTotal = document.getElementById('cartTotal');
    
    if (!cartBody) return;
    
    cartBody.innerHTML = '';
    let total = 0;
    
    cart.forEach(item => {
        const subtotal = item.price * item.quantity;
        total += subtotal;
        
        const row = `
            <tr>
                <td>${item.name}</td>
                <td>
                    <input type="number" value="${item.quantity}" min="1" 
                           onchange="updateCartQuantity('${item.id}', this.value)"
                           style="width: 60px; padding: 4px;">
                </td>
                <td>${formatCurrency(item.price)}</td>
                <td>${formatCurrency(subtotal)}</td>
                <td>
                    <button class="btn btn-danger btn-sm" onclick="removeFromCart('${item.id}')">
                        Retirer
                    </button>
                </td>
            </tr>
        `;
        cartBody.innerHTML += row;
    });
    
    if (cartTotal) {
        cartTotal.textContent = formatCurrency(total);
    }
    
    // Update hidden input for form submission
    const cartInput = document.getElementById('cartData');
    if (cartInput) {
        cartInput.value = JSON.stringify(cart);
    }
}

function clearCart() {
    if (confirm('Voulez-vous vider le panier ?')) {
        cart = [];
        updateCart();
    }
}

// Print Invoice
function printInvoice(saleId) {
    window.open(`print_invoice.php?id=${saleId}`, '_blank');
}

// Chart Initialization (if using Chart.js)
function initDashboardCharts() {
    const salesChartCanvas = document.getElementById('salesChart');
    if (salesChartCanvas && typeof Chart !== 'undefined') {
        // Initialize chart here
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    initDashboardCharts();
    
    // Set active menu item
    const currentPage = new URLSearchParams(window.location.search).get('page');
    if (currentPage) {
        const menuItem = document.querySelector(`.sidebar-menu a[href*="${currentPage}"]`);
        if (menuItem) {
            document.querySelectorAll('.sidebar-menu a').forEach(a => a.classList.remove('active'));
            menuItem.classList.add('active');
        }
    }
});

// Real-time Clock
function updateClock() {
    const clockElement = document.getElementById('clock');
    if (clockElement) {
        const now = new Date();
        const time = now.toLocaleTimeString('fr-FR');
        const date = now.toLocaleDateString('fr-FR', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        clockElement.innerHTML = `${time}<br><small>${date}</small>`;
    }
}

setInterval(updateClock, 1000);
updateClock();