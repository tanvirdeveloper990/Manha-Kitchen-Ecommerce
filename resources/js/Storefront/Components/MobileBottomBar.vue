<script setup>
// Mobile-only fixed bottom navigation (hidden from the lg breakpoint up).
// Always fixed to the bottom edge at full width; the active item follows the
// current page and the badges follow the cart and wishlist.
import { computed, inject } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { wishlistUrl } from "../wishlist";

const { panel, openPanel, cartCount, wishlist } = inject("storefront");
const page = usePage();
const user = computed(() => page.props.auth?.user);
const accountUrl = computed(() =>
    user.value ? (user.value.is_admin ? "/admin/dashboard" : "/my-account") : "/login",
);
const path = computed(() => page.url.split(/[?#]/)[0]);

const active = computed(() => {
    if (panel.value === "cart") return "cart";
    if (panel.value === "menu") return "categories";
    const p = path.value;
    if (p === "/") return "home";
    if (p.startsWith("/wishlist")) return "wishlist";
    if (p.startsWith("/checkout")) return "cart";
    if (/^\/(my-account|login|register|customer)/.test(p)) return "account";
    if (p.startsWith("/categories")) return "categories";
    return "";
});

</script>

<template>
    <nav
        class="mobile-bottom-bar lg:hidden"
        aria-label="Mobile navigation"
    >
        <div class="bar-shape">
            <div class="bar-surface">
                <Link
                    href="/"
                    class="bar-item"
                    :class="{ active: active === 'home' }"
                    :aria-current="active === 'home' ? 'page' : undefined"
                    data-no-spinner
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 10.5 12 3.8l8.5 6.7V19a1.5 1.5 0 0 1-1.5 1.5h-4.2v-5.8H9.2v5.8H5A1.5 1.5 0 0 1 3.5 19z" /></svg>
                    <span>Home</span>
                </Link>
                <Link
                    :href="wishlistUrl(wishlist)"
                    class="bar-item"
                    :class="{ active: active === 'wishlist' }"
                    :aria-current="active === 'wishlist' ? 'page' : undefined"
                    data-no-spinner
                >
                    <span class="icon-wrap">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.2s-7.8-4.6-7.8-10.4A4.4 4.4 0 0 1 12 7.1a4.4 4.4 0 0 1 7.8 2.7c0 5.8-7.8 10.4-7.8 10.4Z" /></svg>
                        <b v-if="wishlist.length" class="badge">{{ wishlist.length > 99 ? "99+" : wishlist.length }}</b>
                    </span>
                    <span>Wishlist</span>
                </Link>

                <span class="center-gap" aria-hidden="true"></span>

                <Link
                    :href="accountUrl"
                    class="bar-item"
                    :class="{ active: active === 'account' }"
                    :aria-current="active === 'account' ? 'page' : undefined"
                    data-no-spinner
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.8" /><path d="M4.5 20.2c.9-3.6 3.9-5.7 7.5-5.7s6.6 2.1 7.5 5.7" /></svg>
                    <span>{{ user ? "Account" : "Login" }}</span>
                </Link>
                <button
                    type="button"
                    class="bar-item"
                    :class="{ active: active === 'categories' }"
                    :aria-expanded="panel === 'menu'"
                    aria-controls="menuSidebar"
                    data-no-spinner
                    @click="openPanel('menu')"
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.6" /><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.6" /><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.6" /><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.6" /></svg>
                    <span>Categories</span>
                </button>
            </div>
        </div>

        <button
            type="button"
            class="center-button"
            :class="{ active: active === 'cart' }"
            :aria-expanded="panel === 'cart'"
            :aria-label="`Open cart, ${cartCount} items`"
            data-no-spinner
            @click="openPanel('cart')"
        >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.2 8h11.6l-1 11.2a1.4 1.4 0 0 1-1.4 1.3H8.6a1.4 1.4 0 0 1-1.4-1.3z" /><path d="M9 10V6.8a3 3 0 0 1 6 0V10" /></svg>
            <b v-if="cartCount" :key="cartCount" class="badge cart-badge">{{ cartCount > 99 ? "99+" : cartCount }}</b>
        </button>
        <span class="home-indicator" aria-hidden="true"></span>
    </nav>
</template>

<style scoped>
.mobile-bottom-bar *,
.mobile-bottom-bar *::before,
.mobile-bottom-bar *::after {
    box-sizing: border-box;
}
.mobile-bottom-bar {
    --bar-h: 64px;
    --notch: 37px;
    position: fixed;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 40;
    width: 100%;
    height: calc(var(--bar-h) + env(safe-area-inset-bottom));
}
/* Shadow follows the notched shape. */
.bar-shape {
    height: 100%;
    filter: drop-shadow(0 -6px 18px rgb(6 78 59 / 0.12)) drop-shadow(0 -1px 0 rgb(6 78 59 / 0.08));
}
.bar-surface {
    display: grid;
    grid-template-columns: 1fr 1fr 76px 1fr 1fr;
    align-items: center;
    height: 100%;
    border-radius: 22px 22px 0 0;
    padding-bottom: env(safe-area-inset-bottom);
    background: linear-gradient(180deg, rgb(255 255 255 / 0.96), rgb(236 253 245 / 0.94));
    -webkit-backdrop-filter: blur(14px) saturate(1.4);
    backdrop-filter: blur(14px) saturate(1.4);
    /* Round notch cut out of the top centre for the cart button. */
    -webkit-mask: radial-gradient(circle var(--notch) at 50% -4px, transparent calc(100% - 0.5px), #000 100%);
    mask: radial-gradient(circle var(--notch) at 50% -4px, transparent calc(100% - 0.5px), #000 100%);
}
.bar-item {
    position: relative;
    display: flex;
    height: 100%;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    color: #64748b;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.02em;
    -webkit-tap-highlight-color: transparent;
    transition: color 200ms ease;
}
.bar-item svg,
.center-button svg {
    width: 23px;
    height: 23px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.bar-item.active {
    color: #047857;
}
.bar-item.active svg {
    fill: rgb(5 150 105 / 0.14);
    transform: translateY(-1px);
}
.bar-item svg {
    transition: transform 200ms ease;
}
.bar-item::after {
    content: "";
    position: absolute;
    bottom: 6px;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: #f59e0b;
    opacity: 0;
    transform: scale(0);
    transition: opacity 200ms ease, transform 200ms ease;
}
.bar-item.active::after {
    opacity: 1;
    transform: scale(1);
}
.bar-item.active span:last-child {
    opacity: 0;
}
.bar-item:active svg {
    transform: scale(0.88);
}
.icon-wrap {
    position: relative;
    display: inline-flex;
}
.badge {
    box-sizing: border-box;
    position: absolute;
    top: -8px;
    right: -13px;
    display: grid;
    min-width: 16px;
    height: 16px;
    place-items: center;
    border: 2px solid #fff;
    border-radius: 999px;
    background: #f59e0b;
    padding: 0 3px;
    color: #fff;
    font-size: 9px;
    font-weight: 800;
    line-height: 1;
}
.center-button {
    position: absolute;
    top: -31px;
    left: 50%;
    display: grid;
    width: 56px;
    height: 56px;
    place-items: center;
    border-radius: 50%;
    background: linear-gradient(145deg, #10b981, #047857 70%);
    color: #fff;
    box-shadow:
        0 0 0 5px rgb(255 255 255 / 0.95),
        0 10px 22px rgb(4 120 87 / 0.38);
    transform: translateX(-50%);
    -webkit-tap-highlight-color: transparent;
    transition: transform 200ms ease, box-shadow 200ms ease;
}
.center-button svg {
    width: 25px;
    height: 25px;
}
.center-button:active {
    transform: translateX(-50%) scale(0.92);
}
.center-button.active {
    box-shadow:
        0 0 0 5px rgb(255 255 255 / 0.95),
        0 0 0 9px rgb(16 185 129 / 0.22),
        0 10px 22px rgb(4 120 87 / 0.38);
}
.cart-badge {
    top: 0;
    right: -2px;
    animation: badge-pop 360ms ease;
}
.home-indicator {
    position: absolute;
    bottom: calc(5px + env(safe-area-inset-bottom));
    left: 50%;
    width: 46px;
    height: 3px;
    border-radius: 3px;
    background: rgb(6 78 59 / 0.18);
    transform: translateX(-50%);
}
@keyframes badge-pop {
    0% { transform: scale(0.4); }
    60% { transform: scale(1.2); }
    100% { transform: scale(1); }
}
@media (prefers-reduced-motion: reduce) {
    .bar-item svg, .center-button { transition: none; }
    .cart-badge { animation: none; }
}
</style>
