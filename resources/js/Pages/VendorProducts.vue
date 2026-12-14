<script setup>
import { ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { Pencil, Plus, Search, Trash2 } from "@lucide/vue";
import Swal from "sweetalert2";
import VendorLayout from "../Components/VendorLayout.vue";
import { taka, shortDate } from "../vendorFormat";

const props = defineProps({ records: Object, filters: Object });
const search = ref(props.filters?.search || "");
const tabs = [
    ["All", ""],
    ["Live", "approved"],
    ["Waiting review", "pending"],
    ["Rejected", "rejected"],
];
const approvalText = { approved: "Live", pending: "Waiting review", rejected: "Rejected" };

function filter(approval = props.filters?.approval) {
    router.get(
        "/vendor/products",
        { search: search.value || undefined, approval: approval || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
async function remove(product) {
    const answer = await Swal.fire({
        title: "Delete this product?",
        text: product.name,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Yes, delete",
        cancelButtonText: "No, keep it",
        confirmButtonColor: "#b42318",
    });
    if (answer.isConfirmed) router.delete(`/vendor/products/${product.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="My products" />
    <VendorLayout title="My products">
        <div class="page-heading">
            <div>
                <span class="eyebrow">YOUR CATALOG</span>
                <h1>My products</h1>
                <p>Every new or edited product is reviewed by the admin before it appears on the website.</p>
            </div>
            <Link href="/vendor/products/create" class="btn primary"><Plus :size="18" />Add product</Link>
        </div>
        <section class="panel">
            <div class="vm-tabs">
                <a
                    v-for="[label, value] in tabs"
                    :key="label"
                    href="#"
                    :class="{ active: (filters?.approval || '') === value }"
                    @click.prevent="filter(value)"
                    >{{ label }}</a
                >
            </div>
            <form class="admin-filter-bar" @submit.prevent="filter()">
                <label class="admin-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Search your products" /></label>
                <button class="btn primary" type="submit">Search</button>
            </form>
            <div v-if="records.data.length" class="vm-table-wrap">
                <table class="vm-table">
                    <thead>
                        <tr><th>Product</th><th class="num">Price</th><th class="num">Stock</th><th>Status</th><th>Updated</th><th></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="product in records.data" :key="product.id">
                            <td>
                                <div class="vm-product">
                                    <img v-if="product.image" :src="product.image" :alt="product.name" />
                                    <span v-else class="vm-thumb"></span>
                                    <div>
                                        <strong>{{ product.name }}</strong><small>{{ product.category }}</small>
                                        <p v-if="product.approval_status === 'rejected' && product.approval_note" class="vm-note">
                                            Admin note: {{ product.approval_note }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="num">
                                {{ taka(product.sale_price || product.regular_price) }}
                                <small v-if="product.sale_price">{{ taka(product.regular_price) }}</small>
                            </td>
                            <td class="num">{{ product.stock }}</td>
                            <td><span class="vm-badge" :class="product.approval_status">{{ approvalText[product.approval_status] }}</span></td>
                            <td>{{ shortDate(product.updated_at) }}</td>
                            <td>
                                <div class="vm-actions">
                                    <a v-if="product.status" :href="`/product/${product.id}`" target="_blank" rel="noopener" class="btn secondary">View</a>
                                    <Link :href="`/vendor/products/${product.id}/edit`" class="icon-button" :aria-label="'Edit ' + product.name"><Pencil :size="17" /></Link>
                                    <button class="icon-button danger" :aria-label="'Delete ' + product.name" @click="remove(product)"><Trash2 :size="17" /></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="vm-empty">
                <h3>{{ records.total || filters?.approval || filters?.search ? "No matching products" : "Add your first product" }}</h3>
                <p>Products you add are sent to the admin for approval.</p>
                <Link href="/vendor/products/create" class="btn primary">Add product</Link>
            </div>
            <div v-if="records.last_page > 1" class="table-footer">
                <span>{{ records.from }}–{{ records.to }} of {{ records.total }}</span>
                <div class="vm-actions">
                    <Link v-if="records.prev_page_url" :href="records.prev_page_url" class="btn secondary">Previous</Link>
                    <Link v-if="records.next_page_url" :href="records.next_page_url" class="btn secondary">Next</Link>
                </div>
            </div>
        </section>
    </VendorLayout>
</template>
