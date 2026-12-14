<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import VendorLayout from "../Components/VendorLayout.vue";
import { taka, shortDate, statusLabel } from "../vendorFormat";

const props = defineProps({ records: Object, filters: Object });
const tabs = [
    ["All", ""],
    ["Pending", "pending"],
    ["Processing", "processing"],
    ["Courier", "courier"],
    ["Completed", "completed"],
    ["Cancelled", "cancelled"],
];
const filter = (status) =>
    router.get("/vendor/orders", { status: status || undefined }, { preserveState: true, replace: true });
</script>

<template>
    <Head title="Orders" />
    <VendorLayout title="Orders">
        <div class="page-heading">
            <div>
                <span class="eyebrow">YOUR SALES</span>
                <h1>Orders</h1>
                <p>Orders that include your products. The admin confirms, ships and collects payment; your share is shown per order.</p>
            </div>
        </div>
        <section class="panel">
            <div class="vm-tabs">
                <a
                    v-for="[label, value] in tabs"
                    :key="label"
                    href="#"
                    :class="{ active: (filters?.status || '') === value }"
                    @click.prevent="filter(value)"
                    >{{ label }}</a
                >
            </div>
            <div v-if="records.data.length" class="vm-table-wrap">
                <table class="vm-table">
                    <thead>
                        <tr><th>Order</th><th>Date</th><th>Customer</th><th class="num">Items</th><th>Status</th><th class="num">Sale</th><th class="num">Your earning</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="order in records.data" :key="order.id">
                            <td><Link :href="`/vendor/orders/${order.id}`">#{{ order.number }}</Link></td>
                            <td>{{ shortDate(order.created_at) }}</td>
                            <td>{{ order.customer_name }}</td>
                            <td class="num">{{ order.items }}</td>
                            <td><span class="vm-badge" :class="order.status">{{ statusLabel(order.status) }}</span></td>
                            <td class="num">{{ taka(order.total) }}</td>
                            <td class="num"><strong>{{ taka(order.earning) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="vm-empty"><h3>No orders here</h3><p>When customers buy your products, the orders appear here.</p></div>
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
