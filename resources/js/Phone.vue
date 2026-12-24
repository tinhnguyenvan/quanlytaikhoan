<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import Filters from './Filters.vue';
import Icon from './Icon.vue';
import ItemDetail from './ItemDetail.vue';
import ItemGroups from './ItemGroups.vue';
import PeopleList from './PeopleList.vue';
import { back, companyColor, companyOf, current, editItem, go, isSoon, itemsIn, list, openShare, owner, s, soonCount, title } from './store.js';
import { initials } from './text.js';

const home = computed(() => s.nav.tab === 'co' && !s.nav.co && !current.value);
const canSelect = computed(() => owner.value && !s.sel && ['co', 'find'].includes(s.nav.tab) && list.value.length > 0);
const backLabel = computed(() => (s.nav.item && s.nav.co ? companyOf(s.nav.co).name : s.nav.item && s.nav.tab !== 'co' ? title.value : owner.value ? 'Công ty' : 'Được chia sẻ'));
const tabs = computed(() =>
    [
        ['co', owner.value ? 'Công ty' : 'Được chia sẻ'],
        ['find', 'Tìm kiếm'],
        ['exp', 'Hết hạn'],
        ['share', 'Chia sẻ'],
    ].filter(([k]) => owner.value || k !== 'share'),
);
const soonIn = (id) => itemsIn(id).filter(isSoon).length;

const page = ref(null);
watch(
    () => s.nav,
    async () => {
        await nextTick();
        if (page.value) page.value.scrollTop = 0;
    },
);
const find = async () => {
    go({ tab: 'find' });
    await nextTick();
    document.getElementById('q')?.focus();
};
</script>

<template>
    <div class="phone">
        <div ref="page" class="page">
            <template v-if="home">
                <div class="top">
                    <button class="ib" aria-label="Tài khoản của tôi" @click="s.sheet = { name: 'me' }"><span class="av">{{ s.me.email[0].toUpperCase() }}</span></button>
                    <button v-if="owner" class="ib" aria-label="Thêm mới" @click="s.sheet = { name: 'menu' }"><Icon name="plus" :size="26" /></button>
                </div>
                <h1 class="title">{{ title }}</h1>
                <button class="in" style="display: flex; align-items: center; gap: 8px; color: var(--sub)" @click="find"><Icon name="find" :size="19" />Tìm IP, domain, công ty</button>
                <div v-if="s.companies.length" class="card">
                    <div v-for="c in s.companies" :key="c.id" class="row">
                        <button class="main wide" @click="go({ tab: 'co', co: c.id })">
                            <span class="tile" :style="{ background: companyColor(c.id) }">{{ initials(c.name) }}</span>
                            <span class="grow"><span class="t1">{{ c.name }}</span><span v-if="soonIn(c.id)" class="hot" style="display: block; font-size: 13.5px">{{ soonIn(c.id) }} sắp hết hạn</span></span>
                            <span class="sub">{{ itemsIn(c.id).length }}</span>
                            <Icon name="next" :size="16" class="sub" />
                        </button>
                    </div>
                </div>
                <div v-else class="empty">
                    <p>Chưa có công ty nào.</p>
                    <button v-if="owner" class="lnk" @click="s.sheet = { name: 'company' }">Thêm công ty đầu tiên</button>
                </div>
            </template>

            <template v-else-if="current">
                <div class="top">
                    <button class="lnk" @click="back"><Icon name="back" />{{ backLabel }}</button>
                    <button v-if="owner" class="lnk" @click="editItem(current)">Sửa</button>
                </div>
                <ItemDetail :item="current" />
            </template>

            <template v-else>
                <div class="top">
                    <button v-if="s.nav.co" class="lnk" @click="back"><Icon name="back" />{{ backLabel }}</button>
                    <span v-else />
                    <span v-if="s.sel"><button class="lnk" @click="s.sel = list.map((i) => i.id)">Chọn hết</button><button class="lnk bold" @click="s.sel = null">Xong</button></span>
                    <span v-else>
                        <button v-if="canSelect" class="lnk" @click="s.sel = []">Chọn</button>
                        <button v-if="owner && ['co', 'find'].includes(s.nav.tab)" class="ib" aria-label="Thêm mới" @click="s.sheet = { name: 'menu' }"><Icon name="plus" :size="26" /></button>
                    </span>
                </div>
                <h1 class="title">{{ title }}</h1>
                <PeopleList v-if="s.nav.tab === 'share'" />
                <template v-else>
                    <input v-if="s.nav.tab === 'find'" id="q" v-model="s.q" class="in" type="search" aria-label="Tìm kiếm" placeholder="Tìm IP, domain, công ty" autocomplete="off" autocapitalize="off">
                    <Filters />
                    <ItemGroups />
                    <button v-if="owner && s.nav.co && !s.sel" class="lnk center" @click="s.sheet = { name: 'company', id: s.nav.co }">Sửa công ty</button>
                </template>
            </template>
        </div>

        <div v-if="s.sel" class="foot"><button class="pri" :disabled="!s.sel.length" @click="openShare([...s.sel])">{{ s.sel.length ? `Share ${s.sel.length} tài khoản` : 'Chọn tài khoản để share' }}</button></div>
        <nav v-else class="tabs">
            <button v-for="[k, label] in tabs" :key="k" :class="{ on: s.nav.tab === k }" :aria-current="s.nav.tab === k ? 'page' : undefined" @click="go({ tab: k })">
                <Icon :name="k" :size="25" />{{ label }}<span v-if="k === 'exp' && soonCount" class="badge">{{ soonCount }}</span>
            </button>
        </nav>
    </div>
</template>
