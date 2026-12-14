<script setup>
import { computed, nextTick, onBeforeUnmount, provide, ref, watch } from "vue";
import { Head, Link, usePage, router } from "@inertiajs/vue3";
import {
    ChevronLeft,
    ChevronRight,
    Check,
    Link2,
    Maximize2,
    Minus,
    Plus,
    Share2,
    ShoppingBag,
    Truck,
    X,
} from "@lucide/vue";
import StorefrontLayout from "./StorefrontLayout.vue";
import ProductRail from "./Components/ProductRail.vue";
import { createStorefrontContext } from "./storefrontContext";

const props = defineProps({
    product: Object,
    relatedProducts: { type: Array, default: () => [] },
});
const storefront = createStorefrontContext();
provide("storefront", storefront);
const galleryImage = ref(props.product.images[0] || "");
const lightboxOpen = ref(false);
const lightboxImage = ref("");
const imageOverride = ref("");
const zoomOrigin = ref("50% 50%");
const lightboxElement = ref(null);
const zoomButton = ref(null);
let previousBodyOverflow = "";
let bodyScrollLocked = false;
const selectedColorId = ref(null);
const selectedSizeId = ref(null);
const quantity = ref(1);
const variants = computed(() => props.product.variants || []);
const colorOptions = computed(() => {
    const colors = new Map();
    for (const option of variants.value) {
        if (option.colorId && !colors.has(option.colorId)) {
            colors.set(option.colorId, {
                id: option.colorId,
                name: option.color,
                code: option.colorCode,
            });
        }
    }
    return [...colors.values()];
});
const sizeOptions = computed(() => {
    const options = new Map();
    for (const option of variants.value) {
        if (
            option.sizeId &&
            (!colorOptions.value.length ||
                option.colorId === selectedColorId.value) &&
            !options.has(option.sizeId)
        ) {
            options.set(option.sizeId, {
                id: option.sizeId,
                name: option.size,
            });
        }
    }
    return [...options.values()];
});
const variant = computed(() => {
    if (!variants.value.length) return null;
    if (colorOptions.value.length && selectedColorId.value === null)
        return null;
    if (sizeOptions.value.length && selectedSizeId.value === null) return null;
    return (
        variants.value.find(
            (item) =>
                item.colorId === selectedColorId.value &&
                item.sizeId === selectedSizeId.value,
        ) || null
    );
});
const activeImage = computed(
    () => imageOverride.value || variant.value?.image || galleryImage.value,
);
const lightboxImages = computed(() => [
    ...new Set([activeImage.value, ...props.product.images].filter(Boolean)),
]);
const settings = computed(() => usePage().props.storeSettings || {});
const price = computed(() => variant.value?.price ?? props.product.price);
const stock = computed(
    () =>
        variant.value?.stock ??
        (variants.value.length ? null : props.product.stock),
);
watch([variant, stock], () => {
    quantity.value = Math.min(quantity.value, Math.max(stock.value, 1));
});
watch(selectedColorId, () => {
    selectedSizeId.value = null;
    imageOverride.value = "";
});
watch(selectedSizeId, () => {
    imageOverride.value = "";
});
watch(variant, () => {
    imageOverride.value = "";
});
const productUrl = computed(
    () => `${window.location.origin}/product/${props.product.id}`,
);
// WhatsApp needs the number in international format without "+" (e.g. 8801XXXXXXXXX).
function whatsappNumber(raw) {
    let digits = String(raw || "").replace(/\D/g, "");
    if (digits.startsWith("00")) digits = digits.slice(2);
    if (/^01\d{9}$/.test(digits)) digits = "88" + digits;
    else if (/^1\d{9}$/.test(digits)) digits = "880" + digits;
    return digits;
}
// The same product message is sent through WhatsApp and Messenger.
const productMessage = computed(() => {
    const lines = [
        `আমি এই পণ্যটি অর্ডার করতে চাই:`,
        props.product.name,
        variant.value?.label ? `Option: ${variant.value.label}` : null,
        `Quantity: ${quantity.value}`,
        `Price: ৳${Number(price.value).toLocaleString("en-BD")}`,
        productUrl.value,
    ].filter(Boolean);
    return lines.join("\n");
});
const whatsappUrl = computed(() => {
    const phone = whatsappNumber(
        settings.value.whatsapp || settings.value.phone_one || settings.value.phone_two,
    );
    const message = encodeURIComponent(productMessage.value);
    return phone
        ? `https://wa.me/${phone}?text=${message}`
        : `https://wa.me/?text=${message}`;
});
// Messenger: use the saved m.me link, or build one from the Facebook page URL
// that admin saved in Settings, with the product message pre-filled.
const messengerUrl = computed(() => {
    const base = messengerBase.value;
    if (!base) return settings.value.facebook || "https://www.messenger.com/";
    // Same encoding as WhatsApp (%20 for spaces, %0A for new lines) so Messenger
    // shows the product details exactly like WhatsApp does.
    const url = new URL(base);
    url.searchParams.delete("text");
    const query = url.searchParams.toString();
    return `${url.origin}${url.pathname}?${query ? query + "&" : ""}text=${encodeURIComponent(productMessage.value)}`;
});
// Messenger does not always keep the pre-filled text, so the message is also
// copied — the customer can just paste it in the chat.
function copyText(text) {
    // Old-style copy runs synchronously inside the click, so it works even on
    // http sites and before the Messenger tab takes focus.
    const box = document.createElement("textarea");
    box.value = text;
    box.setAttribute("readonly", "");
    box.style.cssText = "position:fixed;top:0;left:0;opacity:0;";
    document.body.appendChild(box);
    box.select();
    let copied = false;
    try { copied = document.execCommand("copy"); } catch { copied = false; }
    box.remove();
    if (!copied) navigator.clipboard?.writeText(text).catch(() => {});
}
function openMessenger() {
    copyText(productMessage.value);
    storefront.notify("Product details copied — paste them in the Messenger chat.", "success");
}
const messengerBase = computed(() => {
    const direct = (settings.value.messenger || "").trim();
    if (direct) return /^https?:\/\//i.test(direct) ? direct : `https://m.me/${direct.replace(/^@/, "")}`;
    const facebook = (settings.value.facebook || "").trim();
    if (!facebook) return "";
    try {
        const url = new URL(facebook);
        if (/(^|\.)m\.me$/i.test(url.hostname)) return url.href;
        const id = url.searchParams.get("id");
        if (url.pathname.includes("profile.php") && id) return `https://m.me/${id}`;
        const parts = url.pathname.split("/").filter(Boolean)
            .filter((part) => !["pages", "pg", "people"].includes(part.toLowerCase()));
        // "/pages/Name/123456" style links end with the numeric page id.
        const handle = parts.find((part) => /^\d{6,}$/.test(part)) || parts[0];
        return handle ? `https://m.me/${handle}` : "";
    } catch {
        return "";
    }
});
const maxQuantity = computed(() =>
    stock.value === null ? 99 : Math.max(1, Math.min(Number(stock.value), 99)),
);
function setQuantity(value) {
    const next = Math.floor(Number(value));
    quantity.value = Number.isFinite(next)
        ? Math.min(Math.max(next, 1), maxQuantity.value)
        : 1;
}
function addToCart(goToCheckout = false) {
    if (props.product.variants.length && !variant.value) {
        storefront.notify("Choose a product option first.");
        return;
    }
    const added = storefront.addToCart(
        { ...props.product, image: activeImage.value },
        variant.value,
        quantity.value,
    );
    if (added && goToCheckout) router.visit("/checkout");
}
function updateZoomOrigin(event) {
    const bounds = event.currentTarget.getBoundingClientRect();
    const x = Math.max(
        0,
        Math.min(100, ((event.clientX - bounds.left) / bounds.width) * 100),
    );
    const y = Math.max(
        0,
        Math.min(100, ((event.clientY - bounds.top) / bounds.height) * 100),
    );
    zoomOrigin.value = `${x}% ${y}%`;
}
function openLightbox() {
    lightboxImage.value = activeImage.value;
    lightboxOpen.value = true;
}
function showImage(index) {
    const images = lightboxImages.value;
    if (!images.length) return;
    const nextIndex = (index + images.length) % images.length;
    lightboxImage.value = images[nextIndex];
}
function handleLightboxKeydown(event) {
    if (event.key === "Escape") lightboxOpen.value = false;
    if (event.key === "ArrowLeft") {
        showImage(lightboxImages.value.indexOf(lightboxImage.value) - 1);
    }
    if (event.key === "ArrowRight") {
        showImage(lightboxImages.value.indexOf(lightboxImage.value) + 1);
    }
}
watch(lightboxOpen, async (open) => {
    if (open) {
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = "hidden";
        bodyScrollLocked = true;
        await nextTick();
        lightboxElement.value?.focus();
    } else if (bodyScrollLocked) {
        document.body.style.overflow = previousBodyOverflow;
        bodyScrollLocked = false;
        zoomButton.value?.focus();
    }
});
onBeforeUnmount(() => {
    if (bodyScrollLocked) {
        document.body.style.overflow = previousBodyOverflow;
    }
});
const canNativeShare = typeof navigator !== "undefined" && typeof navigator.share === "function";
const linkCopied = ref(false);
let linkCopiedTimer;
const facebookShareUrl = computed(
    () => `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(productUrl.value)}`,
);
const whatsappShareUrl = computed(
    () => `https://wa.me/?text=${encodeURIComponent(`${props.product.name}\n${productUrl.value}`)}`,
);
function copyLink() {
    copyText(productUrl.value);
    linkCopied.value = true;
    clearTimeout(linkCopiedTimer);
    linkCopiedTimer = setTimeout(() => (linkCopied.value = false), 2000);
    storefront.notify("Product link copied.", "success");
}
async function share() {
    if (!canNativeShare) return copyLink();
    try {
        await navigator.share({ title: props.product.name, url: productUrl.value });
    } catch (error) {
        // Closing the share sheet is not an error.
        if (error?.name !== "AbortError") copyLink();
    }
}
onBeforeUnmount(() => clearTimeout(linkCopiedTimer));
</script>

<template>
    <Head :title="`${product.name} | ${settings.company_name || 'Store'}`" />
    <StorefrontLayout>
        <main class="product-detail-page">
            <div class="detail-breadcrumb">
                <Link href="/">Home</Link>
                <span>/</span>
                <Link
                    v-if="product.categoryId"
                    :href="`/categories/${encodeURIComponent(product.categorySlug || product.categoryId)}`"
                >
                    {{ product.category }}
                </Link>
                <span v-else>{{ product.category }}</span>
                <span>/</span>
                <span>{{ product.name }}</span>
            </div>

            <div class="product-detail-grid">
                <section class="gallery">
                    <div class="main-image" @mousemove="updateZoomOrigin">
                        <img
                            v-if="activeImage"
                            :src="activeImage"
                            :alt="product.name"
                            :style="{ transformOrigin: zoomOrigin }"
                            @click="openLightbox"
                        />
                        <span v-else>Product image coming soon</span>
                        <button
                            v-if="activeImage"
                            type="button"
                            class="zoom-open"
                            ref="zoomButton"
                            aria-label="Open product image zoom"
                            title="View larger image"
                            @click="openLightbox"
                        >
                            <Maximize2 :size="17" />
                            <span>View larger</span>
                        </button>
                        <span v-if="activeImage" class="zoom-hint">
                            <Maximize2 :size="14" /> Hover to zoom
                        </span>
                    </div>
                    <div
                        v-if="product.images.length > 1"
                        class="thumbnail-list"
                    >
                        <button
                            v-for="image in product.images"
                            :key="image"
                            :class="{ selected: image === activeImage }"
                            @click="
                                imageOverride = image;
                                galleryImage = image;
                            "
                            :aria-label="`View ${product.name} image`"
                            :aria-pressed="image === activeImage"
                        >
                            <img :src="image" :alt="product.name" />
                        </button>
                    </div>
                </section>

                <section class="product-info">
                    <p class="eyebrow">{{ product.category }}</p>
                    <h1>{{ product.name }}</h1>
                    <p v-if="product.brand" class="brand">
                        {{ product.brand }}
                    </p>
                    <p v-if="product.vendor" class="sold-by">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9h18M3 9v11h18V9M9 20v-6h6v6" /></svg>
                        Sold by <strong>{{ product.vendor.name }}</strong>
                    </p>
                    <div
                        class="availability"
                        :class="{
                            unavailable: stock !== null && stock < 1,
                            pending: variants.length && !variant,
                        }"
                    >
                        <span></span>
                        {{
                            variants.length && !variant
                                ? "Select options"
                                : stock > 0
                                  ? "In stock"
                                  : "Out of stock"
                        }}
                    </div>
                    <div class="price-row">
                        <strong
                            >৳{{
                                Number(price).toLocaleString("en-BD", {
                                    minimumFractionDigits: 2,
                                })
                            }}</strong
                        >
                        <del v-if="product.oldPrice && !variant"
                            >৳{{
                                Number(product.oldPrice).toLocaleString(
                                    "en-BD",
                                    { minimumFractionDigits: 2 },
                                )
                            }}</del
                        >
                    </div>
                    <p class="stock-copy">
                        {{
                            variants.length && !variant
                                ? "Select your options to check availability"
                                : `${stock} available`
                        }}
                    </p>

                    <div v-if="colorOptions.length" class="variant-picker">
                        <div class="variant-picker-heading">
                            <span>Color</span>
                            <strong>{{
                                colorOptions.find(
                                    (option) => option.id === selectedColorId,
                                )?.name || "Select a color"
                            }}</strong>
                        </div>
                        <div class="variant-swatches">
                            <button
                                v-for="option in colorOptions"
                                :key="option.id"
                                type="button"
                                class="color-swatch"
                                :class="{
                                    selected: selectedColorId === option.id,
                                }"
                                :style="{
                                    '--swatch-color': option.code || '#cbd5e1',
                                }"
                                :aria-label="`Select ${option.name} color`"
                                :aria-pressed="selectedColorId === option.id"
                                @click="selectedColorId = option.id"
                            >
                                <Check
                                    v-if="selectedColorId === option.id"
                                    :size="17"
                                    aria-hidden="true"
                                />
                            </button>
                        </div>
                    </div>
                    <div v-if="sizeOptions.length" class="variant-picker">
                        <div class="variant-picker-heading">
                            <span>Size</span>
                            <strong>{{
                                sizeOptions.find(
                                    (option) => option.id === selectedSizeId,
                                )?.name || "Select a size"
                            }}</strong>
                        </div>
                        <div class="variant-swatches size-swatches">
                            <button
                                v-for="option in sizeOptions"
                                :key="option.id"
                                type="button"
                                class="size-swatch"
                                :class="{
                                    selected: selectedSizeId === option.id,
                                }"
                                :aria-pressed="selectedSizeId === option.id"
                                @click="selectedSizeId = option.id"
                            >
                                <Check
                                    v-if="selectedSizeId === option.id"
                                    :size="14"
                                    aria-hidden="true"
                                />
                                <span>{{ option.name }}</span>
                            </button>
                        </div>
                    </div>
                    <p
                        v-if="variants.length && !variant"
                        class="variant-selection-hint"
                    >
                        Select
                        {{ colorOptions.length ? "a color" : "a size" }}
                        <template
                            v-if="colorOptions.length && sizeOptions.length"
                        >
                            and a size
                        </template>
                        to see price and availability.
                    </p>

                    <div class="quantity-row">
                        <span class="quantity-label">Quantity</span>
                        <div class="quantity-control">
                            <button
                                type="button"
                                aria-label="Decrease quantity"
                                :disabled="quantity <= 1"
                                @click="setQuantity(quantity - 1)"
                            >
                                <Minus :size="16" />
                            </button>
                            <input
                                type="number"
                                inputmode="numeric"
                                min="1"
                                :max="maxQuantity"
                                :value="quantity"
                                aria-label="Quantity"
                                @change="setQuantity($event.target.value)"
                            />
                            <button
                                type="button"
                                aria-label="Increase quantity"
                                :disabled="quantity >= maxQuantity"
                                @click="setQuantity(quantity + 1)"
                            >
                                <Plus :size="16" />
                            </button>
                        </div>
                        <small v-if="stock !== null && stock > 0"
                            >{{ stock }} pcs available</small
                        >
                    </div>

                    <div class="action-row">
                        <button
                            class="button-primary"
                            type="button"
                            :disabled="stock !== null && stock < 1"
                            @click="addToCart(true)"
                        >
                            <ShoppingBag :size="16" />অর্ডার করুন
                        </button>
                        <button
                            class="button-outline"
                            type="button"
                            :disabled="stock !== null && stock < 1"
                            @click="addToCart()"
                        >
                            Add to cart
                        </button>
                    </div>
                    <div class="action-row secondary-actions">
                        <a
                            class="whatsapp-button"
                            :href="whatsappUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Order on WhatsApp"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.2 5.08 4.48.71.31 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.75-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.32l-.34-.2-3.57.94.95-3.48-.22-.36a9.44 9.44 0 0 1-1.45-5.04c0-5.21 4.24-9.45 9.46-9.45 2.52 0 4.9.99 6.68 2.77a9.4 9.4 0 0 1 2.77 6.69c0 5.21-4.24 9.45-9.46 9.45m8.05-17.5A11.32 11.32 0 0 0 12.04.68C5.77.68.66 5.79.66 12.07c0 2 .52 3.96 1.52 5.69L.57 23.68l6.05-1.59a11.4 11.4 0 0 0 5.43 1.38h.01c6.27 0 11.38-5.11 11.39-11.39 0-3.04-1.18-5.9-3.34-8.06"/></svg>
                            WhatsApp
                        </a>
                        <a
                            class="messenger-button"
                            :href="messengerUrl"
                            @click="openMessenger"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Chat on Messenger"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.44 3.14 7.17.16.14.26.35.27.57l.05 1.78c.02.57.6.94 1.12.71l1.98-.87c.17-.08.36-.09.53-.04.91.25 1.88.38 2.91.38 5.64 0 10-4.13 10-9.7S17.64 2 12 2Zm6 7.46-2.94 4.66a1.5 1.5 0 0 1-2.17.4l-2.34-1.75a.6.6 0 0 0-.72 0l-3.16 2.4c-.42.32-.97-.18-.69-.63l2.94-4.66a1.5 1.5 0 0 1 2.17-.4l2.34 1.75a.6.6 0 0 0 .72 0l3.16-2.4c.42-.32.97.18.69.63Z"/></svg>
                            Messenger
                        </a>
                    </div>
                    <div class="delivery-note">
                        <Truck :size="17" />
                        <span
                            >Delivery available across Bangladesh. View the
                            current charge during checkout.</span
                        >
                    </div>
                    <div class="share-row">
                        <span class="share-label">Share this product</span>
                        <div class="share-actions">
                            <a
                                class="share-icon share-facebook"
                                :href="facebookShareUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Share on Facebook"
                                title="Facebook"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.8 1.4-3.8 3.9v2.3H8v3h2.5V21z" /></svg>
                            </a>
                            <a
                                class="share-icon share-whatsapp"
                                :href="whatsappShareUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Share on WhatsApp"
                                title="WhatsApp"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.2 5.08 4.48.71.31 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.09 1.75-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.32l-.34-.2-3.57.94.95-3.48-.22-.36a9.44 9.44 0 0 1-1.45-5.04c0-5.21 4.24-9.45 9.46-9.45 2.52 0 4.9.99 6.68 2.77a9.4 9.4 0 0 1 2.77 6.69c0 5.21-4.24 9.45-9.46 9.45m8.05-17.5A11.32 11.32 0 0 0 12.04.68C5.77.68.66 5.79.66 12.07c0 2 .52 3.96 1.52 5.69L.57 23.68l6.05-1.59a11.4 11.4 0 0 0 5.43 1.38h.01c6.27 0 11.38-5.11 11.39-11.39 0-3.04-1.18-5.9-3.34-8.06" /></svg>
                            </a>
                            <button
                                type="button"
                                class="share-icon share-copy"
                                :class="{ copied: linkCopied }"
                                aria-label="Copy product link"
                                title="Copy link"
                                data-no-spinner
                                @click="copyLink"
                            >
                                <Check v-if="linkCopied" :size="16" />
                                <Link2 v-else :size="16" />
                            </button>
                            <button
                                v-if="canNativeShare"
                                type="button"
                                class="share-pill"
                                data-no-spinner
                                @click="share"
                            >
                                <Share2 :size="15" />Share
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            <section v-if="product.description" class="description-section">
                <h2>Product details</h2>
                <div
                    class="product-description"
                    v-html="product.description"
                ></div>
            </section>

            <ProductRail
                v-if="relatedProducts.length"
                title="Related products"
                :products="relatedProducts"
                grid-on-mobile
                :mobile-limit="6"
                :href="
                    product.categoryId
                        ? `/categories/${encodeURIComponent(product.categorySlug || product.categoryId)}`
                        : '/#collections'
                "
            />
        </main>
        <Teleport to="body">
            <div
                v-if="lightboxOpen && lightboxImage"
                ref="lightboxElement"
                tabindex="-1"
                class="image-lightbox"
                role="dialog"
                aria-modal="true"
                aria-label="Product image viewer"
                @click.self="lightboxOpen = false"
                @keydown="handleLightboxKeydown"
            >
                <button
                    type="button"
                    class="lightbox-close"
                    aria-label="Close image viewer"
                    @click="lightboxOpen = false"
                >
                    <X :size="22" />
                </button>
                <button
                    v-if="lightboxImages.length > 1"
                    type="button"
                    class="lightbox-arrow previous"
                    aria-label="Previous product image"
                    @click="
                        showImage(lightboxImages.indexOf(lightboxImage) - 1)
                    "
                >
                    <ChevronLeft :size="24" />
                </button>
                <div class="lightbox-image-wrap" @mousemove="updateZoomOrigin">
                    <img
                        :src="lightboxImage"
                        :alt="product.name"
                        :style="{ transformOrigin: zoomOrigin }"
                    />
                </div>
                <button
                    v-if="lightboxImages.length > 1"
                    type="button"
                    class="lightbox-arrow next"
                    aria-label="Next product image"
                    @click="
                        showImage(lightboxImages.indexOf(lightboxImage) + 1)
                    "
                >
                    <ChevronRight :size="24" />
                </button>
                <div class="lightbox-caption">
                    <span>{{ product.name }}</span>
                    <span>
                        {{ lightboxImages.indexOf(lightboxImage) + 1 }} /
                        {{ lightboxImages.length }}
                    </span>
                </div>
            </div>
        </Teleport>
    </StorefrontLayout>
</template>

<style scoped>
.product-detail-page {
    box-sizing: border-box;
    width: min(1440px, 100%);
    margin: 0 auto;
    padding: 28px clamp(18px, 3.2vw, 48px) 70px;
}
.detail-breadcrumb {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 23px;
    color: #475569;
    font-size: 11px;
}
.detail-breadcrumb a:hover {
    color: #047857;
}
.product-detail-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.08fr) minmax(0, 0.92fr);
    gap: clamp(28px, 5vw, 72px);
    align-items: start;
}
.gallery {
    min-width: 0;
}
.main-image {
    position: relative;
    display: grid;
    min-height: 0;
    aspect-ratio: 4 / 4.55;
    place-items: center;
    overflow: hidden;
    border-radius: 3px;
    background: #f8fafc;
    color: #475569;
    font-size: 13px;
    cursor: zoom-in;
}
.main-image img {
    width: 100%;
    height: 100%;
    max-height: 620px;
    object-fit: contain;
    transition: transform 220ms ease;
}
.main-image:hover img,
.main-image:focus-within img {
    transform: scale(1.7);
}
.zoom-open,
.zoom-hint {
    position: absolute;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border: 1px solid #ffffffb8;
    border-radius: 999px;
    background: #ffffffed;
    color: #0f172a;
    box-shadow: 0 4px 16px #1b120f1a;
    backdrop-filter: blur(8px);
}
.zoom-open {
    top: 13px;
    right: 13px;
    padding: 9px 12px;
    font-size: 11px;
    font-weight: 650;
}
.zoom-hint {
    bottom: 13px;
    left: 13px;
    padding: 7px 10px;
    color: #334155;
    font-size: 10px;
    pointer-events: none;
}
.thumbnail-list {
    display: flex;
    gap: 10px;
    margin-top: 14px;
    overflow-x: auto;
    padding-bottom: 3px;
}
.thumbnail-list button {
    flex: 0 0 62px;
    width: 62px;
    height: 72px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #f1f5f9;
}
.thumbnail-list button.selected {
    border: 2px solid #047857;
}
.thumbnail-list img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.product-info {
    min-width: 0;
    padding: 0;
}
.eyebrow {
    color: #475569;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.2em;
}
.product-info h1 {
    margin-top: 8px;
    color: #0f172a;
    font-size: clamp(23px, 3vw, 32px);
    font-weight: 700;
    line-height: 1.2;
}
.brand {
    margin-top: 5px;
    color: #475569;
    font-size: 12px;
}
.sold-by {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 8px;
    border-radius: 999px;
    background: #ecfdf5;
    padding: 5px 12px;
    color: #475569;
    font-size: 12px;
}
.sold-by svg {
    width: 15px;
    height: 15px;
    color: #059669;
}
.sold-by strong {
    color: #047857;
}
.availability {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-top: 15px;
    border: 1px solid #b7ead2;
    border-radius: 99px;
    padding: 5px 10px;
    color: #18724e;
    font-size: 10px;
}
.availability span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #16a46b;
}
.availability.unavailable {
    border-color: #fecaca;
    color: #dc2626;
}
.availability.pending {
    border-color: #e2e8f0;
    color: #475569;
}
.availability.unavailable span {
    background: #dc2626;
}
.price-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 15px;
    border-block: 1px solid #e2e8f0;
    padding: 14px 0;
}
.price-row strong {
    color: #047857;
    font-size: 26px;
}
.price-row del {
    color: #64748b;
    font-size: 13px;
}
.stock-copy {
    margin-top: 12px;
    color: #475569;
    font-size: 10px;
}
.option-field {
    display: grid;
    gap: 7px;
    margin-top: 19px;
    font-size: 11px;
}
.variant-picker {
    display: grid;
    gap: 11px;
    margin-top: 21px;
}
.variant-picker-heading {
    display: flex;
    align-items: baseline;
    gap: 9px;
    color: #1e293b;
    font-size: 12px;
    font-weight: 650;
}
.variant-picker-heading strong {
    color: #475569;
    font-size: 11px;
    font-weight: 500;
}
.variant-swatches {
    display: flex;
    flex-wrap: wrap;
    gap: 11px;
}
.color-swatch {
    position: relative;
    display: grid;
    width: 39px;
    height: 39px;
    place-items: center;
    border: 2px solid #fff;
    border-radius: 50%;
    background: var(--swatch-color);
    box-shadow: 0 0 0 1px #cbd5e1;
    color: #fff;
    cursor: pointer;
    transition:
        box-shadow 160ms ease,
        transform 160ms ease;
}
.color-swatch:hover {
    transform: scale(1.06);
}
.color-swatch.selected {
    box-shadow: 0 0 0 2px #047857;
}
.color-swatch svg {
    filter: drop-shadow(0 1px 2px #0009);
}
.size-swatch {
    display: inline-flex;
    min-width: 44px;
    height: 44px;
    align-items: center;
    justify-content: center;
    gap: 3px;
    border: 1px solid #cbd5e1;
    border-radius: 50%;
    background: #fff;
    padding: 0 8px;
    color: #1e293b;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
    transition:
        border-color 160ms ease,
        background-color 160ms ease,
        color 160ms ease;
}
.size-swatch:hover {
    border-color: #047857;
}
.size-swatch.selected {
    border-color: #047857;
    background: #047857;
    color: #fff;
}
.variant-selection-hint {
    margin-top: 11px;
    color: #475569;
    font-size: 11px;
}
.option-field select {
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #fff;
    padding: 11px;
    font-size: 12px;
}
.quantity-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 14px;
    margin-top: 20px;
}
.quantity-label {
    color: #1e293b;
    font-size: 12px;
    font-weight: 650;
}
.quantity-control {
    display: inline-flex;
    align-items: stretch;
    height: 44px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #fff;
}
.quantity-control button {
    display: grid;
    width: 44px;
    place-items: center;
    background: #f8fafc;
    color: #047857;
    transition: background-color 150ms ease, color 150ms ease;
}
.quantity-control button:hover:not(:disabled) {
    background: #ecfdf5;
}
.quantity-control button:disabled {
    cursor: not-allowed;
    color: #cbd5e1;
}
.quantity-control button:focus-visible {
    outline: 2px solid #047857;
    outline-offset: -2px;
}
.quantity-control input {
    width: 54px;
    border: 0;
    border-inline: 1px solid #e2e8f0;
    background: #fff;
    color: #0f172a;
    font-size: 15px;
    font-weight: 700;
    text-align: center;
    outline: none;
    -moz-appearance: textfield;
    appearance: textfield;
}
.quantity-control input::-webkit-outer-spin-button,
.quantity-control input::-webkit-inner-spin-button {
    margin: 0;
    -webkit-appearance: none;
}
.quantity-row small {
    color: #64748b;
    font-size: 11px;
}
.action-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    margin-top: 16px;
}
.action-row button,
.action-row a {
    display: flex;
    min-height: 43px;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
}
.button-primary {
    background: #047857;
    color: white;
}
.button-primary:hover {
    background: #065f46;
}
.button-outline {
    border: 1px solid #f59e0b;
    background: #f59e0b;
    color: white;
}
.button-outline:hover {
    border-color: #d97706;
    background: #d97706;
}
.action-row button:disabled {
    cursor: not-allowed;
    opacity: 0.55;
}
.secondary-actions {
    margin-top: 8px;
}
.secondary-actions {
    grid-template-columns: 1fr 1fr;
}
.whatsapp-button,
.messenger-button {
    color: white;
    transition: filter 150ms ease;
}
.whatsapp-button svg,
.messenger-button svg {
    width: 18px;
    height: 18px;
    flex: 0 0 auto;
}
.whatsapp-button {
    background: #25d366;
}
.messenger-button {
    background: #0084ff;
}
.whatsapp-button:hover,
.messenger-button:hover {
    filter: brightness(0.93);
}
.delivery-note {
    display: flex;
    gap: 8px;
    margin-top: 22px;
    border-top: 1px solid #e2e8f0;
    padding-top: 15px;
    color: #475569;
    font-size: 10px;
    line-height: 1.5;
}
.delivery-note svg {
    flex: 0 0 auto;
    color: #047857;
}
.share-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 18px;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #f8fafc;
    padding: 10px 12px 10px 16px;
}
.share-label {
    color: #334155;
    font-size: 12px;
    font-weight: 600;
}
.share-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}
.share-icon {
    display: grid;
    width: 36px;
    height: 36px;
    place-items: center;
    border: 1px solid #e2e8f0;
    border-radius: 50%;
    background: #fff;
    color: #475569;
    transition: color 150ms ease, border-color 150ms ease, background-color 150ms ease, transform 150ms ease;
}
.share-icon svg {
    width: 17px;
    height: 17px;
}
.share-icon:hover {
    transform: translateY(-1px);
}
.share-facebook:hover {
    border-color: #1877f2;
    background: #1877f2;
    color: #fff;
}
.share-whatsapp:hover {
    border-color: #25d366;
    background: #25d366;
    color: #fff;
}
.share-copy:hover,
.share-copy.copied {
    border-color: #047857;
    background: #ecfdf5;
    color: #047857;
}
.share-pill {
    display: inline-flex;
    height: 36px;
    align-items: center;
    gap: 6px;
    border-radius: 999px;
    background: #047857;
    padding: 0 14px;
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    transition: background-color 150ms ease;
}
.share-pill:hover {
    background: #065f46;
}
.share-icon:focus-visible,
.share-pill:focus-visible {
    outline: 2px solid #047857;
    outline-offset: 2px;
}
.description-section {
    margin-top: 34px;
    border-top: 1px solid #e2e8f0;
    padding: 24px 0;
}
.description-section h2 {
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 12px;
    font-size: 17px;
    font-weight: 700;
}
.product-description {
    padding-top: 16px;
    color: #334155;
    font-size: 13px;
    line-height: 1.8;
}
.product-description :deep(ul),
.product-description :deep(ol) {
    padding-left: 22px;
    list-style: disc;
}
.product-description :deep(a) {
    color: #047857;
    text-decoration: underline;
}
.image-lightbox {
    position: fixed;
    z-index: 1000;
    inset: 0;
    display: grid;
    grid-template-columns: 64px minmax(0, 1fr) 64px;
    grid-template-rows: minmax(0, 1fr) auto;
    align-items: center;
    justify-items: center;
    gap: 18px;
    padding: 28px;
    background: #0d0b0af2;
    color: white;
    outline: none;
}
.lightbox-image-wrap {
    grid-column: 2;
    grid-row: 1;
    width: min(100%, 1100px);
    height: min(78vh, 900px);
    overflow: hidden;
    cursor: zoom-in;
}
.lightbox-image-wrap img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform 220ms ease;
}
.lightbox-image-wrap:hover img {
    transform: scale(1.7);
}
.lightbox-close,
.lightbox-arrow {
    display: grid;
    place-items: center;
    border: 1px solid #ffffff38;
    border-radius: 50%;
    background: #ffffff16;
    color: #fff;
    transition:
        background-color 160ms ease,
        transform 160ms ease;
}
.lightbox-close:hover,
.lightbox-arrow:hover {
    transform: scale(1.06);
    background: #ffffff2e;
}
.lightbox-close {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 44px;
    height: 44px;
}
.lightbox-arrow {
    z-index: 1;
    width: 48px;
    height: 48px;
}
.lightbox-arrow.previous {
    grid-column: 1;
    grid-row: 1;
}
.lightbox-arrow.next {
    grid-column: 3;
    grid-row: 1;
}
.lightbox-caption {
    grid-column: 2;
    grid-row: 2;
    display: flex;
    width: min(100%, 1100px);
    justify-content: space-between;
    gap: 18px;
    color: #ffffffc9;
    font-size: 12px;
}
@media (max-width: 750px) {
    .product-detail-grid {
        grid-template-columns: 1fr;
        gap: 27px;
    }
    .main-image {
        min-height: 0;
        aspect-ratio: 1 / 1.04;
    }
    .product-info {
        padding: 0 1px;
    }
    .product-detail-page {
        padding: 21px 18px 55px;
    }
    .image-lightbox {
        grid-template-columns: 44px minmax(0, 1fr) 44px;
        gap: 8px;
        padding: 18px 9px;
    }
    .lightbox-image-wrap {
        height: 74vh;
    }
    .lightbox-arrow {
        width: 40px;
        height: 40px;
    }
    .lightbox-close {
        top: 12px;
        right: 12px;
        width: 40px;
        height: 40px;
    }
    .zoom-hint {
        display: none;
    }
}
@media (max-width: 420px) {
    .product-detail-page {
        padding-inline: 13px;
    }
    .product-detail-grid {
        gap: 22px;
    }
    .main-image {
        aspect-ratio: 1 / 1.08;
    }
    .action-row button,
    .action-row a {
        min-height: 46px;
        font-size: 12px;
    }
    .image-lightbox {
        grid-template-columns: 36px minmax(0, 1fr) 36px;
        gap: 5px;
        padding-inline: 5px;
    }
    .lightbox-arrow {
        width: 34px;
        height: 34px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .main-image img,
    .lightbox-image-wrap img,
    .lightbox-close,
    .lightbox-arrow {
        transition: none;
    }
}
</style>
