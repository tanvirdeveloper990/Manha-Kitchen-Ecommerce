<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { PackagePlus, Wallet } from "@lucide/vue";
import VendorLayout from "../Components/VendorLayout.vue";
import { taka, shortDate, statusLabel } from "../vendorFormat";

defineProps({ summary: Object, products: Object, recentOrders: Array });
</script>

<template>
    <Head title="Seller dashboard" />
    <VendorLayout title="Dashboard">
        <div class="page-heading">
            <div>
                <span class="eyebrow">SELLER CENTER</span>
                <h1>Welcome, {{ $page.props.vendorPanel?.shop_name }}</h1>
                <p>Your sales, earnings and products at a glance.</p>
            </div>
            <Link href="/vendor/products/create" class="btn primary"><PackagePlus :size="18" />Add product</Link>
        </div>

        <div class="vm-stats">
            <div class="vm-stat highlight">
                <small>Available to withdraw</small>
                <strong>{{ taka(summary.available) }}</strong>
                <span>From completed orders</span>
            </div>
            <div class="vm-stat warn">
                <small>Pending earnings</small>
                <strong>{{ taka(summary.pending_earning) }}</strong>
                <span>Orders not completed yet</span>
            </div>
            <div class="vm-stat">
                <small>Total earned</small>
                <strong>{{ taka(summary.earned) }}</strong>
                <span>After commission {{ taka(summary.commission) }}</span>
            </div>
            <div class="vm-stat">
                <small>Orders</small>
                <strong>{{ summary.orders }}</strong>
                <span>Withdrawn {{ taka(summary.withdrawn) }}</span>
            </div>
        </div>

        <div class="vm-grid">
            <section class="vm-card">
                <div class="vm-card-head">
                    <div>
                        <h3>Recent orders</h3>
                        <p>Orders that include your products. Delivery is handled by the admin.</p>
                    </div>
                    <Link href="/vendor/orders">View all</Link>
                </div>
                <div v-if="recentOrders.length" class="vm-table-wrap">
                    <table class="vm-table">
                        <thead>
                            <tr><th>Order</th><th>Customer</th><th>Status</th><th class="num">Your earning</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="order in recentOrders" :key="order.id">
                                <td><Link :href="`/vendor/orders/${order.id}`">#{{ order.number }}</Link><small>{{ shortDate(order.created_at) }}</small></td>
                                <td>{{ order.customer_name }}<small>{{ order.items }} item(s)</small></td>
                                <td><span class="vm-badge" :class="order.status">{{ statusLabel(order.status) }}</span></td>
                                <td class="num">{{ taka(order.earning) }}<small>of {{ taka(order.total) }}</small></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="vm-empty"><h3>No orders yet</h3><p>Orders for your products will show up here.</p></div>
            </section>

            <div>
                <section class="vm-card">
                    <div class="vm-card-head">
                        <h3>Products</h3>
                        <Link href="/vendor/products">Manage</Link>
                    </div>
                    <div class="vm-tabs">
                        <Link href="/vendor/products?approval=approved">Live <span>{{ products.approved }}</span></Link>
                        <Link href="/vendor/products?approval=pending">Waiting review <span>{{ products.pending }}</span></Link>
                        <Link href="/vendor/products?approval=rejected">Rejected <span>{{ products.rejected }}</span></Link>
                    </div>
                    <p class="vm-note info">New and edited products are hidden until the admin approves them.</p>
                </section>
                <section class="vm-card">
                    <div class="vm-card-head">
                        <h3>Payouts</h3>
                        <Link href="/vendor/earnings">Withdraw</Link>
                    </div>
                    <p class="vendor-line">
                        <Wallet :size="16" style="vertical-align: -3px" />
                        {{ taka(summary.available) }} ready · {{ taka(summary.requested) }} requested · {{ taka(summary.withdrawn) }} paid out
                    </p>
                </section>
            </div>
        </div>
    </VendorLayout>
</template>
