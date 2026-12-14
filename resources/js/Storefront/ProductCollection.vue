<script setup>
import HomeProductCard from "./Components/HomeProductCard.vue";
import { computed, provide } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import StorefrontLayout from "./StorefrontLayout.vue";
import { createStorefrontContext } from "./storefrontContext";

const props = defineProps({
    products: Object,
    collection: { type: String, default: "best" },
});
const storefront = createStorefrontContext();
provide("storefront", storefront);
const title = computed(() =>
    props.collection === "top-rated" ? "Top Rated Products" : "Best Products",
);
</script>

<template>
    <Head :title="title" />
    <StorefrontLayout>
        <section class="mx-auto max-w-7xl px-4 py-8 lg:py-10">
            <div class="mb-6 flex items-end justify-between gap-4">
                <h1 class="text-xl font-semibold text-slate-900 sm:text-2xl">{{ title }}</h1>
                <p class="text-sm text-slate-500">{{ products.total }} products</p>
            </div>
            <div v-if="products.data.length" class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-5">
                <HomeProductCard v-for="product in products.data" :key="product.id" :product="product" />
            </div>
            <p v-else class="py-16 text-center text-neutral-500">{{ title }} are coming soon.</p>
            <nav v-if="products.last_page > 1" :aria-label="title + ' pages'" class="mt-12 flex flex-wrap justify-center gap-2">
                <template v-for="(link, index) in products.links" :key="index">
                    <Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined" class="rounded-lg border px-4 py-2 text-sm" :class="link.active ? 'border-brand bg-brand text-white' : 'bg-white hover:bg-emerald-50'" v-html="link.label" />
                    <span v-else class="border px-4 py-2 text-sm text-neutral-400" v-html="link.label" />
                </template>
            </nav>
        </section>
    </StorefrontLayout>
</template>
