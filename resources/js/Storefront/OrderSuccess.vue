<script setup>
import OrderDiscountRows from "../Components/OrderDiscountRows.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import {
    ArrowLeft,
    Check,
    Download,
    MapPin,
    PackageCheck,
    Search,
    ShieldCheck,
} from "@lucide/vue";
import StorefrontLayout from "./StorefrontLayout.vue";
import { provide } from 'vue';
import { createStorefrontContext } from './storefrontContext';

const props = defineProps({
    order: Object,
    invoiceDownloadUrl: String,
    clearCart: Boolean,
});
if (props.clearCart && !window.sessionStorage.getItem(`storefront-cleared-order-${props.order.id}`)) {
    window.sessionStorage.removeItem('storefront-cart');
    window.sessionStorage.setItem(`storefront-cleared-order-${props.order.id}`, '1');
}
const storefront = createStorefrontContext();
provide('storefront', storefront);
const settings = usePage().props.storeSettings || {};
const orderNumber = 10000 + props.order.id;
const taka = (amount) =>
    "৳" +
    Number(amount || 0).toLocaleString("en-BD", {
        minimumFractionDigits: 2,
    });
const statusLabel = (status) =>
    ({
        cash_on_delivery: "Cash on delivery",
        on_the_way: "On the way",
        on_hold: "On hold",
        inside_dhaka: "Inside Dhaka",
        outside_dhaka: "Outside Dhaka",
    })[status] || status.charAt(0).toUpperCase() + status.slice(1);
</script>

<template>
    <Head :title="`Order #${orderNumber} confirmed`" />
    <StorefrontLayout>
        <main class="success-page">
            <section class="success-card">
                <div class="success-mark">
                    <Check :size="34" :stroke-width="2.6" />
                </div>
                <p class="success-eyebrow">ORDER RECEIVED</p>
                <h1>Thank you, {{ order.customer_name }}!</h1>
                <p class="success-message">
                    Your order has been placed successfully. We’ll contact you
                    at <strong>{{ order.phone }}</strong> to confirm delivery.
                </p>
                <p
                    v-if="order.payment_method !== 'cash_on_delivery'"
                    class="payment-banner"
                    :class="{ paid: order.payment_status === 'paid' }"
                >
                    <strong>{{ order.payment_status === 'paid' ? 'Payment verified' : 'Payment not confirmed' }}</strong>
                    · {{ order.status === 'on_hold' ? 'Your payment needs a manual review.' : (order.payment_status === 'paid' ? 'Your payment was received successfully.' : 'Keep your order number and contact us if you need help.') }}
                </p>

                <div class="order-meta">
                    <div>
                        <span>Order number</span>
                        <strong class="order-number">#{{ orderNumber }}</strong>
                    </div>
                    <div>
                        <span>Date</span>
                        <strong>{{ new Date(order.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) }}</strong>
                    </div>
                    <div>
                        <span>Total</span>
                        <strong>{{ taka(order.total) }}</strong>
                    </div>
                    <div>
                        <span>Payment</span>
                        <strong>{{ statusLabel(order.payment_method) }}</strong>
                    </div>
                </div>
            </section>

            <div class="receipt-grid">
                <section class="receipt-card items-card">
                    <div class="receipt-heading">
                        <span class="receipt-icon"><PackageCheck :size="19" /></span>
                        <div>
                            <h2>Order details</h2>
                            <p>
                                {{ order.items.length }}
                                {{ order.items.length === 1 ? "product" : "products" }}
                            </p>
                        </div>
                    </div>
                    <div class="receipt-items">
                        <article
                            v-for="item in order.items"
                            :key="item.id"
                            class="receipt-item"
                        >
                            <div class="receipt-item-copy">
                                <strong>{{ item.product_name }}</strong>
                                <span v-if="item.variant_name">{{ item.variant_name }}</span>
                                <small>{{ item.quantity }} × {{ taka(item.unit_price) }}</small>
                            </div>
                            <strong class="receipt-line-total">{{ taka(item.total) }}</strong>
                        </article>
                    </div>
                    <div class="receipt-totals">
                        <div>
                            <span>Subtotal</span>
                            <strong>{{ taka(order.subtotal) }}</strong>
                        </div>
                        <div>
                            <span>Delivery charge</span>
                            <strong>{{ Number(order.delivery_fee) > 0 ? taka(order.delivery_fee) : "Free" }}</strong>
                        </div>
                        <OrderDiscountRows :order="order" :format="taka"/>
                        <div class="receipt-grand-total">
                            <span>Total payable</span>
                            <strong>{{ taka(order.total) }}</strong>
                        </div>
                    </div>
                </section>

                <aside class="receipt-card delivery-card">
                    <div class="receipt-heading">
                        <span class="receipt-icon"><MapPin :size="19" /></span>
                        <div>
                            <h2>Delivery &amp; payment</h2>
                            <p>Information saved with your order</p>
                        </div>
                    </div>
                    <dl class="delivery-details">
                        <dt>Recipient</dt>
                        <dd>{{ order.customer_name }}</dd>
                        <dt>Phone</dt>
                        <dd>{{ order.phone }}</dd>
                        <template v-if="order.email">
                            <dt>Email</dt>
                            <dd>{{ order.email }}</dd>
                        </template>
                        <dt>Delivery area</dt>
                        <dd>{{ statusLabel(order.area) }}</dd>
                        <dt>Address</dt>
                        <dd>{{ order.address }}</dd>
                        <dt>Payment method</dt>
                        <dd>{{ statusLabel(order.payment_method) }}</dd>
                        <dt>Payment status</dt>
                        <dd>{{ statusLabel(order.payment_status) }}</dd>
                        <template v-if="order.customer_note">
                            <dt>Order note</dt>
                            <dd>{{ order.customer_note }}</dd>
                        </template>
                    </dl>
                    <p class="delivery-status-note">
                        <ShieldCheck :size="16" />
                        <span>Your order is currently <strong>{{ statusLabel(order.status) }}</strong>.</span>
                    </p>
                </aside>
            </div>

            <!-- Actions sit at the very end, with the invoice download as the last button. -->
            <section class="success-actions">
                <p class="success-footer-note">
                    {{ settings.company_name || "Thank you for shopping with us" }}
                    <span> · </span>
                    We appreciate your order.
                </p>
                <div class="success-buttons">
                    <Link href="/" class="continue-shopping">
                        <ArrowLeft :size="16" /> Continue shopping
                    </Link>
                    <Link :href="`/track-order?order_id=${orderNumber}`" class="track-order">
                        <Search :size="16" /> Track order
                    </Link>
                    <a :href="invoiceDownloadUrl" class="download-invoice" download>
                        <Download :size="17" /> Download invoice
                    </a>
                </div>
            </section>
        </main>
    </StorefrontLayout>
</template>

<style scoped>
.success-page {
    box-sizing: border-box;
    width: min(1120px, 100%);
    min-height: 62vh;
    margin: 0 auto;
    padding: 40px 22px 64px;
    color: #0f172a;
}
.success-card {
    position: relative;
    display: grid;
    justify-items: center;
    overflow: hidden;
    border: 1px solid #d1fae5;
    border-radius: 24px;
    background:
        radial-gradient(ellipse at 50% -20%, #d1fae5 0, transparent 60%),
        #fff;
    padding: clamp(28px, 5vw, 46px) clamp(16px, 4vw, 40px) clamp(22px, 4vw, 32px);
    text-align: center;
    box-shadow: 0 15px 50px #0f172a0a;
    animation: receipt-arrive 0.6s ease both;
}
.success-mark {
    display: grid;
    width: 78px;
    height: 78px;
    place-items: center;
    border: 6px solid #d1fae5;
    border-radius: 50%;
    background: #059669;
    color: #fff;
    box-shadow: 0 0 0 8px #ecfdf5;
    animation: confirmation-pop 0.65s ease both;
}
.success-eyebrow {
    margin-top: 20px;
    color: #059669;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 0.22em;
}
.success-card h1 {
    margin-top: 8px;
    font-size: clamp(24px, 4vw, 38px);
    font-weight: 750;
    letter-spacing: -0.8px;
    line-height: 1.2;
}
.success-message {
    max-width: 540px;
    margin-top: 10px;
    color: #475569;
    font-size: 14px;
    line-height: 1.8;
}
.success-message strong {
    color: #0f172a;
}
.payment-banner {
    margin-top: 14px;
    border: 1px solid #fde68a;
    border-radius: 12px;
    background: #fffbeb;
    padding: 10px 14px;
    color: #78350f;
    font-size: 13px;
}
.payment-banner.paid {
    border-color: #a7f3d0;
    background: #ecfdf5;
    color: #065f46;
}
.order-meta {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    width: min(760px, 100%);
    margin-top: 26px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    background: #fff;
}
.order-meta > div {
    display: grid;
    gap: 5px;
    padding: 14px 12px;
}
.order-meta > div + div {
    border-left: 1px solid #e2e8f0;
}
.order-meta span {
    color: #64748b;
    font-size: 10px;
    font-weight: 650;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}
.order-meta strong {
    overflow-wrap: anywhere;
    color: #0f172a;
    font-size: 14px;
}
.order-meta .order-number {
    color: #047857;
    font-size: 17px;
}
.receipt-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(280px, 0.85fr);
    align-items: start;
    gap: 24px;
    margin-top: 24px;
}
.receipt-card {
    min-width: 0;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    background: #fff;
    padding: 26px;
    box-shadow: 0 8px 32px #0f172a06;
    animation: receipt-arrive 0.6s 0.12s ease both;
}
.receipt-heading {
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 16px;
}
.receipt-icon {
    display: grid;
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    place-items: center;
    border-radius: 12px;
    background: #ecfdf5;
    color: #047857;
}
.receipt-heading h2 {
    color: #0f172a;
    font-size: 17px;
    font-weight: 700;
}
.receipt-heading p {
    margin-top: 3px;
    color: #64748b;
    font-size: 12px;
}
.receipt-item {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
    border-bottom: 1px dashed #e2e8f0;
    padding: 16px 0;
}
.receipt-item-copy {
    display: grid;
    min-width: 0;
    gap: 4px;
}
.receipt-item-copy strong,
.receipt-line-total {
    color: #0f172a;
    font-size: 14px;
}
.receipt-item-copy span,
.receipt-item-copy small {
    color: #64748b;
    font-size: 12px;
}
.receipt-line-total {
    flex: 0 0 auto;
    white-space: nowrap;
}
.receipt-totals {
    display: grid;
    gap: 12px;
    padding-top: 18px;
}
.receipt-totals > div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    color: #475569;
    font-size: 13px;
}
.receipt-totals strong {
    color: #0f172a;
    font-weight: 650;
}
.receipt-totals .receipt-grand-total {
    margin-top: 4px;
    border-radius: 12px;
    background: #ecfdf5;
    padding: 14px 16px;
    color: #065f46;
    font-size: 15px;
    font-weight: 700;
}
.receipt-grand-total strong {
    color: #047857;
    font-size: 22px;
    letter-spacing: -0.5px;
}
.delivery-details {
    display: grid;
    grid-template-columns: minmax(96px, 0.45fr) minmax(0, 1fr);
    gap: 14px 14px;
    margin: 0;
    padding-top: 18px;
    font-size: 13px;
}
.delivery-details dt {
    color: #64748b;
}
.delivery-details dd {
    margin: 0;
    overflow-wrap: anywhere;
    color: #0f172a;
    font-weight: 600;
}
.delivery-status-note {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 20px;
    border-radius: 12px;
    background: #f8fafc;
    padding: 13px 14px;
    color: #334155;
    font-size: 12px;
}
.delivery-status-note svg {
    flex: 0 0 auto;
    color: #047857;
}
.delivery-status-note strong {
    color: #047857;
}
.success-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-top: 24px;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    background: #fff;
    padding: 18px 22px;
}
.success-footer-note {
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
}
.success-footer-note span {
    padding-inline: 4px;
}
.success-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.download-invoice,
.continue-shopping,
.track-order {
    display: inline-flex;
    min-height: 46px;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 1px solid #047857;
    border-radius: 12px;
    padding: 0 20px;
    font-size: 13px;
    font-weight: 650;
    transition: background-color 150ms ease, color 150ms ease;
}
.continue-shopping,
.track-order {
    background: #fff;
    color: #047857;
}
.continue-shopping:hover,
.track-order:hover {
    background: #ecfdf5;
}
.download-invoice {
    background: #047857;
    color: #fff;
}
.download-invoice:hover {
    background: #065f46;
}
@keyframes receipt-arrive {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: none; }
}
@keyframes confirmation-pop {
    from { opacity: 0; transform: scale(0.7); }
    to { opacity: 1; transform: scale(1); }
}
@media (prefers-reduced-motion: reduce) {
    .success-card, .success-mark, .receipt-card { animation: none; }
}
@media (max-width: 760px) {
    .success-page { padding: 22px 12px 44px; }
    .receipt-grid { grid-template-columns: 1fr; gap: 16px; margin-top: 16px; }
    .receipt-card { padding: 20px; }
    .order-meta { grid-template-columns: 1fr 1fr; }
    .order-meta > div:nth-child(3) { border-left: 0; }
    .order-meta > div:nth-child(n + 3) { border-top: 1px solid #e2e8f0; }
    .success-actions { flex-direction: column; align-items: stretch; margin-top: 16px; padding: 18px; text-align: center; }
    .success-buttons { flex-direction: column; }
    .success-buttons a { width: 100%; box-sizing: border-box; }
}
@media (max-width: 380px) {
    .receipt-card { padding: 16px; }
    .receipt-item-copy strong, .receipt-line-total { font-size: 13px; }
    .delivery-details { grid-template-columns: 84px minmax(0, 1fr); font-size: 12px; }
}
</style>
