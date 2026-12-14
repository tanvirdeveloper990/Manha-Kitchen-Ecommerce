<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import axios from "axios";
import Swal from "sweetalert2";
import {
    Banknote, Briefcase, Calculator, ChevronLeft, CirclePause, CircleX, ClipboardList, FilePen, FileText, LayoutGrid,
    Maximize, Minimize, Minus, MinusCircle, Pause, PercentCircle, Plus, PlusCircle, Printer, ScanSearch, Search,
    ShoppingCart, Star, Tag, Trash2, Undo2, User, UserCheck, UserPlus, Utensils, X, XCircle, BadgeInfo, History, Clock,
} from "@lucide/vue";
import PosModal from "../Components/pos/PosModal.vue";
import PosCalculator from "../Components/pos/PosCalculator.vue";

const props = defineProps({
    store: Object,
    categories: Array,
    brands: Array,
    staff: Array,
    tables: Array,
    expenseCategories: Array,
    register: Object,
});

const http = axios.create({ headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" } });
const taka = (value) => "৳" + Number(value || 0).toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const errorText = (error) =>
    Object.values(error?.response?.data?.errors || {})[0]?.[0] || error?.response?.data?.message || "Something went wrong. Please try again.";
const toast = (icon, title) =>
    Swal.fire({ toast: true, position: "top-end", icon, title, showConfirmButton: false, timer: 2600, timerProgressBar: true });
const printUrl = (url) => url + (url.includes("?") ? "&" : "?") + "print=1";
// Print pages open in a normal full-size tab so the page uses the full width.
const openPrint = (url) => window.open(printUrl(url), "_blank");

/* ---------- Clock & register ---------- */
const now = ref(new Date());
const clock = computed(() =>
    new Intl.DateTimeFormat("en-GB", { day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit", hour12: false }).format(now.value).replace(",", ""),
);
const register = ref(props.register);
const openingCash = ref("");
const busy = ref(false);

async function openRegister() {
    busy.value = true;
    try {
        register.value = (await http.post("/admin/pos/register/open", { opening_cash: openingCash.value || 0 })).data.register;
        toast("success", "Register opened. Happy selling!");
        nextTick(() => searchInput.value?.focus());
    } catch (error) {
        toast("error", errorText(error));
    } finally {
        busy.value = false;
    }
}

/* ---------- Cart (kept in this browser so a refresh does not lose it) ---------- */
const STORAGE_KEY = "pos-cart-v1";
const blankSale = () => ({
    customer: { user_id: null, name: "Walk-In Customer", phone: "", email: "", address: "" },
    items: [],
    discount_type: "fixed",
    discount_value: 0,
    table_name: "",
    service_staff_id: "",
    kitchen_order: false,
    note: "",
    hold_id: null,
    hold_reference: "",
});
const restore = () => {
    try {
        return { ...blankSale(), ...JSON.parse(localStorage.getItem(STORAGE_KEY) || "{}") };
    } catch {
        return blankSale();
    }
};
const sale = ref(restore());
watch(sale, (value) => {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(value));
    } catch {}
}, { deep: true });

const lineKey = (item) => `${item.product.id}-${item.variant_id || 0}`;
const itemCount = computed(() => sale.value.items.reduce((sum, item) => sum + Number(item.quantity || 0), 0));
const subtotal = computed(() => sale.value.items.reduce((sum, item) => sum + Number(item.unit_price || 0) * Number(item.quantity || 0), 0));
const discount = computed(() => {
    const value = Number(sale.value.discount_value || 0);
    const amount = sale.value.discount_type === "percent" ? (subtotal.value * Math.min(value, 100)) / 100 : value;
    return Math.min(Math.round(amount * 100) / 100, subtotal.value);
});
const total = computed(() => Math.max(0, Math.round((subtotal.value - discount.value) * 100) / 100));
const stockFor = (item) => (item.variant_id ? item.product.variants.find((v) => v.id === item.variant_id)?.stock ?? 0 : item.product.stock);

function addToCart(product, variant = null) {
    if (product.variants.length && !variant) {
        variantPicker.value = product;
        return;
    }
    const stock = variant ? variant.stock : product.stock;
    const key = `${product.id}-${variant?.id || 0}`;
    const existing = sale.value.items.find((item) => lineKey(item) === key);
    if ((existing?.quantity || 0) + 1 > stock) {
        toast("warning", stock < 1 ? `${product.name} is out of stock.` : `Only ${stock} ${product.name} in stock.`);
        return;
    }
    if (existing) existing.quantity++;
    else
        sale.value.items.unshift({
            product,
            variant_id: variant?.id || null,
            variant_name: variant?.label || null,
            unit_price: variant ? variant.price : product.price,
            quantity: 1,
        });
    lastAdded.value = key;
    setTimeout(() => (lastAdded.value === key ? (lastAdded.value = "") : null), 900);
}
const lastAdded = ref("");
function changeQuantity(item, delta) {
    const next = Number(item.quantity) + delta;
    if (next < 1) return removeItem(item);
    if (next > stockFor(item)) return toast("warning", `Only ${stockFor(item)} in stock.`);
    item.quantity = next;
}
function fixQuantity(item) {
    const value = Math.floor(Number(item.quantity));
    item.quantity = Math.min(Math.max(1, Number.isFinite(value) ? value : 1), Math.max(1, stockFor(item)));
}
function removeItem(item) {
    sale.value.items = sale.value.items.filter((line) => line !== item);
}
const cartPayload = () => ({
    customer: { ...sale.value.customer, email: sale.value.customer.email || null },
    items: sale.value.items.map((item) => ({ product_id: item.product.id, variant_id: item.variant_id, quantity: Number(item.quantity), unit_price: Number(item.unit_price) })),
    discount_type: sale.value.discount_type,
    discount_value: Number(sale.value.discount_value || 0),
    table_name: null,
    service_staff_id: sale.value.service_staff_id || null,
    kitchen_order: false,
    note: sale.value.note || null,
});

async function cancelSale() {
    if (!sale.value.items.length && !sale.value.hold_id) return resetSale();
    const answer = await Swal.fire({
        title: "Cancel this sale?",
        text: "All items in the cart will be removed.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, clear cart",
        cancelButtonText: "Keep it",
        confirmButtonColor: "#dc2626",
    });
    if (answer.isConfirmed) resetSale();
}
function resetSale() {
    sale.value = blankSale();
    customerSearch.value = "";
    nextTick(() => searchInput.value?.focus());
}

/* ---------- Product search & barcode ---------- */
const searchInput = ref(null);
const search = ref("");
const suggestions = ref([]);
const showSuggestions = ref(false);
let searchTimer;
watch(search, (value) => {
    clearTimeout(searchTimer);
    if (!value.trim()) {
        suggestions.value = [];
        return;
    }
    searchTimer = setTimeout(async () => {
        const { data } = await http.get("/admin/pos/products", { params: { search: value.trim() } });
        suggestions.value = data.data.slice(0, 8);
        showSuggestions.value = true;
    }, 220);
});
async function submitSearch() {
    const term = search.value.trim();
    if (!term) return;
    // A scanner types the SKU and presses Enter: add the exact match straight away.
    const { data } = await http.get("/admin/pos/products", { params: { code: term } });
    if (data.product) {
        addToCart(data.product);
        search.value = "";
        showSuggestions.value = false;
        return;
    }
    if (suggestions.value.length === 1) return pickSuggestion(suggestions.value[0]);
    if (!suggestions.value.length) toast("info", `No product found for "${term}".`);
}
function hideSuggestionsSoon() {
    setTimeout(() => (showSuggestions.value = false), 150);
}
function pickSuggestion(product) {
    addToCart(product);
    search.value = "";
    showSuggestions.value = false;
    searchInput.value?.focus();
}

/* ---------- Product grid ---------- */
const filterTab = ref("");
const filter = ref({ category_id: null, brand_id: null, featured: false });
const products = ref([]);
const page = ref(1);
const lastPage = ref(1);
const loadingProducts = ref(false);
async function loadProducts(reset = true) {
    loadingProducts.value = true;
    try {
        const { data } = await http.get("/admin/pos/products", {
            params: { page: reset ? 1 : page.value + 1, category_id: filter.value.category_id || undefined, brand_id: filter.value.brand_id || undefined, featured: filter.value.featured ? 1 : undefined },
        });
        products.value = reset ? data.data : [...products.value, ...data.data];
        page.value = data.current_page;
        lastPage.value = data.last_page;
    } finally {
        loadingProducts.value = false;
    }
}
function toggleTab(tab) {
    if (tab === "featured") {
        filter.value = { category_id: null, brand_id: null, featured: !filter.value.featured };
        filterTab.value = "";
        return loadProducts();
    }
    filterTab.value = filterTab.value === tab ? "" : tab;
}
function chooseFilter(key, id) {
    filter.value = { category_id: null, brand_id: null, featured: false, [key]: filter.value[key] === id ? null : id };
    filterTab.value = "";
    loadProducts();
}
const activeFilterName = computed(() =>
    filter.value.category_id
        ? props.categories.find((c) => c.id === filter.value.category_id)?.name
        : filter.value.brand_id
          ? props.brands.find((b) => b.id === filter.value.brand_id)?.name
          : filter.value.featured
            ? "Featured products"
            : "",
);
function onGridScroll(event) {
    const el = event.target;
    if (!loadingProducts.value && page.value < lastPage.value && el.scrollTop + el.clientHeight > el.scrollHeight - 200) loadProducts(false);
}

/* ---------- Customers ---------- */
const customerSearch = ref("");
const customerResults = ref([]);
const customerOpen = ref(false);
let customerTimer;
watch(customerSearch, (value) => {
    clearTimeout(customerTimer);
    customerTimer = setTimeout(async () => {
        customerResults.value = (await http.get("/admin/pos/customers", { params: { q: value.trim() || undefined } })).data;
    }, 200);
});
function openCustomerList() {
    customerOpen.value = true;
    if (!customerResults.value.length) customerSearch.value = customerSearch.value || " ";
}
function chooseCustomer(customer) {
    sale.value.customer = { user_id: customer.user_id, name: customer.name, phone: customer.phone || "", email: customer.email || "", address: customer.address || "" };
    customerOpen.value = false;
    customerSearch.value = "";
}
function walkIn() {
    sale.value.customer = blankSale().customer;
    customerOpen.value = false;
}
const newCustomer = ref(null);
function startNewCustomer() {
    customerOpen.value = false;
    newCustomer.value = { name: customerSearch.value.trim(), phone: "", email: "", address: "" };
}
function saveNewCustomer() {
    if (!newCustomer.value.name.trim()) return toast("warning", "Enter the customer's name.");
    if (newCustomer.value.phone && !/^[0-9+\-\s]{8,20}$/.test(newCustomer.value.phone)) return toast("warning", "Enter a valid phone number.");
    sale.value.customer = { user_id: null, ...newCustomer.value };
    newCustomer.value = null;
    toast("success", "Customer added to this sale.");
}

/* ---------- Modals ---------- */
const variantPicker = ref(null);
const discountOpen = ref(false);
const discountDraft = ref({ type: "fixed", value: 0 });
function openDiscount() {
    discountDraft.value = { type: sale.value.discount_type, value: sale.value.discount_value };
    discountOpen.value = true;
}
function applyDiscount() {
    const value = Number(discountDraft.value.value || 0);
    if (value < 0 || (discountDraft.value.type === "percent" && value > 100)) return toast("warning", "Enter a valid discount.");
    if (discountDraft.value.type === "fixed" && value > subtotal.value) return toast("warning", "The discount cannot be more than the subtotal.");
    sale.value.discount_type = discountDraft.value.type;
    sale.value.discount_value = value;
    discountOpen.value = false;
}

/* Cash payment */
const payOpen = ref(false);
const tendered = ref("");
const change = computed(() => Math.max(0, Number(tendered.value || 0) - total.value));
const quickCash = computed(() => {
    const amounts = [total.value];
    for (const note of [100, 500, 1000]) amounts.push(Math.ceil(total.value / note) * note);
    return [...new Set(amounts.filter((amount) => amount >= total.value))].slice(0, 4);
});
// One click on "Cash" finishes the sale for the exact total and goes straight to the receipt print.
async function startPayment() {
    if (busy.value || !guardCart()) return;
    // Open the print tab inside the click itself so the browser doesn't block it.
    const printWindow = window.open("", "_blank");
    if (printWindow) printWindow.document.write("<p style='font:16px Arial;padding:24px'>Preparing receipt…</p>");
    busy.value = true;
    try {
        const { data } = await http.post("/admin/pos/sales", { ...cartPayload(), cash_tendered: Number(total.value), hold_id: sale.value.hold_id });
        register.value = data.register;
        resetSale();
        loadProducts();
        toast("success", `Sale #${data.order.number} completed`);
        if (printWindow) printWindow.location.href = printUrl(data.receipt_url);
        else openPrint(data.receipt_url);
    } catch (error) {
        printWindow?.close();
        toast("error", errorText(error));
    } finally {
        busy.value = false;
    }
}
const completed = ref(null);
async function finishSale() {
    if (Number(tendered.value || 0) + 0.001 < total.value) return toast("warning", "Cash received is less than the total.");
    busy.value = true;
    try {
        const { data } = await http.post("/admin/pos/sales", { ...cartPayload(), cash_tendered: Number(tendered.value), hold_id: sale.value.hold_id });
        register.value = data.register;
        payOpen.value = false;
        completed.value = data;
        resetSale();
        loadProducts();
    } catch (error) {
        toast("error", errorText(error));
    } finally {
        busy.value = false;
    }
}

/* Draft / quotation / suspend */
const holdNoteOpen = ref(false);
function guardCart() {
    if (!register.value) return false;
    if (!sale.value.items.length) {
        toast("info", "Add products to the cart first.");
        return false;
    }
    return true;
}
async function saveHold(type) {
    if (!guardCart()) return;
    busy.value = true;
    try {
        const url = sale.value.hold_id ? `/admin/pos/holds/${sale.value.hold_id}` : "/admin/pos/holds";
        const { data } = await http[sale.value.hold_id ? "put" : "post"](url, { ...cartPayload(), type });
        holdNoteOpen.value = false;
        toast("success", { draft: "Draft saved", quotation: "Quotation saved", suspended: "Sale suspended" }[type] + ` (${data.hold.reference})`);
        if (data.print_url) openPrint(data.print_url);
        resetSale();
    } catch (error) {
        toast("error", errorText(error));
    } finally {
        busy.value = false;
    }
}

/* Recent transactions, drafts, quotations, suspended */
const recentOpen = ref(false);
const recentType = ref("sales");
const recentRows = ref([]);
const recentLoading = ref(false);
async function openRecent(type = "sales") {
    recentOpen.value = true;
    recentType.value = type;
    recentLoading.value = true;
    try {
        recentRows.value = (await http.get("/admin/pos/transactions", { params: { type } })).data;
    } finally {
        recentLoading.value = false;
    }
}
async function loadHold(row) {
    if (sale.value.items.length) {
        const answer = await Swal.fire({ title: "Replace the current cart?", text: "Items in the cart now will be removed.", icon: "question", showCancelButton: true, confirmButtonText: "Yes, open it", confirmButtonColor: "#059669" });
        if (!answer.isConfirmed) return;
    }
    try {
        const { data } = await http.get(`/admin/pos/holds/${row.id}`);
        sale.value = {
            ...blankSale(),
            customer: { ...blankSale().customer, ...data.hold.customer },
            items: data.items,
            discount_type: data.hold.discount_type,
            discount_value: data.hold.discount_value,
            table_name: data.hold.table_name || "",
            service_staff_id: data.hold.service_staff_id || "",
            kitchen_order: data.hold.kitchen_order,
            note: data.hold.note || "",
            hold_id: data.hold.id,
            hold_reference: data.hold.reference,
        };
        recentOpen.value = false;
        if (data.skipped) toast("warning", `${data.skipped} item(s) are no longer available and were left out.`);
    } catch (error) {
        toast("error", errorText(error));
    }
}
async function deleteHold(row) {
    const answer = await Swal.fire({ title: `Delete ${row.reference}?`, icon: "warning", showCancelButton: true, confirmButtonText: "Delete", confirmButtonColor: "#dc2626" });
    if (!answer.isConfirmed) return;
    await http.delete(`/admin/pos/holds/${row.id}`);
    if (sale.value.hold_id === row.id) sale.value.hold_id = null;
    openRecent(recentType.value);
}
async function returnSale(row) {
    const answer = await Swal.fire({
        title: `Return sale ${row.reference}?`,
        text: `${taka(row.total)} will be refunded from the drawer and the items go back to stock.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, return & refund",
        confirmButtonColor: "#dc2626",
    });
    if (!answer.isConfirmed) return;
    try {
        register.value = (await http.post(`/admin/pos/sales/${row.id}/return`)).data.register;
        toast("success", "Sale returned and refunded.");
        openRecent("sales");
        loadProducts();
    } catch (error) {
        toast("error", errorText(error));
    }
}

/* Register details, close register, expenses */
const registerOpen = ref(false);
const registerExpenses = ref([]);
async function showRegister() {
    const { data } = await http.get("/admin/pos/register");
    register.value = data.register;
    registerExpenses.value = data.expenses;
    registerOpen.value = true;
}
const closeOpen = ref(false);
const closeForm = ref({ counted_cash: "", closing_note: "" });
const closedReport = ref(null);
async function startClose() {
    const { data } = await http.get("/admin/pos/register");
    register.value = data.register;
    closeForm.value = { counted_cash: data.register.expected_cash, closing_note: "" };
    closeOpen.value = true;
}
async function closeRegister() {
    if (sale.value.items.length) return toast("warning", "Finish or suspend the current sale before closing.");
    busy.value = true;
    try {
        const { data } = await http.post("/admin/pos/register/close", closeForm.value);
        closedReport.value = data.register;
        closeOpen.value = false;
        register.value = null;
    } catch (error) {
        toast("error", errorText(error));
    } finally {
        busy.value = false;
    }
}
const expenseOpen = ref(false);
const expense = ref({ category: props.expenseCategories[0], amount: "", note: "" });
async function saveExpense() {
    busy.value = true;
    try {
        register.value = (await http.post("/admin/pos/expenses", expense.value)).data.register;
        expenseOpen.value = false;
        expense.value = { category: props.expenseCategories[0], amount: "", note: "" };
        toast("success", "Expense recorded from the drawer.");
    } catch (error) {
        toast("error", errorText(error));
    } finally {
        busy.value = false;
    }
}

/* Calculator & fullscreen */
const calculatorOpen = ref(false);
const fullscreen = ref(false);
function toggleFullscreen() {
    if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
    else document.exitFullscreen?.();
}
const syncFullscreen = () => (fullscreen.value = !!document.fullscreenElement);

/* Keyboard shortcuts */
const anyModal = computed(() => variantPicker.value || discountOpen.value || payOpen.value || recentOpen.value || registerOpen.value || closeOpen.value || expenseOpen.value || calculatorOpen.value || newCustomer.value || holdNoteOpen.value || completed.value || closedReport.value);
function onKey(event) {
    if (!register.value) return;
    if (event.key === "F2") { event.preventDefault(); searchInput.value?.focus(); }
    else if (event.key === "F4" && !anyModal.value) { event.preventDefault(); startPayment(); }
    else if (event.key === "F8" && !anyModal.value) { event.preventDefault(); if (guardCart()) holdNoteOpen.value = true; }
    else if (event.key === "F9" && !anyModal.value) { event.preventDefault(); openRecent("sales"); }
}

let clockTimer;
onMounted(() => {
    clockTimer = setInterval(() => (now.value = new Date()), 1000 * 15);
    document.addEventListener("keydown", onKey);
    document.addEventListener("fullscreenchange", syncFullscreen);
    loadProducts();
    if (register.value) nextTick(() => searchInput.value?.focus());
});
onBeforeUnmount(() => {
    clearInterval(clockTimer);
    document.removeEventListener("keydown", onKey);
    document.removeEventListener("fullscreenchange", syncFullscreen);
});
const shortTime = (value) => (value ? new Intl.DateTimeFormat("en-GB", { hour: "2-digit", minute: "2-digit", day: "numeric", month: "short" }).format(new Date(value)) : "");
</script>

<template>
    <Head title="POS" />
    <div class="pos">
        <!-- Top bar -->
        <header class="pos-top">
            <div class="pos-location">
                <span class="label">Location:</span>
                <span>{{ store.name }}</span>
                <span class="pos-clock"><Clock :size="15" />{{ clock }}</span>
            </div>
            <div class="pos-tools">
                <Link href="/admin/dashboard" class="tool" title="Back to dashboard"><ChevronLeft :size="19" /></Link>
                <span class="divider"></span>
                <button type="button" class="tool danger" title="Sell return" :disabled="!register" @click="openRecent('sales')"><Undo2 :size="19" /></button>
                <button type="button" class="tool" title="Suspended sales" :disabled="!register" @click="openRecent('suspended')"><Pause :size="19" /></button>
                <span class="divider"></span>
                <button type="button" class="tool success" title="Register details" :disabled="!register" @click="showRegister"><Briefcase :size="19" /></button>
                <button type="button" class="tool danger" title="Close register" :disabled="!register" @click="startClose"><XCircle :size="19" /></button>
                <span class="divider"></span>
                <button type="button" class="tool info" title="Add customer" :disabled="!register" @click="startNewCustomer"><UserPlus :size="19" /></button>
                <span class="divider"></span>
                <button type="button" class="tool success" title="Calculator" @click="calculatorOpen = true"><Calculator :size="19" /></button>
                <button type="button" class="tool info" :title="fullscreen ? 'Exit full screen' : 'Full screen'" @click="toggleFullscreen">
                    <Minimize v-if="fullscreen" :size="19" /><Maximize v-else :size="19" />
                </button>
                <button type="button" class="expense-button" :disabled="!register" @click="expenseOpen = true"><MinusCircle :size="18" />Add Expense</button>
            </div>
        </header>

        <div class="pos-body">
            <!-- Left: customer, search and cart -->
            <section class="pos-left">
                <div class="pos-controls">
                    <div class="control-row">
                        <div class="input-group customer-group">
                            <span class="addon"><User :size="17" /></span>
                            <button type="button" class="customer-trigger" @click="customerOpen ? (customerOpen = false) : openCustomerList()">
                                <span>{{ sale.customer.name }}<small v-if="sale.customer.phone">{{ sale.customer.phone }}</small></span>
                                <span class="caret">▾</span>
                            </button>
                            <button type="button" class="addon action" title="Add new customer" @click="startNewCustomer"><PlusCircle :size="20" /></button>
                            <div v-if="customerOpen" class="dropdown customer-dropdown">
                                <label class="dropdown-search"><Search :size="15" /><input v-model="customerSearch" placeholder="Search name, phone or email" autofocus /></label>
                                <button type="button" class="dropdown-item" @click="walkIn"><User :size="15" />Walk-In Customer</button>
                                <button v-for="customer in customerResults" :key="(customer.user_id || 'g') + customer.phone + customer.name" type="button" class="dropdown-item" @click="chooseCustomer(customer)">
                                    <span><b>{{ customer.name }}</b><small>{{ customer.phone || customer.email }}</small></span><em>{{ customer.type }}</em>
                                </button>
                                <button type="button" class="dropdown-item add" @click="startNewCustomer"><PlusCircle :size="15" />Add "{{ customerSearch.trim() || "new customer" }}"</button>
                            </div>
                        </div>
                        <div class="input-group search-group">
                            <span class="addon"><ScanSearch :size="18" /></span>
                            <input
                                ref="searchInput"
                                v-model="search"
                                class="product-search"
                                placeholder="Enter product name / SKU / scan bar code  (F2)"
                                :disabled="!register"
                                @keydown.enter.prevent="submitSearch"
                                @keydown.esc="showSuggestions = false"
                                @focus="showSuggestions = !!suggestions.length"
                                @blur="hideSuggestionsSoon"
                            />
                            <a href="/admin/products/create" target="_blank" class="addon action" title="Add new product"><PlusCircle :size="20" /></a>
                            <div v-if="showSuggestions && suggestions.length" class="dropdown suggestion-dropdown">
                                <button v-for="product in suggestions" :key="product.id" type="button" class="dropdown-item product-suggestion" :disabled="product.stock < 1" @mousedown.prevent="pickSuggestion(product)">
                                    <img v-if="product.image" :src="product.image" alt="" />
                                    <span><b>{{ product.name }}</b><small>{{ product.sku }} · {{ product.stock }} in stock</small></span>
                                    <strong>{{ taka(product.price) }}</strong>
                                </button>
                            </div>
                        </div>
                    </div>
                    <!-- Table and kitchen order are hidden: this shop does not use them. -->
                    <div class="control-row">
                        <div class="input-group">
                            <span class="addon"><UserCheck :size="17" /></span>
                            <select v-model="sale.service_staff_id" aria-label="Select service staff">
                                <option value="">Select service staff</option>
                                <option v-for="member in staff" :key="member.id" :value="member.id">{{ member.name }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div v-if="sale.hold_reference" class="hold-banner">
                    <FilePen :size="16" />Editing {{ sale.hold_reference }}
                    <button type="button" @click="sale.hold_id = null; sale.hold_reference = ''">Save as new</button>
                </div>

                <div class="cart">
                    <div v-if="!sale.items.length" class="cart-empty">
                        <span><ShoppingCart :size="34" /></span>
                        <h3>Your cart is empty</h3>
                        <p>Scan a barcode, tap a product tile, or type to search.</p>
                    </div>
                    <table v-else class="cart-table">
                        <thead>
                            <tr><th>Product</th><th class="center">Quantity</th><th class="num">Unit price</th><th class="num">Subtotal</th><th></th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in sale.items" :key="lineKey(item)" :class="{ flash: lastAdded === lineKey(item) }">
                                <td>
                                    <div class="cart-product">
                                        <img v-if="item.product.image" :src="item.product.image" alt="" />
                                        <div>
                                            <b>{{ item.product.name }}</b>
                                            <small>{{ item.variant_name ? item.variant_name + " · " : "" }}{{ item.product.sku }} · {{ stockFor(item) }} in stock</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="qty">
                                        <button type="button" aria-label="Decrease" @click="changeQuantity(item, -1)"><Minus :size="14" /></button>
                                        <input v-model.number="item.quantity" type="number" min="1" :max="stockFor(item)" aria-label="Quantity" @change="fixQuantity(item)" />
                                        <button type="button" aria-label="Increase" @click="changeQuantity(item, 1)"><Plus :size="14" /></button>
                                    </div>
                                </td>
                                <td class="num"><input v-model.number="item.unit_price" class="price-input" type="number" min="0" step="0.01" aria-label="Unit price" /></td>
                                <td class="num"><b>{{ taka(item.unit_price * item.quantity) }}</b></td>
                                <td><button type="button" class="remove" :aria-label="'Remove ' + item.product.name" @click="removeItem(item)"><X :size="16" /></button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="cart-summary">
                    <div><span>Items</span><b>{{ itemCount }}</b></div>
                    <div><span>Subtotal</span><b>{{ taka(subtotal) }}</b></div>
                    <button type="button" class="summary-discount" :disabled="!sale.items.length" @click="openDiscount">
                        <span><PercentCircle :size="15" />Discount{{ sale.discount_type === "percent" && sale.discount_value ? ` (${sale.discount_value}%)` : "" }}</span><b>−{{ taka(discount) }}</b>
                    </button>
                    <div class="summary-total"><span>Total payable</span><b>{{ taka(total) }}</b></div>
                </div>
            </section>

            <!-- Right: product browser -->
            <section class="pos-right">
                <div class="filter-tabs">
                    <button type="button" :class="{ active: filterTab === 'category' || filter.category_id }" @click="toggleTab('category')"><LayoutGrid :size="18" />Category<span>{{ categories.length }}</span></button>
                    <button type="button" :class="{ active: filterTab === 'brand' || filter.brand_id }" @click="toggleTab('brand')"><Tag :size="18" />Brands<span>{{ brands.length }}</span></button>
                    <button type="button" :class="{ active: filter.featured }" @click="toggleTab('featured')"><Star :size="18" />Featured Products</button>
                </div>
                <div v-if="filterTab" class="filter-chips">
                    <template v-if="filterTab === 'category'">
                        <button v-for="category in categories" :key="category.id" type="button" :class="{ active: filter.category_id === category.id }" @click="chooseFilter('category_id', category.id)">
                            <img v-if="category.image" :src="category.image" alt="" />{{ category.name }}<small>{{ category.products_count }}</small>
                        </button>
                    </template>
                    <template v-else>
                        <button v-for="brand in brands" :key="brand.id" type="button" :class="{ active: filter.brand_id === brand.id }" @click="chooseFilter('brand_id', brand.id)">
                            {{ brand.name }}<small>{{ brand.products_count }}</small>
                        </button>
                    </template>
                </div>
                <div v-if="activeFilterName" class="active-filter">
                    Showing: <b>{{ activeFilterName }}</b>
                    <button type="button" @click="filter = { category_id: null, brand_id: null, featured: false }; loadProducts()"><X :size="14" />Clear</button>
                </div>
                <div class="product-grid" @scroll="onGridScroll">
                    <button
                        v-for="product in products"
                        :key="product.id"
                        type="button"
                        class="product-tile"
                        :class="{ out: product.stock < 1 }"
                        :disabled="product.stock < 1 || !register"
                        @click="addToCart(product)"
                    >
                        <span class="tile-image"><img v-if="product.image" :src="product.image" :alt="product.name" loading="lazy" /></span>
                        <b>{{ product.name }}</b>
                        <small>({{ product.sku }})</small>
                        <strong>{{ taka(product.price) }}</strong>
                        <em>{{ product.stock < 1 ? "Out of stock" : product.stock + " " + product.unit + " in stock" }}</em>
                        <i v-if="product.variants.length" class="tile-badge">{{ product.variants.length }} options</i>
                    </button>
                    <p v-if="!products.length && !loadingProducts" class="grid-empty">No products found.</p>
                    <p v-if="loadingProducts" class="grid-empty">Loading…</p>
                </div>
            </section>
        </div>

        <!-- Bottom bar -->
        <footer class="pos-bottom">
            <button type="button" class="cancel-button" @click="cancelSale"><XCircle :size="18" />Cancel</button>
            <span class="divider"></span>
            <button type="button" class="bottom-action" :disabled="!register" @click="saveHold('draft')"><FilePen :size="20" class="blue" />Draft</button>
            <button type="button" class="bottom-action" :disabled="!register" @click="saveHold('quotation')"><FileText :size="20" class="amber" />Quotation</button>
            <button type="button" class="bottom-action" :disabled="!register" @click="guardCart() && (holdNoteOpen = true)"><CirclePause :size="20" class="red" />Suspend</button>
            <button type="button" class="cash-button" :disabled="busy || !register || !sale.items.length" @click="startPayment">
                <Banknote :size="22" />Cash <span>{{ taka(total) }}</span>
            </button>
            <div class="bottom-total"><small>Total payable</small><b>{{ taka(total) }}</b></div>
            <button type="button" class="recent-button" :disabled="!register" @click="openRecent('sales')"><History :size="18" />Recent Transactions</button>
        </footer>
        <p class="shortcut-hint">Shortcuts: F2 search · F4 cash · F8 suspend · F9 recent · Esc close</p>

        <!-- Open register -->
        <PosModal v-if="!register && !closedReport" title="Open cash register" :closable="false">
            <p class="modal-copy">Count the cash in the drawer before you start selling. Every sale, refund and expense is recorded against this register.</p>
            <label class="modal-field">Opening cash in drawer (৳)<input v-model="openingCash" type="number" min="0" step="0.01" placeholder="0.00" autofocus @keydown.enter="openRegister" /></label>
            <template #footer>
                <Link href="/admin/dashboard" class="modal-button secondary">Back to dashboard</Link>
                <button type="button" class="modal-button primary" :disabled="busy" @click="openRegister">{{ busy ? "Opening…" : "Open register" }}</button>
            </template>
        </PosModal>

        <!-- Register closed report -->
        <PosModal v-if="closedReport" title="Register closed" :closable="false">
            <div class="report">
                <div><span>Opening cash</span><b>{{ taka(closedReport.opening_cash) }}</b></div>
                <div><span>Cash sales ({{ closedReport.sales_count }})</span><b>+{{ taka(closedReport.sales) }}</b></div>
                <div><span>Refunds ({{ closedReport.refunds_count }})</span><b>−{{ taka(closedReport.refunds) }}</b></div>
                <div><span>Expenses ({{ closedReport.expenses_count }})</span><b>−{{ taka(closedReport.expenses) }}</b></div>
                <div class="strong"><span>Expected in drawer</span><b>{{ taka(closedReport.expected_cash) }}</b></div>
                <div><span>Counted</span><b>{{ taka(closedReport.counted_cash) }}</b></div>
                <div class="strong" :class="closedReport.difference < 0 ? 'short' : 'ok'"><span>{{ closedReport.difference < 0 ? "Short" : closedReport.difference > 0 ? "Over" : "Balanced" }}</span><b>{{ taka(Math.abs(closedReport.difference)) }}</b></div>
            </div>
            <template #footer>
                <Link href="/admin/dashboard" class="modal-button secondary">Dashboard</Link>
                <button type="button" class="modal-button primary" @click="closedReport = null">Open a new register</button>
            </template>
        </PosModal>

        <!-- Variant picker -->
        <PosModal v-if="variantPicker" :title="'Choose option · ' + variantPicker.name" @close="variantPicker = null">
            <div class="variant-list">
                <button v-for="variant in variantPicker.variants" :key="variant.id" type="button" :disabled="variant.stock < 1" @click="addToCart(variantPicker, variant); variantPicker = null">
                    <b>{{ variant.label }}</b><span>{{ taka(variant.price) }}</span><small>{{ variant.stock < 1 ? "Out of stock" : variant.stock + " in stock" }}</small>
                </button>
            </div>
        </PosModal>

        <!-- New customer -->
        <PosModal v-if="newCustomer" title="Add customer" @close="newCustomer = null">
            <label class="modal-field">Name *<input v-model="newCustomer.name" maxlength="160" autofocus /></label>
            <label class="modal-field">Phone<input v-model="newCustomer.phone" type="tel" maxlength="20" placeholder="01XXXXXXXXX" /></label>
            <label class="modal-field">Email<input v-model="newCustomer.email" type="email" maxlength="255" /></label>
            <label class="modal-field">Address<input v-model="newCustomer.address" maxlength="500" /></label>
            <p class="modal-copy small">The customer is saved with this sale and can be found again by name or phone.</p>
            <template #footer>
                <button type="button" class="modal-button secondary" @click="newCustomer = null">Cancel</button>
                <button type="button" class="modal-button primary" @click="saveNewCustomer">Use customer</button>
            </template>
        </PosModal>

        <!-- Discount -->
        <PosModal v-if="discountOpen" title="Discount" @close="discountOpen = false">
            <div class="segmented">
                <button type="button" :class="{ active: discountDraft.type === 'fixed' }" @click="discountDraft.type = 'fixed'">Fixed (৳)</button>
                <button type="button" :class="{ active: discountDraft.type === 'percent' }" @click="discountDraft.type = 'percent'">Percent (%)</button>
            </div>
            <label class="modal-field">Discount {{ discountDraft.type === "percent" ? "(%)" : "(৳)" }}<input v-model="discountDraft.value" type="number" min="0" step="0.01" autofocus @keydown.enter="applyDiscount" /></label>
            <p class="modal-copy small">Subtotal {{ taka(subtotal) }}</p>
            <template #footer>
                <button type="button" class="modal-button secondary" @click="discountDraft = { type: 'fixed', value: 0 }; applyDiscount()">Remove</button>
                <button type="button" class="modal-button primary" @click="applyDiscount">Apply</button>
            </template>
        </PosModal>

        <!-- Cash payment -->
        <PosModal v-if="payOpen" title="Cash payment" @close="payOpen = false">
            <div class="pay-total"><span>Total payable</span><b>{{ taka(total) }}</b><small>{{ itemCount }} items · {{ sale.customer.name }}</small></div>
            <label class="modal-field">Cash received (৳)<input v-model="tendered" type="number" min="0" step="0.01" autofocus @keydown.enter="finishSale" /></label>
            <div class="quick-cash">
                <button v-for="amount in quickCash" :key="amount" type="button" @click="tendered = amount">{{ taka(amount) }}</button>
            </div>
            <label class="modal-field">Sale note (optional)<input v-model="sale.note" maxlength="500" placeholder="e.g. gift wrap" /></label>
            <div class="pay-change" :class="{ short: Number(tendered || 0) < total }">
                <span>{{ Number(tendered || 0) < total ? "Still due" : "Change to return" }}</span>
                <b>{{ taka(Number(tendered || 0) < total ? total - Number(tendered || 0) : change) }}</b>
            </div>
            <template #footer>
                <button type="button" class="modal-button secondary" @click="payOpen = false">Back</button>
                <button type="button" class="modal-button primary big" :disabled="busy || Number(tendered || 0) < total" @click="finishSale">{{ busy ? "Saving…" : "Finalize sale" }}</button>
            </template>
        </PosModal>

        <!-- Sale completed -->
        <PosModal v-if="completed" title="Sale completed" @close="completed = null">
            <div class="done">
                <span class="done-icon">✓</span>
                <h4>Order #{{ completed.order.number }}</h4>
                <p>Total {{ taka(completed.order.total) }}</p>
                <div class="done-change"><small>Change to return</small><b>{{ taka(completed.order.change_due) }}</b></div>
            </div>
            <template #footer>
                <button v-if="completed.kitchen_url" type="button" class="modal-button secondary" @click="openPrint(completed.kitchen_url)"><Utensils :size="16" />Kitchen ticket</button>
                <button type="button" class="modal-button secondary" @click="openPrint(completed.receipt_url)"><Printer :size="16" />Print receipt</button>
                <button type="button" class="modal-button primary" @click="completed = null">New sale</button>
            </template>
        </PosModal>

        <!-- Suspend note -->
        <PosModal v-if="holdNoteOpen" title="Suspend sale" @close="holdNoteOpen = false">
            <p class="modal-copy">The cart is saved so you can serve another customer and finish this sale later from Suspended sales.</p>
            <label class="modal-field">Note (optional)<input v-model="sale.note" maxlength="500" placeholder="e.g. customer will come back at 5 pm" autofocus @keydown.enter="saveHold('suspended')" /></label>
            <template #footer>
                <button type="button" class="modal-button secondary" @click="holdNoteOpen = false">Cancel</button>
                <button type="button" class="modal-button primary" :disabled="busy" @click="saveHold('suspended')">Suspend</button>
            </template>
        </PosModal>

        <!-- Recent transactions -->
        <PosModal v-if="recentOpen" title="Recent transactions" wide @close="recentOpen = false">
            <div class="recent-tabs">
                <button v-for="[label, type] in [['Sales today', 'sales'], ['Drafts', 'draft'], ['Quotations', 'quotation'], ['Suspended', 'suspended']]" :key="type" type="button" :class="{ active: recentType === type }" @click="openRecent(type)">{{ label }}</button>
            </div>
            <p v-if="recentLoading" class="modal-copy">Loading…</p>
            <p v-else-if="!recentRows.length" class="modal-copy">Nothing here yet.</p>
            <table v-else class="recent-table">
                <thead><tr><th>Ref</th><th>Customer</th><th class="num">Items</th><th class="num">Total</th><th>Time</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="row in recentRows" :key="row.id">
                        <td><b>{{ row.reference }}</b><small v-if="row.status === 'cancelled'" class="returned">Returned</small></td>
                        <td>{{ row.customer }}<small v-if="row.note">{{ row.note }}</small></td>
                        <td class="num">{{ row.items }}</td>
                        <td class="num">{{ taka(row.total) }}</td>
                        <td>{{ shortTime(row.created_at) }}<small>{{ row.by }}</small></td>
                        <td>
                            <div class="row-actions">
                                <template v-if="recentType === 'sales'">
                                    <button type="button" title="Print receipt" @click="openPrint(`/admin/pos/sales/${row.id}/receipt`)"><Printer :size="16" /></button>
                                    <button v-if="row.status !== 'cancelled'" type="button" class="danger" title="Return & refund" @click="returnSale(row)"><Undo2 :size="16" /></button>
                                </template>
                                <template v-else>
                                    <button type="button" class="primary" @click="loadHold(row)">Open</button>
                                    <button type="button" title="Print" @click="openPrint(`/admin/pos/holds/${row.id}/print`)"><Printer :size="16" /></button>
                                    <button type="button" class="danger" title="Delete" @click="deleteHold(row)"><Trash2 :size="16" /></button>
                                </template>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </PosModal>

        <!-- Register details -->
        <PosModal v-if="registerOpen && register" title="Register details" @close="registerOpen = false">
            <p class="modal-copy small">Opened {{ shortTime(register.opened_at) }} by {{ register.opened_by }}</p>
            <div class="report">
                <div><span>Opening cash</span><b>{{ taka(register.opening_cash) }}</b></div>
                <div><span>Cash sales ({{ register.sales_count }})</span><b>+{{ taka(register.sales) }}</b></div>
                <div><span>Refunds ({{ register.refunds_count }})</span><b>−{{ taka(register.refunds) }}</b></div>
                <div><span>Expenses ({{ register.expenses_count }})</span><b>−{{ taka(register.expenses) }}</b></div>
                <div class="strong"><span>Cash in drawer</span><b>{{ taka(register.expected_cash) }}</b></div>
            </div>
            <h4 v-if="registerExpenses.length" class="modal-subtitle">Expenses</h4>
            <div v-for="item in registerExpenses" :key="item.id" class="expense-row"><span>{{ item.category }}<small>{{ item.note }}</small></span><b>{{ taka(item.amount) }}</b></div>
            <template #footer>
                <button type="button" class="modal-button secondary" @click="registerOpen = false">Close</button>
                <button type="button" class="modal-button danger" @click="registerOpen = false; startClose()">Close register</button>
            </template>
        </PosModal>

        <!-- Close register -->
        <PosModal v-if="closeOpen && register" title="Close register" @close="closeOpen = false">
            <div class="report">
                <div><span>Opening cash</span><b>{{ taka(register.opening_cash) }}</b></div>
                <div><span>Cash sales</span><b>+{{ taka(register.sales) }}</b></div>
                <div><span>Refunds</span><b>−{{ taka(register.refunds) }}</b></div>
                <div><span>Expenses</span><b>−{{ taka(register.expenses) }}</b></div>
                <div class="strong"><span>Expected in drawer</span><b>{{ taka(register.expected_cash) }}</b></div>
            </div>
            <label class="modal-field">Cash counted (৳)<input v-model="closeForm.counted_cash" type="number" min="0" step="0.01" /></label>
            <p class="modal-copy small" :class="{ warn: Number(closeForm.counted_cash || 0) !== register.expected_cash }">
                Difference: {{ taka(Number(closeForm.counted_cash || 0) - register.expected_cash) }}
            </p>
            <label class="modal-field">Note (optional)<input v-model="closeForm.closing_note" maxlength="500" /></label>
            <template #footer>
                <button type="button" class="modal-button secondary" @click="closeOpen = false">Cancel</button>
                <button type="button" class="modal-button danger" :disabled="busy" @click="closeRegister">Close register</button>
            </template>
        </PosModal>

        <!-- Expense -->
        <PosModal v-if="expenseOpen" title="Add expense" @close="expenseOpen = false">
            <p class="modal-copy small">Paid from the cash drawer. Cash in drawer: {{ taka(register?.expected_cash) }}</p>
            <label class="modal-field">Category<select v-model="expense.category"><option v-for="category in expenseCategories" :key="category">{{ category }}</option></select></label>
            <label class="modal-field">Amount (৳)<input v-model="expense.amount" type="number" min="1" step="0.01" autofocus /></label>
            <label class="modal-field">Note<input v-model="expense.note" maxlength="500" placeholder="What was it for?" /></label>
            <template #footer>
                <button type="button" class="modal-button secondary" @click="expenseOpen = false">Cancel</button>
                <button type="button" class="modal-button primary" :disabled="busy" @click="saveExpense">Save expense</button>
            </template>
        </PosModal>

        <!-- Calculator -->
        <PosModal v-if="calculatorOpen" title="Calculator" @close="calculatorOpen = false"><PosCalculator /></PosModal>
    </div>
</template>

<style scoped>
.pos { display: flex; height: 100vh; flex-direction: column; overflow: hidden; background: #eef2f6; color: #0f172a; font-family: Figtree, "Hind Siliguri", system-ui, sans-serif; }
button { font: inherit; }
.divider { width: 1px; height: 26px; background: #e2e8f0; }

/* top bar */
.pos-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 8px 8px 0; padding: 8px 12px; border-radius: 14px; background: #fff; box-shadow: 0 1px 3px #0f172a12; }
.pos-location { display: flex; align-items: center; gap: 12px; font-size: 16px; }
.pos-location .label { font-weight: 700; }
.pos-clock { display: inline-flex; align-items: center; gap: 8px; margin-left: 12px; border-radius: 10px; background: #059669; padding: 9px 14px; color: #fff; font-size: 14px; font-weight: 600; font-variant-numeric: tabular-nums; }
.pos-tools { display: flex; align-items: center; gap: 8px; }
.tool { display: grid; width: 44px; height: 42px; place-items: center; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; color: #0284c7; cursor: pointer; transition: all .15s; }
.tool:hover:not(:disabled) { border-color: #cbd5e1; background: #f8fafc; transform: translateY(-1px); }
.tool:disabled { cursor: not-allowed; opacity: .4; }
.tool.danger { color: #e11d48; }
.tool.success { color: #059669; }
.tool.info { color: #4f46e5; }
.expense-button { display: inline-flex; align-items: center; gap: 8px; height: 42px; margin-left: 4px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 0 16px; color: #0f172a; font-size: 15px; font-weight: 700; cursor: pointer; }
.expense-button:hover:not(:disabled) { border-color: #fca5a5; color: #dc2626; }
.expense-button:disabled { opacity: .4; cursor: not-allowed; }

/* body */
.pos-body { display: grid; min-height: 0; flex: 1; grid-template-columns: minmax(0, 1.45fr) minmax(360px, 1fr); gap: 8px; padding: 8px; }
.pos-left, .pos-right { display: flex; min-height: 0; flex-direction: column; overflow: hidden; border-radius: 14px; background: #fff; box-shadow: 0 1px 3px #0f172a12; }

.pos-controls { display: grid; gap: 10px; padding: 12px 14px; border-bottom: 1px solid #e2e8f0; }
.control-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr); gap: 12px; align-items: center; }
.input-group { position: relative; display: flex; min-width: 0; height: 42px; border: 1px solid #dbe3ea; border-radius: 10px; background: #fff; }
.input-group:focus-within { border-color: #10b981; box-shadow: 0 0 0 3px #10b98122; }
.addon { display: grid; width: 40px; flex: 0 0 40px; place-items: center; border-right: 1px solid #e2e8f0; color: #334155; }
.addon.action { border-right: 0; border-left: 1px solid #e2e8f0; background: transparent; color: #059669; cursor: pointer; }
.input-group select, .product-search { min-width: 0; flex: 1; border: 0; background: transparent; padding: 0 12px; color: #0f172a; font-size: 14px; outline: none; }
.search-group { border-color: #f59e0b; }
.customer-trigger { display: flex; min-width: 0; flex: 1; align-items: center; justify-content: space-between; gap: 8px; border: 0; background: transparent; padding: 0 12px; color: #0f172a; font-size: 14px; text-align: left; cursor: pointer; }
.customer-trigger > span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.customer-trigger small { margin-left: 6px; color: #64748b; font-size: 12px; }
.caret { color: #64748b; font-size: 12px; }
.kitchen-check { display: inline-flex; align-items: center; gap: 8px; padding: 0 6px; color: #0f172a; font-size: 14px; white-space: nowrap; cursor: pointer; }
.kitchen-check input { width: 20px; height: 20px; accent-color: #059669; }
.kitchen-check svg { color: #0ea5e9; }

.dropdown { position: absolute; top: calc(100% + 6px); left: 0; right: 0; z-index: 30; max-height: 360px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; padding: 6px; box-shadow: 0 18px 40px #0f172a24; }
.dropdown-search { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; border-radius: 8px; background: #f1f5f9; padding: 8px 10px; color: #64748b; }
.dropdown-search input { flex: 1; border: 0; background: transparent; font-size: 13px; outline: none; }
.dropdown-item { display: flex; width: 100%; align-items: center; gap: 10px; border: 0; border-radius: 8px; background: transparent; padding: 8px 10px; color: #0f172a; font-size: 13px; text-align: left; cursor: pointer; }
.dropdown-item:hover:not(:disabled) { background: #ecfdf5; }
.dropdown-item:disabled { opacity: .45; cursor: not-allowed; }
.dropdown-item span { display: grid; min-width: 0; flex: 1; }
.dropdown-item small { color: #64748b; font-size: 11px; }
.dropdown-item em { border-radius: 999px; background: #f1f5f9; padding: 2px 8px; color: #475569; font-size: 10px; font-style: normal; }
.dropdown-item.add { color: #047857; font-weight: 600; }
.product-suggestion img { width: 36px; height: 44px; border-radius: 6px; object-fit: cover; }
.product-suggestion strong { color: #047857; }

.hold-banner { display: flex; align-items: center; gap: 8px; margin: 10px 14px 0; border-radius: 10px; background: #fffbeb; padding: 8px 12px; color: #b45309; font-size: 13px; font-weight: 600; }
.hold-banner button { margin-left: auto; border: 0; background: transparent; color: #047857; font-weight: 600; cursor: pointer; }

.cart { min-height: 0; flex: 1; overflow-y: auto; }
.cart-empty { display: grid; height: 100%; place-content: center; justify-items: center; gap: 6px; padding: 30px; color: #64748b; text-align: center; }
.cart-empty > span { display: grid; width: 80px; height: 80px; place-items: center; margin-bottom: 8px; border-radius: 50%; background: #eef2f6; color: #94a3b8; }
.cart-empty h3 { margin: 0; color: #334155; font-size: 18px; }
.cart-empty p { margin: 0; font-size: 14px; }
.cart-table { width: 100%; border-collapse: collapse; }
.cart-table th { position: sticky; top: 0; z-index: 1; background: #f8fafc; padding: 10px 12px; color: #64748b; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-align: left; text-transform: uppercase; }
.cart-table td { padding: 10px 12px; border-top: 1px solid #f1f5f9; font-size: 13px; vertical-align: middle; }
.cart-table .num { text-align: right; white-space: nowrap; }
.cart-table th.center { text-align: center; }
.cart-table tr.flash td { animation: flash .9s ease; }
@keyframes flash { from { background: #d1fae5; } to { background: transparent; } }
.cart-product { display: flex; align-items: center; gap: 10px; }
.cart-product img { width: 40px; height: 48px; flex: 0 0 40px; border-radius: 6px; object-fit: cover; }
.cart-product div { display: grid; gap: 2px; }
.cart-product small { color: #64748b; font-size: 11px; }
.qty { display: flex; width: 116px; margin: auto; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 8px; }
.qty button { display: grid; width: 32px; place-items: center; border: 0; background: #f8fafc; color: #334155; cursor: pointer; }
.qty button:hover { background: #ecfdf5; color: #047857; }
.qty input { width: 52px; border: 0; text-align: center; font-weight: 600; outline: none; -moz-appearance: textfield; }
.qty input::-webkit-inner-spin-button { -webkit-appearance: none; }
.price-input { width: 96px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 8px; text-align: right; outline: none; }
.price-input:focus { border-color: #10b981; }
.remove { display: grid; width: 30px; height: 30px; place-items: center; border: 0; border-radius: 8px; background: #fef2f2; color: #dc2626; cursor: pointer; }

.cart-summary { display: grid; grid-template-columns: auto auto 1fr auto; gap: 8px; align-items: center; padding: 10px 14px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
.cart-summary > div, .summary-discount { display: grid; gap: 2px; border-radius: 10px; background: #fff; padding: 8px 14px; font-size: 12px; }
.cart-summary span { color: #64748b; }
.cart-summary b { font-size: 15px; font-variant-numeric: tabular-nums; }
.summary-discount { justify-self: start; border: 1px dashed #cbd5e1; text-align: left; cursor: pointer; }
.summary-discount span { display: inline-flex; align-items: center; gap: 5px; }
.summary-discount:disabled { opacity: .5; cursor: not-allowed; }
.summary-total { background: #ecfdf5 !important; }
.summary-total b { color: #047857; font-size: 19px !important; }

/* product browser */
.filter-tabs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding: 12px; }
.filter-tabs button { display: flex; align-items: center; gap: 8px; height: 46px; border: 1px solid #e2e8f0; border-radius: 999px; background: #fff; padding: 0 16px; color: #0f172a; font-size: 15px; font-weight: 600; cursor: pointer; }
.filter-tabs button svg { color: #059669; }
.filter-tabs button:nth-child(2) svg { color: #7c3aed; }
.filter-tabs button:nth-child(3) svg { color: #f59e0b; }
.filter-tabs button span { margin-left: auto; border-radius: 999px; background: #ede9fe; padding: 1px 9px; color: #4f46e5; font-size: 12px; }
.filter-tabs button.active { border-color: #10b981; background: #ecfdf5; }
.filter-chips { display: flex; flex-wrap: wrap; gap: 8px; padding: 0 12px 12px; }
.filter-chips button { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #e2e8f0; border-radius: 999px; background: #fff; padding: 5px 12px 5px 5px; font-size: 13px; cursor: pointer; }
.filter-chips button:not(:has(img)) { padding-left: 12px; }
.filter-chips img { width: 26px; height: 26px; border-radius: 50%; object-fit: cover; }
.filter-chips small { border-radius: 999px; background: #f1f5f9; padding: 0 7px; color: #475569; }
.filter-chips button.active { border-color: #059669; background: #059669; color: #fff; }
.active-filter { display: flex; align-items: center; gap: 6px; padding: 0 14px 8px; color: #64748b; font-size: 13px; }
.active-filter button { display: inline-flex; align-items: center; gap: 3px; margin-left: auto; border: 0; background: transparent; color: #dc2626; font-size: 12px; cursor: pointer; }
.product-grid { display: grid; min-height: 0; flex: 1; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); align-content: start; gap: 10px; overflow-y: auto; padding: 4px 12px 12px; }
.product-tile { position: relative; display: grid; justify-items: center; gap: 2px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; padding: 8px 8px 10px; text-align: center; cursor: pointer; transition: all .15s; }
.product-tile:hover:not(:disabled) { border-color: #10b981; box-shadow: 0 8px 20px #0596691f; transform: translateY(-2px); }
.product-tile.out { opacity: .5; cursor: not-allowed; }
.tile-image { display: block; width: 100%; aspect-ratio: 1; margin-bottom: 4px; overflow: hidden; border-radius: 8px; background: #f1f5f9; }
.tile-image img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
.product-tile b { display: -webkit-box; overflow: hidden; color: #1e293b; font-size: 13px; font-weight: 600; line-height: 1.3; -webkit-box-orient: vertical; -webkit-line-clamp: 2; }
.product-tile small { color: #64748b; font-size: 12px; }
.product-tile strong { color: #047857; font-size: 14px; }
.product-tile em { color: #94a3b8; font-size: 11px; font-style: normal; }
.tile-badge { position: absolute; top: 12px; left: 12px; border-radius: 999px; background: #f59e0b; padding: 1px 7px; color: #fff; font-size: 10px; font-style: normal; font-weight: 700; }
.grid-empty { grid-column: 1 / -1; padding: 30px; color: #64748b; text-align: center; }

/* bottom bar */
.pos-bottom { display: flex; align-items: center; gap: 14px; margin: 0 8px; padding: 8px 12px; border-radius: 14px 14px 0 0; background: #fff; box-shadow: 0 -1px 3px #0f172a12; }
.cancel-button { display: inline-flex; align-items: center; gap: 6px; height: 46px; border: 2px solid #ef4444; border-radius: 10px; background: #fff; padding: 0 30px; color: #dc2626; font-size: 16px; font-weight: 700; cursor: pointer; }
.cancel-button:hover { background: #fef2f2; }
.bottom-action { display: grid; justify-items: center; gap: 2px; border: 0; background: transparent; padding: 2px 6px; color: #334155; font-size: 15px; font-weight: 700; cursor: pointer; }
.bottom-action:hover:not(:disabled) { color: #047857; }
.bottom-action:disabled { opacity: .4; cursor: not-allowed; }
.bottom-action .blue { color: #0ea5e9; }
.bottom-action .amber { color: #f59e0b; }
.bottom-action .red { color: #ef4444; }
.cash-button { display: inline-flex; align-items: center; gap: 10px; height: 48px; margin-left: 10px; border: 0; border-radius: 10px; background: #10b981; padding: 0 30px; color: #fff; font-size: 17px; font-weight: 800; cursor: pointer; box-shadow: 0 8px 18px #10b98140; }
.cash-button span { border-left: 1px solid #ffffff66; padding-left: 10px; font-weight: 700; }
.cash-button:hover:not(:disabled) { background: #059669; }
.cash-button:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; }
.bottom-total { display: grid; margin-left: auto; text-align: right; }
.bottom-total small { color: #64748b; font-size: 12px; }
.bottom-total b { color: #047857; font-size: 22px; font-variant-numeric: tabular-nums; }
.recent-button { display: inline-flex; align-items: center; gap: 8px; height: 46px; border: 0; border-radius: 999px; background: #4f46e5; padding: 0 22px; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; }
.recent-button:hover:not(:disabled) { background: #4338ca; }
.recent-button:disabled { opacity: .45; }
.shortcut-hint { margin: 0; background: #fff; padding: 0 20px 6px; color: #94a3b8; font-size: 11px; text-align: right; }

/* modal content */
.modal-copy { margin: 0 0 14px; color: #475569; font-size: 14px; line-height: 1.6; }
.modal-copy.small { font-size: 12px; }
.modal-copy.warn { color: #b45309; font-weight: 600; }
.modal-field { display: grid; gap: 6px; margin-bottom: 14px; color: #334155; font-size: 13px; font-weight: 600; }
.modal-field input, .modal-field select { height: 44px; border: 1px solid #dbe3ea; border-radius: 10px; padding: 0 12px; font-size: 15px; font-weight: 400; outline: none; }
.modal-field input:focus, .modal-field select:focus { border-color: #10b981; box-shadow: 0 0 0 3px #10b98122; }
.modal-button { display: inline-flex; align-items: center; gap: 6px; height: 42px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 0 18px; color: #0f172a; font-size: 14px; font-weight: 600; cursor: pointer; }
.modal-button.primary { border-color: #059669; background: #059669; color: #fff; }
.modal-button.primary:hover:not(:disabled) { background: #047857; }
.modal-button.danger { border-color: #dc2626; background: #dc2626; color: #fff; }
.modal-button.big { padding: 0 26px; font-size: 15px; }
.modal-button:disabled { opacity: .5; cursor: not-allowed; }
.modal-subtitle { margin: 16px 0 8px; font-size: 14px; }
.segmented { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-bottom: 14px; border-radius: 10px; background: #f1f5f9; padding: 4px; }
.segmented button { height: 36px; border: 0; border-radius: 8px; background: transparent; font-weight: 600; cursor: pointer; }
.segmented button.active { background: #fff; color: #047857; box-shadow: 0 1px 3px #0f172a1a; }
.variant-list { display: grid; gap: 8px; }
.variant-list button { display: grid; grid-template-columns: 1fr auto; gap: 2px 10px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; padding: 10px 14px; text-align: left; cursor: pointer; }
.variant-list button:hover:not(:disabled) { border-color: #10b981; background: #ecfdf5; }
.variant-list button:disabled { opacity: .45; cursor: not-allowed; }
.variant-list span { color: #047857; font-weight: 700; }
.variant-list small { color: #64748b; }
.pay-total { display: grid; justify-items: center; gap: 2px; margin-bottom: 16px; border-radius: 12px; background: #ecfdf5; padding: 16px; }
.pay-total span { color: #475569; font-size: 13px; }
.pay-total b { color: #047857; font-size: 32px; }
.pay-total small { color: #64748b; }
.quick-cash { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin: -6px 0 14px; }
.quick-cash button { height: 38px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-weight: 600; cursor: pointer; }
.quick-cash button:hover { border-color: #10b981; color: #047857; }
.pay-change { display: flex; align-items: center; justify-content: space-between; border-radius: 12px; background: #0f172a; padding: 14px 16px; color: #fff; }
.pay-change b { font-size: 24px; }
.pay-change.short { background: #fef2f2; color: #b91c1c; }
.done { display: grid; justify-items: center; gap: 4px; text-align: center; }
.done-icon { display: grid; width: 64px; height: 64px; place-items: center; border-radius: 50%; background: #d1fae5; color: #047857; font-size: 32px; font-weight: 800; }
.done h4 { margin: 8px 0 0; font-size: 20px; }
.done p { margin: 0; color: #64748b; }
.done-change { display: grid; margin-top: 12px; border-radius: 12px; background: #0f172a; padding: 12px 28px; color: #fff; }
.done-change b { font-size: 26px; }
.report { display: grid; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 14px; }
.report div { display: flex; justify-content: space-between; padding: 10px 14px; border-top: 1px solid #f1f5f9; font-size: 14px; }
.report div:first-child { border-top: 0; }
.report .strong { background: #f8fafc; font-weight: 700; }
.report .short b { color: #dc2626; }
.report .ok b { color: #047857; }
.expense-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
.expense-row small { display: block; color: #64748b; }
.recent-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
.recent-tabs button { border: 1px solid #e2e8f0; border-radius: 999px; background: #fff; padding: 7px 14px; font-size: 13px; font-weight: 600; cursor: pointer; }
.recent-tabs button.active { border-color: #059669; background: #059669; color: #fff; }
.recent-table { width: 100%; border-collapse: collapse; }
.recent-table th { background: #f8fafc; padding: 9px 10px; color: #64748b; font-size: 11px; text-align: left; text-transform: uppercase; }
.recent-table td { padding: 10px; border-top: 1px solid #f1f5f9; font-size: 13px; vertical-align: middle; }
.recent-table .num { text-align: right; }
.recent-table small { display: block; color: #64748b; font-size: 11px; }
.recent-table small.returned { color: #dc2626; font-weight: 600; }
.row-actions { display: flex; justify-content: flex-end; gap: 6px; }
.row-actions button { display: inline-grid; min-width: 32px; height: 32px; place-items: center; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; padding: 0 8px; color: #334155; font-weight: 600; cursor: pointer; }
.row-actions button.primary { border-color: #059669; background: #059669; color: #fff; }
.row-actions button.danger { color: #dc2626; }

@media (max-width: 1100px) {
    .pos { height: auto; min-height: 100vh; overflow: visible; }
    .pos-body { grid-template-columns: 1fr; }
    .pos-left { min-height: 520px; }
    .pos-right { min-height: 520px; }
    .pos-top { flex-wrap: wrap; }
    .pos-bottom { flex-wrap: wrap; }
    .bottom-total { margin-left: 0; }
}
@media (max-width: 700px) {
    .control-row, .control-row:last-child { grid-template-columns: 1fr; }
    .filter-tabs { grid-template-columns: 1fr; }
    .cart-summary { grid-template-columns: 1fr 1fr; }
    .pos-clock { margin-left: 0; }
}
</style>
