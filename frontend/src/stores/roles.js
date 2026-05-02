import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../api/axios.js'
import { useNotificationStore } from './notifications.js'

export const useRoleStore = defineStore('roles', () => {
  const roles   = ref([])
  const loading = ref(false)

  async function fetchRoles() {
    loading.value = true
    try {
      const { data } = await api.get('/roles')
      roles.value = data
    } finally { loading.value = false }
  }

  async function createRole(name) {
    const notif = useNotificationStore()
    const { data } = await api.post('/roles', { name })
    roles.value.push(data)
    notif.success('Role created!')
    return data
  }

  async function deleteRole(id) {
    const notif = useNotificationStore()
    try {
      await api.delete(`/roles/${id}`)
      roles.value = roles.value.filter(r => r.id !== id)
      notif.success('Role deleted.')
    } catch (e) {
      notif.error(e.response?.data?.message || 'Cannot delete role.')
    }
  }

  return { roles, loading, fetchRoles, createRole, deleteRole }
})
