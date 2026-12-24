<script setup>
import { s, TAGS, TYPES } from './store.js';

const tags = [['all', 'Tất cả'], ...Object.entries(TAGS)];
const types = [['all', 'Mọi loại'], ...Object.entries(TYPES).map(([k, t]) => [k, t.label])];
</script>

<template>
    <div v-if="s.nav.tab === 'find'" class="chips"><button v-for="[k, label] in types" :key="k" :class="{ on: s.type === k }" :aria-pressed="s.type === k" @click="s.type = k">{{ label }}</button></div>
    <div v-if="s.nav.tab !== 'exp'" class="seg"><button v-for="[k, label] in tags" :key="k" :class="{ on: s.tag === k }" :aria-pressed="s.tag === k" @click="s.tag = k">{{ label }}</button></div>
</template>
