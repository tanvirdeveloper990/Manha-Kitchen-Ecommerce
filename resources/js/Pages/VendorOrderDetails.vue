<script setup>
import { computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import { ArrowLeft } from "@lucide/vue";
import VendorLayout from "../Components/VendorLayout.vue";
import { taka, shortDate, statusLabel } from "../vendorFormat";

const props = defineProps({ order: Object, items: Array });
const sum = (key) => props.items.reduce((total, item) => total + Number(item[key]), 0);
const totals = computed(() => ({ sale: sum("total"), commission: sum("commission_amount"), earning: sum("vendor_earning") }));
const areaLabel = { inside_dhaka: "Inside Dhaka", outside_dhaka: "Outside Dhaka" };
</script>

<template>
    <Head :title="`Order #${order.number}`" />
    <VendorLayout title="Order details">
        <Link href="/vendor/orders" class="back-link"><ArrowLeft :size="16" />All orders</Link>
        <div class="page-heading">
            <div>
                <span class="eyebrow">ORDER #{{ order.number }}</span>
                <h1>{{ order.customer_name }}</h1>
                <p>Placed {{ shortDate(order.created_at) }} · {{ areaLabel[order.area] || order.area }}</p>
            </div>
            <span class="vm-badge" :class="order.status" style="font-size: 13px; padding: 7px 14px">{{ statusLabel(order.status) }}</span>
        </div>

        <div class="vm-stats">
            <div class="vm-stat"><small>Your products sold</small><strong>{{ taka(totals.sale) }}</strong></div>
            <div class="vm-stat warn"><small>Admin commission</small><strong>{{ taka(totals.commission) }}</strong></div>
            <div class="vm-stat highlight"><small>Your earning</small><strong>{{ taka(totals.earning) }}</strong></div>
            <div class="vm-stat">
                <small>Payout status</small>
                <strong style="font-size: 16px">{{ order.status === "completed" ? "Ready to withdraw" : order.status === "cancelled" ? "Cancelled" : "After delivery" }}</strong>
            </div>
        </div>

        <section class="vm-card">
            <div class="vm-card-head"><h3>Your items in this order</h3></div>
            <div class="vm-table-wrap">
                <table class="vm-table">
                    <thead>
                        <tr><th>Product</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th><th class="num">Commission</th><th class="num">You get</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in items" :key="item.id">
                            <td><strong>{{ item.name }}</strong><small v-if="item.variant">{{ item.variant }}</small></td>
                            <td class="num">{{ taka(item.unit_price) }}</td>
                            <td class="num">{{ item.quantity }}</td>
                            <td class="num">{{ taka(item.total) }}</td>
                            <td class="num">{{ taka(item.commission_amount) }}<small>{{ item.commission_rate }}%</small></td>
                            <td class="num"><strong>{{ taka(item.vendor_earning) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="vm-note info" style="margin-top: 16px">
                The admin handles packing, courier delivery and customer payment for this order. Your earning becomes available to withdraw once the order is completed.
            </p>
        </section>
    </VendorLayout>
</template>
