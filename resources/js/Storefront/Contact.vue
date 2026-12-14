<script setup>
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import { Clock3, Mail, MapPin, Phone, Send } from "@lucide/vue";
import { computed } from "vue";
import StorefrontLayout from "./StorefrontLayout.vue";
import { mapLocation } from './mapLocation';

const page = usePage();
const settings = computed(
    () => page.props.storeSettings || page.props.settings || {},
);
const form = useForm({
    name: "",
    phone_number: "",
    subject: "",
    description: "",
});
const storeMap = computed(() => mapLocation(settings.value.maps));
const mapEmbedUrl = computed(() => storeMap.value.embed);

function submit() {
    form.post("/contact", { preserveScroll: true });
}
</script>

<template>
    <Head title="Contact Us" />
    <StorefrontLayout>
        <main class="contact-page">
            <div class="contact-heading">
                <p class="contact-eyebrow">WE'RE HERE TO HELP</p>
                <h1>Get in Touch</h1>
                <p>
                    We would love to hear from you. Send us a message or find us
                    at our office.
                </p>
            </div>

            <div
                v-if="page.props.flash?.success"
                class="contact-success"
                role="status"
            >
                {{ page.props.flash.success }}
            </div>

            <div class="contact-grid">
                <section class="contact-card">
                    <h2>Send Us a Message</h2>
                    <form @submit.prevent="submit" class="contact-form">
                        <label>
                            <span>Full Name</span>
                            <input
                                v-model="form.name"
                                autocomplete="name"
                                maxlength="160"
                                placeholder="Your full name"
                                required
                            />
                            <small v-if="form.errors.name">{{
                                form.errors.name
                            }}</small>
                        </label>
                        <label>
                            <span>Phone Number</span>
                            <input
                                v-model="form.phone_number"
                                type="tel"
                                autocomplete="tel"
                                maxlength="40"
                                placeholder="+880 1234-567890"
                                required
                            />
                            <small v-if="form.errors.phone_number">{{
                                form.errors.phone_number
                            }}</small>
                        </label>
                        <label>
                            <span>Subject</span>
                            <input
                                v-model="form.subject"
                                maxlength="500"
                                placeholder="How can we help?"
                                required
                            />
                            <small v-if="form.errors.subject">{{
                                form.errors.subject
                            }}</small>
                        </label>
                        <label>
                            <span>Message</span>
                            <textarea
                                v-model="form.description"
                                rows="5"
                                maxlength="10000"
                                placeholder="Your message..."
                                required
                            ></textarea>
                            <small v-if="form.errors.description">{{
                                form.errors.description
                            }}</small>
                        </label>
                        <button type="submit" :disabled="form.processing">
                            <Send :size="16" />
                            {{
                                form.processing ? "Sending..." : "Send Message"
                            }}
                        </button>
                    </form>
                </section>

                <section class="contact-card contact-information">
                    <h2>Contact Information</h2>
                    <ul>
                        <li v-if="settings.address">
                            <MapPin :size="17" />
                            <span>{{ settings.address }}</span>
                        </li>
                        <li v-if="settings.phone_one">
                            <Phone :size="16" />
                            <a :href="`tel:${settings.phone_one}`">{{
                                settings.phone_one
                            }}</a>
                        </li>
                        <li v-if="settings.email_one">
                            <Mail :size="16" />
                            <a :href="`mailto:${settings.email_one}`">{{
                                settings.email_one
                            }}</a>
                        </li>
                        <li>
                            <Clock3 :size="16" />
                            <span
                                >We are happy to help with your questions.</span
                            >
                        </li>
                    </ul>
                    <h3>Find Us on Map</h3>
                    <div v-if="mapEmbedUrl" class="contact-map">
                        <iframe
                            :src="mapEmbedUrl"
                            title="Store location on Google Maps"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        ></iframe>
                    </div>
                    <div v-else class="contact-map contact-map-empty">
                        <MapPin :size="28" />
                        <span>{{ storeMap.link ? 'View our store location using the link below' : 'Store map will appear here' }}</span>
                    </div>
                    <a
                        v-if="storeMap.link"
                        class="map-link"
                        :href="storeMap.link"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Open location in Google Maps
                    </a>
                    <Link href="/" class="back-to-shop">Continue shopping</Link>
                </section>
            </div>
        </main>
    </StorefrontLayout>
</template>

<style scoped>
.contact-page {
    min-height: 70vh;
    background: #f5f5f6;
    padding: 38px 24px 72px;
    color: #202b3a;
}
.contact-heading {
    margin: 0 auto 34px;
    max-width: 900px;
    text-align: center;
}
.contact-eyebrow {
    color: #047857;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.22em;
}
.contact-heading h1 {
    margin-top: 5px;
    font-size: clamp(30px, 4vw, 42px);
    font-weight: 700;
}
.contact-heading > p:last-child {
    margin-top: 8px;
    color: #677386;
    font-size: 14px;
}
.contact-success {
    width: min(920px, 100%);
    margin: 0 auto 20px;
    border: 1px solid #bad8c1;
    border-radius: 12px;
    background: #edf8ef;
    padding: 14px 18px;
    color: #235a33;
    font-size: 14px;
}
.contact-grid {
    display: grid;
    width: min(920px, 100%);
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin: 0 auto;
}
.contact-card {
    border: 1px solid #e7e9ed;
    border-radius: 16px;
    background: #fff;
    padding: 28px;
    box-shadow: 0 12px 35px #1c29380b;
}
.contact-card h2 {
    margin-bottom: 20px;
    font-size: 18px;
    font-weight: 650;
}
.contact-form {
    display: grid;
    gap: 13px;
}
.contact-form label {
    display: grid;
    gap: 6px;
    color: #28384c;
    font-size: 12px;
}
.contact-form input,
.contact-form textarea {
    width: 100%;
    border: 1px solid #d5dae2;
    border-radius: 7px;
    background: #fff;
    padding: 10px 12px;
    color: #202b3a;
    font-size: 13px;
    outline: none;
}
.contact-form input:focus,
.contact-form textarea:focus {
    border-color: #047857;
    box-shadow: 0 0 0 3px #05966914;
}
.contact-form textarea {
    resize: vertical;
}
.contact-form small {
    color: #dc2626;
    font-size: 11px;
}
.contact-form button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    margin-top: 2px;
    border-radius: 7px;
    background: #047857;
    padding: 13px 18px;
    color: white;
    font-size: 13px;
    font-weight: 650;
    transition: background 0.2s;
}
.contact-form button:hover {
    background: #065f46;
}
.contact-form button:disabled {
    cursor: wait;
    opacity: 0.65;
}
.contact-information ul {
    display: grid;
    gap: 14px;
    margin-bottom: 26px;
}
.contact-information li {
    display: flex;
    align-items: flex-start;
    gap: 11px;
    color: #607084;
    font-size: 13px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}
.contact-information li :deep(svg) {
    flex: 0 0 auto;
    color: #047857;
}
.contact-information li a {
    color: #53677f;
}
.contact-information li a:hover {
    color: #047857;
    text-decoration: underline;
}
.contact-information h3 {
    margin-bottom: 12px;
    font-size: 15px;
    font-weight: 650;
}
.contact-map {
    height: 205px;
    overflow: hidden;
    border-radius: 10px;
    background: #e2e4e8;
}
.contact-map iframe {
    width: 100%;
    height: 100%;
    border: 0;
}
.contact-map-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 10px;
    color: #7c8796;
    font-size: 12px;
}
.map-link,
.back-to-shop {
    display: inline-block;
    margin-top: 14px;
    color: #047857;
    font-size: 12px;
    font-weight: 600;
}
.map-link:hover,
.back-to-shop:hover {
    text-decoration: underline;
}
.back-to-shop {
    display: block;
    margin-top: 18px;
    color: #687587;
    font-weight: 500;
}
@media (max-width: 700px) {
    .contact-page {
        padding: 30px 16px 48px;
    }
    .contact-grid {
        grid-template-columns: 1fr;
    }
    .contact-card {
        padding: 22px;
    }
}
</style>
