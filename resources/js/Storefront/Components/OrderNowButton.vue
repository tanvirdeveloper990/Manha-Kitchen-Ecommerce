<script setup>
import { orderNow } from "../storefrontContext";
const props = defineProps({ product: { type: Object, required: true } });
</script>

<template>
    <button type="button" class="order-now-button" @click="orderNow(props.product)">অর্ডার করুন</button>
</template>

<style scoped>
.order-now-button{display:flex;align-items:center;justify-content:center;width:100%;min-height:42px;margin-top:14px;padding:11px 14px;box-sizing:border-box;border:1px solid #232b12;background:#232b12;color:#fff;font-size:14px;font-weight:600;line-height:1.4;text-decoration:none;cursor:pointer;transition:background .2s,border-color .2s}
.order-now-button:hover{background:#047857;border-color:#047857}.order-now-button:focus-visible{outline:2px solid #047857;outline-offset:3px}
@media(max-width:640px){.order-now-button{min-height:40px;padding:10px;font-size:13px;margin-top:12px}}
</style>
