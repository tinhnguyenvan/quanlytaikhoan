<script setup>
import { computed, onMounted, ref } from 'vue';
import Sheet from '../Sheet.vue';
import { parseNote } from '../notes.js';
import { closeSheet, companyOf, openForm, s, TAGS, TYPES } from '../store.js';
import { viDate } from '../text.js';

const text = ref('');
const input = ref(null);
onMounted(() => input.value.focus());

const found = computed(() => parseNote(text.value, s.companies, TYPES));
const rows = computed(() => Object.entries(TYPES[found.value.type].fields).filter(([k]) => found.value.fields[k]).map(([k, f]) => ({ label: f.label, value: k === 'exp' ? viDate(found.value.fields[k]) : found.value.fields[k] })));
const about = computed(() => [found.value.co ? companyOf(found.value.co).name : 'Chưa rõ công ty', TYPES[found.value.type].label, TAGS[found.value.tag]].filter(Boolean).join(' · '));
const next = () => {
    const { co, type, tag, name, fields, skipped } = found.value;
    openForm({ co: co || s.nav.co || null, type, tag, name, v: { ...fields }, skipped });
};
</script>

<template>
    <Sheet label="Dán từ Notes">
        <div class="bar"><button class="lnk" @click="closeSheet">Hủy</button><span>Dán từ Notes</span><button class="lnk bold" :disabled="!text.trim()" @click="next">Tiếp</button></div>
        <div>
            <label class="h" for="paste">Ghi chú gốc</label>
            <textarea id="paste" ref="input" v-model="text" class="card" rows="7" style="width: 100%; padding: 14px; resize: vertical; display: block; line-height: 1.45" autocapitalize="off" autocorrect="off" spellcheck="false" :placeholder="'VPS web Cửu Long staging\nIP: 198.51.100.77\nPort: 2222\nUser: deploy\nMK: ...'" />
        </div>
        <div v-if="text.trim()">
            <div class="h">App nhận ra</div>
            <div class="card">
                <div style="padding: 12px 14px"><div class="t1">{{ found.name || 'Chưa có tên' }}</div><div class="t2">{{ about }}</div></div>
                <div v-for="r in rows" :key="r.label" class="line" style="display: flex; gap: 12px; padding: 10px 14px"><span class="sub" style="width: 116px; flex: none; font-size: 15px">{{ r.label }}</span><span style="overflow-wrap: anywhere; white-space: pre-wrap">{{ r.value }}</span></div>
                <div v-if="!rows.length" class="sub" style="padding: 0 14px 14px">Mỗi dòng nên có dạng IP: 1.2.3.4</div>
            </div>
            <p v-if="found.skipped.length" class="note" style="margin-top: 8px">Còn {{ found.skipped.length }} dòng app chưa hiểu, sẽ hiện ở bước sau để điền tay.</p>
        </div>
    </Sheet>
</template>
