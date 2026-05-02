import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../api/axios.js'
import { useNotificationStore } from './notifications.js'

export const useUserStore = defineStore('users', () => {
  const users   = ref([])
  const loading = ref(false)

  async function fetchUsers() {
    loading.value = true
    try {
      const { data } = await api.get('/users')
      users.value = data
    } finally { loading.value = false }
  }

  async function createUser(payload) {
    const notif = useNotificationStore()
    const { data } = await api.post('/users', payload)
    users.value.push(data)
    notif.success('User created!')
    return data
  }

  async function toggleStatus(id) {
    const notif = useNotificationStore()
    const { data } = await api.patch(`/users/${id}/toggle-status`)
    const idx = users.value.findIndex(u => u.id === id)
    if (idx !== -1) users.value[idx] = data
    notif.success(`User ${data.status}.`)
  }

  async function deleteUser(id) {
    const notif = useNotificationStore()
    await api.delete(`/users/${id}`)
    users.value = users.value.filter(u => u.id !== id)
    notif.success('User removed.')
  }

  return { users, loading, fetchUsers, createUser, toggleStatus, deleteUser }
})
