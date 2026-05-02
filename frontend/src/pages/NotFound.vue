<template>
  <div class="notfound-page">
    <div class="notfound-card card">
      <div class="notfound-code gradient-text">404</div>
      <h1 class="notfound-title">Page Not Found</h1>
      <p style="color:var(--text-muted);margin-bottom:28px">The page you're looking for doesn't exist or has been moved.</p>
      <RouterLink to="/" class="btn btn-primary btn-lg">← Go Home</RouterLink>
    </div>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router'
</script>

<style scoped>
.notfound-page { min-height:100vh;display:flex;align-items:center;justify-content:center; }
.notfound-card { padding:64px;text-align:center;max-width:440px;animation:slideUp .4s ease; }
.notfound-code { font-size:6rem;font-weight:900;line-height:1;margin-bottom:16px; }
.notfound-title { font-size:1.75rem;margin-bottom:12px; }
@keyframes slideUp { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
</style>
