// main.js - Aura Cosmetics - Enhanced Version
const app = {
    user: null,
    session_id: null,
    
    async init() {
        this.user = authUtils.getUser();

        // Use or Create session_id for Guests
        this.session_id = localStorage.getItem('session_id');
        if (!this.session_id) {
            this.session_id = 'session_' + Math.random().toString(36).substr(2, 9);
            localStorage.setItem('session_id', this.session_id);
        }

        // Sync Cart on Login
        if (this.user) {
            await api.syncCart(this.user.id, this.session_id);
            // Check for Pro Subscription for Glow effect
            const subRes = await api.getSubscription(this.user.id);
            if (subRes.success && subRes.subscription && subRes.subscription.package === 'Pro' && subRes.subscription.status === 'Active') {
                this.user.isPro = true;
                authUtils.setUser(this.user); // Save state
            }
        }
        
        this.setupHeader();
        await this.updateBadges();

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }

        const menuBtn = document.getElementById('mobile-menu-btn');
        const navLinks = document.getElementById('nav-links');
        if(menuBtn && navLinks) {
            menuBtn.addEventListener('click', () => navLinks.classList.toggle('active'));
        }
    },
    
    generateSessionId() {
        return 'session_' + Math.random().toString(36).substr(2, 9);
    },

    setupHeader() {
        const userMenu = document.getElementById('user-menu');
        const navLinks = document.getElementById('nav-links');
        if (!userMenu) return;

        if (this.user) {
            const isManager = this.user.role === 'Admin' || this.user.role === 'Supervisor';
            const proClass = this.user.isPro ? 'pro-glow' : '';
            
            userMenu.innerHTML = `
                <a href="profile.html" class="icon-btn ${proClass}" title="الملف الشخصي" style="display:inline-flex;align-items:center;justify-content:center;"><i data-lucide="user"></i></a>${isManager ? `<a href="dashboard.html" class="icon-btn" title="لوحة التحكم" style="display:inline-flex;align-items:center;justify-content:center;"><i data-lucide="layout-dashboard"></i></a>` : ''}<button onclick="authUtils.logout()" class="icon-btn" style="color:var(--error-color);display:inline-flex;align-items:center;justify-content:center;" title="تسجيل الخروج"><i data-lucide="log-out"></i></button>
            `;
            userMenu.style.cssText = 'display:flex;gap:6px;align-items:center;';
        } else {
            userMenu.innerHTML = `<a href="login.html" class="btn btn-primary btn-sm">تسجيل الدخول</a>`;
        }
        lucide.createIcons();
    },
    
    async updateBadges() {
        const cartBadge = document.getElementById('cart-badge');
        const favBadge = document.getElementById('fav-badge');
        
        const cartRes = await api.getCart(this.user?.id || null, this.session_id);
        if (cartRes.success) {
            const count = cartRes.cart.length;
            if (count > 0) {
                cartBadge.textContent = count;
                cartBadge.classList.remove('hidden');
            } else {
                cartBadge.classList.add('hidden');
            }
        }

        const favRes = await api.getFavorites(this.user?.id || null, this.session_id);
        if (favRes.success) {
            const count = favRes.favorites.length;
            if (count > 0) {
                favBadge.textContent = count;
                favBadge.classList.remove('hidden');
            } else {
                favBadge.classList.add('hidden');
            }
        }
    },

    showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <div class="toast-content">
                <i data-lucide="${type === 'success' ? 'check-circle' : 'alert-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        document.body.appendChild(toast);
        lucide.createIcons();

        setTimeout(() => toast.classList.add('show'), 100);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    },
    
    renderProductCard(product, isFav = false) {
        const fallbackImg = 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=500&q=80';
        const img = product.image ? (product.image.includes('assets') ? fallbackImg : product.image) : fallbackImg;
        
        return `
            <div class="product-card glass-card">
                <div class="product-img-wrapper">
                    <img src="${img}" alt="${product.name}" class="product-img">
                </div>
                <div class="product-brand">${product.brand} • ${product.category}</div>
                <h3 class="product-title">${product.name}</h3>
                <div class="product-price">${product.price} DZD</div>
                ${parseInt(product.quantity) <= 0 ? `<div class="out-of-stock-label">لقد نفذت الكمية</div>` : ''}
                <div class="card-actions">
                    <button class="btn-cart" onclick="app.addToCart(${product.id})" ${parseInt(product.quantity) <= 0 ? 'disabled' : ''}>
                        <i data-lucide="shopping-cart" style="width: 17px"></i> ${parseInt(product.quantity) <= 0 ? 'نفذت' : 'أضف للسلة'}
                    </button>
                    <button class="btn-fav ${isFav ? 'active' : ''}" onclick="app.toggleFav(${product.id}, this)">
                        <i data-lucide="heart" style="width: 19px"></i>
                    </button>
                </div>
            </div>
        `;
    },
    
    async toggleFav(productId, btnElement) {
        const res = await api.toggleFavorite(this.user?.id || null, this.session_id, productId);
        if (res.success) {
            await this.updateBadges();
            if (res.status === 'added') {
                btnElement.classList.add('active');
                this.showToast('تمت الإضافة للمفضلة');
            } else {
                btnElement.classList.remove('active');
                this.showToast('تمت الإزالة من المفضلة', 'error');
            }
            if (window.location.pathname.includes('favorites.html') && res.status === 'removed') {
                btnElement.closest('.product-card').remove();
            }
            lucide.createIcons();
        } else {
            this.showToast('حدث خطأ أثناء تحديث المفضلة', 'error');
        }
    },
    
    async initHome() {
        await this.init();
        const grid = document.getElementById('for-you-grid');
        if(!grid) return;
        
        const res = await api.getProducts();
        if (res.success) {
            const products = res.products.slice(0, 4);
            const favRes = await api.getFavorites(app.user?.id || null, app.session_id);
            const favIds = favRes.success ? favRes.favorites.map(f => f.id) : [];
            
            grid.innerHTML = products.map(p => this.renderProductCard(p, favIds.includes(p.id))).join('');
            lucide.createIcons();
        } else {
            grid.innerHTML = `<div class="alert alert-error">فشل في تحميل المنتجات</div>`;
        }
    },
    
    addToCart: async function(productId, quantity = 1){
        const res = await api.addToCart(productId, this.user?.id || null, this.session_id, quantity);
        if(res.success){
            this.showToast(res.message || 'تمت إضافة المنتج للسلة');
            await this.updateBadges();
        } else {
            this.showToast(res.message || 'فشل في الإضافة للسلة', 'error');
        }
    }
};