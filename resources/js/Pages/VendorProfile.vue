<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { KeyRound, Save, Store } from "@lucide/vue";
import VendorLayout from "../Components/VendorLayout.vue";
import Field from "../Components/Field.vue";
import PasswordInput from "../Components/PasswordInput.vue";
import { shortDate, methodLabel } from "../vendorFormat";

const props = defineProps({ vendor: Object, owner: Object, methods: Array });
const form = useForm({
    shop_name: props.vendor.shop_name,
    name: props.owner.name,
    email: props.owner.email,
    phone: props.vendor.phone,
    address: props.vendor.address || "",
    description: props.vendor.description || "",
    payout_method: props.vendor.payout_method || "",
    payout_account_name: props.vendor.payout_account_name || "",
    payout_account_number: props.vendor.payout_account_number || "",
    payout_details: props.vendor.payout_details || "",
});
const password = useForm({ current_password: "", password: "", password_confirmation: "" });
const save = () => form.put("/vendor/profile", { preserveScroll: true });
const changePassword = () => password.put("/vendor/password", { preserveScroll: true, onSuccess: () => password.reset() });
</script>

<template>
    <Head title="Shop profile" />
    <VendorLayout title="Shop profile">
        <div class="page-heading">
            <div>
                <span class="eyebrow">YOUR SHOP</span>
                <h1>Shop profile</h1>
                <p>Approved {{ shortDate(vendor.approved_at) }} · Commission {{ vendor.commission_rate }}% (set by the admin)</p>
            </div>
        </div>
        <div class="vm-grid">
            <form class="vm-card" @submit.prevent="save">
                <div class="vm-card-head"><div><h3><Store :size="17" style="vertical-align: -3px" /> Shop & owner details</h3><p>Your shop name is shown on your product pages.</p></div></div>
                <div class="vm-form">
                    <Field id="p-shop" label="Shop name" :error="form.errors.shop_name"><input id="p-shop" v-model="form.shop_name" required maxlength="120" /></Field>
                    <Field id="p-name" label="Owner name" :error="form.errors.name"><input id="p-name" v-model="form.name" required maxlength="100" /></Field>
                    <Field id="p-email" label="Email" :error="form.errors.email"><input id="p-email" v-model="form.email" type="email" required /></Field>
                    <Field id="p-phone" label="Phone" :error="form.errors.phone"><input id="p-phone" v-model="form.phone" type="tel" required /></Field>
                    <Field id="p-address" class="full" label="Address" :error="form.errors.address"><input id="p-address" v-model="form.address" required maxlength="500" /></Field>
                    <Field id="p-description" class="full" label="About your shop (optional)" :error="form.errors.description">
                        <textarea id="p-description" v-model="form.description" rows="3" maxlength="2000"></textarea>
                    </Field>
                </div>
                <div class="vm-card-head" style="margin-top: 20px"><div><h3>Payout account</h3><p>Used to pre-fill your withdrawal requests.</p></div></div>
                <div class="vm-form">
                    <Field id="p-method" label="Method" :error="form.errors.payout_method">
                        <select id="p-method" v-model="form.payout_method">
                            <option value="">Not set</option>
                            <option v-for="method in methods" :key="method" :value="method">{{ methodLabel(method) }}</option>
                        </select>
                    </Field>
                    <Field id="p-acc-name" label="Account name" :error="form.errors.payout_account_name"><input id="p-acc-name" v-model="form.payout_account_name" maxlength="120" /></Field>
                    <Field id="p-acc-number" label="Account / wallet number" :error="form.errors.payout_account_number"><input id="p-acc-number" v-model="form.payout_account_number" maxlength="60" /></Field>
                    <Field id="p-acc-details" label="Bank & branch (for bank)" :error="form.errors.payout_details"><input id="p-acc-details" v-model="form.payout_details" maxlength="500" /></Field>
                </div>
                <div class="vm-form-actions">
                    <button class="btn primary" :disabled="form.processing"><Save :size="17" />{{ form.processing ? "Saving…" : "Save profile" }}</button>
                </div>
            </form>

            <form class="vm-card" @submit.prevent="changePassword">
                <div class="vm-card-head"><div><h3><KeyRound :size="17" style="vertical-align: -3px" /> Change password</h3><p>At least 8 characters with upper and lower case letters and a number.</p></div></div>
                <Field id="v-current" label="Current password" :error="password.errors.current_password"><PasswordInput id="v-current" v-model="password.current_password" autocomplete="current-password" /></Field>
                <Field id="v-new" label="New password" :error="password.errors.password"><PasswordInput id="v-new" v-model="password.password" autocomplete="new-password" /></Field>
                <Field id="v-confirm" label="Confirm new password" :error="password.errors.password_confirmation"><PasswordInput id="v-confirm" v-model="password.password_confirmation" autocomplete="new-password" /></Field>
                <button class="btn primary" style="width: 100%" :disabled="password.processing">{{ password.processing ? "Updating…" : "Update password" }}</button>
            </form>
        </div>
    </VendorLayout>
</template>
