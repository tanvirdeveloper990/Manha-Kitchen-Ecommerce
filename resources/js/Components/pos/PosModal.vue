<script setup>
import { X } from "@lucide/vue";

defineProps({ title: String, wide: Boolean, closable: { type: Boolean, default: true } });
const emit = defineEmits(["close"]);
</script>

<template>
    <div class="pos-modal-backdrop" @click.self="closable && emit('close')" @keydown.esc="closable && emit('close')">
        <section class="pos-modal" :class="{ wide }" role="dialog" aria-modal="true" :aria-label="title">
            <header>
                <h3>{{ title }}</h3>
                <button v-if="closable" type="button" class="pos-modal-close" aria-label="Close" @click="emit('close')"><X :size="18" /></button>
            </header>
            <div class="pos-modal-body"><slot /></div>
            <footer v-if="$slots.footer"><slot name="footer" /></footer>
        </section>
    </div>
</template>

<style scoped>
.pos-modal-backdrop { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 16px; background: #0f172a80; }
.pos-modal { display: flex; width: min(460px, 100%); max-height: min(88vh, 760px); flex-direction: column; overflow: hidden; border-radius: 16px; background: #fff; box-shadow: 0 30px 70px #0f172a4d; }
.pos-modal.wide { width: min(860px, 100%); }
header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; border-bottom: 1px solid #e2e8f0; }
h3 { margin: 0; color: #0f172a; font-size: 17px; font-weight: 700; }
.pos-modal-close { display: grid; width: 32px; height: 32px; place-items: center; border: 0; border-radius: 8px; background: #f1f5f9; color: #475569; cursor: pointer; }
.pos-modal-close:hover { background: #e2e8f0; }
.pos-modal-body { overflow-y: auto; padding: 18px 20px; }
footer { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 20px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
</style>
