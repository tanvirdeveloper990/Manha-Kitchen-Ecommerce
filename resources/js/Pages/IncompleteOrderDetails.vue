<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ShoppingBag, UserRound, Clock3 } from '@lucide/vue';
import AdminLayout from '../Components/AdminLayout.vue';
defineProps({record:Object});
const money = value => '\u09f3' + Number(value || 0).toLocaleString('en-BD',{minimumFractionDigits:2});
const date = value => { const d = new Date(value); return d.toLocaleDateString('en-GB', {day:'numeric',month:'short',year:'numeric'}) + ', ' + d.toLocaleTimeString('en-US', {hour:'numeric',minute:'2-digit',hour12:true}); };
</script>

<template>
    <Head title="Incomplete order details" />
    <AdminLayout title="Incomplete order details">
        <Link href="/admin/orders/incomplete" class="back-link"><ArrowLeft :size="16" />Incomplete orders</Link>
        <div class="page-heading"><div><span class="eyebrow">INCOMPLETE ORDER DETAILS</span><h1>{{ record.customer_name || 'Guest' }}</h1><p>Products and customer details saved before an order was placed.</p></div><span class="stage-badge"><Clock3 :size="15" />{{ record.stage === 'checkout' ? 'Reached checkout' : 'Added to cart' }}</span></div>
        <section class="panel details-panel">
            <h2><UserRound :size="18" />Customer information</h2>
            <dl class="detail-grid">
                <div><dt>Name</dt><dd>{{ record.customer_name || 'Guest' }}</dd></div>
                <div><dt>Phone</dt><dd>{{ record.phone || 'Not provided' }}</dd></div>
                <div class="wide"><dt>Delivery address</dt><dd>{{ record.address || 'Not provided' }}</dd></div>
                <div><dt>First activity</dt><dd>{{ date(record.created_at) }}</dd></div>
                <div><dt>Last activity</dt><dd>{{ date(record.updated_at) }}</dd></div>
                <div><dt>Last recorded stage</dt><dd>{{ record.stage === 'checkout' ? 'Checkout — order not placed' : 'Cart — checkout not reached' }}</dd></div>
            </dl>
        </section>
        <section class="panel details-panel">
            <div class="products-heading"><h2><ShoppingBag :size="18" />Selected products</h2><span>{{ record.items.reduce((sum,item) => sum + Number(item.quantity),0) }} items</span></div>
            <div class="table-scroll"><table class="items-table">
                <thead><tr><th>Product</th><th>Variant</th><th>Quantity</th><th>Unit price</th><th>Total</th></tr></thead>
                <tbody><tr v-for="(item,index) in record.items" :key="index"><td><strong>{{ item.product_name }}</strong><small>Product #{{ item.product_id }}</small></td><td>{{ item.variant_name || 'Default' }}</td><td>{{ item.quantity }}</td><td>{{ money(item.unit_price) }}</td><td>{{ money(Number(item.unit_price) * Number(item.quantity)) }}</td></tr></tbody>
            </table></div>
            <div class="subtotal"><span>Product subtotal</span><strong>{{ money(record.subtotal) }}</strong></div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.details-panel{padding:24px;margin-bottom:20px;border-radius:16px}
h2{display:flex;align-items:center;gap:9px;margin:0;font-size:15px;color:var(--dark)}
.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 28px;margin:24px 0 0}
dt{margin-bottom:5px;font-size:11px;color:var(--muted)}dd{margin:0;font-size:13px;line-height:1.6;white-space:pre-wrap;overflow-wrap:anywhere}.wide{grid-column:1/-1}
.stage-badge{display:inline-flex;align-items:center;gap:7px;padding:9px 12px;border:1px solid #d7e9df;border-radius:8px;background:#edf6f0;color:#24674f;font-size:11px}
.products-heading{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding-bottom:18px}.products-heading>span{font-size:11px;color:var(--muted)}
.table-scroll{overflow:auto}.items-table{width:100%;min-width:580px;border-collapse:collapse;font-size:12px}.items-table th,.items-table td{text-align:left;padding:14px 12px;border-bottom:1px solid var(--line)}.items-table th{background:#f5f7f2;font-size:10px;text-transform:uppercase;letter-spacing:.05em;color:var(--muted)}.items-table small{display:block;color:var(--muted);margin-top:5px;font-size:10px}
.subtotal{display:flex;justify-content:space-between;align-items:center;gap:20px;margin:22px 0 0 auto;max-width:350px;color:var(--green);font-size:13px}.subtotal strong{font-size:21px;white-space:nowrap}
@media(max-width:600px){.details-panel{padding:18px}.detail-grid{grid-template-columns:1fr}.subtotal{max-width:none}}
</style>
