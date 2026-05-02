import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../api/axios.js'
import { useNotificationStore } from './notifications.js'

export const useWorkflowStore = defineStore('workflows', () => {
  const workflows = ref([])
  const loading   = ref(false)

  async function fetchWorkflows() {
    loading.value = true
    try {
      const { data } = await api.get('/workflows')
      workflows.value = data
    } finally { loading.value = false }
  }

  async function createWorkflow(payload) {
    const notif = useNotificationStore()
    const { data } = await api.post('/workflows', payload)
    workflows.value.push(data)
    notif.success('Workflow created successfully!')
    return data
  }

  async function updateWorkflow(id, payload) {
    const notif = useNotificationStore()
    const { data } = await api.put(`/workflows/${id}`, payload)
    const idx = workflows.value.findIndex(w => w.id === id)
    if (idx !== -1) workflows.value[idx] = data
    notif.success('Workflow updated!')
    return data
  }

  async function deleteWorkflow(id) {
    const notif = useNotificationStore()
    await api.delete(`/workflows/${id}`)
    workflows.value = workflows.value.filter(w => w.id !== id)
    notif.success('Workflow deleted.')
  }

  return { workflows, loading, fetchWorkflows, createWorkflow, updateWorkflow, deleteWorkflow }
})
