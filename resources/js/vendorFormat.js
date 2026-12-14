export const taka = (value) =>
    "৳" + Number(value || 0).toLocaleString("en-IN", { minimumFractionDigits: 0, maximumFractionDigits: 2 });

export const shortDate = (value) =>
    value ? new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", year: "numeric" }).format(new Date(value)) : "—";

export const statusLabel = (status) => String(status || "").replaceAll("_", " ");

export const methodLabel = (method) =>
    ({ bkash: "bKash", nagad: "Nagad", rocket: "Rocket", bank: "Bank transfer" })[method] || method || "—";
