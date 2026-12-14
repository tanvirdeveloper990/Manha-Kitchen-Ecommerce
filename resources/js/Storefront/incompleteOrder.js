import axios from 'axios';
let queue = Promise.resolve();
let revision = 0;
// Discard queued autosaves when checkout starts; only an in-flight save must finish.
export function finishIncompleteSync() {
    revision++;
    return queue.catch(() => {});
}
export function syncIncomplete(cart, details = null) {
    const current = ++revision;
    const payload = {stage: details ? 'checkout' : 'cart',
        ...(details ? {customer_name:details.customer_name,phone:details.phone,address:details.address} : {}),
        items:cart.map(item => ({product_id:item.id,variant_id:item.variant_id || null,quantity:item.qty}))};
    queue = queue.catch(() => {}).then(() => current !== revision ? undefined : axios.post('/incomplete-orders',payload, {
        timeout: 1500,
        adapter:'fetch', fetchOptions:{keepalive:true},
    }));
    queue.catch(() => {});
    return queue;
}
