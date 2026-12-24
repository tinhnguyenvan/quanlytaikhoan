<script setup>
import { computed, reactive, ref } from 'vue';
import Icon from '../Icon.vue';
import Sheet from '../Sheet.vue';
import { closeSheet, companyOf, deleteItem, guard, s, saveItem, TAGS, TYPES } from '../store.js';

const form = reactive(s.sheet.form);
const picking = ref(false);
const sure = ref(false);
const busy = ref(false);
const error = ref('');
const fields = computed(() => TYPES[form.type].fields);
const tags = [...Object.entries(TAGS), ['', 'Không tag']];

const run = async (job) => {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        await job();
    } catch (e) {
        if (e.status === 423) s.unlockedUntil = 0;
        if (!e.shown) error.value = e.message;
    }
    busy.value = false;
};
const save = () => {
    if (!form.co) return (error.value = 'Chọn công ty cho tài khoản này.');
    // Thêm mới không cần PIN, sửa thì cần.
    form.id ? guard((ready) => run(() => ready.then(() => saveItem(form)))) : run(() => saveItem(form));
};
const remove = () => (sure.value ? guard((ready) => run(() => ready.then(() => deleteItem(form.id)))) : (sure.value = true));
</script>

<template>
    <Sheet :label="form.id ? 'Sửa tài khoản' : 'Thêm tài khoản'">
        <template v-if="picking">
            <div class="bar"><button class="lnk" @click="picking = false">Quay lại</button><span>Chọn công ty</span><span /></div>
            <div class="card">
                <div v-for="c in s.companies" :key="c.id" class="row" style="min-height: 48px">
                    <button class="main wide" style="min-height: 48px" @click="form.co = c.id; picking = false; error = ''"><span class="t1 grow">{{ c.name }}</span><Icon v-if="c.id === form.co" name="check" :size="20" style="color: var(--tint)" /></button>
                </div>
            </div>
        </template>
        <form v-else style="display: contents" autocomplete="off" @submit.prevent="save">
            <div class="bar"><button type="button" class="lnk" @click="closeSheet">Hủy</button><span>{{ form.id ? 'Sửa tài khoản' : 'Thêm tài khoản' }}</span><button class="lnk bold" :disabled="busy">Lưu</button></div>
            <p v-if="error" class="err" role="alert" style="padding-top: 0">{{ error }}</p>
            <div class="chips"><button v-for="(t, k) in TYPES" :key="k" type="button" :class="{ on: form.type === k }" :aria-pressed="form.type === k" @click="form.type = k">{{ t.label }}</button></div>
            <div class="card">
                <div class="fld"><label for="f-name">Tên gợi nhớ</label><input id="f-name" v-model="form.name" maxlength="200" placeholder="Web server chính"></div>
                <button type="button" class="fld" @click="picking = true"><span class="lb">Công ty</span><span class="grow" :class="{ sub: !form.co }">{{ form.co ? companyOf(form.co).name : 'Chọn công ty' }}</span><Icon name="next" :size="16" class="sub" /></button>
            </div>
            <div>
                <div class="h">Môi trường</div>
                <div class="seg"><button v-for="[k, label] in tags" :key="k" type="button" :class="{ on: form.tag === k }" :aria-pressed="form.tag === k" @click="form.tag = k">{{ label }}</button></div>
            </div>
            <div class="card">
                <div v-for="(f, k) in fields" :key="k" class="fld" :class="{ tall: f.input === 'textarea' }">
                    <label :for="`f-${k}`">{{ f.label }}</label>
                    <textarea v-if="f.input === 'textarea'" :id="`f-${k}`" v-model="form.v[k]" rows="6" class="mono" autocapitalize="off" autocorrect="off" spellcheck="false" />
                    <input v-else :id="`f-${k}`" v-model="form.v[k]" :type="f.input || 'text'" :class="{ mono: f.secret }" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-1p-ignore data-lpignore="true">
                </div>
            </div>
            <div v-if="form.skipped?.length">
                <div class="h">Dòng app chưa hiểu, điền tay nếu cần</div>
                <div class="card" style="padding: 12px 14px"><div v-for="(l, n) in form.skipped" :key="n" style="overflow-wrap: anywhere">{{ l }}</div></div>
            </div>
            <button v-if="form.id" type="button" class="sec hot" :disabled="busy" @click="remove">{{ sure ? 'Bấm lần nữa để xóa hẳn' : 'Xóa tài khoản' }}</button>
        </form>
    </Sheet>
</template>
