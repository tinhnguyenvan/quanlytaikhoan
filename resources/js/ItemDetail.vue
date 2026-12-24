<script setup>
import { computed } from 'vue';
import Icon from './Icon.vue';
import { companyOf, copyField, daysLeft, isSoon, openShare, owner, quickCopy, s, TAGS, toggleReveal, TYPES } from './store.js';
import { dueText, viDate } from './text.js';

const props = defineProps({ item: { type: Object, required: true } });
const PLAIN_FONT = ['provider', 'registrar', 'exp', 'plan', 'kind', 'engine', 'enc'];

const fields = computed(() =>
    Object.entries(TYPES[props.item.type].fields)
        .filter(([key, f]) => (f.secret ? props.item.has_secret : props.item.v[key]))
        .map(([key, f]) => ({
            key,
            label: f.label,
            secret: !!f.secret,
            shown: key in s.reveal,
            value: f.secret ? (s.reveal[key] ?? '••••••••••••') : key === 'exp' ? viDate(props.item.v[key]) : props.item.v[key],
            due: key === 'exp' ? dueText(daysLeft(props.item)) : '',
        })),
);
const quick = computed(() => quickCopy(props.item));
</script>

<template>
    <div class="head">
        <span class="tile big" :style="{ background: TYPES[item.type].color }"><Icon :name="item.type" :size="29" /></span>
        <div class="grow">
            <h1>{{ item.name }}</h1>
            <div class="meta"><span v-if="item.tag" class="tag" :class="item.tag">{{ TAGS[item.tag] }}</span><span>{{ companyOf(item.co).name }} · {{ TYPES[item.type].label }}</span></div>
        </div>
    </div>

    <div v-if="fields.length" class="card">
        <div v-for="f in fields" :key="f.key" class="row">
            <div class="val">
                <div>{{ f.label }}</div>
                <div class="v" :class="{ mono: !PLAIN_FONT.includes(f.key) }">{{ f.value }}</div>
                <div v-if="f.due" class="due" :class="{ hot: isSoon(item) }">{{ f.due }}</div>
            </div>
            <button v-if="f.secret" class="ib" :aria-label="`${f.shown ? 'Ẩn' : 'Xem'} ${f.label}`" :title="f.shown ? 'Ẩn' : 'Xem'" @click="toggleReveal(item, f.key)"><Icon :name="f.shown ? 'off' : 'eye'" /></button>
            <button class="ib" :aria-label="`Copy ${f.label}`" title="Copy" @click="copyField(item, f.key, f.label)"><Icon name="copy" :size="21" /></button>
        </div>
    </div>
    <div v-else class="card empty">Chưa điền thông tin nào.</div>

    <button v-if="quick" class="sec" @click="quick.run">Copy {{ quick.label }}</button>

    <section v-if="owner">
        <h2 class="h">Người được xem</h2>
        <div class="card">
            <div v-for="e in item.shared" :key="e" class="row" style="padding: 0 14px; gap: 12px"><span class="av">{{ e[0].toUpperCase() }}</span><span class="t1 grow">{{ e }}</span></div>
            <div class="row">
                <button class="main" style="color: var(--tint); font-weight: 500" @click="openShare([item.id])"><Icon name="share" :size="24" />{{ item.shared.length ? 'Quản lý chia sẻ' : 'Chưa share cho ai. Share tài khoản này' }}</button>
            </div>
        </div>
    </section>
</template>
