import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../api/axios.js'
import { useNotificationStore } from './notifications.js'
import { db } from '../firebase.js'
import { ref as dbRef, onValue, off } from 'firebase/database'

export const useRequestStore = defineStore('requests', () => {
  const requests = ref([])
  const active   = ref(null)
  const loading  = ref(false)
  let   _unsub   = null

  async function fetchRequests() {
    loading.value = true
    try {
      const { data } = await api.get('/requests')
      requests.value = data
    } finally { loading.value = false }
  }

  async function fetchById(id) {
    loading.value = true
    try {
      const { data } = await api.get(`/requests/${id}`)
      active.value = data
      return data
    } finally { loading.value = false }
  }

  async function createRequest(payload) {
    const notif = useNotificationStore()
    const { data } = await api.post('/requests', payload)
    requests.value.push(data)
    notif.success('Request submitted successfully!')
    return data
  }

  // ── Firebase Real-time listener ───────────────────────────────────
  function subscribeRealtime(id) {
    if (_unsub) { _unsub(); _unsub = null }

    const notif   = useNotificationStore()
    const nodeRef = dbRef(db, `requests/${id}`)

    const handler = (snapshot) => {
      const fbData = snapshot.val()
      if (!fbData || !active.value) return
      const prevStatus = active.value.status
      // Merge Firebase data into active
      if (fbData.steps) active.value.steps = fbData.steps
      if (fbData.status) active.value.status = fbData.status
      if (fbData.current_step) active.value.current_step = fbData.current_step
      if (fbData.updated_at)   active.value.updated_at   = fbData.updated_at

      if (fbData.status && fbData.status !== prevStatus) {
        notif.info(`🔄 Request status: ${fbData.status.replace('_', ' ')}`)
      }
    }

    onValue(nodeRef, handler)
    _unsub = () => off(nodeRef, 'value', handler)
  }

  function unsubscribe() {
    if (_unsub) { _unsub(); _unsub = null }
  }

  return {
    requests, active, loading,
    fetchRequests, fetchById, createRequest,
    subscribeRealtime, unsubscribe,
  }
})
