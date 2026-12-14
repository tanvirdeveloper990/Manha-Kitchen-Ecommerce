<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ArrowLeft, Save } from "@lucide/vue";
import AdminLayout from "../Components/AdminLayout.vue";
import Field from "../Components/Field.vue";
import PasswordInput from "../Components/PasswordInput.vue";
import { taka, shortDate, methodLabel } from "../vendorFormat";
import "../../css/vendor.css";

const props = defineProps({ vendor: Object, summary: Object, productCounts: Object, statuses: Array, methods: Array });
const form = useForm({
    shop_name: props.vendor?.shop_name || "",
    name: props.vendor?.name || "",
    email: props.vendor?.email || "",
    password: "",
    password_confirmation: "",
    phone: props.vendor?.phone || "",
    address: props.vendor?.address || "",
    description: props.vendor?.description || "",
    payout_method: props.vendor?.payout_method || "",
    payout_account_name: props.vendor?.payout_account_name || "",
    payout_account_number: props.vendor?.payout_account_number || "",
    payout_details: props.vendor?.payout_details || "",
    commission_rate: props.vendor?.commission_rate ?? "",
    status: props.vendor?.status || "approved",
    admin_note: props.vendor?.admin_note || "",
});
function save() {
    const options = { preserveScroll: true, onSuccess: () => form.reset("password", "password_confirmation") };
    if (props.vendor) form.put(`/admin/vendors/${props.vendor.id}`, options);
    else form.post("/admin/vendors", options);
}
</script>

<template>
    <Head :title="vendor ? vendor.shop_name : 'Add vendor'" />
    <AdminLayout title="Vendors">
        <Link href="/admin/vendors" class="back-link"><ArrowLeft :size="16" />All vendors</Link>
        <div class="page-heading">
            <div>
                <span class="eyebrow">{{ vendor ? "VENDOR · " + vendor.status.toUpperCase() : "NEW VENDOR" }}</span>
                <h1>{{ vendor ? vendor.shop_name : "Add vendor" }}</h1>
                <p v-if="vendor">Applied {{ shortDate(vendor.created_at) }}<template v-if="vendor.approved_at"> · approved {{ shortDate(vendor.approved_at) }}</template></p>
                <p v-else>Create a seller account. The vendor signs in at /vendor/login with this email and password.</p>
            </div>
            <span v-if="vendor" class="vm-badge" :class="vendor.status" style="font-size: 13px; padding: 7px 14px">{{ vendor.status }}</span>
        </div>

        <div v-if="summary" class="vm-stats">
            <div class="vm-stat"><small>Sales (all orders)</small><strong>{{ taka(summary.gross_sales) }}</strong><span>{{ summary.orders }} orders</span></div>
            <div class="vm-stat highlight"><small>Your commission earned</small><strong>{{ taka(summary.commission) }}</strong><span>From completed orders</span></div>
            <div class="vm-stat warn"><small>Vendor balance</small><strong>{{ taka(summary.available) }}</strong><span>Pending {{ taka(summary.pending_earning) }}</span></div>
            <div class="vm-stat">
                <small>Products</small>
                <strong>{{ (productCounts?.approved || 0) + (productCounts?.pending || 0) + (productCounts?.rejected || 0) }}</strong>
                <span>
                    <Link :href="`/admin/products?vendor_id=${vendor.id}&approval=pending`">{{ productCounts?.pending || 0 }} waiting review</Link>
                    · paid out {{ taka(summary.withdrawn) }}
                </span>
            </div>
        </div>

        <form class="vm-grid" @submit.prevent="save">
            <section class="vm-card">
                <div class="vm-card-head"><div><h3>Shop & owner</h3><p>Shown to the vendor in their panel.</p></div></div>
                <div class="vm-form">
                    <Field id="v-shop" label="Shop name *" :error="form.errors.shop_name"><input id="v-shop" v-model="form.shop_name" required maxlength="120" /></Field>
                    <Field id="v-owner" label="Owner name *" :error="form.errors.name"><input id="v-owner" v-model="form.name" required maxlength="100" /></Field>
                    <Field id="v-email" label="Email (login) *" :error="form.errors.email"><input id="v-email" v-model="form.email" type="email" required /></Field>
                    <Field id="v-phone" label="Phone *" :error="form.errors.phone"><input id="v-phone" v-model="form.phone" type="tel" required /></Field>
                    <Field id="v-address" class="full" label="Address *" :error="form.errors.address"><input id="v-address" v-model="form.address" required maxlength="500" /></Field>
                    <Field id="v-description" class="full" label="About the shop" :error="form.errors.description"><textarea id="v-description" v-model="form.description" rows="3" maxlength="2000"></textarea></Field>
                    <Field id="v-password" :label="vendor ? 'New password (leave empty to keep)' : 'Password *'" :error="form.errors.password">
                        <PasswordInput id="v-password" v-model="form.password" autocomplete="new-password" />
                    </Field>
                    <Field id="v-password2" label="Confirm password" :error="form.errors.password_confirmation">
                        <PasswordInput id="v-password2" v-model="form.password_confirmation" autocomplete="new-password" />
                    </Field>
                </div>
                <div class="vm-card-head" style="margin-top: 20px"><div><h3>Payout account</h3><p>Where you send this vendor's withdrawals.</p></div></div>
                <div class="vm-form">
                    <Field id="v-method" label="Method" :error="form.errors.payout_method">
                        <select id="v-method" v-model="form.payout_method">
                            <option value="">Not set</option>
                            <option v-for="method in methods" :key="method" :value="method">{{ methodLabel(method) }}</option>
                        </select>
                    </Field>
                    <Field id="v-acc-name" label="Account name" :error="form.errors.payout_account_name"><input id="v-acc-name" v-model="form.payout_account_name" maxlength="120" /></Field>
                    <Field id="v-acc-number" label="Account / wallet number" :error="form.errors.payout_account_number"><input id="v-acc-number" v-model="form.payout_account_number" maxlength="60" /></Field>
                    <Field id="v-acc-details" label="Bank & branch" :error="form.errors.payout_details"><input id="v-acc-details" v-model="form.payout_details" maxlength="500" /></Field>
                </div>
            </section>

            <section class="vm-card">
                <div class="vm-card-head"><div><h3>Commission & status</h3><p>Only an admin can set the commission. It is required to save the vendor.</p></div></div>
                <Field id="v-commission" label="Commission percentage (%) *" :error="form.errors.commission_rate" hint="Taken from each sale of this vendor's products. Changes apply to new orders only.">
                    <input id="v-commission" v-model="form.commission_rate" type="number" min="0" max="100" step="0.01" required placeholder="e.g. 10" />
                </Field>
                <Field id="v-status" label="Account status *" :error="form.errors.status">
                    <select id="v-status" v-model="form.status">
                        <option v-for="status in statuses" :key="status" :value="status">{{ status.charAt(0).toUpperCase() + status.slice(1) }}</option>
                    </select>
                </Field>
                <p v-if="form.status === 'approved' && form.commission_rate === ''" class="vm-note">Enter a commission percentage to activate this vendor.</p>
                <p v-if="form.status === 'suspended' || form.status === 'rejected'" class="vm-note info">All of this vendor's products will be hidden from the website.</p>
                <Field id="v-note" label="Admin note (shown to vendor when rejected)" :error="form.errors.admin_note">
                    <textarea id="v-note" v-model="form.admin_note" rows="3" maxlength="1000"></textarea>
                </Field>
                <button class="btn primary" style="width: 100%" :disabled="form.processing">
                    <Save :size="17" />{{ form.processing ? "Saving…" : vendor ? "Save vendor" : "Create vendor" }}
                </button>
            </section>
        </form>
    </AdminLayout>
</template>
