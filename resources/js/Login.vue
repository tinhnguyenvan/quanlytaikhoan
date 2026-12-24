<script setup>
import { boot } from './store.js';
</script>

<template>
    <div class="login">
        <img :src="'/icon.svg'" width="92" height="92" alt="">
        <div>
            <h1>{{ boot.name }}</h1>
            <p class="sub" style="max-width: 300px">VPS, domain, hosting, key, SMTP và database của mọi công ty ở một nơi.</p>
        </div>
        <div class="box">
            <a class="pri" style="font-size: 16px" href="/auth/google">Đăng nhập bằng Google</a>
            <p v-if="boot.loginError" class="hot" role="alert" style="font-size: 15px">{{ boot.loginError }}</p>
            <p v-else class="sub">Chỉ Gmail được cấp quyền mới vào được.</p>
        </div>
    </div>
</template>
