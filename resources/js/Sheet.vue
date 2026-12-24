<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { closeSheet, s } from './store.js';

// Khung chung của mọi bảng trượt: Esc hoặc bấm ra ngoài để đóng.
const props = defineProps({ label: { type: String, required: true }, close: { type: Function, default: null }, top: Boolean });
const box = ref(null);
const before = document.activeElement;
const shut = () => (props.close || closeSheet)();
const onKey = (e) => {
    if (e.key === 'Escape' && (props.top || !s.pin)) shut();
    if (e.key !== 'Tab' || (!props.top && s.pin)) return;
    const all = [...box.value.querySelectorAll('button:not(:disabled), input, textarea')];
    const edge = e.shiftKey ? all[0] : all.at(-1);
    if (document.activeElement === edge || !box.value.contains(document.activeElement)) {
        e.preventDefault();
        (e.shiftKey ? all.at(-1) : all[0])?.focus();
    }
};
onMounted(() => {
    document.addEventListener('keydown', onKey);
    if (!box.value.contains(document.activeElement)) box.value.focus();
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKey);
    before?.focus?.();
});
</script>

<template>
    <div class="veil" :class="{ top }" @mousedown.self="shut">
        <div ref="box" class="sheet" role="dialog" aria-modal="true" :aria-label="label" tabindex="-1" style="outline: none"><slot /></div>
    </div>
</template>
