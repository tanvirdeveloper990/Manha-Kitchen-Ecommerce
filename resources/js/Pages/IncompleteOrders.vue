<script setup>
import { computed, ref, watch } from 'vue';
import { Search, ShoppingBag, ChevronLeft, ChevronRight, Eye, Trash2 } from '@lucide/vue';
import Swal from 'sweetalert2';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '../Components/AdminLayout.vue';
const props = defineProps({records:Object, search:String});
const search = ref(props.search || '');
const filter = () => router.get('/admin/orders/incomplete',{search:search.value},{preserveState:true,replace:true});
watch(() => props.search, value => search.value = value || '');
const pageLabel = (link, index) => index === 0 ? 'Previous' : index === props.records.links.length - 1 ? 'Next' : link.label;
const money = n => '\u09f3'+Number(n).toLocaleString('en-BD');
// "9 Nov 2026, 3:16 PM"
const activity = value => {
    const d = new Date(value);
    return d.toLocaleDateString('en-GB', {day:'numeric',month:'short',year:'numeric'}) + ', ' + d.toLocaleTimeString('en-US', {hour:'numeric',minute:'2-digit',hour12:true});
};
const selected = ref([]);
watch(() => props.records.data, rows => { const ids = new Set(rows.map(r => r.id)); selected.value = selected.value.filter(id => ids.has(id)); });
const allSelected = computed(() => props.records.data.length > 0 && props.records.data.every(r => selected.value.includes(r.id)));
const toggleAll = () => { selected.value = allSelected.value ? [] : props.records.data.map(r => r.id); };
const confirmDelete = (title, text) => Swal.fire({title, text, icon:'warning', showCancelButton:true, showCloseButton:true, confirmButtonText:'Yes, delete', cancelButtonText:'No, keep it', allowOutsideClick:false, confirmButtonColor:'#b42318'});
async function remove(record) {
    const answer = await confirmDelete('Delete this incomplete order?', `${record.customer_name || 'Guest'} · ${record.phone || 'no phone'} will be permanently removed.`);
    if (answer.isConfirmed) router.delete(`/admin/orders/incomplete/${record.id}`, {preserveScroll:true});
}
async function removeSelected() {
    if (!selected.value.length) return;
    const count = selected.value.length;
    const answer = await confirmDelete(`Delete ${count} incomplete ${count === 1 ? 'order' : 'orders'}?`, 'The selected records will be permanently removed.');
    if (answer.isConfirmed) router.post('/admin/orders/incomplete/delete-selected', {ids:selected.value}, {preserveScroll:true, onSuccess:() => { selected.value = []; }});
}
</script>
<template>
    <Head title="Incomplete Order" />
    <AdminLayout title="Incomplete Order">
        <div class="page-heading">
            <div><span class="eyebrow">SALES MANAGEMENT</span><h1>Incomplete Order</h1><p>Customers who added products to cart or started checkout. Active carts appear here too.</p></div>
            <span class="incomplete-count"><ShoppingBag :size="17" />{{ records.total }} incomplete</span>
        </div>
        <section class="panel incomplete-panel">
            <form class="admin-filter-bar" @submit.prevent="filter">
                <label class="admin-search"><Search :size="17" /><input v-model="search" type="search" placeholder="Search name or phone" aria-label="Search incomplete orders" /></label>
                <button type="submit" class="btn primary">Search</button>
                <button v-if="search" type="button" class="btn secondary" @click="search = ''; filter()">Clear</button>
            </form>
            <div v-if="selected.length" class="bulk-bar">
                <span><strong>{{ selected.length }}</strong> selected</span>
                <button type="button" class="btn secondary" @click="selected = []">Clear selection</button>
                <button type="button" class="btn danger-btn" @click="removeSelected"><Trash2 :size="16" />Delete selected</button>
            </div>
            <div class="table-scroll">
                <table class="incomplete-table">
                    <thead><tr><th class="check-col"><input type="checkbox" :checked="allSelected" :indeterminate.prop="selected.length > 0 && !allSelected" :disabled="!records.data.length" aria-label="Select all incomplete orders on this page" @change="toggleAll" /></th><th>Customer</th><th>Products</th><th>Subtotal</th><th>Stage</th><th>Last activity</th><th>Action</th></tr></thead>
                    <tbody>
                        <tr v-for="record in records.data" :key="record.id" :class="{ 'row-selected': selected.includes(record.id) }">
                            <td class="check-col"><input type="checkbox" :value="record.id" v-model="selected" :aria-label="`Select ${record.customer_name || 'Guest'}`" /></td>
                            <td><div class="customer-name"><span class="customer-avatar">{{ (record.customer_name || 'Guest').charAt(0).toUpperCase() }}</span><strong>{{ record.customer_name || 'Guest' }}</strong></div><div class="customer-detail">{{ record.phone || 'Phone not provided' }}</div><div v-if="record.address" class="customer-detail address">{{ record.address }}</div></td>
                            <td><div v-for="(item,index) in record.items" :key="index" class="product-line">{{ item.product_name }}<span v-if="item.variant_name" class="muted"> ({{ item.variant_name }})</span><span class="quantity">× {{ item.quantity }}</span></div></td>
                            <td class="amount">{{ money(record.subtotal) }}</td>
                            <td><span class="stage-badge" :class="{checkout:record.stage === 'checkout'}">{{ record.stage === 'checkout' ? 'Checkout' : 'Added to cart' }}</span></td>
                            <td class="activity">{{ activity(record.updated_at) }}</td>
                            <td><div class="row-actions"><Link :href="`/admin/orders/incomplete/${record.id}`" class="icon-button" :aria-label="`View incomplete order for ${record.customer_name || 'Guest'}`" title="View incomplete order"><Eye :size="18" /></Link><button type="button" class="icon-button danger" :aria-label="`Delete incomplete order for ${record.customer_name || 'Guest'}`" title="Delete" @click="remove(record)"><Trash2 :size="17" /></button></div></td>
                        </tr>
                        <tr v-if="!records.data.length"><td colspan="7" class="empty-state"><ShoppingBag :size="30" /><strong>No incomplete orders found</strong><span>{{ props.search ? 'Try a different customer name or phone number.' : 'Customer carts and checkout details will appear here.' }}</span></td></tr>
                    </tbody>
                </table>
            </div>
            <div v-if="records.total" class="incomplete-footer">
                <span>Showing <strong>{{ records.from }}–{{ records.to }}</strong> of <strong>{{ records.total }}</strong> entries</span>
                <nav class="incomplete-pagination" aria-label="Incomplete orders pagination">
                    <template v-for="(link,index) in records.links" :key="index">
                        <Link v-if="link.url" :href="link.url" class="page-button" :class="{selected:link.active}" :aria-current="link.active ? 'page' : undefined" preserve-scroll>
                            <ChevronLeft v-if="index === 0" :size="14" />{{ pageLabel(link,index) }}<ChevronRight v-if="index === records.links.length - 1" :size="14" />
                        </Link>
                        <span v-else class="page-button disabled" aria-disabled="true"><ChevronLeft v-if="index === 0" :size="14" />{{ pageLabel(link,index) }}<ChevronRight v-if="index === records.links.length - 1" :size="14" /></span>
                    </template>
                </nav>
            </div>
        </section>
    </AdminLayout>
</template>
<style scoped>
.incomplete-count{display:flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;background:var(--cream);color:var(--green);font-size:12px;white-space:nowrap}
.incomplete-panel{border-radius:16px;overflow:hidden}
.incomplete-table{width:100%;min-width:820px;border-collapse:collapse}
.check-col{width:40px}.check-col input{width:16px;height:16px;accent-color:var(--green);cursor:pointer}
.incomplete-table tbody tr.row-selected{background:#f0f6f1}
.row-actions{display:flex;gap:6px;align-items:center}
.icon-button.danger{color:#b42318}.icon-button.danger:hover{background:#fdecea;border-color:#f3c3bd}
.bulk-bar{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin:0 20px 14px;padding:10px 14px;border:1px solid #f3c3bd;border-radius:10px;background:#fff6f5;font-size:12px}.bulk-bar span{margin-right:auto;color:#7a271a}
.danger-btn{display:inline-flex;align-items:center;gap:6px;background:#b42318;border-color:#b42318;color:#fff}.danger-btn:hover{background:#912018}
.incomplete-table th,.incomplete-table td{padding:17px 20px;border-bottom:1px solid var(--line);text-align:left;font-size:12px;vertical-align:top}
.incomplete-table th{background:#f5f7f2;color:#758379;font-size:10px;text-transform:uppercase;letter-spacing:.06em}
.incomplete-table tbody tr:hover{background:#fafcf9}
.customer-name{display:flex;align-items:center;gap:10px}.customer-avatar{display:grid;place-items:center;width:32px;height:32px;flex-shrink:0;border-radius:50%;background:var(--cream);color:var(--green)}
.customer-detail{margin:6px 0 0 42px;color:var(--muted);font-size:11px}.address{max-width:240px;overflow-wrap:anywhere}.product-line{margin-bottom:7px;line-height:1.6}.product-line:last-child{margin-bottom:0}.muted{color:var(--muted)}.quantity{display:inline-block;margin-left:8px;color:var(--green);font-weight:600}.amount{font-weight:600;white-space:nowrap}.activity{color:var(--muted);white-space:nowrap}
.stage-badge{display:inline-flex;padding:6px 10px;border:1px solid #e4e9df;border-radius:7px;background:#f5f7f2;color:#72816c;font-size:10px;font-weight:600;white-space:nowrap}.stage-badge.checkout{background:#edf6f0;color:#24674f;border-color:#d7e9df}
.incomplete-table .empty-state{padding:52px 20px;text-align:center;color:var(--muted)}.empty-state>svg{display:block;margin:0 auto 12px;color:#8ba18f}.empty-state strong,.empty-state>span{display:block}.empty-state strong{margin-bottom:7px;color:var(--green);font-size:14px}
.incomplete-footer{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;padding:18px 20px;color:var(--muted);font-size:11px}.incomplete-footer strong{color:var(--green);font-weight:600}
.incomplete-pagination{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.incomplete-pagination .page-button{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-width:34px;min-height:34px;padding:7px 11px;box-sizing:border-box;border:1px solid var(--line);border-radius:7px;background:#fff;color:var(--green);font-size:11px;font-weight:500;text-decoration:none;transition:background .15s,border-color .15s}
.incomplete-pagination a:hover{background:#f0f6f1;border-color:#a8c4b2}.incomplete-pagination .selected{background:var(--green);border-color:var(--green);color:#fff}.incomplete-pagination .selected:hover{background:var(--green)}.incomplete-pagination .disabled{background:#f7f9f6;color:#a3ada6;cursor:default}.incomplete-pagination a:focus-visible{outline:2px solid #4c8c70;outline-offset:3px}
@media(max-width:560px){.incomplete-footer{align-items:flex-start;flex-direction:column;padding:16px}.incomplete-pagination .page-button{min-height:36px}.incomplete-count{font-size:11px;padding:8px 10px}}
</style>
