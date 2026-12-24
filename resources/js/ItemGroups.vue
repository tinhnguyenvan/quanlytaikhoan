<script setup>
import Icon from './Icon.vue';
import { companyOf, copyField, daysLeft, go, groups, isSoon, s, TAGS, TYPES } from './store.js';
import { dueText } from './text.js';

const mainOf = (i) => i.v[TYPES[i.type].main] || '';
const isKey = (i) => i.type === 'key';
const copyName = (i) => (isKey(i) ? 'key' : TYPES[i.type].fields[TYPES[i.type].main].label);
const canCopy = (i) => (isKey(i) ? i.has_secret : !!mainOf(i));

const sub = (i) => {
    const text = isKey(i) ? i.v.kind || 'Key' : i.type === 'domain' && i.name === mainOf(i) ? i.v.registrar || mainOf(i) : mainOf(i);
    return [s.nav.co ? '' : companyOf(i.co).name, text].filter(Boolean).join(' · ');
};
const due = (i) => (i.v.exp && (isSoon(i) || s.nav.tab === 'exp') ? dueText(daysLeft(i)) : '');

const open = (i) => {
    if (!s.sel) return go({ item: i.id });
    s.sel = s.sel.includes(i.id) ? s.sel.filter((x) => x !== i.id) : [...s.sel, i.id];
};
</script>

<template>
    <section v-for="g in groups" :key="g.title">
        <h2 class="h">{{ g.title }}</h2>
        <div class="card">
            <div v-for="i in g.items" :key="i.id" class="row" :class="{ on: s.wide && s.nav.item === i.id && !s.sel }">
                <button class="main" :aria-pressed="s.sel ? s.sel.includes(i.id) : undefined" @click="open(i)">
                    <span v-if="s.sel" class="dot" :class="{ on: s.sel.includes(i.id) }" />
                    <span class="tile" :style="{ background: TYPES[i.type].color }"><Icon :name="i.type" :size="20" /></span>
                    <span class="grow">
                        <span class="name"><span class="t1">{{ i.name }}</span><span v-if="i.tag" class="tag" :class="i.tag">{{ TAGS[i.tag] }}</span></span>
                        <span class="t2">{{ sub(i) }}</span>
                        <span v-if="due(i)" class="due" :class="{ hot: isSoon(i) }">{{ due(i) }}</span>
                    </span>
                </button>
                <button v-if="!s.sel && canCopy(i)" class="ib" :aria-label="`Copy ${copyName(i)} của ${i.name}`" :title="`Copy ${copyName(i)}`" @click="copyField(i, TYPES[i.type].main, copyName(i))"><Icon name="copy" :size="21" /></button>
            </div>
        </div>
    </section>
    <div v-if="!groups.length" class="empty">{{ s.items.length ? 'Không có tài khoản nào khớp.' : 'Chưa có tài khoản nào.' }}</div>
</template>
