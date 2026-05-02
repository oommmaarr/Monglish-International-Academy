import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../api/axios.js'
import { useNotificationStore } from './notifications.js'

export const useApprovalStore = defineStore('approvals', () => {
  const pending = ref([])
  const history = ref([])
  const loading = ref(false)

  async function fetchPending() {
    loading.value = true
    try {
      const { data } = await api.get('/approvals/pending')
      pending.value = data
    } finally { loading.value = false }
  }

  async function fetchHistory() {
    loading.value = true
    try {
      const { data } = await api.get('/approvals/history')
      history.value = data
    } finally { loading.value = false }
  }

  async function submitAction(requestId, stepInstanceId, action, comment = '') {
    const notif = useNotificationStore()
    await api.post(`/approvals/${requestId}/steps/${stepInstanceId}`, { action, comment })
    // Remove from pending list
    pending.value = pending.value.filter(p => p.step_id !== String(stepInstanceId))
    notif.success(`Step ${action} successfully!`)
  }

  return { pending, history, loading, fetchPending, fetchHistory, submitAction }
})
