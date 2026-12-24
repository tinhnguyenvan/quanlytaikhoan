<script setup>
import Sheet from '../Sheet.vue';
import { closeSheet, openForm, s } from '../store.js';
</script>

<template>
    <Sheet label="Thêm mới">
        <div class="bar"><span /><span>Thêm mới</span><button class="lnk" @click="closeSheet">Đóng</button></div>
        <div class="card">
            <div class="row"><button class="main" @click="openForm()"><span class="grow"><span class="t1">Thêm tài khoản</span><span class="t2">VPS, domain, hosting, key, SMTP, database</span></span></button></div>
            <div class="row"><button class="main" @click="s.sheet = { name: 'paste' }"><span class="grow"><span class="t1">Dán từ Notes</span><span class="t2">App tự tách IP, user, mật khẩu</span></span></button></div>
            <div class="row"><button class="main" @click="s.sheet = { name: 'company' }"><span class="t1">Thêm công ty</span></button></div>
        </div>
    </Sheet>
</template>
