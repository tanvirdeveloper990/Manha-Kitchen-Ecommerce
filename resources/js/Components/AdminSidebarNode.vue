<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
defineProps({ item: Object, nested: Boolean, isActive: Function, groupActive: Function, isOpen: Function, toggleGroup: Function });
defineEmits(['close']);
</script>
<template>
    <div class="sb-node" :class="{ 'tree-node': nested }">
        <Link v-if="!item.children" :href="item.href" :class="[nested ? 'sb-child' : 'sb-item', {active: isActive(item)}]" :aria-current="isActive(item) ? 'page' : undefined" @click="$emit('close')">
            <span v-if="!nested && item.icon" class="sb-icon"><component :is="item.icon" :size="17" /></span>
            <span class="sb-text">{{ item.label }}</span>
            <span v-if="item.tag" class="sb-tag">{{ item.tag }}</span>
            <span v-if="item.badge" class="sb-badge">{{ item.badge }}</span>
        </Link>
        <div v-else class="sb-group" :class="{open:isOpen(item), current:groupActive(item)}">
            <button type="button" :class="nested ? 'sb-child sb-item nested-toggle' : 'sb-item'" :aria-expanded="isOpen(item)" @click="toggleGroup(item)">
                <span v-if="!nested && item.icon" class="sb-icon"><component :is="item.icon" :size="17" /></span>
                <span class="sb-text">{{ item.label }}</span>
                <span v-if="item.badge" class="sb-badge">{{ item.badge }}</span>
                <ChevronDown class="sb-chevron" :size="15" />
            </button>
            <div v-show="isOpen(item)" class="sb-children">
                <AdminSidebarNode v-for="child in item.children" :key="child.key || child.href || child.label" :item="child" nested :is-active="isActive" :group-active="groupActive" :is-open="isOpen" :toggle-group="toggleGroup" @close="$emit('close')" />
            </div>
        </div>
    </div>
</template>
<style scoped>
.sb-item { position: relative; display: flex; width: 100%; min-height: 40px; align-items: center; gap: 10px; margin: 1px 0; border: 0; border-radius: 10px; background: transparent; padding: 0 10px 0 6px; color: #cbd5e1; font-size: 13.5px; font-weight: 500; text-align: left; text-decoration: none; cursor: pointer; transition: background .15s, color .15s; }
.sb-item:hover { background: #1e293b; color: #fff; }
.sb-icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: 8px; color: #94a3b8; transition: background .15s, color .15s; }
.sb-item:hover .sb-icon { color: #e2e8f0; }
.sb-item.active { background: linear-gradient(90deg, #065f46, #064e3b); color: #fff; font-weight: 600; box-shadow: inset 0 1px 0 #ffffff12; }
.sb-item.active::before { position: absolute; top: 9px; bottom: 9px; left: -4px; width: 3px; border-radius: 3px; background: #34d399; content: ""; }
.sb-item.active .sb-icon { background: #10b98133; color: #6ee7b7; }
.sb-text { min-width: 0; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sb-tag { border-radius: 999px; background: #10b981; padding: 1px 8px; color: #fff; font-size: 10.5px; font-weight: 700; }
.sb-badge { min-width: 20px; border-radius: 999px; background: #f59e0b; padding: 1px 6px; color: #fff; font-size: 10.5px; font-weight: 700; text-align: center; }
.sb-chevron { flex: 0 0 auto; color: #64748b; transition: transform .2s; }
.sb-group.open > .sb-item .sb-chevron { transform: rotate(180deg); }
.sb-group.current > .sb-item { color: #fff; }
.sb-group.current > .sb-item .sb-icon { color: #6ee7b7; }


.sb-child { display: flex; min-height: 34px; align-items: center; gap: 10px; border-radius: 8px; padding: 0 10px; color: #94a3b8; font-size: 13px; text-decoration: none; transition: background .15s, color .15s; }
.sb-child:hover { background: #1e293b; color: #f1f5f9; }
.sb-child.active { background: #10b9811f; color: #6ee7b7; font-weight: 600; }



.sb-children { margin: 0 0 8px 21px; padding: 2px 0 0; }
.tree-node { position: relative; padding-left: 14px; }
.tree-node::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; border-left: 2px dotted #475569; }
.tree-node:last-child::before { bottom: 0; }
.tree-node::after { content: ''; position: absolute; left: 0; top: 17px; width: 14px; border-top: 2px dotted #475569; pointer-events: none; }
.sb-child { padding-left: 8px; margin: 0; width: 100%; position: relative; min-height: 34px; text-align: left; }
.sb-child .sb-text { padding-left: 0; white-space: normal; overflow-wrap: anywhere; }
.sb-child.active { background: #10b98126; color: #d1fae5; box-shadow: none; border-radius: 5px; }
.nested-toggle { font-size: 13px; gap: 6px; }
.nested-toggle + .sb-children { margin-left: 8px; }
.sb-item:focus-visible, .sb-child:focus-visible { outline: 2px solid #34d399; outline-offset: -2px; }
@media (prefers-reduced-motion: reduce) { .sb-chevron, .sb-item, .sb-child { transition: none; } }
</style>
