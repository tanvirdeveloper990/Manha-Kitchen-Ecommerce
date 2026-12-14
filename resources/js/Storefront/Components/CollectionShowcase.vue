<script setup>
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import HomeProductCard from "./HomeProductCard.vue";

// Same layout as the homepage "Featured Picks" section.
const props = defineProps({
    title: { type: String, required: true },
    products: { type: Array, default: () => [] },
    href: { type: String, required: true },
});

// Two rows (10 products) until "View all" is pressed.
const limit = 10;
const showAll = ref(false);
const visible = computed(() =>
    showAll.value ? props.products : props.products.slice(0, limit),
);
</script>

<template>
    <section v-if="products.length" class="mx-auto max-w-7xl px-4 pt-10">
        <div class="mb-4 flex items-end justify-between gap-4">
            <h2 class="text-lg font-semibold text-slate-900 sm:text-xl">{{ title }}</h2>
            <Link :href="href" class="text-sm font-medium text-brand-dark hover:underline">Browse all</Link>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-5">
            <HomeProductCard
                v-for="product in visible"
                :key="product.id"
                :product="product"
            />
        </div>
        <div v-if="products.length > limit" class="mt-6 text-center">
            <button
                type="button"
                @click="showAll = !showAll"
                :aria-expanded="showAll"
                class="inline-flex items-center gap-2 rounded-full bg-brand px-7 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-dark"
            >
                {{ showAll ? "Show less" : `View all (${products.length})` }}
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': showAll }" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
            </button>
        </div>
    </section>
</template>
