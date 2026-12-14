// Shrinks any photo in the browser before upload, so even very large (MB) images
// arrive at the server as small WebP files (a few hundred KB at most).
const MAX_DIMENSION = 1600; // longest side in px — sharp on every screen the store uses
const TARGET_BYTES = 250 * 1024; // aim for ≤ 250 KB per image
const MIN_QUALITY = 0.5;
const COMPRESSIBLE = ["image/jpeg", "image/jpg", "image/png", "image/webp", "image/bmp", "image/heic", "image/heif"];

function canvasToBlob(canvas, quality) {
    return new Promise((resolve) => canvas.toBlob(resolve, "image/webp", quality));
}

async function decode(file) {
    if (window.createImageBitmap) {
        try {
            return await createImageBitmap(file, { imageOrientation: "from-image" });
        } catch {
            /* fall back to <img> below */
        }
    }
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
        img.onerror = () => { URL.revokeObjectURL(url); reject(new Error("decode failed")); };
        img.src = url;
    });
}

/** Returns a compressed WebP File, or the original file if it can't (or needn't) be compressed. */
export async function compressImage(file) {
    if (!file || !COMPRESSIBLE.includes((file.type || "").toLowerCase())) return file;
    try {
        const source = await decode(file);
        const width = source.width || source.naturalWidth;
        const height = source.height || source.naturalHeight;
        if (!width || !height) return file;

        let scale = Math.min(1, MAX_DIMENSION / Math.max(width, height));
        let best = null;
        for (let attempt = 0; attempt < 4; attempt++) {
            const canvas = document.createElement("canvas");
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));
            const ctx = canvas.getContext("2d");
            ctx.imageSmoothingQuality = "high";
            ctx.drawImage(source, 0, 0, canvas.width, canvas.height);

            for (let quality = 0.82; quality >= MIN_QUALITY; quality -= 0.08) {
                const blob = await canvasToBlob(canvas, quality);
                if (!blob || blob.type !== "image/webp") return file; // browser can't make WebP
                best = blob;
                if (blob.size <= TARGET_BYTES) break;
            }
            if (best.size <= TARGET_BYTES) break;
            scale *= 0.8; // still too big: shrink dimensions a little and try again
        }
        source.close?.();
        if (!best || best.size >= file.size) return file;

        const name = (file.name.replace(/\.[^.]+$/, "") || "image") + ".webp";
        return new File([best], name, { type: "image/webp", lastModified: Date.now() });
    } catch {
        return file; // server-side optimization still runs
    }
}
