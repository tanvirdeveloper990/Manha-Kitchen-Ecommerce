import assert from 'node:assert/strict';
import axios from 'axios';
import { syncIncomplete, finishIncompleteSync } from '../resources/js/Storefront/incompleteOrder.js';

const original = axios.post;
const requests = [];
let complete;
axios.post = (url, payload, options) => {
    requests.push({ url, payload, options });
    return new Promise((resolve, reject) => { complete = { resolve, reject }; });
};
try {
    const cart = [{ id: 1, qty: 1 }];
    syncIncomplete(cart, { customer_name: 'First' });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(requests.length, 1);
    assert.equal(requests[0].options.timeout, 1500);
    syncIncomplete(cart, { customer_name: 'Second' });
    syncIncomplete(cart, { customer_name: 'Third' });
    const checkout = finishIncompleteSync();
    complete.reject(new Error('Autosave timed out'));
    await checkout;
    assert.equal(requests.length, 1, 'Checkout skips queued autosaves and continues after an active save fails');
    const retry = syncIncomplete(cart, { customer_name: 'After validation error' });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(requests.length, 2, 'Autosave resumes after checkout validation errors');
    complete.resolve();
    await retry;
    const pending = syncIncomplete(cart);
    await finishIncompleteSync();
    await pending;
    assert.equal(requests.length, 2, 'Immediate submit does not wait for a new autosave request');
    console.log('PASS: Checkout drains only active autosaves, bounds network waits, and recovers from autosave errors.');
} finally {
    axios.post = original;
}
