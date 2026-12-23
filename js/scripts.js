const TENANT_STORAGE_KEY = 'tenant_code';

function sanitizeTenantCode(value) {
    return String(value || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9-]/g, '')
        .substring(0, 64);
}

function detectTenantCodeFromPath(pathname) {
    const segments = String(pathname || '')
        .split('/')
        .map((part) => part.trim())
        .filter(Boolean);

    for (let i = 0; i < segments.length - 1; i += 1) {
        if (segments[i].toLowerCase() !== 'b') continue;
        const candidate = sanitizeTenantCode(segments[i + 1]);
        if (candidate) return candidate;
    }

    return '';
}

function normalizeTenantPathname(pathname) {
    return String(pathname || '')
        .split('?')[0]
        .split('#')[0]
        .trim()
        .toLowerCase();
}

function isAdminOrHqTenantPath(pathname) {
    const path = normalizeTenantPathname(pathname);
    return path.indexOf('/pages/admin/') !== -1 || path.indexOf('/pages/hq/') !== -1;
}

function isGenericStorefrontHomePath(pathname) {
    const path = normalizeTenantPathname(pathname);
    if (isAdminOrHqTenantPath(path) || path.indexOf('/pages/') !== -1) {
        return false;
    }

    const trimmed = path.replace(/\/+$/, '');
    if (trimmed === '') {
        return true;
    }

    const lastSegment = trimmed.split('/').pop() || '';
    if (lastSegment === 'index.html') {
        return true;
    }

    return lastSegment !== '' && lastSegment.indexOf('.') === -1;
}

function canUseStoredTenantFallback(pathname) {
    const path = normalizeTenantPathname(pathname);
    if (isAdminOrHqTenantPath(path)) {
        return false;
    }
    return !isGenericStorefrontHomePath(path);
}

function detectTenantCode() {
    const currentPath = window.location.pathname || '';

    try {
        const params = new URLSearchParams(window.location.search || '');
        const fromUrl = sanitizeTenantCode(params.get('tenant') || params.get('business_code') || '');
        if (fromUrl) {
            localStorage.setItem(TENANT_STORAGE_KEY, fromUrl);
            return fromUrl;
        }
    } catch (error) {
        // Ignore URL parsing/storage issues.
    }

    try {
        const fromPath = detectTenantCodeFromPath(currentPath);
        if (fromPath) {
            localStorage.setItem(TENANT_STORAGE_KEY, fromPath);
            return fromPath;
        }
    } catch (error) {
        // Ignore pathname parsing/storage issues.
    }

    try {
        // Opening the generic home should reset any stale storefront tenant context.
        if (isGenericStorefrontHomePath(currentPath)) {
            localStorage.removeItem(TENANT_STORAGE_KEY);
            return '';
        }
    } catch (error) {
        // Ignore pathname/storage issues.
    }

    try {
        if (canUseStoredTenantFallback(currentPath)) {
            const storedTenant = sanitizeTenantCode(localStorage.getItem(TENANT_STORAGE_KEY) || '');
            if (storedTenant) {
                return storedTenant;
            }
        }
    } catch (error) {
        // Ignore storage issues.
    }

    return '';
}

function locationHasExplicitTenant() {
    try {
        const params = new URLSearchParams(window.location.search || '');
        const fromUrl = sanitizeTenantCode(params.get('tenant') || params.get('business_code') || '');
        if (fromUrl) {
            return true;
        }
    } catch (error) {
        // Ignore URL parsing issues.
    }

    try {
        return detectTenantCodeFromPath(window.location.pathname || '') !== '';
    } catch (error) {
        return false;
    }
}

const activeTenantCode = detectTenantCode();
const CART_STORAGE_KEY_PREFIX = 'cart';
const LEGACY_CART_STORAGE_KEY = 'cart';
const VISITOR_KEY_STORAGE_KEY = 'visitor_key';
const VISITOR_TRACKED_PREFIX = 'visitor_tracked';

function ensureCanonicalTenantLocation() {
    if (!activeTenantCode) return;

    const currentPath = window.location.pathname || '';
    if (!canUseStoredTenantFallback(currentPath)) return;
    if (locationHasExplicitTenant()) return;
    if (typeof window.history?.replaceState !== 'function') return;

    const currentUrl = `${window.location.pathname || ''}${window.location.search || ''}${window.location.hash || ''}`;
    const canonicalUrl = withTenantQuery(currentUrl);
    if (!canonicalUrl || canonicalUrl === currentUrl) return;

    try {
        window.history.replaceState(window.history.state, document.title, canonicalUrl);
    } catch (error) {
        // Ignore history API failures.
    }
}

ensureCanonicalTenantLocation();

function resolveCartStorageKey(tenantCode = activeTenantCode) {
    const safeTenantCode = sanitizeTenantCode(tenantCode || '');
    if (safeTenantCode) {
        return `${CART_STORAGE_KEY_PREFIX}:${safeTenantCode}`;
    }
    return `${CART_STORAGE_KEY_PREFIX}:default`;
}

const cartStorageKey = resolveCartStorageKey();

// Initialize cart from tenant-scoped localStorage.
let cart = [];
try {
    const storedCart = localStorage.getItem(cartStorageKey);
    if (storedCart) {
        const parsedCart = JSON.parse(storedCart);
        cart = Array.isArray(parsedCart) ? parsedCart : [];
    }
    // Clean up legacy shared cart key so carts can no longer leak across tenants.
    localStorage.removeItem(LEGACY_CART_STORAGE_KEY);
} catch (error) {
    cart = [];
    try {
        localStorage.removeItem(cartStorageKey);
        localStorage.removeItem(LEGACY_CART_STORAGE_KEY);
    } catch (storageError) {
        // Ignore storage cleanup failures.
    }
}

function withTenantQuery(url) {
    if (!activeTenantCode) return url;
    if (/[?&](tenant|business_code)=/i.test(url)) return url;
    const hashIndex = url.indexOf('#');
    const base = hashIndex >= 0 ? url.substring(0, hashIndex) : url;
    const hash = hashIndex >= 0 ? url.substring(hashIndex) : '';
    return `${base}${base.includes('?') ? '&' : '?'}tenant=${encodeURIComponent(activeTenantCode)}${hash}`;
}

function appendTenantToFormData(formData) {
    if (!activeTenantCode || !formData || typeof formData.append !== 'function') return formData;
    if (!formData.has('business_code')) {
        formData.append('business_code', activeTenantCode);
    }
    return formData;
}

function withTenantPayload(payload) {
    const next = (payload && typeof payload === 'object') ? payload : {};
    if (activeTenantCode && !next.business_code) {
        next.business_code = activeTenantCode;
    }
    return next;
}

function propagateTenantToLinks() {
    if (!activeTenantCode) return;
    const links = document.querySelectorAll('a[href]');
    links.forEach((link) => {
        const href = String(link.getAttribute('href') || '');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) {
            return;
        }
        if (/^https?:\/\//i.test(href) && !href.includes(window.location.host)) {
            return;
        }
        if (/^\/?b\/[a-z0-9-]+(?:\/|$)/i.test(href)) {
            return;
        }
        if (/[?&](tenant|business_code)=/i.test(href)) {
            return;
        }
        link.setAttribute('href', withTenantQuery(href));
    });
}

window.withTenantQuery = withTenantQuery;
window.appendTenantToFormData = appendTenantToFormData;
window.withTenantPayload = withTenantPayload;
window.activeTenantCode = activeTenantCode;
window.cartStorageKey = cartStorageKey;

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function sanitizeImageFilename(value) {
    const raw = String(value ?? '').trim().replace(/\\/g, '/');
    const withoutQuery = raw.split('?')[0].split('#')[0];
    const base = withoutQuery.split('/').pop() || '';
    return base.replace(/[\x00-\x1F\x7F]/g, '').substring(0, 255);
}

const PRODUCT_DEFAULT_IMAGE_FILE = 'pexels-jonathan-nenemann-12114822.jpg';
const PRODUCT_IMAGE_CACHE_VERSION = '20260302-5';
const PRODUCT_INLINE_FALLBACK_IMAGE = `data:image/svg+xml;charset=UTF-8,${encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 500"><rect width="800" height="500" fill="#eef4f3"/><g fill="#6b7280" font-family="Segoe UI,Arial,sans-serif" text-anchor="middle"><text x="400" y="240" font-size="34" font-weight="700">Image unavailable</text><text x="400" y="282" font-size="20">Please check back later</text></g></svg>'
)}`;

function detectAppBasePath() {
    try {
        const scripts = Array.from(document.querySelectorAll('script[src]'));
        for (let i = scripts.length - 1; i >= 0; i -= 1) {
            const src = String(scripts[i].getAttribute('src') || '');
            if (!/js\/scripts\.js(?:[?#].*)?$/i.test(src)) continue;
            const absolute = new URL(src, window.location.href);
            const pathname = String(absolute.pathname || '');
            const marker = '/js/scripts.js';
            const index = pathname.toLowerCase().lastIndexOf(marker);
            if (index < 0) continue;
            const base = pathname.substring(0, index).replace(/\/+$/, '');
            return base || '';
        }
    } catch (error) {
        // Ignore script URL parsing failures.
    }
    return '';
}

const APP_BASE_PATH = detectAppBasePath();

function appPath(path) {
    const safePath = String(path || '').replace(/^\/+/, '');
    if (!safePath) {
        return APP_BASE_PATH || '/';
    }
    if (!APP_BASE_PATH) {
        return `/${safePath}`;
    }
    return `${APP_BASE_PATH}/${safePath}`;
}

function appendImageVersion(url, versionKey = '') {
    const key = String(versionKey || PRODUCT_IMAGE_CACHE_VERSION).trim();
    if (!key) return url;
    return `${url}${url.includes('?') ? '&' : '?'}v=${encodeURIComponent(key)}`;
}

function resolveProductStaticImagePath(filename, versionKey = '') {
    const safeName = sanitizeImageFilename(filename || '') || PRODUCT_DEFAULT_IMAGE_FILE;
    return appendImageVersion(withTenantQuery(appPath(`php/product-image.php?name=${encodeURIComponent(safeName)}`)), versionKey);
}

function resolveProductResolverImagePath(filename, versionKey = '') {
    const safeName = sanitizeImageFilename(filename || '') || PRODUCT_DEFAULT_IMAGE_FILE;
    return appendImageVersion(withTenantQuery(appPath(`php/product-image.php?name=${encodeURIComponent(safeName)}`)), versionKey);
}

function applyProductImageFallback(img) {
    if (!img) return;
    const currentStep = Number(img.dataset.fallbackStep || 0);
    const imageName = sanitizeImageFilename(img.dataset.imageName || PRODUCT_DEFAULT_IMAGE_FILE) || PRODUCT_DEFAULT_IMAGE_FILE;
    const imageVersion = String(img.dataset.imageVersion || PRODUCT_IMAGE_CACHE_VERSION);

    if (currentStep === 0) {
        img.dataset.fallbackStep = '1';
        // Secondary path: resolve filename mismatches (e.g., case issues) via server endpoint.
        img.src = resolveProductResolverImagePath(imageName, imageVersion);
        return;
    }

    if (currentStep === 1) {
        img.dataset.fallbackStep = '2';
        img.src = resolveProductStaticImagePath(PRODUCT_DEFAULT_IMAGE_FILE, PRODUCT_IMAGE_CACHE_VERSION);
        return;
    }

    if (currentStep === 2) {
        img.dataset.fallbackStep = '3';
        img.src = PRODUCT_INLINE_FALLBACK_IMAGE;
        return;
    }

    img.onerror = null;
}

window.applyProductImageFallback = applyProductImageFallback;
window.resolveProductStaticImagePath = resolveProductStaticImagePath;
window.resolveProductResolverImagePath = resolveProductResolverImagePath;

function addToCartFromElement(element) {
    if (!element) return;
    const productId = Number(element.dataset.productId || 0);
    const productName = String(element.dataset.productName || '');
    const productPrice = Number(element.dataset.productPrice || 0);
    const productImage = String(element.dataset.productImage || '');
    addToCart(productId, productName, productPrice, productImage);
}

function persistCart() {
    try {
        localStorage.setItem(cartStorageKey, JSON.stringify(cart));
        return true;
    } catch (error) {
        showError('Unable to save cart on this browser session.');
        return false;
    }
}

function clearCartState() {
    cart = [];
    try {
        localStorage.removeItem(cartStorageKey);
    } catch (error) {
        // Ignore storage cleanup failures.
    }
    updateCartCount();
}

window.clearCartState = clearCartState;

// Update cart count
function updateCartCount() {
    const totalQuantity = cart.reduce((total, item) => {
        const quantity = Number(item && item.quantity);
        if (Number.isFinite(quantity) && quantity > 0) {
            return total + quantity;
        }
        // Backward compatibility for any old cart entries without quantity.
        return total + 1;
    }, 0);
    const count = String(totalQuantity);
    const cartCounters = document.querySelectorAll('[data-cart-count]');
    cartCounters.forEach((counter) => {
        counter.textContent = count;
    });

    // Backward compatibility for pages still using only the legacy id.
    const legacyCartCount = document.getElementById('cartCount');
    if (legacyCartCount && !legacyCartCount.hasAttribute('data-cart-count')) {
        legacyCartCount.textContent = count;
    }
}

// Update admin portal link based on session state
async function updateAdminPortalLink() {
    const adminLinks = document.querySelectorAll('[data-admin-link]');
    if (!adminLinks.length) return;

    const statusPaths = ['php/session-status.php', '../php/session-status.php'];
    let auth = false;
    let role = '';

    for (const path of statusPaths) {
        try {
            const response = await fetch(path);
            if (!response.ok) continue;
            const data = await response.json();
            auth = !!data.authenticated;
            role = String(data.role || '');
            break;
        } catch (error) {
            // Try the next path candidate.
        }
    }

    adminLinks.forEach((link) => {
        if (auth) {
            const ownerHome = link.getAttribute('href').includes('pages/')
                ? 'pages/admin/dashboard.php'
                : 'admin/dashboard.php';
            const salesHome = link.getAttribute('href').includes('pages/')
                ? 'pages/admin/pos.php'
                : 'admin/pos.php';
            link.href = role === 'owner' ? ownerHome : salesHome;
            link.innerHTML = role === 'owner'
                ? '<i class="fas fa-gauge-high"></i> Owner Dashboard'
                : '<i class="fas fa-cash-register"></i> Sales POS';
        } else {
            const loginUrl = link.getAttribute('href').includes('pages/')
                ? 'pages/login.html'
                : 'login.html';
            link.href = withTenantQuery(loginUrl);
            link.innerHTML = '<i class="fas fa-sign-in-alt"></i> Staff Login';
        }
    });
}

function getBusinessContext() {
    return (window.businessContext && typeof window.businessContext === 'object')
        ? window.businessContext
        : {};
}

function hasTenantBusinessContext() {
    const businessContext = getBusinessContext();
    return Number(businessContext.id || 0) > 0
        || sanitizeTenantCode(businessContext.business_code || '') !== '';
}

function isPlatformContext() {
    return !activeTenantCode && !hasTenantBusinessContext();
}

function debounce(callback, delayMs = 250) {
    let timerId = null;
    return function debounced(...args) {
        if (timerId !== null) {
            clearTimeout(timerId);
        }
        timerId = setTimeout(() => callback.apply(this, args), delayMs);
    };
}

function updateRegisterBusinessVisibility() {
    const registerLinks = document.querySelectorAll('[data-register-link]');
    if (!registerLinks.length) return;

    // Register Business should be shown only on the CediTill main page context.
    const shouldShowRegister = isPlatformContext();
    registerLinks.forEach((link) => {
        link.classList.toggle('d-none', !shouldShowRegister);
    });
}

function updatePlatformOnlyVisibility() {
    const platformOnlyItems = document.querySelectorAll('[data-platform-only]');
    if (!platformOnlyItems.length) return;

    const shouldShowPlatformOnly = isPlatformContext();
    platformOnlyItems.forEach((item) => {
        item.classList.toggle('d-none', !shouldShowPlatformOnly);
    });
}

function updateFeaturedSectionTitle() {
    const heading = document.querySelector('[data-featured-section-title]');
    if (!heading) return;
    heading.textContent = isPlatformContext() ? 'Featured POS Solutions' : 'Featured Products';
}

function updateHeroMarketplaceLink() {
    const link = document.querySelector('[data-platform-marketplace-link]');
    if (!link) return;

    if (isPlatformContext()) {
        link.href = 'pages/products.html';
        link.innerHTML = '<i class="fas fa-store"></i> Explore Businesses';
        return;
    }

    link.href = 'pages/products.html';
    link.innerHTML = '<i class="fas fa-store"></i> Explore Products';
}

function resolvePublicStatsPath() {
    const path = String(window.location.pathname || '').toLowerCase();
    if (path.indexOf('/pages/') !== -1) {
        return '../php/public-stats.php';
    }
    return 'php/public-stats.php';
}

function resolvePublicBusinessesPath() {
    const path = String(window.location.pathname || '').toLowerCase();
    if (path.indexOf('/pages/') !== -1) {
        return '../php/public-businesses.php';
    }
    return 'php/public-businesses.php';
}

function resolveVisitorTrackingPath() {
    const path = String(window.location.pathname || '').toLowerCase();
    if (path.indexOf('/pages/') !== -1) {
        return '../php/track-visitor.php';
    }
    return 'php/track-visitor.php';
}

function generateVisitorKey() {
    if (window.crypto && typeof window.crypto.getRandomValues === 'function') {
        const bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        return Array.from(bytes)
            .map((byte) => byte.toString(16).padStart(2, '0'))
            .join('');
    }
    return `${Date.now().toString(16)}${Math.random().toString(16).slice(2, 18)}`;
}

function getOrCreateVisitorKey() {
    try {
        let key = String(localStorage.getItem(VISITOR_KEY_STORAGE_KEY) || '').trim();
        if (key.length >= 16) {
            return key;
        }
        key = generateVisitorKey();
        localStorage.setItem(VISITOR_KEY_STORAGE_KEY, key);
        return key;
    } catch (error) {
        return '';
    }
}

function visitorTrackingMarker(tenantCode, businessId) {
    const stamp = new Date().toISOString().slice(0, 10);
    const scope = tenantCode || String(Number(businessId || 0));
    return `${VISITOR_TRACKED_PREFIX}:${scope}:${stamp}`;
}

let visitorTrackingInFlight = false;
let visitorTrackingDone = false;

async function trackStorefrontVisit() {
    if (visitorTrackingInFlight || visitorTrackingDone) return;

    const businessContext = getBusinessContext();
    const tenantCode = sanitizeTenantCode(activeTenantCode || businessContext.business_code || '');
    const businessId = Number(businessContext.id || 0);
    if (!tenantCode && businessId <= 0) {
        return;
    }

    const marker = visitorTrackingMarker(tenantCode, businessId);
    try {
        if (localStorage.getItem(marker) === '1') {
            visitorTrackingDone = true;
            return;
        }
    } catch (error) {
        // Ignore localStorage failures.
    }

    const visitorKey = getOrCreateVisitorKey();
    if (!visitorKey || !tenantCode) {
        return;
    }

    visitorTrackingInFlight = true;
    try {
        const response = await fetch(withTenantQuery(resolveVisitorTrackingPath()), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                business_code: tenantCode,
                visitor_key: visitorKey,
                page: String(window.location.pathname || '/').substring(0, 180)
            }),
            keepalive: true
        });
        if (!response.ok) {
            return;
        }

        let success = true;
        try {
            const data = await response.json();
            success = !!(data && data.success && data.tracked !== false);
        } catch (error) {
            success = true;
        }

        if (success) {
            visitorTrackingDone = true;
            try {
                localStorage.setItem(marker, '1');
            } catch (error) {
                // Ignore localStorage failures.
            }
        }
    } catch (error) {
        // Silent fail to avoid disrupting storefront interactions.
    } finally {
        visitorTrackingInFlight = false;
    }
}

function animateCounterValue(element, targetValue) {
    const finalValue = Math.max(0, Math.round(Number(targetValue || 0)));
    if (!Number.isFinite(finalValue) || !element) return;

    const prefersReducedMotion = typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion || finalValue <= 20) {
        element.textContent = finalValue.toLocaleString();
        return;
    }

    const durationMs = 900;
    const startValue = 0;
    const startTime = performance.now();

    function updateFrame(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / durationMs, 1);
        const easedProgress = 1 - Math.pow(1 - progress, 3);
        const currentValue = Math.round(startValue + ((finalValue - startValue) * easedProgress));
        element.textContent = currentValue.toLocaleString();
        if (progress < 1) {
            requestAnimationFrame(updateFrame);
        }
    }

    requestAnimationFrame(updateFrame);
}

async function loadPlatformBusinessCount() {
    const counters = document.querySelectorAll('[data-platform-business-count]');
    if (!counters.length || !isPlatformContext()) return;

    try {
        const response = await fetch(resolvePublicStatsPath(), { cache: 'no-store' });
        if (!response.ok) return;

        const data = await response.json();
        if (!data || !data.success) return;

        const registeredBusinesses = Number((data.stats || {}).registered_businesses || 0);
        counters.forEach((counter) => {
            animateCounterValue(counter, registeredBusinesses);
        });
    } catch (error) {
        console.warn('Unable to load platform business count:', error);
    }
}

let businessDirectoryRequestId = 0;
let featuredProductsRequestId = 0;
let featuredProductsAutoScrollTimer = 0;

function createStorefrontUrlFromCode(businessCode) {
    const safeCode = sanitizeTenantCode(businessCode || '');
    if (!safeCode) {
        return 'index.html';
    }
    return `index.html?tenant=${encodeURIComponent(safeCode)}`;
}

function renderBusinessDirectoryResults(host, results, total, query) {
    if (!host) return;

    const list = Array.isArray(results) ? results : [];
    const trimmedQuery = String(query || '').trim();
    if (!list.length) {
        host.innerHTML = trimmedQuery
            ? `<p class="text-muted mb-0">No businesses found for "${escapeHtml(trimmedQuery)}".</p>`
            : '<p class="text-muted mb-0">No businesses available yet.</p>';
        return;
    }

    const rows = list.map((business) => {
        const code = sanitizeTenantCode(business.business_code || '');
        const name = String(business.business_name || '').trim() || 'Business';
        const storefrontUrl = createStorefrontUrlFromCode(code);
        return `
            <div class="business-directory-item d-flex justify-content-between align-items-center gap-2">
                <div>
                    <p class="business-directory-name mb-1">${escapeHtml(name)}</p>
                    <p class="business-directory-meta">Shop this business on CediTill</p>
                </div>
                <a class="btn btn-sm btn-outline-success" href="${escapeHtml(storefrontUrl)}"><i class="fas fa-arrow-up-right-from-square"></i> Open Store</a>
            </div>
        `;
    }).join('');

    const totalCount = Number(total || list.length);
    const summaryLine = trimmedQuery
        ? `<p class="text-muted small mb-2">Showing ${list.length} of ${totalCount.toLocaleString()} match(es)</p>`
        : `<p class="text-muted small mb-2">Showing ${list.length} of ${totalCount.toLocaleString()} active business(es).</p>`;
    host.innerHTML = `<div class="business-directory-summary">${summaryLine}</div>${rows}`;
}

async function loadBusinessDirectory(query = '') {
    const host = document.querySelector('[data-business-directory-results]');
    if (!host || !isPlatformContext()) return;

    const searchQuery = String(query || '').trim().substring(0, 80);
    const requestId = ++businessDirectoryRequestId;
    host.innerHTML = '<p class="text-muted mb-0">Searching businesses...</p>';

    try {
        const baseUrl = resolvePublicBusinessesPath();
        const limit = searchQuery ? 'all' : '6';
        const url = `${baseUrl}?limit=${limit}${searchQuery ? `&q=${encodeURIComponent(searchQuery)}` : ''}`;
        const response = await fetch(url, { cache: 'no-store' });
        if (!response.ok || requestId !== businessDirectoryRequestId) return;

        const data = await response.json();
        if (!data || !data.success || requestId !== businessDirectoryRequestId) return;
        renderBusinessDirectoryResults(host, data.results || [], data.total || 0, searchQuery);
    } catch (error) {
        if (requestId !== businessDirectoryRequestId) return;
        host.innerHTML = '<p class="text-muted mb-0">Unable to load business directory right now.</p>';
    }
}

function setupBusinessDirectorySearch() {
    const section = document.querySelector('[data-business-directory-section]');
    const searchInput = document.querySelector('[data-business-directory-search]');
    const resultsHost = document.querySelector('[data-business-directory-results]');

    if (!section || !searchInput || !resultsHost || !isPlatformContext()) return;
    if (section.dataset.initialized === '1') return;
    section.dataset.initialized = '1';

    const runSearch = debounce(() => loadBusinessDirectory(searchInput.value), 260);
    searchInput.addEventListener('input', runSearch);
    loadBusinessDirectory('');
}

// Add item to cart
function addToCart(productId, productName, productPrice, productImage) {
    const normalizedId = String(productId);
    const existingItem = cart.find((item) => String(item.id) === normalizedId);

    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({
            id: normalizedId,
            name: String(productName || ''),
            price: Number(productPrice || 0),
            image: sanitizeImageFilename(productImage || ''),
            quantity: 1
        });
    }

    persistCart();
    updateCartCount();
    showNotification('Product added to cart successfully!');
}

// Remove item from cart
function removeFromCart(productId) {
    const normalizedId = String(productId);
    cart = cart.filter((item) => String(item.id) !== normalizedId);
    persistCart();
    updateCartCount();
}

// Update item quantity
function updateQuantity(productId, quantity) {
    const normalizedId = String(productId);
    const item = cart.find((cartItem) => String(cartItem.id) === normalizedId);
    if (item) {
        if (quantity <= 0) {
            removeFromCart(productId);
        } else {
            item.quantity = Number(quantity);
            persistCart();
        }
        updateCartCount();
    }
}

// Get cart total
function getCartTotal() {
    return cart.reduce((total, item) => total + (item.price * item.quantity), 0);
}

// Show notification
function showNotification(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    alertDiv.style.minWidth = '300px';
    alertDiv.innerHTML = `
        ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    document.body.appendChild(alertDiv);

    setTimeout(() => {
        alertDiv.remove();
    }, 3000);
}

// Show error notification
function showError(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-danger alert-dismissible fade show position-fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    alertDiv.style.minWidth = '300px';
    alertDiv.innerHTML = `
        ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    document.body.appendChild(alertDiv);

    setTimeout(() => {
        alertDiv.remove();
    }, 3000);
}

// Load featured products on landing page
function renderDefaultFeaturedSolutions(container) {
    stopFeaturedProductsAutoScroll();
    const contactHref = withTenantQuery('pages/contact.html');
    const productsHref = withTenantQuery('pages/products.html');
    const solutions = [
        {
            icon: 'fa-cash-register',
            title: 'SmartPOS Checkout Suite',
            description: 'Speed up billing with barcode-ready checkout, receipt generation, and role-based cashier access.',
            badge: 'Fast Counter Sales',
            ctaLabel: 'Request Demo',
            ctaHref: contactHref
        },
        {
            icon: 'fa-boxes-stacked',
            title: 'Inventory Control Pro',
            description: 'Monitor stock in real time, reduce stock-outs, and keep all branches aligned on product availability.',
            badge: 'Stock Accuracy',
            ctaLabel: 'View Catalog',
            ctaHref: productsHref
        },
        {
            icon: 'fa-chart-line',
            title: 'Business Insights Hub',
            description: 'Track top-selling products, cashier performance, and daily revenue trends from one dashboard.',
            badge: 'Growth Analytics',
            ctaLabel: 'Talk to Sales',
            ctaHref: contactHref
        }
    ];

    container.innerHTML = solutions.map((solution) => `
        <div class="col-md-4 mb-4">
            <div class="card h-100 product-card">
                <div class="card-body d-flex flex-column">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:56px;height:56px;background:rgba(15,118,110,0.12);color:#0f766e;">
                        <i class="fas ${solution.icon} fa-lg"></i>
                    </div>
                    <h5 class="card-title mb-2">${escapeHtml(solution.title)}</h5>
                    <p class="card-text text-muted mb-3">${escapeHtml(solution.description)}</p>
                    <div class="d-flex justify-content-between align-items-center mt-auto">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">${escapeHtml(solution.badge)}</span>
                        <a class="btn btn-primary btn-sm" href="${escapeHtml(solution.ctaHref)}">${escapeHtml(solution.ctaLabel)}</a>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

function renderPlatformBusinessCards(container, businesses) {
    stopFeaturedProductsAutoScroll();
    const list = Array.isArray(businesses) ? businesses : [];
    if (!list.length) {
        container.innerHTML = '<div class="col-12"><div class="alert alert-light border text-muted mb-0">No businesses are available yet.</div></div>';
        return;
    }

    container.innerHTML = list.map((business) => {
        const name = String(business.business_name || '').trim() || 'Business';
        const code = sanitizeTenantCode(business.business_code || '');
        const storeUrl = createStorefrontUrlFromCode(code);
        return `
            <div class="col-sm-6 col-lg-4 mb-4">
                <div class="card h-100 product-card">
                    <div class="card-body d-flex flex-column">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:56px;height:56px;background:rgba(15,118,110,0.12);color:#0f766e;">
                            <i class="fas fa-store fa-lg"></i>
                        </div>
                        <h5 class="card-title mb-2">${escapeHtml(name)}</h5>
                        <p class="card-text text-muted mb-4">Browse products and offers from this business on CediTill.</p>
                        <a class="btn btn-primary btn-sm mt-auto" href="${escapeHtml(storeUrl)}"><i class="fas fa-arrow-up-right-from-square me-1"></i> Visit Store</a>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function buildTenantFeaturedProductCard(product, wrapperClass = 'col-md-4 mb-4') {
    const productId = Number(product.id || 0);
    const productNameRaw = String(product.name || '');
    const productName = escapeHtml(productNameRaw);
    const productPrice = Number(product.price || 0);
    const productImage = sanitizeImageFilename(product.image || '') || PRODUCT_DEFAULT_IMAGE_FILE;
    const productImageVersion = `${productId}-${String(product.created_at || '')}`;
    const productImageUrl = resolveProductStaticImagePath(productImage, productImageVersion);
    const productDescriptionRaw = String(product.description || '').trim();
    const productDescription = escapeHtml(productDescriptionRaw.substring(0, 60));
    const productStock = Number(product.stock || 0);
    const ratingAvg = Number(product.rating_avg || 0);
    const ratingCount = Number(product.rating_count || 0);
    const ratingSummary = ratingCount > 0
        ? `${ratingAvg.toFixed(1)} / 5 (${ratingCount})`
        : 'No reviews yet';
    const productNameAttr = escapeHtml(productNameRaw);
    const productImageAttr = escapeHtml(productImage);

    return `
        <div class="${wrapperClass}">
            <div class="card product-card product-card-clickable" role="button" tabindex="0" aria-label="Add ${productName} to cart" data-product-id="${productId}" data-product-name="${productNameAttr}" data-product-price="${productPrice}" data-product-image="${productImageAttr}" onclick="addToCartFromElement(this)" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();addToCartFromElement(this);}">
                <img src="${productImageUrl}" data-image-name="${productImageAttr}" data-image-version="${escapeHtml(productImageVersion)}" class="card-img-top" alt="${productName}" loading="lazy" decoding="async" onerror="applyProductImageFallback(this)">
                <div class="card-body">
                    <h5 class="card-title">${productName}</h5>
                    <p class="card-text text-muted">${productDescriptionRaw ? `${productDescription}...` : 'Quality product available for your store.'}</p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="product-price">GHS ${productPrice.toFixed(2)}</span>
                        <span class="badge bg-success">${productStock} in stock</span>
                    </div>
                    <div class="product-rating small mt-2">
                        <i class="fas fa-star"></i> ${escapeHtml(ratingSummary)}
                    </div>
                    <button type="button" class="btn btn-primary btn-sm w-100 mt-3" data-product-id="${productId}" data-product-name="${productNameAttr}" data-product-price="${productPrice}" data-product-image="${productImageAttr}" onclick="event.stopPropagation(); addToCartFromElement(this)">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                </div>
            </div>
        </div>
    `;
}

let storeCollectionRequestId = 0;

async function loadStoreCollection(featuredProducts) {
    const section = document.getElementById('storeCollection');
    if (!section) return;
    const requestId = ++storeCollectionRequestId;
    const tenantCode = activeTenantCode;
    const container = document.getElementById('storeCollectionProducts');
    section.classList.remove('d-none');
    container.innerHTML = '<div class="col-12"><p class="text-muted">Loading more products...</p></div>';
    document.getElementById('storeCollectionLink').href = withTenantQuery('pages/products.html');
    try {
        const response = await fetch(withTenantQuery('php/get-products.php?limit=18'));
        const data = await response.json();
        if (requestId !== storeCollectionRequestId || tenantCode !== activeTenantCode) return;
        if (!response.ok || !data.success || !Array.isArray(data.products)) throw new Error('Unable to load collection');
        const featuredIds = new Set((featuredProducts || []).map(product => Number(product.id)));
        const additionalProducts = data.products.filter(product => !featuredIds.has(Number(product.id))).slice(0, 6);
        if (!additionalProducts.length) {
            section.classList.add('d-none');
            container.innerHTML = '';
            return;
        }
        container.innerHTML = additionalProducts.map(product => buildTenantFeaturedProductCard(product, 'col-md-6 col-lg-4 mb-4')).join('');
    } catch (error) {
        if (requestId !== storeCollectionRequestId || tenantCode !== activeTenantCode) return;
        container.innerHTML = '<div class="col-12"><p class="text-muted">Explore the full collection using View All Products.</p></div>';
    }
}

function renderTenantFeaturedProducts(container, products) {
    loadStoreCollection(Array.isArray(products) ? products : []);
    stopFeaturedProductsAutoScroll();
    const list = Array.isArray(products) ? products : [];
    if (!list.length) {
        container.innerHTML = `
            <div class="col-12">
                <div class="alert alert-light border text-muted mb-0">No featured products available yet.</div>
            </div>
        `;
        return;
    }

    if (list.length <= 3) {
        container.innerHTML = list.map((product) => buildTenantFeaturedProductCard(product)).join('');
        return;
    }

    container.innerHTML = `
        <div class="col-12">
            <div class="featured-products-scroller" data-featured-products-scroller>
                ${list.map((product) => buildTenantFeaturedProductCard(product, 'featured-products-scroller-item')).join('')}
            </div>
        </div>
    `;
    startFeaturedProductsAutoScroll(container);
}

function stopFeaturedProductsAutoScroll() {
    if (featuredProductsAutoScrollTimer) {
        window.clearInterval(featuredProductsAutoScrollTimer);
        featuredProductsAutoScrollTimer = 0;
    }
}

function startFeaturedProductsAutoScroll(container) {
    const scroller = container ? container.querySelector('[data-featured-products-scroller]') : null;
    if (!scroller) return;

    const reducedMotion = typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) return;

    const runStep = () => {
        const maxScrollLeft = Math.max(0, scroller.scrollWidth - scroller.clientWidth);
        if (maxScrollLeft <= 2) return;

        const firstCard = scroller.querySelector('.featured-products-scroller-item');
        const cardWidth = firstCard
            ? Math.ceil(firstCard.getBoundingClientRect().width + 16)
            : Math.ceil(scroller.clientWidth * 0.82);
        let nextLeft = scroller.scrollLeft + cardWidth;
        if (nextLeft >= maxScrollLeft - 2) {
            nextLeft = 0;
        }
        scroller.scrollTo({ left: nextLeft, behavior: 'smooth' });
    };

    stopFeaturedProductsAutoScroll();
    featuredProductsAutoScrollTimer = window.setInterval(runStep, 3000);

    if (scroller.dataset.autoScrollBound === '1') {
        return;
    }
    scroller.dataset.autoScrollBound = '1';

    scroller.addEventListener('mouseenter', stopFeaturedProductsAutoScroll, { passive: true });
    scroller.addEventListener('focusin', stopFeaturedProductsAutoScroll, { passive: true });
    scroller.addEventListener('mouseleave', () => {
        if (!featuredProductsAutoScrollTimer) {
            featuredProductsAutoScrollTimer = window.setInterval(runStep, 3000);
        }
    }, { passive: true });
    scroller.addEventListener('focusout', () => {
        if (!featuredProductsAutoScrollTimer) {
            featuredProductsAutoScrollTimer = window.setInterval(runStep, 3000);
        }
    }, { passive: true });
}

function renderFeaturedProductsLoadingState(container) {
    if (!container) return;
    stopFeaturedProductsAutoScroll();
    container.innerHTML = `
        <div class="col-12">
            <p class="text-muted text-center mb-0">Loading featured products...</p>
        </div>
    `;
}

function loadFeaturedProducts() {
    const featuredProductsDiv = document.getElementById('featuredProducts');
    if (!featuredProductsDiv) return;

    const hasTenantContext = !!activeTenantCode || hasTenantBusinessContext();
    const requestedMode = hasTenantContext ? 'tenant' : 'platform';

    if (featuredProductsDiv.dataset.loading === '1' && featuredProductsDiv.dataset.mode === requestedMode) {
        return;
    }
    featuredProductsDiv.dataset.mode = requestedMode;

    if (!hasTenantContext) {
        ++storeCollectionRequestId;
        const collection = document.getElementById('storeCollection');
        if (collection) collection.classList.add('d-none');
        featuredProductsDiv.dataset.loading = '0';
        renderDefaultFeaturedSolutions(featuredProductsDiv);
        return;
    }

    renderFeaturedProductsLoadingState(featuredProductsDiv);
    featuredProductsDiv.dataset.loading = '1';
    const requestId = ++featuredProductsRequestId;

    fetch(withTenantQuery('php/get-products.php?limit=12&featured=1'))
        .then((response) => response.json())
        .then((data) => {
            if (requestId !== featuredProductsRequestId) return;
            if (data && data.success && Array.isArray(data.products) && data.products.length > 0) {
                renderTenantFeaturedProducts(featuredProductsDiv, data.products);
                featuredProductsDiv.dataset.loading = '0';
                return;
            }

            // If owner has no featured items set, show latest products so storefront stays useful.
            return fetch(withTenantQuery('php/get-products.php?limit=12'))
                .then((response) => response.json())
                .then((fallbackData) => {
                    if (requestId !== featuredProductsRequestId) return;
                    if (fallbackData && fallbackData.success) {
                        renderTenantFeaturedProducts(featuredProductsDiv, fallbackData.products || []);
                    } else {
                        renderTenantFeaturedProducts(featuredProductsDiv, []);
                    }
                    featuredProductsDiv.dataset.loading = '0';
                });
        })
        .catch((error) => {
            if (requestId !== featuredProductsRequestId) return;
            console.error('Error loading products:', error);
            renderTenantFeaturedProducts(featuredProductsDiv, []);
            featuredProductsDiv.dataset.loading = '0';
        });
}

// Initialize cart count on page load
document.addEventListener('DOMContentLoaded', function () {
    propagateTenantToLinks();
    updateRegisterBusinessVisibility();
    updatePlatformOnlyVisibility();
    updateFeaturedSectionTitle();
    updateHeroMarketplaceLink();
    loadPlatformBusinessCount();
    setupBusinessDirectorySearch();
    updateCartCount();
    loadFeaturedProducts();
    updateAdminPortalLink();
    trackStorefrontVisit();
});

window.addEventListener('business-context:loaded', function () {
    updateRegisterBusinessVisibility();
    updatePlatformOnlyVisibility();
    updateFeaturedSectionTitle();
    updateHeroMarketplaceLink();
    loadPlatformBusinessCount();
    setupBusinessDirectorySearch();
    loadFeaturedProducts();
    trackStorefrontVisit();
});

// Validate email
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Validate phone
function isValidPhone(phone) {
    const phoneRegex = /^[0-9\-\+\(\)\s]{10,}$/;
    return phoneRegex.test(phone);
}

// Format currency
function formatCurrency(amount) {
    return 'GHS ' + parseFloat(amount).toFixed(2);
}





