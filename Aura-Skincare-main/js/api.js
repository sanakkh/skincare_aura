// api.js - Aura Cosmetics API Handler
const API_URL = 'backend/api';

const api = {
    async request(endpoint, method = 'GET', data = null) {
        const options = {
            method,
            headers: { 'Content-Type': 'application/json' }
        };
        if (data) options.body = JSON.stringify(data);

        try {
            const url = `${API_URL}/${endpoint}`;
            const response = await fetch(url, options);
            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(`HTTP ${response.status}: ${errorText}`);
            }
            return await response.json();
        } catch (e) {
            console.error('[API Error]:', e.message);
            return { success: false, message: `خطأ في الاتصال: ${e.message}` };
        }
    },

    // --- CART ---
    addToCart(productId, userId = null, sessionId = null, quantity = 1) {
        return this.request('cart.php', 'POST', { action: 'add', user_id: userId, session_id: sessionId, product_id: productId, quantity });
    },
    getCart(userId = null, sessionId = null) {
        let url = `cart.php?${userId ? `user_id=${userId}` : `session_id=${sessionId}`}`;
        return this.request(url);
    },
    removeFromCart(cartId) {
        return this.request('cart.php', 'POST', { action: 'remove', cart_id: cartId });
    },
    updateCartQty(cartId, quantity) {
        return this.request('cart.php', 'POST', { action: 'update_qty', cart_id: cartId, quantity });
    },
    syncCart(userId, sessionId) {
        return this.request('cart.php', 'POST', { action: 'sync', user_id: userId, session_id: sessionId });
    },

    // --- AUTH ---
    login(email, password) { return this.request('auth.php', 'POST', { action: 'login', email, password }); },
    register(name, email, password) { return this.request('auth.php', 'POST', { action: 'register', name, email, password }); },
    addUser(adminId, userData) { return this.request('auth.php', 'POST', { action: 'add_user', admin_id: adminId, ...userData }); },
    updateUser(adminId, userData) { return this.request('auth.php', 'POST', { action: 'update_user', admin_id: adminId, ...userData }); },

    // --- PROFILE ---
    getProfile(userId) { return this.request(`profile.php?user_id=${userId}`); },
    updateProfile(userId, data) { return this.request('profile.php', 'POST', { action: 'update', user_id: userId, ...data }); },

    // --- PRODUCTS ---
    getProducts(category = 'all', brand = 'all') {
        let url = `products.php?category=${encodeURIComponent(category)}&brand=${encodeURIComponent(brand)}`;
        return this.request(url);
    },
    addProduct(formData) { return fetch(`${API_URL}/products.php`, { method: 'POST', body: formData }).then(res => res.json()); },
    updateProduct(formData) { return fetch(`${API_URL}/products.php`, { method: 'POST', body: formData }).then(res => res.json()); },
    deleteProduct(userId, productId) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('user_id', userId);
        formData.append('id', productId);
        return fetch(`${API_URL}/products.php`, { method: 'POST', body: formData }).then(res => res.json());
    },

    // --- COMPANIES ---
    getCompanies() { return this.request('companies.php'); },
    addCompany(userId, name, description) { return this.request('companies.php', 'POST', { action: 'add', user_id: userId, name, description }); },
    updateCompany(userId, id, name, description) { return this.request('companies.php', 'POST', { action: 'update', user_id: userId, id, name, description }); },
    deleteCompany(userId, id) { return this.request('companies.php', 'POST', { action: 'delete', user_id: userId, id }); },

    // --- FAVORITES ---
    getFavorites(userId = null, sessionId = null) {
        let url = `favorites.php?${userId ? `user_id=${userId}` : `session_id=${sessionId}`}`;
        return this.request(url);
    },
    toggleFavorite(userId = null, sessionId = null, productId) {
        return this.request('favorites.php', 'POST', { action: 'toggle', user_id: userId, session_id: sessionId, product_id: productId });
    },

    // --- SHIPPING ---
    getShippingRates() { return this.request('shipping.php'); },
    updateShippingRate(userId, id, price) { return this.request('shipping.php', 'POST', { action: 'update', user_id: userId, id, price }); },

    // --- SUBSCRIPTIONS & STATS ---
    getSubscription(userId) { return this.request(`subscriptions.php?user_id=${userId}`); },
    getAllSubscriptions(adminId) { return this.request(`subscriptions.php?action=all&admin_id=${adminId}`); },
    getStats(role) { return this.request(`stats.php?role=${role}`); },
    getReceipts(userId) { return this.request(`receipts.php?user_id=${userId}`); },

    // --- ORDERS ---
    checkout(data) { return this.request('orders.php', 'POST', { action: 'checkout', ...data }); }
};

// --- AUTH UTILS ---
const authUtils = {
    getUser() {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    },
    setUser(user) { localStorage.setItem('user', JSON.stringify(user)); },
    logout() {
        localStorage.clear();
        window.location.href = 'login.html';
    }
};