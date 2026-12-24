<script setup>
import { ICONS } from './icons.js';

defineProps({ name: { type: String, required: true }, size: { type: Number, default: 22 } });
</script>

<template>
    <svg class="i" :width="size" :height="size" viewBox="0 0 24 24" aria-hidden="true"><path :d="ICONS[name]" /></svg>
</template>
