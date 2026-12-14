<script setup>
import { computed } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import {
    Sprout,
    ArrowRight,
    EyeOff,
    ShieldCheck,
    ArrowLeft,
    Check,
} from "@lucide/vue";
import Field from "../Components/Field.vue";
import PasswordInput from "../Components/PasswordInput.vue";
import StorefrontLayout from "../Storefront/StorefrontLayout.vue";
import "../../css/storefront.css";
const props = defineProps({ mode: String, admin: Boolean, vendor: Boolean });
// Customer and vendor accounts share this screen; vendors use their own URLs and extra shop fields.
const base = computed(() => (props.vendor ? "/vendor" : ""));
const store = computed(() => usePage().props.storeSettings || {});
const storeName = computed(() => store.value.company_name || "our shop");
const form = useForm({
    shop_name: "",
    phone: "",
    address: "",
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    remember: false,
});
const passwordChecks = computed(() => ({
    length: form.password.length >= 8,
    uppercase: /[A-Z]/.test(form.password),
    lowercase: /[a-z]/.test(form.password),
    number: /\d/.test(form.password),
}));
const passwordIsValid = computed(() =>
    Object.values(passwordChecks.value).every(Boolean),
);
function submit() {
    if (props.mode === "register") {
        form.clearErrors("password", "password_confirmation");
        if (!passwordIsValid.value) {
            form.setError(
                "password",
                "Password must be at least 8 characters and include uppercase, lowercase, and a number.",
            );
            return;
        }
        if (form.password !== form.password_confirmation) {
            form.setError(
                "password_confirmation",
                "The password confirmation does not match.",
            );
            return;
        }
    }
    form.transform((data) =>
        props.vendor && props.mode === "register"
            ? data
            : { name: data.name, email: data.email, password: data.password, password_confirmation: data.password_confirmation, remember: data.remember },
    ).post(
        props.admin && props.mode !== "register"
            ? "/admin/login"
            : `${base.value}/${props.mode === "register" ? "register" : "login"}`,
        {
            onSuccess: () => form.reset("password", "password_confirmation"),
        },
    );
}
</script>
<template>
    <Head
        :title="
            vendor
                ? mode === 'register' ? 'Become a seller' : 'Vendor sign in'
                : mode === 'register'
                ? 'Create account'
                : admin
                  ? 'Admin login'
                  : 'Welcome back'
        "
    />
    <component
        :is="admin ? 'div' : StorefrontLayout"
        :class="admin ? 'auth-page' : 'customer-auth-page'"
    >
        <section v-if="admin" class="auth-story">
            <Link href="/" class="brand light"
                ><span class="brand-mark"><Sprout /></span>nest.</Link
            >
            <div class="story-copy">
                <span class="eyebrow light">{{
                    admin
                        ? "YOUR STORE. YOUR POSSIBILITIES."
                        : "GOOD THINGS START HERE."
                }}</span>
                <h1>
                    {{
                        admin
                            ? "A little clarity.\nA lot of potential."
                            : "Make yourself\nat home."
                    }}
                </h1>
                <p>
                    {{
                        admin
                            ? "A thoughtful space to manage your store, support your customers, and build what comes next."
                            : "Your favorites, your account, your little corner of Nest. Everything you need, beautifully simple."
                    }}
                </p>
                <div class="story-art">
                    <div class="orbit orbit-one"></div>
                    <div class="orbit orbit-two"></div>
                    <div class="art-card">
                        <span class="art-icon"><Sprout :size="32" /></span
                        ><span>Room to grow.</span
                        ><small>Built around you.</small>
                        <div class="mini-bars">
                            <i
                                v-for="n in 7"
                                :key="n"
                                :style="{ height: 20 + n * 10 + 'px' }"
                            ></i>
                        </div>
                    </div>
                    <span class="floating-pill"
                        ><Check :size="16" /> A fresh perspective</span
                    >
                </div>
            </div>
            <small class="story-footer"
                >Considered commerce. Everyday possibility.</small
            >
        </section>
        <section
            class="auth-form-side"
            :class="{ 'customer-auth-side': !admin }"
        >
            <Link href="/" class="back-link"
                ><ArrowLeft :size="16" /> Back to store</Link
            >
            <div class="auth-form-wrap">
                <Link v-if="!admin && store.header_logo" href="/" class="auth-logo"
                    ><img :src="store.header_logo" :alt="storeName"
                /></Link>
                <span v-if="admin" class="auth-badge"
                    ><ShieldCheck :size="16" /> ADMIN WORKSPACE</span
                >
                <span v-if="vendor" class="seller-chip"><ShieldCheck :size="14" /> SELLER CENTER</span>
                <div v-if="!admin" class="auth-tabs" role="tablist" aria-label="Account">
                    <Link :href="base + '/login'" role="tab" :aria-selected="mode !== 'register'" :class="{ active: mode !== 'register' }">Sign in</Link>
                    <Link :href="base + '/register'" role="tab" :aria-selected="mode === 'register'" :class="{ active: mode === 'register' }">{{ vendor ? "Become a seller" : "Create account" }}</Link>
                </div>
                <h2>
                    {{
                        vendor
                            ? mode === "register" ? "Open your shop" : "Vendor sign in"
                            : mode === "register"
                            ? admin ? "Your next chapter." : "Create your account"
                            : admin ? "Welcome back." : "Welcome back"
                    }}
                </h2>
                <p>
                    {{
                        vendor
                            ? mode === "register"
                                ? `Sell your products on ${storeName}. Our team reviews every application before the shop goes live.`
                                : "Manage your products, orders and earnings from your seller dashboard."
                            : mode === "register"
                            ? `Join ${storeName} to track orders, save favourites and check out faster.`
                            : admin
                              ? "Sign in to your workspace. Let’s make things happen."
                              : `Sign in to your ${storeName} account to see your orders and profile.`
                    }}
                </p>
                <div v-if="!admin && !vendor" class="social-login">
                    <!-- Plain links: these leave the app for Google / Facebook. -->
                    <a href="/auth/google/redirect" class="social-button">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
                        Continue with Google
                    </a>
                    <a href="/auth/facebook/redirect" class="social-button facebook">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M24 12.07C24 5.41 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.5c-1.5 0-1.96.93-1.96 1.89v2.26h3.32l-.53 3.5h-2.8V24C19.62 23.1 24 18.1 24 12.07"/></svg>
                        Continue with Facebook
                    </a>
                    <div class="social-divider"><span>or {{ mode === "register" ? "sign up" : "sign in" }} with email</span></div>
                </div>
                <form @submit.prevent="submit" novalidate>
                    <Field
                        v-if="vendor && mode === 'register'"
                        label="Shop name"
                        id="shop_name"
                        :error="form.errors.shop_name"
                        ><input
                            id="shop_name"
                            v-model="form.shop_name"
                            autocomplete="organization"
                            placeholder="Your shop or brand name"
                            :aria-invalid="!!form.errors.shop_name" /></Field
                    ><Field
                        v-if="mode === 'register'"
                        :label="vendor ? 'Owner name' : 'Full name'"
                        id="name"
                        :error="form.errors.name"
                        ><input
                            id="name"
                            v-model="form.name"
                            autocomplete="name"
                            placeholder="Your full name"
                            :aria-invalid="!!form.errors.name" /></Field
                    ><Field
                        label="Email address"
                        id="email"
                        :error="form.errors.email"
                        ><input
                            id="email"
                            type="email"
                            v-model="form.email"
                            autocomplete="email"
                            placeholder="you@example.com"
                            :aria-invalid="!!form.errors.email"
                    /></Field>
                    <template v-if="vendor && mode === 'register'">
                        <Field label="Phone number" id="phone" :error="form.errors.phone"
                            ><input
                                id="phone"
                                v-model="form.phone"
                                type="tel"
                                autocomplete="tel"
                                placeholder="01XXXXXXXXX"
                                :aria-invalid="!!form.errors.phone" /></Field
                        ><Field label="Shop address" id="address" :error="form.errors.address"
                            ><input
                                id="address"
                                v-model="form.address"
                                autocomplete="street-address"
                                placeholder="Area, city"
                                :aria-invalid="!!form.errors.address"
                        /></Field>
                    </template>
                    <Field
                        label="Password"
                        id="password"
                        :error="form.errors.password"
                        ><PasswordInput
                            id="password"
                            v-model="form.password"
                            :autocomplete="
                                mode === 'register'
                                    ? 'new-password'
                                    : 'current-password'
                            "
                            placeholder="Enter your password"
                            :aria-invalid="!!form.errors.password"
                    /></Field>
                    <ul
                        v-if="mode === 'register'"
                        class="password-requirements"
                        aria-label="Password requirements"
                    >
                        <li :class="{ met: passwordChecks.length }">
                            At least 8 characters
                        </li>
                        <li :class="{ met: passwordChecks.uppercase }">
                            One uppercase letter
                        </li>
                        <li :class="{ met: passwordChecks.lowercase }">
                            One lowercase letter
                        </li>
                        <li :class="{ met: passwordChecks.number }">
                            One number
                        </li>
                    </ul>
                    <Field
                        v-if="mode === 'register'"
                        label="Confirm password"
                        id="confirmation"
                        :error="form.errors.password_confirmation"
                        ><PasswordInput
                            id="confirmation"
                            v-model="form.password_confirmation"
                            autocomplete="new-password"
                            placeholder="Enter your password again" /></Field
                    ><label v-else class="check-label"
                        ><input type="checkbox" v-model="form.remember" /> Keep
                        me signed in</label
                    ><button
                        class="btn primary auth-submit"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? "Please wait…"
                                : mode === "register"
                                  ? vendor ? "Submit application" : "Create account"
                                  : admin
                                    ? "Sign in to workspace"
                                    : "Sign in"
                        }}<ArrowRight :size="18" />
                    </button>
                </form>
                <p v-if="!admin" class="auth-switch">
                    {{
                        mode === "register"
                            ? "Already have an account?"
                            : "New around here?"
                    }}
                    <Link
                        :href="base + (mode === 'register' ? '/login' : '/register')"
                        >{{
                            mode === "register"
                                ? "Sign in"
                                : vendor ? "Apply to sell" : "Create an account"
                        }}</Link
                    >
                </p>
                <p v-if="!admin" class="auth-other">
                    <template v-if="vendor">Shopping with us? <Link href="/login">Customer sign in</Link></template>
                    <template v-else>Want to sell on {{ storeName }}? <Link href="/vendor/register">Become a seller</Link></template>
                </p>
            </div>
            <ul v-if="vendor" class="auth-perks">
                <li><ShieldCheck :size="14" /> Reach more customers</li>
                <li><ShieldCheck :size="14" /> We handle delivery</li>
                <li><ShieldCheck :size="14" /> Easy withdrawals</li>
            </ul>
            <ul v-else-if="!admin" class="auth-perks">
                <li><ShieldCheck :size="14" /> Secure sign in</li>
                <li><ShieldCheck :size="14" /> Easy order tracking</li>
                <li><ShieldCheck :size="14" /> Cash on delivery</li>
            </ul>
            <small class="auth-copyright"
                >© {{ new Date().getFullYear() }} {{ admin ? "Nest Commerce" : storeName }}. All rights
                reserved.</small
            >
        </section>
    </component>
</template>
<style scoped>
.customer-auth-page :deep(main) {
    display: flex;
    min-height: min(780px, 80vh);
    align-items: center;
    justify-content: center;
    padding: 40px 20px 56px;
    background:
        radial-gradient(circle at 15% 10%, #d1fae5 0, transparent 38%),
        radial-gradient(circle at 90% 90%, #fef3c7 0, transparent 35%),
        linear-gradient(#ecfdf599, #f8fafc);
}
.customer-auth-side {
    width: min(100%, 470px);
    min-height: 0;
    border: 1px solid #e2e8f0;
    border-top: 4px solid #059669;
    border-radius: 20px;
    background: #fff;
    padding: 24px clamp(20px, 5vw, 44px) 22px;
    box-shadow: 0 24px 60px #0f172a14;
}
.customer-auth-side .auth-form-wrap {
    max-width: 400px;
    margin: auto;
    padding: 14px 0 6px;
}
.customer-auth-side .back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #64748b;
    font-size: 12px;
    font-weight: 500;
    transition: color 0.2s;
}
.customer-auth-side .back-link:hover {
    color: #047857;
}
.customer-auth-side .auth-logo {
    display: flex;
    justify-content: center;
    margin-bottom: 18px;
}
.customer-auth-side .auth-logo img {
    height: 52px;
    width: auto;
    max-width: 230px;
    object-fit: contain;
}
.customer-auth-side .auth-tabs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4px;
    margin-bottom: 22px;
    border-radius: 12px;
    background: #f1f5f9;
    padding: 4px;
}
.customer-auth-side .auth-tabs a {
    border-radius: 9px;
    padding: 9px 10px;
    color: #64748b;
    font-size: 13px;
    font-weight: 600;
    text-align: center;
    transition: all 0.2s;
}
.customer-auth-side .auth-tabs a:hover {
    color: #047857;
}
.customer-auth-side .auth-tabs a.active {
    background: #fff;
    color: #047857;
    box-shadow: 0 1px 4px #0f172a1a;
}
.customer-auth-side .auth-form-wrap h2 {
    margin-bottom: 6px;
    color: #0f172a;
    font-size: 26px;
    font-weight: 700;
    letter-spacing: -0.5px;
}
.customer-auth-side .auth-form-wrap > p {
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
}
.customer-auth-side .auth-form-wrap form {
    margin-top: 22px;
}
.customer-auth-side .social-login {
    display: grid;
    gap: 10px;
    margin-top: 20px;
}
.customer-auth-side .social-button {
    display: flex;
    min-height: 46px;
    align-items: center;
    justify-content: center;
    gap: 10px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #fff;
    color: #1e293b;
    font-size: 13px;
    font-weight: 600;
    transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
}
.customer-auth-side .social-button:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
    box-shadow: 0 4px 12px #0f172a0f;
}
.customer-auth-side .social-button svg {
    width: 19px;
    height: 19px;
    flex: 0 0 auto;
}
.customer-auth-side .social-button.facebook {
    border-color: #1877f2;
    background: #1877f2;
    color: #fff;
}
.customer-auth-side .social-button.facebook:hover {
    border-color: #166fe0;
    background: #166fe0;
}
.customer-auth-side .social-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 6px;
    color: #94a3b8;
    font-size: 11px;
    font-weight: 500;
}
.customer-auth-side .social-divider::before,
.customer-auth-side .social-divider::after {
    content: "";
    height: 1px;
    flex: 1;
    background: #e2e8f0;
}
.customer-auth-side .social-login + form {
    margin-top: 14px;
}
.customer-auth-side :deep(.field) {
    display: grid;
    gap: 6px;
    margin-bottom: 16px;
}
.customer-auth-side :deep(.field > label) {
    color: #334155;
    font-size: 12px;
    font-weight: 600;
}
.customer-auth-side :deep(.field input:not([type="checkbox"])) {
    width: 100%;
    min-height: 46px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
    padding: 11px 14px;
    color: #0f172a;
    font-size: 13px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.customer-auth-side :deep(.field input::placeholder) {
    color: #94a3b8;
}
.customer-auth-side :deep(.field input:focus) {
    border-color: #10b981;
    background: #fff;
    box-shadow: 0 0 0 4px #10b98126;
}
.customer-auth-side :deep(.field input[aria-invalid="true"]) {
    border-color: #f87171;
}
.customer-auth-side :deep(.field-error) {
    color: #dc2626;
    font-size: 11px;
}
.customer-auth-side :deep(.field-hint) {
    color: #64748b;
    font-size: 11px;
}
.customer-auth-side .password-requirements {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px 12px;
    margin: -6px 0 16px;
    border-radius: 10px;
    background: #f8fafc;
    padding: 10px 12px;
    color: #94a3b8;
    font-size: 11px;
    list-style: none;
}
.customer-auth-side .password-requirements li {
    transition: color 0.2s;
}
.customer-auth-side .password-requirements li::before {
    content: "○";
    margin-right: 6px;
}
.customer-auth-side .password-requirements li.met {
    color: #047857;
    font-weight: 600;
}
.customer-auth-side .password-requirements li.met::before {
    content: "✓";
}
.customer-auth-side :deep(.password-input) {
    position: relative;
}
.customer-auth-side :deep(.password-input input) {
    padding-right: 44px !important;
}
.customer-auth-side :deep(.password-input button) {
    position: absolute;
    top: 8px;
    right: 8px;
    display: grid;
    width: 30px;
    height: 30px;
    place-items: center;
    border-radius: 8px;
    color: #64748b;
}
.customer-auth-side :deep(.password-input button:hover) {
    background: #ecfdf5;
    color: #047857;
}
.customer-auth-side .check-label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 18px;
    color: #475569;
    font-size: 12px;
}
.customer-auth-side .check-label input {
    width: 16px;
    height: 16px;
    accent-color: #059669;
}
.customer-auth-side .auth-submit {
    display: flex;
    width: 100%;
    min-height: 48px;
    align-items: center;
    justify-content: center;
    gap: 10px;
    border: 0;
    border-radius: 10px;
    background: #059669;
    padding: 0 16px;
    color: white;
    font-size: 14px;
    font-weight: 700;
    box-shadow: 0 8px 20px #05966933;
    transition: background 0.2s, transform 0.2s;
}
.customer-auth-side .auth-submit:hover {
    background: #047857;
    transform: translateY(-1px);
}
.customer-auth-side .auth-submit:disabled {
    cursor: wait;
    opacity: 0.65;
    transform: none;
}
.customer-auth-side .auth-switch {
    margin-top: 18px;
    color: #64748b;
    font-size: 13px;
    text-align: center;
}
.customer-auth-side .auth-switch a {
    color: #d97706;
    font-weight: 700;
}
.customer-auth-side .auth-switch a:hover {
    text-decoration: underline;
}
.customer-auth-side .auth-copyright {
    display: block;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
    color: #94a3b8;
    font-size: 11px;
    text-align: center;
}
.customer-auth-side .seller-chip {
    display: flex;
    width: fit-content;
    align-items: center;
    gap: 6px;
    margin: -6px auto 16px;
    border-radius: 999px;
    background: #fef3c7;
    padding: 5px 12px;
    color: #b45309;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
}
.customer-auth-side .auth-other {
    margin-top: 10px;
    color: #64748b;
    font-size: 12px;
    text-align: center;
}
.customer-auth-side .auth-other a {
    color: #047857;
    font-weight: 700;
}
.customer-auth-side .auth-other a:hover {
    text-decoration: underline;
}
.customer-auth-side .auth-perks {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 6px 14px;
    margin: 18px 0 14px;
    padding: 0;
    color: #047857;
    font-size: 11px;
    font-weight: 600;
    list-style: none;
}
.customer-auth-side .auth-perks li {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
@media (max-width: 640px) {
    .customer-auth-page :deep(main) {
        min-height: 65vh;
        padding: 22px 14px 40px;
    }
    .customer-auth-side {
        padding: 20px 18px;
    }
    .customer-auth-side .password-requirements {
        grid-template-columns: 1fr;
    }
}
</style>
