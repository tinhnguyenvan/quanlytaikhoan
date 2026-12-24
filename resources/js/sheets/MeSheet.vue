<script setup>
import Sheet from '../Sheet.vue';
import { closeSheet, lockNow, logout, owner, s, setDark, toast, toggleFaceId } from '../store.js';

const changePin = () => (s.pin = { mode: s.me.has_pin ? 'old' : 'create', action: (ready) => ready.then(() => toast('Đã lưu mã PIN'), () => {}) });
</script>

<template>
    <Sheet label="Tài khoản">
        <div class="bar"><span /><span>Tài khoản</span><button class="lnk bold" @click="closeSheet">Xong</button></div>
        <div class="card"><div class="row" style="padding: 0 14px; gap: 12px"><span class="av">{{ s.me.email[0].toUpperCase() }}</span><span class="grow"><span class="t1">{{ s.me.email }}</span><span class="t2">{{ owner ? 'Chủ tài khoản' : 'Chỉ xem và copy' }}</span></span></div></div>
        <div class="card">
            <div class="row"><button class="main wide" :aria-pressed="s.dark" @click="setDark(!s.dark)"><span class="grow">Giao diện tối</span><span class="sub">{{ s.dark ? 'Bật' : 'Tắt' }}</span></button></div>
            <div v-if="s.canFaceId || s.me.has_passkey" class="row"><button class="main wide" :aria-pressed="s.me.has_passkey" @click="toggleFaceId"><span class="grow">Mở khóa bằng Face ID, Touch ID</span><span class="sub">{{ s.me.has_passkey ? 'Bật' : 'Tắt' }}</span></button></div>
            <div class="row"><button class="main" @click="changePin">{{ s.me.has_pin ? 'Đổi mã PIN' : 'Đặt mã PIN' }}</button></div>
            <div class="row"><button class="main" @click="lockNow">Khóa xem mật khẩu ngay</button></div>
        </div>
        <button class="sec hot" @click="logout">Đăng xuất</button>
    </Sheet>
</template>
