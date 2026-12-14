<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import {
    ArrowUpRight,
    LayoutDashboard,
    LogOut,
    Menu,
    Package,
    PackagePlus,
    ShoppingBag,
    Store,
    Wallet,
    X,
} from "@lucide/vue";
import "../../css/vendor.css";

defineProps({ title: String });
const page = usePage();
const user = computed(() => page.props.auth.user);
const panel = computed(() => page.props.vendorPanel || {});
const open = ref(false);
const collapsed = ref(false);
const mobile = ref(window.innerWidth < 1000);
const updateWidth = () => (mobile.value = window.innerWidth < 1000);
onMounted(() => window.addEventListener("resize", updateWidth));
onBeforeUnmount(() => window.removeEventListener("resize", updateWidth));

const links = [
    ["Dashboard", "/vendor/dashboard", LayoutDashboard],
    ["My products", "/vendor/products", ShoppingBag],
    ["Add product", "/vendor/products/create", PackagePlus],
    ["Orders", "/vendor/orders", Package],
    ["Earnings & withdraw", "/vendor/earnings", Wallet],
    ["Shop profile", "/vendor/profile", Store],
];
const path = computed(() => page.url.split("?")[0]);
const isActive = (href) =>
    href === "/vendor/products"
        ? path.value === href || (path.value.startsWith("/vendor/products/") && path.value !== "/vendor/products/create")
        : path.value === href || path.value.startsWith(href + "/");
const initials = computed(() =>
    (panel.value.shop_name || user.value.name)
        .split(" ")
        .filter(Boolean)
        .map((part) => part[0])
        .slice(0, 2)
        .join("")
        .toUpperCase(),
);
function toggle() {
    if (window.innerWidth < 1000) open.value = !open.value;
    else collapsed.value = !collapsed.value;
}
</script>

<template>
    <div class="admin-shell vendor-shell" :class="{ 'sidebar-collapsed': collapsed }">
        <button v-if="open" class="sidebar-backdrop" aria-label="Close menu" @click="open = false"></button>
        <aside class="sidebar" :class="{ 'mobile-open': open }" :inert="mobile ? !open : collapsed">
            <Link href="/vendor/profile" class="vendor-sidebar-profile">
                <span class="vendor-avatar">{{ initials }}</span>
                <span class="vendor-sidebar-copy"
                    ><strong>{{ panel.shop_name }}</strong><small>Seller center</small></span
                >
            </Link>
            <button class="mobile-close icon-button" @click="open = false" aria-label="Close sidebar"><X /></button>
            <p class="nav-label">MY SHOP</p>
            <nav class="vendor-nav" @click="open = false">
                <Link
                    v-for="[label, href, icon] in links"
                    :key="href"
                    :href="href"
                    class="nav-item"
                    :class="{ active: isActive(href) }"
                >
                    <component :is="icon" :size="18" />{{ label }}
                    <span v-if="href === '/vendor/orders' && panel.new_orders" class="vendor-nav-badge">{{ panel.new_orders }}</span>
                </Link>
                <Link href="/logout" method="post" as="button" class="nav-item vendor-logout"
                    ><LogOut :size="18" />Log out</Link
                >
            </nav>
        </aside>
        <div class="admin-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="icon-button" @click="toggle" aria-label="Toggle sidebar"><Menu :size="22" /></button
                    ><span class="breadcrumb">Seller center <span>/</span> <b>{{ title }}</b></span>
                </div>
                <div class="topbar-right">
                    <span class="vendor-commission-chip" title="Set by the admin">Commission {{ panel.commission_rate }}%</span>
                    <Link href="/" class="store-link">View store <ArrowUpRight :size="15" /></Link>
                </div>
            </header>
            <main class="admin-content"><slot /></main>
            <footer class="admin-footer">
                © {{ new Date().getFullYear() }} {{ $page.props.storeSettings?.company_name || "Faridpur Shop" }}<span>Seller center</span>
            </footer>
        </div>
    </div>
</template>
