<script setup>
import { ref } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import AdminLayout from "../Components/AdminLayout.vue";
import Field from "../Components/Field.vue";
import { taka, shortDate, methodLabel } from "../vendorFormat";
import "../../css/vendor.css";

const props = defineProps({ records: Object, counts: Object, filters: Object });
const tabs = [
    ["Pending", "pending"],
    ["Paid", "approved"],
    ["Rejected", "rejected"],
    ["All", ""],
];
const active = ref(null);
const form = useForm({ action: "", transaction_reference: "", admin_note: "" });
const filter = (status) => router.get("/admin/vendor-withdrawals", { status: status || undefined }, { preserveState: true, replace: true });
function open(withdrawal, action) {
    form.reset();
    form.clearErrors();
    form.action = action;
    active.value = withdrawal;
}
function submit() {
    form.put(`/admin/vendor-withdrawals/${active.value.id}`, { preserveScroll: true, preserveState: true, onSuccess: () => (active.value = null) });
}
</script>

<template>
    <Head title="Vendor withdrawals" />
    <AdminLayout title="Vendor withdrawals">
        <div class="page-heading">
            <div>
                <span class="eyebrow">MARKETPLACE</span>
                <h1>Vendor withdrawals</h1>
                <p>Send the money to the vendor's account first, then mark the request as paid with the transaction ID.</p>
            </div>
        </div>
        <div class="vm-stats">
            <div class="vm-stat warn"><small>Waiting</small><strong>{{ taka(counts?.pending?.amount) }}</strong><span>{{ counts?.pending?.total || 0 }} requests</span></div>
            <div class="vm-stat highlight"><small>Paid out</small><strong>{{ taka(counts?.approved?.amount) }}</strong><span>{{ counts?.approved?.total || 0 }} requests</span></div>
            <div class="vm-stat"><small>Rejected</small><strong>{{ taka(counts?.rejected?.amount) }}</strong><span>{{ counts?.rejected?.total || 0 }} requests</span></div>
        </div>
        <section class="panel">
            <div class="vm-tabs">
                <a v-for="[label, value] in tabs" :key="label" href="#" :class="{ active: (filters?.status || '') === value }" @click.prevent="filter(value)">{{ label }}</a>
            </div>
            <div v-if="records.data.length" class="vm-table-wrap">
                <table class="vm-table">
                    <thead>
                        <tr><th>Requested</th><th>Vendor</th><th class="num">Amount</th><th>Send to</th><th>Status</th><th>Details</th><th></th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="withdrawal in records.data" :key="withdrawal.id">
                            <td>{{ shortDate(withdrawal.created_at) }}</td>
                            <td><Link :href="`/admin/vendors/${withdrawal.vendor_id}/edit`">{{ withdrawal.shop_name }}</Link></td>
                            <td class="num"><strong>{{ taka(withdrawal.amount) }}</strong></td>
                            <td>{{ methodLabel(withdrawal.method) }}: {{ withdrawal.account_number }}<small>{{ withdrawal.account_name }}</small></td>
                            <td><span class="vm-badge" :class="withdrawal.status">{{ withdrawal.status === "approved" ? "Paid" : withdrawal.status }}</span></td>
                            <td>
                                <template v-if="withdrawal.status === 'approved'">Txn: {{ withdrawal.transaction_reference }}<small>by {{ withdrawal.processed_by }} · {{ shortDate(withdrawal.processed_at) }}</small></template>
                                <template v-else-if="withdrawal.status === 'rejected'">{{ withdrawal.admin_note }}<small>by {{ withdrawal.processed_by }} · {{ shortDate(withdrawal.processed_at) }}</small></template>
                                <template v-else>{{ withdrawal.vendor_note || "—" }}</template>
                            </td>
                            <td>
                                <div v-if="withdrawal.status === 'pending'" class="vm-actions">
                                    <button class="btn primary" @click="open(withdrawal, 'approve')">Mark paid</button>
                                    <button class="btn secondary" @click="open(withdrawal, 'reject')">Reject</button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="vm-empty"><h3>Nothing here</h3><p>Vendor withdrawal requests appear here.</p></div>
            <div v-if="records.last_page > 1" class="table-footer">
                <span>{{ records.from }}–{{ records.to }} of {{ records.total }}</span>
                <div class="vm-actions">
                    <Link v-if="records.prev_page_url" :href="records.prev_page_url" class="btn secondary">Previous</Link>
                    <Link v-if="records.next_page_url" :href="records.next_page_url" class="btn secondary">Next</Link>
                </div>
            </div>
        </section>

        <div v-if="active" class="vm-dialog-backdrop" @click.self="active = null">
            <form class="vm-dialog" role="dialog" aria-modal="true" @submit.prevent="submit">
                <h3>{{ form.action === "approve" ? "Mark as paid" : "Reject request" }} · {{ taka(active.amount) }}</h3>
                <p v-if="form.action === 'approve'">
                    Send {{ taka(active.amount) }} to {{ methodLabel(active.method) }} {{ active.account_number }} ({{ active.account_name }}), then enter the transaction ID.
                </p>
                <p v-else>The amount goes back to {{ active.shop_name }}'s available balance.</p>
                <Field v-if="form.action === 'approve'" id="w-txn" label="Transaction ID *" :error="form.errors.transaction_reference">
                    <input id="w-txn" v-model="form.transaction_reference" required maxlength="120" />
                </Field>
                <Field v-else id="w-reason" label="Reason *" :error="form.errors.admin_note">
                    <textarea id="w-reason" v-model="form.admin_note" rows="3" required maxlength="500"></textarea>
                </Field>
                <p v-if="form.errors.action" class="vm-note">{{ form.errors.action }}</p>
                <div class="vm-dialog-actions">
                    <button type="button" class="btn secondary" @click="active = null">Cancel</button>
                    <button class="btn primary" :disabled="form.processing">{{ form.processing ? "Saving…" : form.action === "approve" ? "Mark paid" : "Reject" }}</button>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
