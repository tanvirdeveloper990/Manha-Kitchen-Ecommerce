<script setup>
import { computed, ref, watch } from 'vue';
const props = defineProps({user: Object});
const failed = ref(false);
watch(() => props.user?.avatar, () => { failed.value = false; });
const initials = computed(() => (props.user?.name || '?').split(' ').filter(Boolean).map(part => part[0]).slice(0, 2).join('').toUpperCase());
</script>
<template><span class="user-avatar"><img v-if="user?.avatar && !failed" :src="user.avatar" :alt="user.name + ' profile picture'" @error="failed = true" /><span v-else>{{ initials }}</span></span></template>
<style scoped>.user-avatar{display:inline-flex;align-items:center;justify-content:center;overflow:hidden;flex-shrink:0}.user-avatar img{width:100%;height:100%;object-fit:cover;display:block}</style>
