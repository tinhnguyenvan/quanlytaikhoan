<script setup>
import { onMounted, ref } from 'vue';
import Sheet from '../Sheet.vue';
import { closeSheet, companyOf, deleteCompany, itemsIn, s, saveCompany } from '../store.js';

const id = s.sheet.id;
const name = ref(id ? companyOf(id).name : '');
const error = ref('');
const busy = ref(false);
const input = ref(null);
onMounted(() => input.value.focus());

const run = async (job) => {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        await job();
    } catch (e) {
        error.value = e.message;
    }
    busy.value = false;
};
</script>

<template>
    <Sheet :label="id ? 'Sửa công ty' : 'Thêm công ty'">
        <form style="display: contents" @submit.prevent="run(() => saveCompany(name, id))">
            <div class="bar"><button type="button" class="lnk" @click="closeSheet">Hủy</button><span>{{ id ? 'Sửa công ty' : 'Thêm công ty' }}</span><button class="lnk bold" :disabled="busy">Lưu</button></div>
            <div class="card"><div class="fld"><label for="co-name">Tên công ty</label><input id="co-name" ref="input" v-model="name" maxlength="120" autocomplete="off"></div></div>
        </form>
        <p v-if="error" class="err" role="alert" style="padding-top: 0">{{ error }}</p>
        <template v-if="id">
            <button v-if="!itemsIn(id).length" class="sec hot" @click="run(() => deleteCompany(id))">Xóa công ty</button>
            <p v-else class="note">Muốn xóa công ty này thì xóa hoặc chuyển hết {{ itemsIn(id).length }} tài khoản bên trong trước.</p>
        </template>
    </Sheet>
</template>
