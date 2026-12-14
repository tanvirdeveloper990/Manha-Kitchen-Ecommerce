<script>
// Kept outside the component so the menu keeps its scroll position between page visits.
let savedScroll = 0;
const OPEN_KEY = "admin-sidebar-open";
</script>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import UserAvatar from "./UserAvatar.vue";
import AdminSidebarNode from "./AdminSidebarNode.vue";
import { Link, usePage } from "@inertiajs/vue3";
import {
    BadgePercent, ChevronDown, CreditCard, Gift, Image, KeyRound, LayoutDashboard, LogOut, Mail, MessageSquare,
    MonitorSmartphone, Package, Palette, PackagePlus, Ruler, Scale, Search, Settings, ShieldCheck, ShoppingBag,
    Store, Tags, Truck, Users, Wallet, X, FolderTree, Boxes, UserPlus, ClipboardCheck, Ship, Images,
} from "@lucide/vue";

const emit = defineEmits(["close"]);
const page = usePage();
const user = computed(() => page.props.auth.user);
const brand = computed(() => page.props.adminBrand || {});
const alerts = computed(() => page.props.vendorAlerts || {});
const can = (permission) => !permission || user.value.is_super_admin || user.value.role?.permissions?.some((p) => p.name === permission + ".manage");

const url = computed(() => page.url);
const path = computed(() => page.url.split("?")[0]);
const starts = (prefix) => path.value === prefix || path.value.startsWith(prefix + "/");

const orderStatuses = [
    ["Pending", "pending", "#f59e0b"],
    ["Processing", "processing", "#3b82f6"],
    ["On the way", "on_the_way", "#8b5cf6"],
    ["On hold", "on_hold", "#94a3b8"],
    ["Courier", "courier", "#06b6d4"],
    ["Completed", "completed", "#10b981"],
    ["Cancelled", "cancelled", "#ef4444"],
];

// The whole menu in one place: sections → items → optional children.
const sections = computed(() => [
    {
        label: "Overview",
        items: [
            { label: "Dashboard", icon: LayoutDashboard, href: "/admin/dashboard", active: () => path.value === "/admin/dashboard" },
            { label: "POS", icon: MonitorSmartphone, href: "/admin/pos", permission: "pos", tag: "Sell" },
        ],
    },
    {
        label: "Sales",
        items: [
            {
                key: "orders", label: "Orders", icon: Package, permission: "orders",
                children: [
                    { label: "All orders", href: "/admin/orders", active: () => path.value === "/admin/orders" && !url.value.includes("status=") },
                    { label: "Incomplete orders", href: "/admin/orders/incomplete" },
                    ...orderStatuses.map(([label, status, color]) => ({ label, href: `/admin/orders?status=${status}`, dot: color })),
                ],
            },
            {
                key: "customers", label: "Customers", icon: Users,
                children: [
                    { label: "All customers", href: "/admin/customers", permission: "users" },
                    { label: "Customer reviews", href: "/admin/customer-reviews", permission: "reviews", icon: MessageSquare },
                ],
            },
        ],
    },
    {
        label: "Catalog",
        items: [
            {
                key: "catalog", label: "Product Management", icon: ShoppingBag,
                children: [
                    { label: "All products", href: "/admin/products", permission: "products", active: () => starts("/admin/products") && path.value !== "/admin/products/create" && !url.value.includes("approval=") },
                    { label: "Add product", href: "/admin/products/create", permission: "products" },
                    { label: "Categories", href: "/admin/categories", permission: "categories" },
                    { label: "Brands", href: "/admin/brands", permission: "brands" },
                    { label: "Colors", href: "/admin/colors", permission: "colors" },
                    { label: "Sizes", href: "/admin/sizes", permission: "sizes" },
                ],
            },
        ],
    },
    {
        label: "Marketplace",
        items: [
            {
                key: "vendors", label: "Vendors", icon: Store, permission: "vendors",
                badge: (alerts.value.vendors || 0) + (alerts.value.products || 0) + (alerts.value.withdrawals || 0),
                children: [
                    { label: "All vendors", href: "/admin/vendors", badge: alerts.value.vendors, active: () => path.value === "/admin/vendors" || /^\/admin\/vendors\/\d+/.test(path.value) },
                    { label: "Add vendor", href: "/admin/vendors/create", icon: UserPlus },
                    { label: "Products to approve", href: "/admin/products?approval=pending", badge: alerts.value.products, icon: ClipboardCheck },
                    { label: "Withdrawals", href: "/admin/vendor-withdrawals", badge: alerts.value.withdrawals, icon: Wallet },
                ],
            },
        ],
    },
    {
        label: "Marketing",
        items: [
            { label: "Coupons", icon: BadgePercent, href: "/admin/coupons", permission: "discounts" },
            { label: "Gift cards", icon: Gift, href: "/admin/gift-cards", permission: "discounts" },
            { label: "Banners", icon: Images, href: "/admin/banners" },
        ],
    },
    {
        label: "Website",
        items: [
            { label: "Contact messages", icon: Mail, href: "/admin/contacts", permission: "contacts" },
            {
                key: "legal", label: "Legal & policy", icon: Scale, permission: "policies",
                children: [
                    ["About Us", "about-us"], ["Delivery Policy", "delivery-policy"], ["Return Policy", "return-policy"],
                    ["Refund Policy", "refund-policy"], ["Terms & Conditions", "terms-and-conditions"], ["Privacy Policy", "privacy-policy"],
                ].map(([label, slug]) => ({ label, href: `/admin/policies/${slug}` })),
            },
        ],
    },
    {
        label: "Settings",
        items: [
            { label: "Settings", icon: Settings, href: "/admin/settings" },
            { label: "Shipping", icon: Truck, href: "/admin/shipping", permission: "shipping" },
            { label: "Courier setup", icon: Ship, href: "/admin/courier" },
            { label: "Payments", icon: CreditCard, href: "/admin/payments" },
            { label: "Media library", icon: Image, href: "/admin/media", permission: "media" },
            {
                key: "access", label: "Access control", icon: ShieldCheck,
                children: [
                    { label: "Roles", href: "/admin/management/roles", permission: "roles", icon: KeyRound },
                    { label: "Permissions", href: "/admin/management/permissions", permission: "permissions", icon: ShieldCheck },
                ],
            },
        ],
    },
]);

function isActive(link) {
    if (link.children) return link.children.some(isActive);
    if (!link.href) return false;
    if (link.active) return link.active();
    if (link.href.includes("?")) return url.value.startsWith(link.href);
    return starts(link.href);
}

/* Search filters the menu; groups with a matching child open automatically. */
const query = ref("");
const matches = (text) => text.toLowerCase().includes(query.value.trim().toLowerCase());
function filterItems(items, matchParent = false) {
    return items.filter(item => can(item.permission)).map(item => {
        const matched = matchParent || !query.value.trim() || matches(item.label);
        if (item.children) {
            const children = filterItems(item.children, matched);
            return children.length ? {...item, children} : null;
        }
        return matched ? item : null;
    }).filter(Boolean);
}
const visibleSections = computed(() => sections.value.map(section => ({...section, items: filterItems(section.items, matches(section.label))})).filter(section => section.items.length));

/* Open groups: the one holding the current page, plus any the user opened (remembered). */
const readOpen = () => {
    try {
        const value = JSON.parse(localStorage.getItem(OPEN_KEY) || "{}");
        return value && typeof value === "object" && !Array.isArray(value) ? value : {};
    } catch {
        return {};
    }
};
const opened = ref(readOpen());
const groupActive = (item) => item.children?.some(isActive);
const groupKey = item => item.key || item.href || item.label;
const isOpen = (item) => !!query.value.trim() || !!opened.value[groupKey(item)];
function groupPath(items, target, ancestors = []) {
    for (const item of items) {
        if (!item.children) continue;
        const chain = [...ancestors, groupKey(item)];
        if (groupKey(item) === target) return chain;
        const found = groupPath(item.children, target, chain);
        if (found) return found;
    }
    return null;
}
function persistOpen() {
    try { localStorage.setItem(OPEN_KEY, JSON.stringify(opened.value)); } catch {}
}
function toggleGroup(item) {
    const chain = groupPath(sections.value.flatMap(section => section.items), groupKey(item)) || [];
    if (isOpen(item)) chain.pop();
    opened.value = Object.fromEntries(chain.map(key => [key, true]));
    persistOpen();
}
function restoreGroups(items) {
    const group = items.find(item => item.children && groupActive(item)) || items.find(item => item.children && opened.value[groupKey(item)]);
    return group ? [groupKey(group), ...restoreGroups(group.children)] : [];
}
watch(() => page.url, () => {
    const chain = restoreGroups(sections.value.flatMap(section => section.items));
    opened.value = Object.fromEntries(chain.map(key => [key, true]));
    persistOpen();
}, { immediate: true });

const initials = computed(() => user.value.name.split(" ").filter(Boolean).map((part) => part[0]).slice(0, 2).join("").toUpperCase());
const nav = ref(null);
function saveScroll() {
    if (!nav.value) return;
    savedScroll = nav.value.scrollTop;
    try { sessionStorage.setItem('admin-sidebar-scroll', String(savedScroll)); } catch {}
}
onMounted(() => nextTick(() => {
    try { savedScroll = Number(sessionStorage.getItem('admin-sidebar-scroll')) || 0; } catch {}
    if (nav.value) nav.value.scrollTop = savedScroll;
}));
onBeforeUnmount(saveScroll);
</script>

<template>
    <div class="sb">
        <div class="sb-head">
            <Link href="/admin/dashboard" class="sb-brand">
                <img v-if="brand.header_logo || brand.favicon" :src="brand.header_logo || brand.favicon" :alt="brand.company_name || 'Store logo'" :class="{'sb-logo':brand.header_logo}" />
                <span v-else class="sb-brand-mark">{{ (brand.company_name || "S")[0] }}</span>
                <span><strong>{{ brand.company_name || "Store" }}</strong><small>Admin panel</small></span>
            </Link>
            <button type="button" class="sb-close" aria-label="Close menu" @click="emit('close')"><X :size="18" /></button>
        </div>

        <label class="sb-search">
            <Search :size="15" />
            <input v-model="query" type="search" placeholder="Search menu…" aria-label="Search menu" @keydown.esc="query = ''" />
        </label>

        <nav ref="nav" class="sb-nav" @scroll.passive="saveScroll" aria-label="Admin menu">
            <section v-for="section in visibleSections" :key="section.label" class="sb-section">
                <p class="sb-label">{{ section.label }}</p>
                <AdminSidebarNode v-for="item in section.items" :key="item.key || item.href" :item="item" :is-active="isActive" :group-active="groupActive" :is-open="isOpen" :toggle-group="toggleGroup" @close="emit('close')" />
            </section>
            <p v-if="!visibleSections.length" class="sb-empty">No menu matches “{{ query }}”.</p>
        </nav>

        <div class="sb-foot">
            <Link href="/admin/profile" class="sb-user">
                <UserAvatar :user="user" class="sb-avatar" />
                <span><strong>{{ user.name }}</strong><small>{{ user.is_super_admin ? "Store owner" : user.role?.name || "Administrator" }}</small></span>
            </Link>
            <Link href="/logout" method="post" as="button" class="sb-logout" title="Log out" aria-label="Log out"><LogOut :size="17" /></Link>
        </div>
    </div>
</template>

<style scoped>
.sb { display: flex; height: 100%; min-height: 0; flex-direction: column; color: #cbd5e1; }
.sb-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 0 6px 16px; }
.sb-brand { display: flex; min-width: 0; align-items: center; gap: 11px; color: #f8fafc; text-decoration: none; }
.sb-brand img, .sb-brand-mark { display: grid; width: 40px; height: 40px; flex: 0 0 40px; place-items: center; border-radius: 12px; background: #059669; object-fit: cover; color: #fff; font-weight: 800; }
.sb-brand img.sb-logo { width: 108px; height: 44px; flex-basis: 108px; border-radius: 5px; background: transparent; object-fit: contain; }
.sb-brand:has(.sb-logo) > span:last-child { display: none; }
.sb-brand > span:last-child { display: grid; min-width: 0; }
.sb-brand strong { overflow: hidden; font-size: 15px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.sb-brand small { color: #6ee7b7; font-size: 11px; font-weight: 500; }
.sb-close { display: none; width: 34px; height: 34px; place-items: center; border: 0; border-radius: 10px; background: #1e293b; color: #cbd5e1; cursor: pointer; }

.sb-search { display: flex; align-items: center; gap: 8px; margin: 0 4px 10px; border: 1px solid #1f2937; border-radius: 10px; background: #111827; padding: 0 10px; color: #64748b; transition: border-color .15s; }
.sb-search:focus-within { border-color: #10b981; }
.sb-search input { width: 100%; height: 36px; border: 0; background: transparent; color: #e2e8f0; font-size: 13px; outline: none; }
.sb-search input::placeholder { color: #64748b; }

.sb-nav { min-height: 0; flex: 1; overflow-y: auto; padding: 0 4px 12px; scrollbar-width: thin; scrollbar-color: #334155 transparent; }
.sb-nav::-webkit-scrollbar { width: 6px; }
.sb-nav::-webkit-scrollbar-thumb { border-radius: 6px; background: #334155; }
.sb-section + .sb-section { margin-top: 14px; }
.sb-label { margin: 0 0 6px; padding: 0 10px; color: #64748b; font-size: 10.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }

.sb-empty { padding: 20px 10px; color: #64748b; font-size: 13px; text-align: center; }

.sb-foot { display: flex; align-items: center; gap: 8px; margin: 0 4px; padding-top: 12px; border-top: 1px solid #1f2937; }
.sb-user { display: flex; min-width: 0; flex: 1; align-items: center; gap: 10px; border-radius: 10px; padding: 6px; color: #f1f5f9; text-decoration: none; }
.sb-user:hover { background: #1e293b; }
.sb-user > span:last-child { display: grid; min-width: 0; }
.sb-user strong { overflow: hidden; font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
.sb-user small { color: #64748b; font-size: 11px; }
.sb-avatar { display: grid; width: 36px; height: 36px; flex: 0 0 36px; place-items: center; border-radius: 10px; background: #f59e0b26; color: #fbbf24; font-size: 13px; font-weight: 700; }
.sb-logout { display: grid; width: 36px; height: 36px; place-items: center; border: 0; border-radius: 10px; background: #1e293b; color: #fca5a5; cursor: pointer; }
.sb-logout:hover { background: #7f1d1d; color: #fff; }

@media (max-width: 999px) {
    .sb-close { display: grid; }
}
</style>
