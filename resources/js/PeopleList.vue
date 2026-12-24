<script setup>
import { ref } from 'vue';
import Icon from './Icon.vue';
import { companyOf, go, people, revoke, s, TYPES } from './store.js';

const openEmail = ref(null);
const note = ref('');
const take = async (items, email) => (note.value = await revoke(items.map((i) => i.id), email));
const show = (item) => (s.wide ? go({ item: item.id }) : go({ tab: 'share', item: item.id }));
</script>

<template>
    <div v-for="p in people" :key="p.email" class="card">
        <button class="main wide" :aria-expanded="openEmail === p.email" @click="openEmail = openEmail === p.email ? null : p.email">
            <span class="av">{{ p.email[0].toUpperCase() }}</span>
            <span class="grow"><span class="t1">{{ p.email }}</span><span class="t2">{{ p.items.length }} tài khoản</span></span>
            <Icon name="next" :size="16" class="sub" :style="{ transform: openEmail === p.email ? 'rotate(90deg)' : 'none' }" />
        </button>
        <template v-if="openEmail === p.email">
            <div v-for="i in p.items" :key="i.id" class="row line">
                <button class="main" @click="show(i)">
                    <span class="tile" :style="{ background: TYPES[i.type].color }"><Icon :name="i.type" :size="20" /></span>
                    <span class="grow"><span class="t1">{{ i.name }}</span><span class="t2">{{ companyOf(i.co).name }} · {{ TYPES[i.type].label }}</span></span>
                </button>
                <button class="lnk hot end" @click="take([i], p.email)">Thu hồi</button>
            </div>
            <div class="line center"><button class="lnk hot" @click="take(p.items, p.email)">Thu hồi tất cả</button></div>
        </template>
    </div>
    <p v-if="note" class="note">{{ note }}</p>
    <div v-if="!people.length" class="empty">Chưa share tài khoản nào cho ai.</div>
</template>
