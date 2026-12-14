<script setup>
import { computed, inject, ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
const props = defineProps({ mobile: Boolean });
const { closePanel } = inject("storefront");
const expanded = ref(null);
const menu = computed(() =>
    ((props.mobile && usePage().props.sidebarCategories?.length
        ? usePage().props.sidebarCategories
        : usePage().props.storeCategories) || []).map((category) => ({
        ...category,
        links: category.subcategories || [],
    })),
);
const visibleMenu = computed(() => menu.value.slice(0, 10));
const moreMenu = computed(() => menu.value.slice(10));
const moreOpen = ref(false);
const expandedSub = ref(null);
function toggleCategory(id) {
    expanded.value = expanded.value === id ? null : id;
    expandedSub.value = null;
}
const categoryHref = (category, subcategory = null, child = null) =>
    `/categories/${encodeURIComponent(category.slug || category.id)}` +
    (subcategory ? `?subcategory=${subcategory.id}` : "") +
    (subcategory && child ? `&child_category=${child.id}` : "");
</script>
<template>
    <ul v-if="mobile" class="no-scrollbar flex-1 overflow-y-auto px-4 pb-6">
        <li
            v-for="item in menu"
            :key="item.id"
            class="border-b border-stone/70"
        >
            <div class="flex items-center gap-3 py-3">
                <Link prefetch cache-for="15s"
                    :href="categoryHref(item)"
                    @click="closePanel"
                    class="flex min-w-0 flex-1 items-center gap-3"
                >
                    <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-lg border border-stone bg-blush">
                        <img
                            v-if="item.image"
                            :src="item.image"
                            :alt="item.name"
                            loading="lazy"
                            class="h-full w-full object-cover"
                        />
                        <span v-else class="text-sm font-bold uppercase text-ink">{{ item.name.charAt(0) }}</span>
                    </span>
                    <span class="truncate text-[13px] font-semibold uppercase tracking-[0.08em]">{{ item.name }}</span>
                </Link>
                <button
                    v-if="item.links.length"
                    type="button"
                    @click="toggleCategory(item.id)"
                    :aria-expanded="expanded === item.id"
                    :aria-label="`Show ${item.name} sub categories`"
                    class="grid h-9 w-9 shrink-0 place-items-center rounded-full text-lg hover:bg-blush"
                >
                    {{ expanded === item.id ? "−" : "+" }}
                </button>
            </div>
            <ul
                v-if="item.links.length && expanded === item.id"
                class="mb-3 ml-14 border-l border-stone pl-3"
            >
                <li v-for="link in item.links" :key="link.id">
                    <div class="flex items-center justify-between gap-2">
                        <Link prefetch cache-for="15s"
                            :href="categoryHref(item, link)"
                            @click="closePanel"
                            class="block min-w-0 flex-1 truncate py-2 text-sm text-neutral-700 hover:text-maroon"
                            >{{ link.name }}</Link
                        >
                        <button
                            v-if="link.children?.length"
                            type="button"
                            @click="expandedSub = expandedSub === link.id ? null : link.id"
                            :aria-expanded="expandedSub === link.id"
                            :aria-label="`Show ${link.name} child categories`"
                            class="grid h-8 w-8 shrink-0 place-items-center rounded-full hover:bg-blush"
                        >
                            {{ expandedSub === link.id ? "−" : "+" }}
                        </button>
                    </div>
                    <ul v-if="link.children?.length && expandedSub === link.id" class="mb-1 pl-3">
                        <li v-for="child in link.children" :key="child.id">
                            <Link prefetch cache-for="15s"
                                :href="categoryHref(item, link, child)"
                                @click="closePanel"
                                class="block py-1.5 text-[13px] text-muted hover:text-maroon"
                                >– {{ child.name }}</Link
                            >
                        </li>
                    </ul>
                </li>
            </ul>
        </li>
        <li v-if="!menu.length" class="py-8 text-center text-sm text-muted">No categories yet.</li>
    </ul>
    <ul
        v-else
        class="relative mx-auto flex max-w-7xl items-center justify-center gap-4 px-4 xl:gap-7"
    >
        <li v-for="item in visibleMenu" :key="item.id" class="group">
            <Link prefetch cache-for="15s"
                :href="categoryHref(item)"
                class="relative flex items-center gap-1 py-4 text-[11px] font-semibold uppercase tracking-[0.12em] transition-colors hover:text-maroon xl:text-[12px]"
                >{{ item.name
                }}<svg
                    v-if="item.links.length"
                    class="h-3 w-3 transition-transform group-hover:rotate-180"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                    viewBox="0 0 24 24"
                >
                    <path d="M6 9l6 6 6-6" /></svg
                ><span
                    class="absolute bottom-2.5 left-0 h-[2px] w-0 bg-maroon transition-all group-hover:w-full"
                ></span
            ></Link>
            <div
                v-if="item.links.length"
                class="invisible absolute left-1/2 top-full z-50 w-[760px] max-w-[95vw] -translate-x-1/2 translate-y-3 opacity-0 transition-all duration-300 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100"
            >
                <div
                    class="flex gap-8 border-t-2 border-ink bg-white p-6 shadow-2xl shadow-black/10"
                >
                    <Link prefetch cache-for="15s"
                        :href="categoryHref(item)"
                        class="relative block w-52 shrink-0 overflow-hidden"
                        ><img
                            v-if="item.image"
                            :src="item.image"
                            :alt="item.name"
                            loading="lazy"
                            class="h-64 w-full object-cover"
                        /><span
                            v-else
                            class="grid h-64 w-full place-items-center bg-blush px-4 text-center font-serif text-xl text-ink"
                            >{{ item.name }}</span
                        ><span
                            class="absolute bottom-3 left-3 bg-white px-3 py-1.5 text-[11px] font-medium"
                            >Shop {{ item.name }}</span
                        ></Link
                    >
                    <div class="flex flex-1 flex-col">
                        <p class="mb-2 font-serif text-2xl">{{ item.name }}</p>
                        <ul class="grid grid-cols-2 gap-x-8">
                            <li v-for="link in item.links" :key="link.id">
                                <Link prefetch cache-for="15s"
                                    :href="categoryHref(item, link)"
                                    class="flex border-b border-stone py-3 text-sm text-neutral-700 hover:text-maroon"
                                    >{{ link.name }}</Link
                                >
                            </li>
                        </ul>
                        <Link prefetch cache-for="15s"
                            :href="categoryHref(item)"
                            class="mt-auto self-start pt-5 text-sm font-medium underline decoration-maroon underline-offset-4"
                            >View all {{ item.name }}</Link
                        >
                    </div>
                </div>
            </div>
        </li>
        <li v-if="moreMenu.length" class="relative" @keydown.esc="moreOpen = false">
            <button type="button" class="flex items-center gap-1 py-4 text-[11px] font-semibold uppercase tracking-[0.12em] hover:text-maroon xl:text-[12px]"
                :aria-expanded="moreOpen" aria-controls="more-categories" @click="moreOpen = !moreOpen">
                More <span aria-hidden="true">{{ moreOpen ? '−' : '+' }}</span>
            </button>
            <ul v-if="moreOpen" id="more-categories" class="absolute right-0 top-full z-50 max-h-96 w-64 overflow-y-auto border-t-2 border-ink bg-white p-3 shadow-xl">
                <li v-for="item in moreMenu" :key="item.id">
                    <Link prefetch cache-for="15s" :href="categoryHref(item)" class="block px-3 py-2 text-sm hover:bg-blush hover:text-maroon" @click="moreOpen = false">{{ item.name }}</Link>
                    <ul v-if="item.links.length" class="pl-4">
                        <li v-for="link in item.links" :key="link.id">
                            <Link prefetch cache-for="15s" :href="categoryHref(item, link)" class="block px-3 py-1.5 text-xs text-muted hover:text-maroon" @click="moreOpen = false">{{ link.name }}</Link>
                        </li>
                    </ul>
                </li>
            </ul>
        </li>
    </ul>
</template>
