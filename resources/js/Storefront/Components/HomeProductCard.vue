<script setup>
import { computed, inject } from "vue";
import { Link } from "@inertiajs/vue3";
import { orderNow } from "../storefrontContext";

const props = defineProps({ product: { type: Object, required: true } });
const { taka, toggleWish, wishlist, openQuickView } = inject("storefront");
const discount = computed(() =>
    props.product.oldPrice > props.product.price
        ? Math.round((1 - props.product.price / props.product.oldPrice) * 100)
        : 0,
);
const wished = computed(() => wishlist.value.includes(props.product.id));
const outOfStock = computed(() => Number(props.product.stock) < 1);
</script>

<template>
    <article
        class="group flex flex-col rounded-2xl border border-slate-100 bg-white p-2.5 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-lg sm:p-3"
    >
        <div class="relative overflow-hidden rounded-xl bg-slate-50">
            <Link :href="`/product/${product.id}`" class="block aspect-[4/5]">
                <img
                    v-if="product.image"
                    :src="product.image"
                    :alt="product.name"
                    loading="lazy"
                    class="h-full w-full object-cover object-top transition duration-500 group-hover:scale-105"
                />
            </Link>
            <span
                v-if="discount"
                class="absolute left-2 top-2 rounded-full bg-sale px-2 py-0.5 text-[10px] font-bold text-white"
                >-{{ discount }}%</span
            >
            <button
                type="button"
                @click="toggleWish(product.id)"
                :aria-pressed="wished"
                :aria-label="wished ? 'Remove from wishlist' : 'Add to wishlist'"
                class="absolute right-2 top-2 grid h-8 w-8 place-items-center rounded-full bg-white/90 shadow transition hover:text-sale"
                :class="wished ? 'text-sale' : 'text-slate-600'"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" :fill="wished ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2">
                    <path stroke-linejoin="round" d="M12 20.5s-7.5-4.6-9.3-9.4C1.4 7.6 3.6 4 7.2 4c2 0 3.6 1.1 4.8 2.8C13.2 5.1 14.8 4 16.8 4c3.6 0 5.8 3.6 4.5 7.1-1.8 4.8-9.3 9.4-9.3 9.4z" />
                </svg>
            </button>
        </div>
        <div class="flex flex-1 flex-col px-0.5 pt-2.5">
            <p class="truncate text-[11px] capitalize text-slate-500">
                {{ product.category?.toLowerCase() }}
            </p>
            <Link
                :href="`/product/${product.id}`"
                class="mt-0.5 line-clamp-2 min-h-[2.5rem] text-[13px] font-semibold leading-5 text-slate-800 hover:text-brand sm:text-sm"
                >{{ product.name }}</Link
            >
            <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2">
                <span class="text-sm font-bold text-brand-dark sm:text-base">{{
                    taka(product.price)
                }}</span>
                <span
                    v-if="product.oldPrice > product.price"
                    class="text-[11px] text-slate-400 line-through"
                    >{{ taka(product.oldPrice) }}</span
                >
            </div>
            <div class="mt-auto pt-3">
            <button
                type="button"
                @click="orderNow(product)"
                :disabled="outOfStock"
                class="w-full rounded-lg bg-brand py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-dark disabled:cursor-not-allowed disabled:bg-slate-300"
            >
                {{ outOfStock ? "Out of stock" : "অর্ডার করুন" }}
            </button>
            </div>
        </div>
    </article>
</template>
