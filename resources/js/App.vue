<script setup>
import { onMounted } from 'vue';
import Desktop from './Desktop.vue';
import Login from './Login.vue';
import Phone from './Phone.vue';
import PinPad from './PinPad.vue';
import CompanySheet from './sheets/CompanySheet.vue';
import FormSheet from './sheets/FormSheet.vue';
import MenuSheet from './sheets/MenuSheet.vue';
import MeSheet from './sheets/MeSheet.vue';
import PasteSheet from './sheets/PasteSheet.vue';
import ShareSheet from './sheets/ShareSheet.vue';
import { boot, guard, load, s, start } from './store.js';

const SHEETS = { menu: MenuSheet, form: FormSheet, company: CompanySheet, paste: PasteSheet, share: ShareSheet, me: MeSheet };

onMounted(async () => {
    if (!boot.signedIn) return;
    await start();
    // Đặt PIN ngay lần đầu, trước khi có mật khẩu nào để xem.
    if (s.me && !s.me.has_pin) guard(() => {});
});
</script>

<template>
    <Login v-if="!boot.signedIn" />
    <template v-else-if="s.ready">
        <Desktop v-if="s.wide" />
        <Phone v-else />
        <component :is="SHEETS[s.sheet.name]" v-if="s.sheet" :key="s.sheet.name" />
        <PinPad v-if="s.pin" />
    </template>
    <div v-else-if="s.loadError" class="login">
        <p>{{ s.loadError }}</p>
        <button class="sec" @click="load">Thử lại</button>
    </div>
    <component :is="s.toast.action ? 'button' : 'div'" v-if="s.toast" class="toast" role="status" @click="s.toast.action?.()">{{ s.toast.text }}</component>
</template>
