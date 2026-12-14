<script setup>
import { ref } from "vue";

const display = ref("0");
const keys = ["7", "8", "9", "÷", "4", "5", "6", "×", "1", "2", "3", "−", "0", ".", "=", "+"];

function press(key) {
    if (key === "=") return evaluate();
    if (display.value === "0" && /[0-9]/.test(key)) display.value = key;
    else if (display.value === "Error") display.value = /[0-9]/.test(key) ? key : "0";
    else display.value += key;
}
function evaluate() {
    // Only digits, dots and the four operators reach here, so the expression is safe to compute.
    const expression = display.value.replaceAll("÷", "/").replaceAll("×", "*").replaceAll("−", "-");
    if (!/^[0-9.+\-*/]+$/.test(expression)) return (display.value = "Error");
    try {
        const result = Function(`"use strict"; return (${expression})`)();
        display.value = Number.isFinite(result) ? String(Math.round(result * 100) / 100) : "Error";
    } catch {
        display.value = "Error";
    }
}
function onKey(event) {
    const map = { "/": "÷", "*": "×", "-": "−", Enter: "=" };
    const key = map[event.key] || event.key;
    if (keys.includes(key)) press(key);
    else if (event.key === "Backspace") display.value = display.value.length > 1 ? display.value.slice(0, -1) : "0";
    else if (event.key.toLowerCase() === "c") display.value = "0";
}
</script>

<template>
    <div class="calculator" tabindex="0" @keydown.stop.prevent="onKey">
        <output>{{ display }}</output>
        <div class="calc-row">
            <button type="button" class="wide clear" @click="display = '0'">Clear</button>
            <button type="button" class="wide" @click="display = display.length > 1 ? display.slice(0, -1) : '0'">⌫</button>
        </div>
        <div class="calc-grid">
            <button v-for="key in keys" :key="key" type="button" :class="{ op: '÷×−+'.includes(key), eq: key === '=' }" @click="press(key)">{{ key }}</button>
        </div>
    </div>
</template>

<style scoped>
.calculator { outline: none; }
output { display: block; overflow: hidden; margin-bottom: 12px; border-radius: 12px; background: #0f172a; padding: 16px; color: #fff; font-size: 28px; font-weight: 600; text-align: right; text-overflow: ellipsis; font-variant-numeric: tabular-nums; }
.calc-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 8px; }
.calc-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
button { height: 52px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; color: #0f172a; font-size: 18px; font-weight: 600; cursor: pointer; }
button:hover { background: #f1f5f9; }
button.op { background: #ecfdf5; color: #047857; }
button.eq { background: #059669; color: #fff; }
button.clear { color: #dc2626; }
</style>
