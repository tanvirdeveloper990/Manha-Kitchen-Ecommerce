<script setup>
import { computed, ref, onMounted, onBeforeUnmount } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { Clock3, Menu, ChevronDown, ShieldCheck, LogOut, UserRound, MonitorSmartphone } from "@lucide/vue";
import UserAvatar from "./UserAvatar.vue";
import AdminSidebar from "./AdminSidebar.vue";
const props = defineProps({ title: String });
const page = usePage();
const user = computed(() => page.props.auth.user);
const open = ref(false);
const collapsed = ref(false);
const mobile = ref(window.innerWidth < 1000);
const now = ref(new Date());
const clock = computed(() =>
    new Intl.DateTimeFormat("en-US", {
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hour12: true,
    }).format(now.value),
);
let clockTimer;
const updateWidth = () => {
    mobile.value = window.innerWidth < 1000;
};
const closeOnEscape = (event) => {
    if (event.key === "Escape") {
        open.value = false;
        dropdown.value = false;
    }
};
onMounted(() => {
    clockTimer = window.setInterval(() => {
        now.value = new Date();
    }, 1000);
    window.addEventListener("resize", updateWidth);
    window.addEventListener("keydown", closeOnEscape);
});
onBeforeUnmount(() => {
    window.clearInterval(clockTimer);
    window.removeEventListener("resize", updateWidth);
    window.removeEventListener("keydown", closeOnEscape);
});
const dropdown = ref(false);
const can = (t) =>
    user.value.is_super_admin ||
    user.value.role?.permissions?.some((p) => p.name === t + ".manage");
function toggle() {
    if (window.innerWidth < 1000) open.value = !open.value;
    else collapsed.value = !collapsed.value;
}
</script>
<template>
    <div class="admin-shell" :class="{ 'sidebar-collapsed': collapsed }">
        <button
            v-if="open"
            class="sidebar-backdrop"
            aria-label="Close menu"
            @click="open = false"
        ></button>
        <aside
            class="sidebar admin-sidebar"
            :class="{ 'mobile-open': open }"
            :inert="mobile ? !open : collapsed"
        >
            <AdminSidebar @close="open = false" />
        </aside>
        <div class="admin-main">
            <header class="topbar">
                <div class="topbar-left">
                    <button
                        class="icon-button"
                        @click="toggle"
                        aria-label="Toggle sidebar"
                    >
                        <Menu :size="22" /></button
                    ><span class="breadcrumb"
                        >Workspace <span>/</span> <b>{{ title }}</b></span
                    >
                </div>
                <div
                    v-if="!mobile"
                    class="header-clock"
                    role="timer"
                    aria-label="Current local time"
                    aria-live="off"
                >
                    <Clock3 :size="16" />
                    <time :datetime="now.toISOString()">{{ clock }}</time>
                </div>
                <div class="topbar-right">
                    <Link v-if="can('pos')" href="/admin/pos" class="pos-link"><MonitorSmartphone :size="16" /> POS</Link>
                    <div
                        class="profile-control"
                        @keydown.esc="dropdown = false"
                    >
                        <button
                            class="profile-trigger"
                            @click="dropdown = !dropdown"
                            :aria-expanded="dropdown"
                        >
                            <UserAvatar :user="user" class="avatar" /><span class="profile-name"
                                ><strong>{{ user.name }}</strong
                                ><small>{{
                                    user.is_super_admin
                                        ? "Store owner"
                                        : user.role?.name || "Administrator"
                                }}</small></span
                            ><ChevronDown :size="15" /></button
                        ><template v-if="dropdown"
                            ><button
                                class="dropdown-backdrop"
                                tabindex="-1"
                                aria-label="Close profile menu"
                                @click="dropdown = false"
                            ></button>
                            <div class="profile-menu">
                                <Link
                                    href="/admin/profile"
                                    @click="dropdown = false"
                                    ><UserRound :size="17" /> My profile</Link
                                ><Link
                                    href="/admin/profile#password"
                                    @click="dropdown = false"
                                    ><ShieldCheck :size="17" /> Change
                                    password</Link
                                ><Link href="/logout" method="post" as="button"
                                    ><LogOut :size="17" /> Log out</Link
                                >
                            </div></template
                        >
                    </div>
                </div>
            </header>
            <main class="admin-content"><slot /></main>
            <footer class="admin-footer">
                © {{ new Date().getFullYear() }} Nest Commerce<span
                    >Made for your next chapter.</span
                >
            </footer>
        </div>
    </div>
</template>

<style scoped>
.nav-alert { margin-left: auto; border-radius: 999px; background: #f59e0b; padding: 0 7px; color: #fff; font-size: 10px; font-weight: 700; line-height: 18px; }
.pos-link { display: inline-flex; align-items: center; gap: 6px; margin-right: 16px; border-radius: 999px; background: #059669; padding: 8px 16px; color: #fff; font-size: 13px; font-weight: 700; box-shadow: 0 6px 14px #05966933; }
.pos-link:hover { background: #047857; }
</style>
