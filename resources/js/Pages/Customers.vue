<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import Swal from 'sweetalert2';
import { Eye, Search, Users, ShieldBan, ShieldCheck, Trash2 } from '@lucide/vue';
import AdminLayout from '../Components/AdminLayout.vue';
const props = defineProps({ records: Object, search: String });
const query = ref(props.search || '');
watch(() => props.search, value => query.value = value || '');
function filter() {
    router.get('/admin/customers', { search: query.value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
}
const selected = ref([]);
const deleting = ref(false);
const keyFor = row => row.kind + '-' + row.id;
const allSelected = computed(() => props.records.data.length > 0 && props.records.data.every(row => selected.value.includes(keyFor(row))));
watch(() => props.records.data, () => { selected.value = []; });
function toggleAll() { selected.value = allSelected.value ? [] : props.records.data.map(keyFor); }
async function remove(customer = null) {
    if (deleting.value) return;
    const rows = customer ? [customer] : props.records.data.filter(row => selected.value.includes(keyFor(row)));
    if (!rows.length) return;
    const answer = await Swal.fire({ title: customer ? 'Delete this customer?' : 'Delete ' + rows.length + ' customers?', text: 'Customer entries will be removed. Existing orders will be kept. Accounts without orders will be permanently deleted.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#b42318' });
    if (!answer.isConfirmed) return;
    deleting.value = true;
    const options = { preserveScroll: true, onSuccess: () => { selected.value = []; }, onError: errors => Swal.fire({icon:'error',title:'Unable to delete',text:Object.values(errors)[0]}), onFinish: () => { deleting.value = false; } };
    if (customer) router.delete('/admin/customers/' + customer.kind + '/' + customer.id, options);
    else router.post('/admin/customers/bulk-delete', {customers: rows.map(({kind, id}) => ({kind, id}))}, options);
}
const blocking = ref(null);
async function setIpBlock(customer) {
    if (!customer.ip_address || blocking.value) return;
    const blocked = !Boolean(Number(customer.ip_blocked));
    const result = await Swal.fire({
        title: blocked ? 'Block this IP address?' : 'Unblock this IP address?',
        text: blocked ? `IP ${customer.ip_address}: everyone using this IP will be unable to place orders.` : `Allow orders again from IP ${customer.ip_address}.`,
        icon: 'warning', showCancelButton:true, showCloseButton:true,
        confirmButtonText: blocked ? 'Block IP' : 'Unblock IP', cancelButtonText:'Cancel',
        confirmButtonColor: blocked ? '#b42318' : '#24674f',
    });
    if (!result.isConfirmed) return;
    blocking.value = `${customer.kind}-${customer.id}`;
    router.put(`/admin/customers/${customer.kind}/${customer.id}/ip-block`, {blocked}, {
        preserveScroll:true,
        onError: errors => Swal.fire({icon:'error',title:'Unable to update IP',text:Object.values(errors)[0]}),
        onFinish: () => { blocking.value = null; },
    });
}
const date = value => new Date(value).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
</script>

<template>
    <Head title="All customers" />
    <AdminLayout title="Customers">
        <div class="page-heading">
            <div><span class="eyebrow">CUSTOMERS</span><h1>All customers</h1><p>View customer checkout details for each order.</p></div>
            <span class="customer-count"><Users :size="18" />{{ records.total }} customers</span>
        </div>
        <section class="panel">
            <form class="admin-filter-bar" @submit.prevent="filter">
                <label class="admin-search"><Search :size="17" /><input v-model="query" type="search" placeholder="Search name, email or phone" aria-label="Search customers" /></label>
                <button type="submit" class="btn primary">Search</button>
                <button v-if="query" type="button" class="btn secondary" @click="query = ''; filter()">Clear</button>
            </form>
            <div v-if="records.data.length" class="selection-bar" :class="{active:selected.length}">
                <button type="button" class="btn secondary" :disabled="deleting" @click="toggleAll">{{ allSelected ? 'Clear selection' : 'Select all on this page' }}</button>
                <span>{{ selected.length }} selected</span>
                <button v-if="selected.length" type="button" class="btn danger-button" :disabled="deleting" @click="remove()"><Trash2 :size="16" />Delete selected ({{ selected.length }})</button>
            </div>
            <div class="table-scroll">
                <table class="customers-table">
                    <thead><tr><th><input type="checkbox" :checked="allSelected" :disabled="deleting" aria-label="Select all customers on this page" @change="toggleAll" /></th><th>Customer</th><th>Email</th><th>Phone</th><th>Address</th><th>Order</th><th>Ordered</th><th>IP address</th><th class="actions-column">Actions</th></tr></thead>
                    <tbody>
                        <tr v-for="customer in records.data" :key="`${customer.kind}-${customer.id}`">
                            <td><input v-model="selected" type="checkbox" :value="keyFor(customer)" :disabled="deleting" :aria-label="`Select ${customer.name}`" /></td>
                            <td><div class="customer-name"><span class="customer-avatar">{{ (customer.name || '?').charAt(0).toUpperCase() }}</span><strong>{{ customer.name }}</strong></div></td>
                            <td>{{ customer.email || '—' }}</td><td>{{ customer.phone || '—' }}</td><td>{{ customer.address || '—' }}</td><td>{{ customer.kind === 'order' ? '#' + (10000 + Number(customer.id)) : '—' }}</td><td>{{ customer.last_order_at ? date(customer.last_order_at) : '—' }}</td>
                            <td><span class="customer-ip">{{ customer.ip_address || 'IP not recorded' }}</span><span v-if="Number(customer.ip_blocked)" class="blocked-badge">Blocked</span></td>
                            <td class="actions-column"><div class="customer-actions"><button type="button" class="icon-button ip-action" :class="{unblock:Number(customer.ip_blocked)}" :disabled="!customer.ip_address || Boolean(blocking)" :aria-label="customer.ip_address ? (Number(customer.ip_blocked) ? 'Unblock IP' : 'Block IP') : 'IP not recorded'" :title="customer.ip_address ? (Number(customer.ip_blocked) ? 'Unblock IP' : 'Block IP') : 'IP not recorded'" @click="setIpBlock(customer)"><ShieldCheck v-if="Number(customer.ip_blocked)" :size="17" /><ShieldBan v-else :size="17" /></button><Link :href="`/admin/customers/${customer.kind}/${customer.id}`" class="icon-button" :aria-label="`View ${customer.name}`" title="View customer details"><Eye :size="18" /></Link><button type="button" class="icon-button danger" :disabled="deleting" :aria-label="`Delete ${customer.name}`" title="Delete customer" @click="remove(customer)"><Trash2 :size="18" /></button></div></td>
                        </tr>
                        <tr v-if="!records.data.length"><td colspan="9" class="customers-empty">{{ search ? 'No customers match your search.' : 'No customers have registered or placed an order yet.' }}</td></tr>
                    </tbody>
                </table>
            </div>
            <div v-if="records.total" class="customers-pagination">
                <span>Showing {{ records.from }}–{{ records.to }} of {{ records.total }} customers</span>
                <div><template v-for="(link, index) in records.links" :key="index">
                    <Link v-if="link.url" :href="link.url" :class="{ selected: link.active }">{{ index === 0 ? 'Previous' : index === records.links.length - 1 ? 'Next' : link.label }}</Link>
                    <span v-else class="disabled">{{ index === 0 ? 'Previous' : index === records.links.length - 1 ? 'Next' : link.label }}</span>
                </template></div>
            </div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.customer-actions { display: inline-flex; align-items: center; gap: 6px; padding: 5px; border: 1px solid #e5ebe7; border-radius: 11px; background: #f8faf8; white-space: nowrap; }
.customer-actions .icon-button { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 34px; width: 34px; height: 34px; border: 1px solid var(--line); border-radius: 8px; background: #fff; color: var(--green); }
.customer-actions .icon-button.danger { margin-left: 0; color: #b42318; border-color: #f0d5d1; background: #fff6f5; }
.customers-table .actions-column { width: 136px; white-space: nowrap; }
.customer-actions .ip-action { color: #b45309; border-color: #f2dfc4; background: #fffbf4; }
.customer-actions .ip-action.unblock { color: #24674f; border-color: #cfe5d8; background: #eff8f2; }
.customer-actions .icon-button:hover { filter: brightness(.95); }
.customer-actions .icon-button:focus-visible { outline: 2px solid var(--green); outline-offset: 2px; }
.customer-actions .icon-button:disabled { opacity: .4; cursor: not-allowed; }
.customers-table th.actions-column { background: #f5f7f2; }

.selection-bar{display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--line);font-size:12px}.selection-bar.active{background:#ecfdf5}.danger-button{margin-left:auto;display:inline-flex;gap:6px;background:#dc2626;color:white}.icon-button.danger{color:#b42318;margin-left:6px}button:disabled{opacity:.6;cursor:wait}

.customer-count { display: flex; align-items: center; gap: 8px; padding: 10px 14px; border-radius: 10px; background: var(--cream); color: var(--green); font-size: 12px; }
.customers-table { width: 100%; min-width: 1040px; border-collapse: collapse; }
.customers-table th, .customers-table td { padding: 14px 12px; border-bottom: 1px solid var(--line); text-align: left; font-size: 12px; }
.customers-table th { background: #f5f7f2; color: #758379; font-size: 10px; text-transform: uppercase; letter-spacing: .06em; }
.customer-name { display: flex; align-items: center; gap: 10px; min-width: 130px; }
.customer-avatar { display: grid; place-items: center; width: 32px; height: 32px; flex-shrink: 0; border-radius: 50%; background: var(--cream); color: var(--green); }
.customers-table .customers-empty { padding: 50px 20px; text-align: center; color: var(--muted); }
.customers-pagination { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding: 18px 20px; font-size: 11px; }
.customers-pagination > div { display: flex; gap: 6px; }
.customers-pagination a, .customers-pagination .disabled { padding: 6px 10px; border: 1px solid var(--line); border-radius: 6px; }
.customers-pagination .selected { background: var(--green); color: white; }
.customers-pagination .disabled { color: var(--muted); }
.customer-ip{display:block;font-size:11px;white-space:nowrap}.blocked-badge{display:inline-block;margin-top:6px;border-radius:5px;padding:3px 6px;background:#fff0ef;color:#b42318;font-size:9px;font-weight:600}.ip-block-button{display:inline-flex;align-items:center;gap:6px;padding:8px 10px;border:1px solid #f0d5d1;border-radius:8px;background:#fff6f5;color:#b42318;font-size:11px;font-weight:600;white-space:nowrap;cursor:pointer}.ip-block-button:hover{background:#ffece8}.ip-block-button.unblock{background:#f0f7f3;border-color:#d9e8df;color:#2c7052}.ip-block-button.unblock:hover{background:#e2efe8}.ip-block-button:disabled{opacity:.6;cursor:wait}.ip-block-button:focus-visible{outline:2px solid #4a9874;outline-offset:2px}.no-ip{font-size:11px;color:var(--muted)}
</style>
