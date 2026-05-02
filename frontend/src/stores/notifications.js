import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useNotificationStore = defineStore('notifications', () => {
  const toasts = ref([])

  function add(message, type = 'info') {
    const id = Date.now() + Math.random()
    toasts.value.push({ id, message, type })
    setTimeout(() => remove(id), 4000)
  }

  function remove(id) { toasts.value = toasts.value.filter(t => t.id !== id) }
  function success(msg) { add(msg, 'success') }
  function error(msg)   { add(msg, 'error')   }
  function warning(msg) { add(msg, 'warning') }
  function info(msg)    { add(msg, 'info')    }

  return { toasts, add, remove, success, error, warning, info }
})
