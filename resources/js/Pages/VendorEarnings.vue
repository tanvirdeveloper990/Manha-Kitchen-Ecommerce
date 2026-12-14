<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { Send } from "@lucide/vue";
import VendorLayout from "../Components/VendorLayout.vue";
import Field from "../Components/Field.vue";
import { taka, shortDate, methodLabel } from "../vendorFormat";

const props = defineProps({ summary: Object, commissionRate: Number, payout: Object, methods: Array, withdrawals: Object });
const form = useForm({
    amount: "",
    method: props.payout?.payout_method || "bkash",
    account_name: props.payout?.payout_account_name || "",
    account_number: props.payout?.payout_account_number || "",
    vendor_note: "",
});
function submit() {
    form.post("/vendor/withdrawals", { preserveScroll: true, onSuccess: () => form.reset("amount", "vendor_note") });
}
</script>

<template>
    <Head title="Earnings & withdraw" />
    <VendorLayout title="Earnings & withdraw">
        <div class="page-heading">
            <div>
                <span class="eyebrow">YOUR MONEY</span>
                <h1>Earnings & withdraw</h1>
                <p>Customers pay the admin. Your share (sale minus {{ commissionRate }}% commission) is added here and becomes withdrawable when an order is completed.</p>
            </div>
        </div>

        <div class="vm-stats">
            <div class="vm-stat highlight"><small>Available to withdraw</small><strong>{{ taka(summary.available) }}</strong><span>Ready now</span></div>
            <div class="vm-stat warn"><small>Pending earnings</small><strong>{{ taka(summary.pending_earning) }}</strong><span>Waiting for order completion</span></div>
            <div class="vm-stat"><small>Requested</small><strong>{{ taka(summary.requested) }}</strong><span>Waiting for admin</span></div>
            <div class="vm-stat"><small>Paid out</small><strong>{{ taka(summary.withdrawn) }}</strong><span>Total earned {{ taka(summary.earned) }}</span></div>
        </div>

        <div class="vm-grid">
            <section class="vm-card">
                <div class="vm-card-head">
                    <div><h3>Withdrawal history</h3><p>Every request and the admin's decision.</p></div>
                </div>
                <div v-if="withdrawals.data.length" class="vm-table-wrap">
                    <table class="vm-table">
                        <thead><tr><th>Requested</th><th class="num">Amount</th><th>To</th><th>Status</th><th>Admin reply</th></tr></thead>
                        <tbody>
                            <tr v-for="withdrawal in withdrawals.data" :key="withdrawal.id">
                                <td>{{ shortDate(withdrawal.created_at) }}</td>
                                <td class="num"><strong>{{ taka(withdrawal.amount) }}</strong></td>
                                <td>{{ methodLabel(withdrawal.method) }}<small>{{ withdrawal.account_number }}</small></td>
                                <td><span class="vm-badge" :class="withdrawal.status">{{ withdrawal.status === "approved" ? "Paid" : withdrawal.status }}</span></td>
                                <td>
                                    <template v-if="withdrawal.status === 'approved'">Txn: {{ withdrawal.transaction_reference }}<small>{{ shortDate(withdrawal.processed_at) }}</small></template>
                                    <template v-else-if="withdrawal.status === 'rejected'">{{ withdrawal.admin_note }}<small>{{ shortDate(withdrawal.processed_at) }}</small></template>
                                    <template v-else>—</template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="vm-empty"><h3>No withdrawals yet</h3><p>Your requests and their status will appear here.</p></div>
                <div v-if="withdrawals.last_page > 1" class="table-footer">
                    <span>{{ withdrawals.from }}–{{ withdrawals.to }} of {{ withdrawals.total }}</span>
                    <div class="vm-actions">
                        <Link v-if="withdrawals.prev_page_url" :href="withdrawals.prev_page_url" class="btn secondary">Previous</Link>
                        <Link v-if="withdrawals.next_page_url" :href="withdrawals.next_page_url" class="btn secondary">Next</Link>
                    </div>
                </div>
            </section>

            <form class="vm-card" @submit.prevent="submit">
                <div class="vm-card-head"><div><h3>Request a withdrawal</h3><p>Minimum ৳100. Up to {{ taka(summary.available) }}.</p></div></div>
                <Field id="w-amount" label="Amount (৳)" :error="form.errors.amount">
                    <input id="w-amount" v-model="form.amount" type="number" min="100" step="0.01" :max="summary.available" required placeholder="0.00" />
                </Field>
                <Field id="w-method" label="Receive by" :error="form.errors.method">
                    <select id="w-method" v-model="form.method">
                        <option v-for="method in methods" :key="method" :value="method">{{ methodLabel(method) }}</option>
                    </select>
                </Field>
                <Field id="w-name" label="Account name" :error="form.errors.account_name">
                    <input id="w-name" v-model="form.account_name" required maxlength="120" />
                </Field>
                <Field id="w-number" :label="form.method === 'bank' ? 'Account number' : 'Wallet number'" :error="form.errors.account_number">
                    <input id="w-number" v-model="form.account_number" required maxlength="60" />
                </Field>
                <Field id="w-note" label="Note for admin (optional)" :error="form.errors.vendor_note">
                    <textarea id="w-note" v-model="form.vendor_note" rows="2" maxlength="500"></textarea>
                </Field>
                <button class="btn primary" style="width: 100%" :disabled="form.processing || summary.available < 100">
                    <Send :size="17" />{{ summary.available < 100 ? "Not enough balance yet" : form.processing ? "Sending…" : "Send request" }}
                </button>
            </form>
        </div>
    </VendorLayout>
</template>
