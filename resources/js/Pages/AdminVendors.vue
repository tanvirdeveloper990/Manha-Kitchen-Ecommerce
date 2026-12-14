<script setup>
import { computed, ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { Pencil, Plus, Search } from "@lucide/vue";
import AdminLayout from "../Components/AdminLayout.vue";
import VendorStatusDialog from "../Components/VendorStatusDialog.vue";
import { shortDate } from "../vendorFormat";
import "../../css/vendor.css";

const props = defineProps({ records: Object, counts: Object, filters: Object });
const search = ref(props.filters?.search || "");
const dialog = ref({ vendor: null, status: "" });
const total = computed(() => Object.values(props.counts || {}).reduce((sum, count) => sum + Number(count), 0));
const tabs = [
    ["All", ""],
    ["Pending", "pending"],
    ["Approved", "approved"],
    ["Rejected", "rejected"],
    ["Suspended", "suspended"],
];
const filter = (status = props.filters?.status) =>
    router.get("/admin/vendors", { search: search.value || undefined, status: status || undefined }, { preserveState: true, replace: true });
const open = (vendor, status) => (dialog.value = { vendor, status });
</script>

<template>
    <Head title="Vendors" />
    <AdminLayout title="Vendors">
        <div class="page-heading">
            <div>
                <span class="eyebrow">MARKETPLACE</span>
                <h1>Vendors</h1>
                <p>Approve seller applications and set each vendor's commission. A vendor cannot be activated without a commission.</p>
            </div>
            <Link href="/admin/vendors/create" class="btn primary"><Plus :size="18" />Add vendor</Link>
        </div>
        <section class="panel">
            <div class="vm-tabs">
                <a v-for="[label, value] in tabs" :key="label" href="#" :class="{ active: (filters?.status || '') === value }" @click.prevent="filter(value)"
                    >{{ label }} <span>{{ value ? counts?.[value] || 0 : total }}</span></a
                >
            </div>
            <form class="admin-filter-bar" @submit.prevent="filter()">
                <label class="admin-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Shop, owner, email or phone" /></label>
                <button class="btn primary" type="submit">Search</button>
            </form>
            <div v-if="records.data.length" class="vm-table-wrap">
                <table class="vm-table">
                    <thead>
                        <tr><th>Shop</th><th>Owner</th><th class="num">Commission</th><th class="num">Products</th><th>Status</th><th>Joined</th><th></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="vendor in records.data" :key="vendor.id">
                            <td><Link :href="`/admin/vendors/${vendor.id}/edit`">{{ vendor.shop_name }}</Link><small>{{ vendor.phone }}</small></td>
                            <td>{{ vendor.owner }}<small>{{ vendor.email }}</small></td>
                            <td class="num">
                                <template v-if="vendor.commission_rate !== null">{{ vendor.commission_rate }}%</template>
                                <span v-else class="vm-badge pending">Not set</span>
                            </td>
                            <td class="num">
                                {{ vendor.products }}
                                <small v-if="vendor.pending_products"
                                    ><Link :href="`/admin/products?approval=pending&vendor_id=${vendor.id}`">{{ vendor.pending_products }} to review</Link></small
                                >
                            </td>
                            <td><span class="vm-badge" :class="vendor.status">{{ vendor.status }}</span></td>
                            <td>{{ shortDate(vendor.created_at) }}</td>
                            <td>
                                <div class="vm-actions">
                                    <button v-if="vendor.status !== 'approved'" class="btn primary" @click="open(vendor, 'approved')">Approve</button>
                                    <button v-if="vendor.status === 'pending'" class="btn secondary" @click="open(vendor, 'rejected')">Reject</button>
                                    <button v-if="vendor.status === 'approved'" class="btn secondary" @click="open(vendor, 'suspended')">Suspend</button>
                                    <Link :href="`/admin/vendors/${vendor.id}/edit`" class="icon-button" :aria-label="'Edit ' + vendor.shop_name"><Pencil :size="17" /></Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="vm-empty"><h3>No vendors here</h3><p>Seller applications from the website appear in Pending.</p></div>
            <div v-if="records.last_page > 1" class="table-footer">
                <span>{{ records.from }}–{{ records.to }} of {{ records.total }}</span>
                <div class="vm-actions">
                    <Link v-if="records.prev_page_url" :href="records.prev_page_url" class="btn secondary">Previous</Link>
                    <Link v-if="records.next_page_url" :href="records.next_page_url" class="btn secondary">Next</Link>
                </div>
            </div>
        </section>
        <VendorStatusDialog :vendor="dialog.vendor" :status="dialog.status" @close="dialog = { vendor: null, status: '' }" />
    </AdminLayout>
</template>
