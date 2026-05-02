import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '../api/axios.js'
import { useNotificationStore } from './notifications.js'

export const useJobStore = defineStore('jobs', () => {
  const jobs    = ref([])
  const loading = ref(false)

  async function fetchJobs() {
    loading.value = true
    try {
      const { data } = await api.get('/jobs')
      jobs.value = data
    } finally { loading.value = false }
  }

  async function retryJob(id) {
    const notif = useNotificationStore()
    const { data } = await api.post(`/jobs/${id}/retry`)
    const idx = jobs.value.findIndex(j => j.id === id)
    if (idx !== -1) jobs.value[idx] = data.job
    notif.success('Job queued for retry.')
  }

  async function resolveJob(id) {
    const notif = useNotificationStore()
    const { data } = await api.post(`/jobs/${id}/resolve`)
    const idx = jobs.value.findIndex(j => j.id === id)
    if (idx !== -1) jobs.value[idx] = data.job
    notif.success('Job marked as resolved.')
  }

  async function deleteJob(id) {
    const notif = useNotificationStore()
    await api.delete(`/jobs/${id}`)
    jobs.value = jobs.value.filter(j => j.id !== id)
    notif.success('Job deleted.')
  }

  return { jobs, loading, fetchJobs, retryJob, resolveJob, deleteJob }
})
