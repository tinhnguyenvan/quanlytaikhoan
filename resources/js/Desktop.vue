<script setup>
import { computed } from 'vue';
import Filters from './Filters.vue';
import Icon from './Icon.vue';
import ItemDetail from './ItemDetail.vue';
import ItemGroups from './ItemGroups.vue';
import PeopleList from './PeopleList.vue';
import { companyColor, current, editItem, go, itemsIn, list, openShare, owner, people, s, soonCount, title } from './store.js';
import { initials } from './text.js';

const nav = computed(() =>
    [
        ['find', 'Tất cả tài khoản', s.items.length],
        ['exp', 'Hết hạn', soonCount.value],
        ['share', 'Chia sẻ', people.value.length],
    ].filter(([k]) => owner.value || k !== 'share'),
);
const canSelect = computed(() => owner.value && !s.sel && ['co', 'find'].includes(s.nav.tab) && list.value.length > 0);

const search = (e) => {
    const q = e.target.value;
    if (s.nav.tab !== 'find') go({ tab: 'find' });
    s.sel = null;
    s.q = q;
};
</script>

<template>
    <div class="shell">
        <aside>
            <input class="in" type="search" aria-label="Tìm kiếm" placeholder="Tìm IP, domain, công ty" autocomplete="off" :value="s.q" @input="search">
            <nav>
                <button v-for="[k, label, n] in nav" :key="k" class="nav" :class="{ on: s.nav.tab === k }" @click="go({ tab: k })"><Icon :name="k" :size="21" /><span class="grow">{{ label }}</span><span class="n">{{ n }}</span></button>
            </nav>
            <div class="h" style="padding: 4px 10px 0; display: flex; justify-content: space-between"><span>Công ty</span><span>{{ s.companies.length }}</span></div>
            <div class="cos">
                <button v-for="c in s.companies" :key="c.id" class="nav" :class="{ on: s.nav.co === c.id }" @click="go({ tab: 'co', co: c.id })">
                    <span class="tile small" :style="{ background: companyColor(c.id) }">{{ initials(c.name) }}</span><span class="t1 grow">{{ c.name }}</span><span class="n">{{ itemsIn(c.id).length }}</span>
                </button>
                <button v-if="owner && !s.companies.length" class="lnk" @click="s.sheet = { name: 'company' }">Thêm công ty đầu tiên</button>
            </div>
            <button class="nav line" style="padding: 8px 10px" @click="s.sheet = { name: 'me' }">
                <span class="av">{{ s.me.email[0].toUpperCase() }}</span>
                <span class="grow"><span class="t1" style="font-size: 14px">{{ s.me.email }}</span><span class="t2">{{ owner ? 'Chủ tài khoản' : 'Chỉ xem và copy' }}</span></span>
            </button>
        </aside>

        <section class="mid">
            <header>
                <div>
                    <h2 class="t1">{{ title }}</h2>
                    <button v-if="canSelect" class="lnk" @click="s.sel = []">Chọn</button>
                    <template v-if="s.sel"><button class="lnk" @click="s.sel = list.map((i) => i.id)">Chọn hết</button><button class="lnk bold" @click="s.sel = null">Xong</button></template>
                    <button v-if="owner" class="ib" aria-label="Thêm mới" title="Thêm mới" @click="s.sheet = { name: 'menu' }"><Icon name="plus" :size="24" /></button>
                </div>
                <Filters v-if="s.nav.tab !== 'share'" />
            </header>
            <div class="scroll">
                <PeopleList v-if="s.nav.tab === 'share'" />
                <template v-else>
                    <ItemGroups />
                    <button v-if="owner && s.nav.co && !s.sel" class="lnk center" @click="s.sheet = { name: 'company', id: s.nav.co }">Sửa công ty</button>
                </template>
            </div>
            <div v-if="s.sel" class="foot"><button class="pri" :disabled="!s.sel.length" @click="openShare([...s.sel])">{{ s.sel.length ? `Share ${s.sel.length} tài khoản` : 'Chọn tài khoản để share' }}</button></div>
        </section>

        <main>
            <div v-if="current" class="pane">
                <div class="tools"><button v-if="owner" class="lnk" @click="editItem(current)">Sửa</button></div>
                <ItemDetail :item="current" />
            </div>
            <div v-else class="none">Chọn một tài khoản để xem.</div>
        </main>
    </div>
</template>
