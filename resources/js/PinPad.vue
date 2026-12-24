<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Sheet from './Sheet.vue';
import { s, savePin, unlockFace, unlockPin } from './store.js';

const LENGTH = 4;
const step = ref(s.pin.mode); // enter | create | confirm | old
const digits = ref('');
const first = ref('');
const old = ref('');
const error = ref('');
const busy = ref(false);

const useFace = computed(() => step.value === 'enter' && s.me.has_passkey && s.canFaceId);
const words = computed(
    () =>
        ({
            enter: ['Nhập mã PIN', 'Để xem hoặc copy mật khẩu'],
            create: [old.value ? 'Nhập mã PIN mới' : 'Đặt mã PIN', old.value ? 'Bốn số, tránh dãy dễ đoán' : 'App hỏi mã này trước khi cho xem mật khẩu'],
            confirm: ['Nhập lại mã PIN', 'Để chắc là không gõ nhầm'],
            old: ['Nhập mã PIN hiện tại', 'Trước khi đổi mã mới'],
        })[step.value],
);
const keys = computed(() => ['1', '2', '3', '4', '5', '6', '7', '8', '9', useFace.value ? 'Face ID' : '', '0', 'Xóa']);

const close = () => (s.pin = null);

async function run(job, retryStep) {
    busy.value = true;
    try {
        await job();
    } catch (e) {
        error.value = e.name === 'NotAllowedError' ? 'Face ID đã hủy. Nhập mã PIN nhé.' : e.message;
        step.value = retryStep;
        if (retryStep === 'old') old.value = '';
    } finally {
        digits.value = '';
        busy.value = false;
    }
}

function full(pin) {
    if (step.value === 'enter') return run(() => unlockPin(pin), 'enter');
    if (step.value === 'old') {
        old.value = pin;
        step.value = 'create';
    } else if (step.value === 'create') {
        first.value = pin;
        step.value = 'confirm';
    } else if (pin === first.value) {
        return run(() => savePin(pin, old.value || undefined), old.value ? 'old' : 'create');
    } else {
        error.value = 'Hai lần nhập chưa giống nhau, đặt lại nhé.';
        step.value = 'create';
    }
    digits.value = '';
}

function tap(key) {
    if (busy.value || !key) return;
    if (key === 'Face ID') return run(unlockFace, 'enter');
    error.value = '';
    if (key === 'Xóa') return (digits.value = digits.value.slice(0, -1));
    digits.value += key;
    if (digits.value.length === LENGTH) full(digits.value);
}

const onKey = (e) => {
    if (e.metaKey || e.ctrlKey || e.altKey) return;
    if (/^\d$/.test(e.key)) tap(e.key);
    if (e.key === 'Backspace') tap('Xóa');
};
onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <Sheet :label="words[0]" :close="close" top>
        <div class="bar"><button class="lnk" @click="close">{{ step === 'create' && !old ? 'Để sau' : 'Hủy' }}</button><span /><span /></div>
        <div class="center"><div style="font-size: 20px; font-weight: 700">{{ words[0] }}</div><div class="sub" style="font-size: 15px">{{ words[1] }}</div></div>
        <div class="pins" role="img" :aria-label="`Đã nhập ${digits.length} trên ${LENGTH} số`"><span v-for="n in LENGTH" :key="n" :class="{ on: digits.length >= n }" /></div>
        <p v-if="error" class="hot center" role="alert" style="font-size: 15px">{{ error }}</p>
        <div class="keys"><button v-for="(k, n) in keys" :key="n" :class="{ word: k.length !== 1 }" :disabled="!k" @click="tap(k)">{{ k }}</button></div>
    </Sheet>
</template>
