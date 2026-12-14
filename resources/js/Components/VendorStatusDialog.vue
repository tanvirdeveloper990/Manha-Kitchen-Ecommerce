<script setup>
import { computed, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import Field from "./Field.vue";

// Approve / reject / suspend a vendor. Approving always asks for the commission.
const props = defineProps({ vendor: Object, status: String });
const emit = defineEmits(["close"]);
const form = useForm({ status: "", commission_rate: "", admin_note: "" });
watch(
    () => [props.vendor, props.status],
    () => {
        form.clearErrors();
        form.status = props.status;
        form.commission_rate = props.vendor?.commission_rate ?? "";
        form.admin_note = "";
    },
    { immediate: true },
);
const copy = computed(
    () =>
        ({
            approved: ["Approve vendor", "Set the commission you take from each sale. The vendor can sign in and sell once approved.", "Approve & activate"],
            rejected: ["Reject application", "The vendor will see your reason when trying to sign in.", "Reject"],
            suspended: ["Suspend vendor", "The vendor is signed out and all their products are hidden from the website.", "Suspend"],
            pending: ["Move back to pending", "The vendor cannot sign in until approved again.", "Save"],
        })[props.status] || ["", "", "Save"],
);
function submit() {
    form.put(`/admin/vendors/${props.vendor.id}/status`, { preserveScroll: true, preserveState: true, onSuccess: () => emit("close") });
}
</script>

<template>
    <div v-if="vendor" class="vm-dialog-backdrop" @click.self="emit('close')" @keydown.esc="emit('close')">
        <form class="vm-dialog" role="dialog" aria-modal="true" @submit.prevent="submit">
            <h3>{{ copy[0] }} · {{ vendor.shop_name }}</h3>
            <p>{{ copy[1] }}</p>
            <Field v-if="status === 'approved'" id="dialog-commission" label="Commission percentage (%) *" :error="form.errors.commission_rate">
                <input id="dialog-commission" v-model="form.commission_rate" type="number" min="0" max="100" step="0.01" required placeholder="e.g. 10" />
            </Field>
            <Field
                v-if="status !== 'approved'"
                id="dialog-note"
                :label="status === 'rejected' ? 'Reason *' : 'Note (optional)'"
                :error="form.errors.admin_note"
            >
                <textarea id="dialog-note" v-model="form.admin_note" rows="3" maxlength="1000" :required="status === 'rejected'"></textarea>
            </Field>
            <div class="vm-dialog-actions">
                <button type="button" class="btn secondary" @click="emit('close')">Cancel</button>
                <button class="btn primary" :disabled="form.processing">{{ form.processing ? "Saving…" : copy[2] }}</button>
            </div>
        </form>
    </div>
</template>
