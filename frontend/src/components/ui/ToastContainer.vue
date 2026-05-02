<template>
  <Transition name="toast-wrap">
    <div class="toast-container">
      <TransitionGroup name="toast-item">
        <div
          v-for="toast in notif.toasts"
          :key="toast.id"
          :class="['toast', `toast-${toast.type}`]"
        >
          <span class="toast-icon">{{ icons[toast.type] }}</span>
          <span class="toast-msg">{{ toast.message }}</span>
          <button class="btn btn-ghost btn-icon btn-sm" @click="notif.remove(toast.id)">✕</button>
        </div>
      </TransitionGroup>
    </div>
  </Transition>
</template>

<script setup>
import { useNotificationStore } from '../../stores/notifications.js'
const notif = useNotificationStore()
const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' }
</script>

<style scoped>
.toast-container { position: fixed; top: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 12px; }
.toast { display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: var(--bg-elevated); border: 1px solid var(--border-default); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); min-width: 300px; max-width: 420px; font-size: .9rem; font-weight: 500; }
.toast-success { border-left: 3px solid var(--status-approved); }
.toast-error   { border-left: 3px solid var(--status-rejected); }
.toast-warning { border-left: 3px solid var(--status-pending); }
.toast-info    { border-left: 3px solid var(--status-progress); }
.toast-icon { font-size: 1.1rem; }
.toast-msg  { flex: 1; }
.toast-item-enter-active { animation: slideInRight .25s ease; }
.toast-item-leave-active { animation: slideInRight .2s ease reverse; }
@keyframes slideInRight { from { opacity:0; transform: translateX(20px); } to { opacity:1; transform: translateX(0); } }
</style>
