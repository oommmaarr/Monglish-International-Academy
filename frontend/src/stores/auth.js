import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../api/axios.js'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('jwt_token') || null)
  const user  = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'))

  const isAuthenticated = computed(() => !!token.value)
  const role            = computed(() => user.value?.role || null)
  const isAdmin         = computed(() => role.value === 'admin')
  const isEmployee      = computed(() => role.value === 'employee')
  const isApprover      = computed(() => role.value === 'approver')
  const initials        = computed(() => {
    if (!user.value?.name) return '?'
    return user.value.name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2)
  })

  async function login(email, password) {
    const { data } = await api.post('/auth/login', { email, password })
    token.value = data.access_token
    user.value  = data.user
    localStorage.setItem('jwt_token', data.access_token)
    localStorage.setItem('auth_user', JSON.stringify(data.user))
    return data.user
  }

  async function register(payload) {
    const { data } = await api.post('/auth/register', payload)
    token.value = data.access_token
    user.value  = data.user
    localStorage.setItem('jwt_token', data.access_token)
    localStorage.setItem('auth_user', JSON.stringify(data.user))
    return data.user
  }

  async function logout() {
    try { await api.post('/auth/logout') } catch {}
    token.value = null
    user.value  = null
    localStorage.removeItem('jwt_token')
    localStorage.removeItem('auth_user')
  }

  async function fetchMe() {
    const { data } = await api.get('/auth/me')
    user.value = data
    localStorage.setItem('auth_user', JSON.stringify(data))
  }

  return {
    token, user, isAuthenticated, role,
    isAdmin, isEmployee, isApprover, initials,
    login, register, logout, fetchMe,
  }
})
