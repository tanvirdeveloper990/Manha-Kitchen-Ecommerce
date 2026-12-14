let containerId = null;
let lastPage = null;
const purchases = new Set();
const safe = fn => { try { return fn(); } catch { return false; } };
const active = () => !window.location.pathname.startsWith('/admin');
export function configureTracking(settings = {}) {
    return safe(() => {
        const id = settings.gtm_container_id || '';
        containerId = active() && /^GTM-[A-Z0-9]{4,20}$/.test(id) ? id : null;
        if (containerId) window.dataLayer ||= [];
    });
}
export function trackingItem(product, quantity = 1) {
    return {
        item_id: String(product.product_id ?? product.id),
        item_name: String(product.product_name ?? product.name ?? ''),
        ...(typeof product.category === 'string' ? { item_category: product.category } : {}),
        ...(typeof product.brand === 'string' ? { item_brand: product.brand } : {}),
        ...(product.variant_name || product.variant_label ? { item_variant: product.variant_name || product.variant_label } : {}),
        price: Math.max(0, Number(product.unit_price ?? product.price ?? 0)), quantity: Number(quantity),
    };
}
const validItems = items => items.length && items.every(item => item.item_id !== 'undefined' && Number.isFinite(item.price) && Number.isInteger(item.quantity) && item.quantity > 0);
const valueOf = items => items.reduce((total,item) => total + item.price * item.quantity,0);
// Current page details travel with every event, so GTM / Tag Assistant shows
// which page each event happened on (the store changes pages without reloading).
let currentPage = {};
function pageContext() {
    const path = window.location.pathname;
    const query = new URLSearchParams(window.location.search);
    for (const name of ['signature', 'token', 'expires']) query.delete(name);
    return {
        page_location: window.location.origin + path + (query.size ? '?' + query.toString() : ''),
        page_path: path,
        page_title: document.title || currentPage.page_type || '',
        page_type: currentPage.page_type || '',
    };
}
function push(event, ecommerce, parameters = {}) {
    if (!containerId || !active()) return;
    window.dataLayer.push({ ecommerce: null, user_data: null, purchase_matching: null });
    window.dataLayer.push({ event, event_id: newEventId(event), ...pageContext(), ecommerce, user_data: null, ...parameters });
}
const newEventId = event => `${event}-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`;
let scrolled = false;
export function trackScroll() {
    if (scrolled || !containerId || !lastPage || !active()) return;
    const viewport = window.innerHeight;
    const height = document.documentElement.scrollHeight;
    if (height <= viewport || window.scrollY <= 0 || window.scrollY + viewport < height * 0.9) return;
    scrolled = true;
    push('scroll', null, { percent_scrolled: 90 });
}
export function trackCartChange(event, product, quantity) {
    return safe(() => {
        if (!['add_to_cart', 'remove_from_cart'].includes(event)) return;
        const items = [trackingItem(product, quantity)]; if (!validItems(items)) return;
        push(event, { currency:'BDT', value:valueOf(items), items });
    });
}
export function trackItemSelection(product, quantity = 1) {
    const items = [trackingItem(product, quantity)];
    if (validItems(items)) push('select_item', { items });
}
export function trackShippingInfo(cart, shippingTier) {
    const items = cart.map((item, index) => ({ ...trackingItem(item, item.qty), index }));
    if (validItems(items)) push('add_shipping_info', { currency: 'BDT', value: valueOf(items), shipping_tier: shippingTier, items });
}
export function trackPaymentInfo(cart, paymentType, payable, coupon = '') {
    return safe(() => {
        const items = cart.map((item, index) => ({ ...trackingItem(item, item.qty), index }));
        if (!validItems(items)) return;
        push('add_payment_info', {
            currency: 'BDT', value: Number.isFinite(payable) ? payable : valueOf(items),
            payment_type: paymentType, coupon, items,
        });
    });
}
function trackItemList(products, id, name) {
    const items = (products || []).slice(0, 200).map((product, index) => ({
        ...trackingItem(product), index, item_list_id: id, item_list_name: name,
    }));
    if (validItems(items)) push('view_item_list', { item_list_id: id, item_list_name: name, items });
}
function alreadyPurchased(key) {
    if (purchases.has(key)) return true;
    try { return window.localStorage.getItem(key) === '1'; } catch { return false; }
}
function remember(key) {
    purchases.add(key); try { window.localStorage.setItem(key,'1'); } catch { /* In-memory deduplication remains available. */ }
}
const paymentTypes = { cash_on_delivery: 'cod' };
function orderDate(value) {
    const date = value ? new Date(value) : new Date();
    if (Number.isNaN(date.getTime())) return String(value ?? '');
    const pad = n => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
}
function pushPurchase(order, transaction, items, matching) {
    if (!containerId || !active()) return;
    const clean = value => String(value ?? '').trim();
    const userData = { address: clean(order.address), name: clean(order.customer_name), phone: clean(order.phone) };
    const email = clean(order.email).toLowerCase();
    if (email) userData.email = email;
    const [firstName, ...lastName] = userData.name.split(/\s+/);
    if (firstName) userData.first_name = firstName;
    if (lastName.length) userData.last_name = lastName.join(' ');
    userData.city = order.area === 'inside_dhaka' ? 'Dhaka' : '';
    userData.country = 'BD';
    window.dataLayer.push({ ecommerce: null, user_data: null, purchase_matching: null });
    const payload = {
        event: 'purchase',
        event_id: 'purchase-' + transaction,
        ...pageContext(),
        ecommerce: {
            coupon: clean(order.coupon_code),
            currency: 'BDT',
            items: items.map(item => ({ item_category: '', item_variant: '', ...item })),
            payment_type: paymentTypes[order.payment_method] || clean(order.payment_method),
            shipping: Number(order.delivery_fee || 0),
            transaction_id: transaction,
            value: Number(order.total),
        },
        order_date: orderDate(order.created_at),
        user_data: userData,
        purchase_matching: matching,
    };
    window.dataLayer.push(payload);
}
export function trackPurchase(order, fresh, matching = null) {
    return safe(() => {
        if (!containerId || !active() || !fresh || !order || order.status === 'cancelled' || (order.payment_method !== 'cash_on_delivery' && order.payment_status !== 'paid')) return;
        const items = (order.items || []).map(item => trackingItem(item,item.quantity));
        if (!validItems(items) || !Number.isFinite(Number(order.total)) || !Number.isInteger(Number(order.id))) return;
        const transaction = String(10000 + Number(order.id));
        const key = `store-purchase-v1:gtm:${containerId}:${transaction}`;
        if (alreadyPurchased(key)) return;
        pushPurchase(order, transaction, items, matching);
        remember(key);
    });
}
export function trackPage(page) {
    return safe(() => {
        if (page.url.startsWith('/admin') || page.props?.admin) { containerId = null; return; }
        configureTracking(page.props?.storeSettings);
        if (!containerId) return;
        const pageType = page.component.split('/').pop();
        const key = `${page.component}:${page.url}:${containerId}`;
        if (lastPage === key) return;
        lastPage = key;
        scrolled = false;
        currentPage = { page_type: pageType };
        // page_view fires on every storefront page (each navigation counts as a new page).
        push('page_view', null);
        const props = page.props || {};
        if (pageType === 'ProductDetails') {
            const item = trackingItem(props.product);
            if (props.product.sku) item.item_sku = props.product.sku;
            item.discount = Math.max(0, Number(props.product.oldPrice || 0) - item.price);
            const items = [item];
            if (!validItems(items)) return;
            push('view_item',{currency:'BDT',value:valueOf(items),items});
        } else if (pageType === 'Home') {
            if (!props.searchTerm && !props.wishlistMode) {
                trackItemList(props.newArrivals?.slice(0, 10), 'new_arrival', 'New Arrival');
            }
            trackItemList(props.products, 'all_products', 'All Products');
            if (!props.searchTerm && !props.wishlistMode) {
                for (const category of props.categorySections || []) {
                    trackItemList(category.products, 'category_' + category.id, category.name);
                }
            }
        } else if (pageType === 'Category' || pageType === 'NewArrivals') {
            const products = Array.isArray(props.products) ? props.products : props.products?.data;
            const id = props.category?.id ? 'category_' + props.category.id : pageType === 'NewArrivals' ? 'new_arrival' : 'all_products';
            trackItemList(products, id, props.category?.name || (pageType === 'NewArrivals' ? 'New Arrival' : 'All Products'));
        } else if (pageType === 'Checkout') {
            let cart = []; try { cart = JSON.parse(window.sessionStorage.getItem('storefront-cart') || '[]'); } catch { return; }
            if (!Array.isArray(cart)) return;
            const items = cart.map((item, index) => ({ ...trackingItem(item, item.qty), index }));
            if (!validItems(items)) return;
            push('begin_checkout',{currency:'BDT',value:valueOf(items),items});
        } else if (pageType === 'OrderSuccess') trackPurchase(props.order,props.clearCart,props.purchaseMatching || null);
    });
}
