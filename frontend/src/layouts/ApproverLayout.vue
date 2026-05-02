<template>
  <div class="app-shell">
    <AppSidebar role="approver" />
    <main class="main-content">
      <header class="topbar">
        <div class="topbar-left"><h2 class="topbar-title">{{ pageTitle }}</h2></div>
        <div class="topbar-right">
          <div v-if="approvals.pending.length" class="pending-badge">
            {{ approvals.pending.length }} pending
          </div>
          <div class="live-badge"><span class="badge-dot" />Live</div>
          <div class="avatar">{{ auth.initials }}</div>
        </div>
      </header>
      <div class="page-container page-enter"><RouterView /></div>
    </main>
  </div>
</template>
<script setup>
import { computed } from 'vue'
import { useRoute, RouterView } from 'vue-router'
import AppSidebar from '../components/layout/AppSidebar.vue'
import { useAuthStore } from '../stores/auth.js'
import { useApprovalStore } from '../stores/approvals.js'
const auth = useAuthStore()
const approvals = useApprovalStore()
const route = useRoute()
const pageTitle = computed(() => route.name?.replace(/([A-Z])/g, ' $1').trim() || 'Approver')
</script>
<style scoped>
.topbar { display:flex; align-items:center; justify-content:space-between; padding:16px 32px; border-bottom:1px solid var(--border-subtle); background:rgba(13,21,38,.8); backdrop-filter:blur(12px); position:sticky; top:0; z-index:50; }
.topbar-title { font-size:1.125rem; font-weight:700; }
.topbar-right { display:flex; align-items:center; gap:16px; }
.live-badge { display:flex; align-items:center; gap:6px; font-size:.75rem; font-weight:600; color:var(--status-approved); background:rgba(16,185,129,.1); border:1px solid rgba(16,185,129,.3); padding:4px 10px; border-radius:var(--radius-full); }
.pending-badge { font-size:.75rem; font-weight:700; background:rgba(245,158,11,.15); color:var(--status-pending); border:1px solid rgba(245,158,11,.3); padding:4px 12px; border-radius:var(--radius-full); }
</style>
