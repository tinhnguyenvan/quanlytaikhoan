<script setup>
import { computed, ref } from 'vue';
import Sheet from '../Sheet.vue';
import { closeSheet, companyOf, grant, guard, people, revoke, s, TYPES } from '../store.js';

const ids = s.sheet.ids;
const email = ref('');
const error = ref('');
const note = ref('');
const target = computed(() => s.items.filter((i) => ids.includes(i.id)));
const heading = computed(() => (target.value.length === 1 ? target.value[0].name : `${target.value.length} tài khoản`));
const about = computed(() => {
    const [one] = target.value;
    return target.value.length === 1 ? `${companyOf(one.co).name} · ${TYPES[one.type].label}` : [...new Set(target.value.map((i) => companyOf(i.co).name))].join(', ');
});
const has = computed(() => [...new Set(target.value.flatMap((i) => i.shared))].map((e) => ({ email: e, n: target.value.filter((i) => i.shared.includes(e)).length })));
const suggest = computed(() => people.value.map((p) => p.email).filter((e) => !target.value.every((i) => i.shared.includes(e))).slice(0, 3));

const give = (to) => {
    error.value = '';
    if (!/^[^\s@]+@gmail\.com$/i.test(to.trim())) return (error.value = 'Nhập đúng địa chỉ Gmail, ví dụ ten@gmail.com');
    guard(async (ready) => {
        try {
            await ready;
            await grant(ids, to.trim());
            email.value = '';
        } catch (e) {
            if (e.status === 423) s.unlockedUntil = 0;
            if (!e.shown) error.value = e.message;
        }
    });
};
const take = async (e) => (note.value = await revoke(ids, e));
const done = () => {
    s.sel = null;
    closeSheet();
};
</script>

<template>
    <Sheet label="Chia sẻ" :close="done">
        <div class="bar"><span /><span>Chia sẻ</span><button class="lnk bold" @click="done">Xong</button></div>
        <div class="center"><div style="font-size: 20px; font-weight: 700; overflow-wrap: anywhere">{{ heading }}</div><div class="sub" style="font-size: 15px">{{ about }}</div></div>
        <form @submit.prevent="give(email)">
            <label class="h" for="mail">Gmail được cấp quyền</label>
            <div style="display: flex; gap: 8px"><input id="mail" v-model="email" class="in" type="text" inputmode="email" style="flex: 1; min-height: 50px; background: var(--card)" placeholder="ten@gmail.com" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" @input="error = ''"><button class="pri">Cấp</button></div>
            <div v-if="error" class="err" role="alert">{{ error }}</div>
        </form>
        <div v-if="suggest.length" class="chips"><button v-for="e in suggest" :key="e" @click="give(e)">+ {{ e }}</button></div>
        <div>
            <div class="h">Đang xem được</div>
            <div class="card">
                <div v-for="p in has" :key="p.email" class="row" style="padding-left: 14px; gap: 12px"><span class="av">{{ p.email[0].toUpperCase() }}</span><span class="grow"><span class="t1">{{ p.email }}</span><span class="t2">{{ target.length > 1 ? `Xem được ${p.n}/${target.length} tài khoản` : 'Chỉ xem và copy' }}</span></span><button class="lnk hot end" @click="take(p.email)">Thu hồi</button></div>
                <div v-if="!has.length" class="sub" style="padding: 18px 14px">Chưa có ai.</div>
            </div>
            <p class="note" style="margin-top: 8px">Người được cấp chỉ xem và copy, không sửa hay xóa. {{ note }}</p>
        </div>
    </Sheet>
</template>
