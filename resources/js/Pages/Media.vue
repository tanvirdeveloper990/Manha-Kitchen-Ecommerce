<script setup>
import { computed, ref, watch } from "vue";
import { Head, router } from "@inertiajs/vue3";
import axios from "axios";
import { CheckSquare, File, FileImage, FileText, HardDrive, Lock, Search, Square, Trash2, Upload, X } from "@lucide/vue";
import Swal from "sweetalert2";
import AdminLayout from "../Components/AdminLayout.vue";
import { compressImage } from "../imageCompress";

const props = defineProps({ assets: Object, counts: Object, filters: Object });
const search = ref(props.filters.search || "");
const type = ref(props.filters.type || "all");
const fileInput = ref(null);

watch(
    () => [props.filters.search, props.filters.type],
    ([nextSearch, nextType]) => {
        search.value = nextSearch || "";
        type.value = nextType || "all";
    },
);

const tabs = [
    ["All", "all"],
    ["In use", "in_use"],
    ["Unused", "unused"],
];
const usage = computed(() => props.filters.usage || "all");

function filter(nextUsage = usage.value) {
    selected.value = [];
    router.get(
        "/admin/media",
        { search: search.value || undefined, type: type.value === "all" ? undefined : type.value, usage: nextUsage === "all" ? undefined : nextUsage },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

/* ---------- Multiple upload: one file per request so one bad file does not stop the rest ---------- */
const uploading = ref(null);
const uploadErrors = ref([]);
async function upload(event) {
    const files = [...(event.target.files || [])];
    event.target.value = "";
    if (!files.length) return;
    uploadErrors.value = [];
    uploading.value = { done: 0, total: files.length };
    for (const file of files) {
        const body = new FormData();
        try {
            body.append("file", await compressImage(file));
            await axios.post("/admin/media", body, { headers: { Accept: "application/json" } });
        } catch (error) {
            uploadErrors.value.push(`${file.name}: ${error.response?.data?.errors?.file?.[0] || error.response?.data?.message || "upload failed"}`);
        }
        uploading.value.done++;
    }
    const saved = files.length - uploadErrors.value.length;
    uploading.value = null;
    router.reload({
        only: ["assets", "counts"],
        onSuccess: () => {
            if (saved) Swal.fire({ toast: true, position: "top-end", icon: "success", title: `${saved} ${saved === 1 ? "file" : "files"} uploaded`, showConfirmButton: false, timer: 3000 });
        },
    });
}

/* ---------- Selection & bulk delete (files in use cannot be selected) ---------- */
const selected = ref([]);
const selectable = computed(() => props.assets.data.filter((asset) => !asset.in_use));
const allSelected = computed(() => selectable.value.length > 0 && selectable.value.every((asset) => selected.value.includes(asset.id)));
watch(() => props.assets.data, () => (selected.value = selected.value.filter((id) => props.assets.data.some((asset) => asset.id === id && !asset.in_use))));

function toggle(asset) {
    if (asset.in_use) return;
    selected.value = selected.value.includes(asset.id) ? selected.value.filter((id) => id !== asset.id) : [...selected.value, asset.id];
}
function toggleAll() {
    selected.value = allSelected.value ? [] : selectable.value.map((asset) => asset.id);
}

async function deleteSelected() {
    if (!selected.value.length) return;
    const count = selected.value.length;
    const answer = await Swal.fire({
        title: `Delete ${count} ${count === 1 ? "file" : "files"}?`,
        text: "They will be removed permanently from the media library.",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: `Delete ${count}`,
        cancelButtonText: "Cancel",
        confirmButtonColor: "#b42318",
    });
    if (!answer.isConfirmed) return;
    router.post("/admin/media/bulk-delete", { ids: selected.value }, { preserveScroll: true, onSuccess: () => (selected.value = []) });
}

async function remove(asset) {
    if (asset.in_use) {
        await Swal.fire({
            title: "File is in use",
            text: "Replace this file in its current location before deleting it.",
            icon: "info",
            confirmButtonColor: "#176b57",
        });
        return;
    }
    const answer = await Swal.fire({
        title: "Delete this file?",
        text: asset.name,
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Delete file",
        cancelButtonText: "Cancel",
        confirmButtonColor: "#b42318",
    });
    if (answer.isConfirmed) router.delete(`/admin/media/${asset.id}`, { preserveScroll: true });
}

function sizeLabel(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
</script>

<template>
    <Head title="Media library" />
    <AdminLayout title="Media">
        <div class="page-heading">
            <div>
                <span class="eyebrow">STORE FILE MANAGER</span>
                <h1>Media library</h1>
                <p>Upload, find and manage your store files in one place. Raster images are resized and optimized as WebP.</p>
            </div>
            <label class="btn primary upload-button" :class="{ busy: uploading }">
                <Upload :size="17" />
                {{ uploading ? `Uploading ${uploading.done + 1} of ${uploading.total}…` : "Upload files" }}
                <input
                    ref="fileInput"
                    type="file"
                    multiple
                    accept="image/jpeg,.jfif,.pjpeg,.pjp,image/png,image/bmp,image/gif,image/webp,image/svg+xml,.pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.mp4,.webm"
                    :disabled="!!uploading"
                    @change="upload"
                />
            </label>
        </div>

        <div class="media-notice panel">
            <HardDrive :size="18" />
            <span>
                Select several files at once to upload them together. Images of any size are automatically compressed to small WebP files (KB size, up to 1600 px); SVG files are sanitized;
                documents keep their original format (maximum 50 MB).
            </span>
        </div>
        <div v-if="uploading" class="upload-progress" role="status">
            <span :style="{ width: (uploading.done / uploading.total) * 100 + '%' }"></span>
        </div>
        <div v-if="uploadErrors.length" class="upload-errors" role="alert">
            <button type="button" aria-label="Dismiss" @click="uploadErrors = []"><X :size="16" /></button>
            <b>{{ uploadErrors.length }} {{ uploadErrors.length === 1 ? "file was" : "files were" }} not uploaded</b>
            <p v-for="message in uploadErrors" :key="message">{{ message }}</p>
        </div>

        <section class="panel media-library">
            <div class="media-tabs" role="tablist" aria-label="Filter by usage">
                <button
                    v-for="[label, value] in tabs"
                    :key="value"
                    type="button"
                    role="tab"
                    :aria-selected="usage === value"
                    :class="{ active: usage === value }"
                    @click="filter(value)"
                >
                    {{ label }} <span>{{ counts?.[value] ?? 0 }}</span>
                </button>
            </div>
            <form class="admin-filter-bar media-toolbar" @submit.prevent="filter()">
                <label class="admin-search">
                    <Search :size="17" />
                    <input v-model="search" type="search" placeholder="Search by file name" />
                </label>
                <select v-model="type" aria-label="Filter media type">
                    <option value="all">All files</option>
                    <option value="images">Images</option>
                    <option value="documents">Documents</option>
                    <option value="other">Other files</option>
                </select>
                <button type="submit" class="btn primary media-filter-button"><Search :size="16" />Filter</button>
            </form>

            <div v-if="assets.data.length" class="selection-bar" :class="{ active: selected.length }">
                <button type="button" class="select-all" :disabled="!selectable.length" @click="toggleAll">
                    <CheckSquare v-if="allSelected" :size="18" /><Square v-else :size="18" />
                    {{ allSelected ? "Clear selection" : "Select all on this page" }}
                </button>
                <span v-if="selected.length">{{ selected.length }} selected</span>
                <span v-else class="hint">Tick files to delete several at once. Files in use are locked.</span>
                <button v-if="selected.length" type="button" class="btn danger-button" @click="deleteSelected">
                    <Trash2 :size="16" />Delete selected ({{ selected.length }})
                </button>
            </div>

            <div v-if="assets.data.length" class="media-grid">
                <article
                    v-for="asset in assets.data"
                    :key="asset.id"
                    class="media-card"
                    :class="{ selected: selected.includes(asset.id), locked: asset.in_use }"
                >
                    <button
                        type="button"
                        class="media-check"
                        :disabled="asset.in_use"
                        :aria-pressed="selected.includes(asset.id)"
                        :aria-label="(selected.includes(asset.id) ? 'Unselect ' : 'Select ') + asset.name"
                        :title="asset.in_use ? 'In use — cannot be deleted' : 'Select'"
                        @click="toggle(asset)"
                    >
                        <Lock v-if="asset.in_use" :size="13" />
                        <CheckSquare v-else-if="selected.includes(asset.id)" :size="18" />
                        <Square v-else :size="18" />
                    </button>
                    <a class="media-preview" :href="asset.url" target="_blank" rel="noopener" :aria-label="'Open ' + asset.name" @click.exact="selected.length && !asset.in_use ? ($event.preventDefault(), toggle(asset)) : null">
                        <img v-if="asset.is_image" :src="asset.url" :alt="asset.name" loading="lazy" />
                        <FileText v-else-if="asset.mime_type === 'application/pdf'" :size="38" />
                        <FileImage v-else-if="asset.mime_type.startsWith('image/')" :size="38" />
                        <File v-else :size="38" />
                    </a>
                    <div class="media-card-info">
                        <strong :title="asset.name">{{ asset.name }}</strong>
                        <span>
                            {{ sizeLabel(asset.size_bytes) }}
                            <template v-if="asset.width && asset.height"> · {{ asset.width }} × {{ asset.height }}</template>
                        </span>
                        <small :class="asset.in_use ? 'media-used' : 'media-unused'">{{ asset.in_use ? "In use" : "Unused" }}</small>
                    </div>
                    <button
                        class="icon-button danger media-delete"
                        :disabled="asset.in_use"
                        :aria-label="'Delete ' + asset.name"
                        :title="asset.in_use ? 'File is in use' : 'Delete file'"
                        @click="remove(asset)"
                    >
                        <Trash2 :size="16" />
                    </button>
                </article>
            </div>
            <div v-else class="media-empty">
                <FileImage :size="42" />
                <h3>No files found</h3>
                <p>{{ usage === "unused" ? "Every file is in use." : "Upload a file or adjust your search and filters." }}</p>
            </div>
            <div v-if="assets.links?.length > 3" class="table-footer">
                <span>{{ assets.from || 0 }}–{{ assets.to || 0 }} of {{ assets.total }} files</span>
                <div class="pagination">
                    <template v-for="(link, index) in assets.links" :key="index">
                        <a v-if="link.url" :href="link.url" :class="{ selected: link.active }">
                            {{ index === 0 ? "Previous" : index === assets.links.length - 1 ? "Next" : link.label }}
                        </a>
                        <span v-else>{{ index === 0 ? "Previous" : index === assets.links.length - 1 ? "Next" : link.label }}</span>
                    </template>
                </div>
            </div>
        </section>
    </AdminLayout>
</template>

<style scoped>
.upload-button { position: relative; overflow: hidden; }
.upload-button.busy { opacity: 0.85; cursor: progress; }
.upload-button input { position: absolute; inset: 0; width: 100%; height: 100%; cursor: pointer; opacity: 0; }
.media-notice { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 18px; padding: 16px 20px; color: #506579; font-size: 12px; line-height: 1.7; }
.media-notice svg { flex: 0 0 auto; color: #16876f; }
.upload-progress { height: 6px; margin: -8px 0 16px; overflow: hidden; border-radius: 6px; background: #e2e8f0; }
.upload-progress span { display: block; height: 100%; background: #059669; transition: width 0.25s; }
.upload-errors { position: relative; margin: -6px 0 16px; border: 1px solid #fecaca; border-radius: 12px; background: #fef2f2; padding: 12px 40px 12px 16px; color: #b91c1c; font-size: 12px; }
.upload-errors p { margin: 4px 0 0; }
.upload-errors button { position: absolute; top: 8px; right: 8px; border: 0; background: transparent; color: #b91c1c; cursor: pointer; }

.media-tabs { display: flex; gap: 6px; padding: 16px 22px 0; }
.media-tabs button { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #e2e8f0; border-radius: 999px; background: #fff; padding: 8px 16px; color: #475569; font-size: 13px; font-weight: 600; cursor: pointer; }
.media-tabs button span { border-radius: 999px; background: #f1f5f9; padding: 0 8px; color: #334155; font-size: 11px; }
.media-tabs button.active { border-color: #059669; background: #059669; color: #fff; }
.media-tabs button.active span { background: #ffffff33; color: #fff; }

.media-toolbar { display: grid; grid-template-columns: minmax(240px, 1fr) minmax(160px, 210px) auto; align-items: center; gap: 12px; border-bottom: 1px solid #e8edf0; }
.media-toolbar .admin-search { min-width: 0; }
.media-toolbar > select { width: 100%; }
.media-filter-button { min-height: 44px; justify-content: center; gap: 8px; padding-inline: 20px; }

.selection-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; min-height: 56px; padding: 10px 22px; border-bottom: 1px solid #e8edf0; color: #334155; font-size: 13px; }
.selection-bar.active { background: #ecfdf5; }
.selection-bar .hint { color: #94a3b8; font-size: 12px; }
.select-all { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; padding: 7px 12px; color: #0f172a; font-size: 13px; font-weight: 600; cursor: pointer; }
.select-all:disabled { opacity: 0.5; cursor: not-allowed; }
.danger-button { margin-left: auto; display: inline-flex; align-items: center; gap: 6px; border-color: #dc2626; background: #dc2626; color: #fff; }
.danger-button:hover { background: #b91c1c; }

.media-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 16px; padding: 22px; }
.media-card { position: relative; min-width: 0; overflow: hidden; border: 1px solid #e4eaf0; border-radius: 12px; background: #fff; transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease; }
.media-card:hover { transform: translateY(-2px); box-shadow: 0 10px 22px #22394f12; }
.media-card.selected { border-color: #059669; box-shadow: 0 0 0 3px #05966933; }
.media-check { position: absolute; top: 8px; left: 8px; z-index: 2; display: grid; width: 30px; height: 30px; place-items: center; border: 0; border-radius: 8px; background: #ffffffe6; color: #475569; box-shadow: 0 2px 6px #0f172a26; cursor: pointer; }
.media-card.selected .media-check { background: #059669; color: #fff; }
.media-check:disabled { cursor: not-allowed; color: #94a3b8; }
.media-preview { display: grid; aspect-ratio: 3 / 4; place-items: center; overflow: hidden; background: linear-gradient(45deg, #eff2f4 25%, transparent 25%), linear-gradient(-45deg, #eff2f4 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #eff2f4 75%), linear-gradient(-45deg, transparent 75%, #eff2f4 75%); background-color: #f8fafb; background-position: 0 0, 0 8px, 8px -8px, -8px 0; background-size: 16px 16px; color: #8b9aa8; }
.media-preview img { display: block; width: 100%; height: 100%; object-fit: contain; object-position: center; }
.media-card-info { display: grid; gap: 4px; padding: 12px 42px 13px 13px; }
.media-card-info strong { overflow: hidden; color: #2c4052; font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
.media-card-info span, .media-card-info small { color: #82909c; font-size: 10px; }
.media-card-info .media-used { color: #28775d; font-weight: 700; }
.media-card-info .media-unused { color: #b45309; font-weight: 700; }
.media-delete { position: absolute; right: 9px; bottom: 10px; }
.media-delete:disabled { opacity: 0.35; cursor: not-allowed; }
.media-empty { padding: 72px 20px; color: #8795a2; text-align: center; }
.media-empty svg { margin: auto; }
.media-empty h3 { margin: 15px 0 6px; color: #34495b; }
@media (max-width: 620px) {
    .media-tabs { padding: 14px 14px 0; flex-wrap: wrap; }
    .media-toolbar { grid-template-columns: minmax(0, 1fr) auto; padding: 14px; }
    .media-toolbar .admin-search { grid-column: 1 / -1; }
    .media-toolbar > select { min-width: 0; }
    .selection-bar { padding: 10px 14px; }
    .danger-button { margin-left: 0; width: 100%; justify-content: center; }
    .media-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; padding: 14px; }
}
</style>
