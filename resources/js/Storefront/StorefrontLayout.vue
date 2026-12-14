<script setup>
import { inject, provide, watch, onMounted, onBeforeUnmount, nextTick } from "vue";
import { router, usePage } from '@inertiajs/vue3';
import { notify } from './notify';
import { trackPage, trackScroll } from './tracking';
import StoreHeader from "./Components/StoreHeader.vue";
const page = usePage();
let trackingMounted = false;
onMounted(() => {
    trackingMounted = true;
    trackPage(page);
    window.addEventListener('scroll', trackScroll, { passive: true });
});
onBeforeUnmount(() => window.removeEventListener('scroll', trackScroll));
watch(() => page.url, async () => { if (trackingMounted) { await nextTick(); trackPage(page); } });
watch(() => [page.url, page.props.flash?.success, page.props.flash?.error], () => {
    if (page.props.flash?.success) notify(page.props.flash.success, 'success');
    if (page.props.flash?.error) notify(page.props.flash.error, 'error');
}, { immediate: true });
import StoreFooter from "./Components/StoreFooter.vue";
import MobileBottomBar from "./Components/MobileBottomBar.vue";
import { createStorefrontContext } from "./storefrontContext";
const storefront = inject("storefront", null);
if (!storefront) provide("storefront", createStorefrontContext());
// Every button shows a spinning circle inside itself after a click.
// It stays while an Inertia visit is running, otherwise it clears after a short moment.
const spinningButtons = new Set();
let visiting = false;
const SPINNER_TARGETS = 'button, [role="button"], [data-spinner], .download-invoice, .whatsapp-button, .messenger-button';
function stopSpinner(button) {
    button.classList.remove('btn-spinning', 'btn-spinning-relative');
    spinningButtons.delete(button);
}
function startSpinner(event) {
    const button = event.target.closest?.(SPINNER_TARGETS);
    if (!button || button.disabled || button.id === 'overlay' || button.hasAttribute('data-no-spinner') || spinningButtons.has(button)) return;
    const style = window.getComputedStyle(button);
    button.style.setProperty('--btn-spinner-color', style.color);
    if (style.position === 'static') button.classList.add('btn-spinning-relative');
    button.classList.add('btn-spinning');
    spinningButtons.add(button);
    window.setTimeout(() => { if (!visiting) stopSpinner(button); }, 550);
}
const stopVisitStart = router.on('start', () => { visiting = true; });
const stopVisitFinish = router.on('finish', () => {
    visiting = false;
    [...spinningButtons].forEach(stopSpinner);
});
onBeforeUnmount(() => {
    stopVisitStart();
    stopVisitFinish();
    [...spinningButtons].forEach(stopSpinner);
});
function followInternalLink(event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = new URL(link.href, window.location.href);
    // Social login links leave the app for Google / Facebook, so they need a full page load.
    if (url.origin !== window.location.origin || url.pathname.startsWith('/admin') || url.pathname.startsWith('/auth/')) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search) {
        if (url.hash) return;
        event.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }
    event.preventDefault();
    router.visit(url.href);
}
</script>
<template>
    <div class="storefront bg-white font-sans text-ink" @click.capture="startSpinner" @click="followInternalLink">
        <StoreHeader />
        <main><slot /></main>
        <StoreFooter />
        <MobileBottomBar />
    </div>
</template>
