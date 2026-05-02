<template>
  <div class="auth-page">
    <div class="auth-bg">
      <div class="bg-orb orb1"/><div class="bg-orb orb2"/><div class="bg-orb orb3"/>
    </div>
    <div class="auth-card card">
      <div class="auth-logo">
        <div class="logo-icon">
          <Vue3Lottie animationLink="/animation/workManagement.json" :width="60" :height="60" />
        </div>
        <span class="logo-text">Workflow<span class="gradient-text">OS</span></span>
      </div>
      <h1 class="auth-title">Create account</h1>
      <p style="color:var(--text-muted);font-size:.875rem;text-align:center;margin-bottom:28px;">Join your organization's workflow system</p>

      <form @submit.prevent="handleRegister" class="auth-form">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input id="reg-name" v-model="form.name" type="text" class="form-input" placeholder="John Doe" required />
        </div>
        <div class="form-group">
          <label class="form-label">Email address</label>
          <input id="reg-email" v-model="form.email" type="email" class="form-input" placeholder="you@company.com" required />
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select id="reg-role" v-model="form.role" class="form-select">
            <option value="employee">Employee</option>
            <option value="approver">Approver</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div style="position:relative">
            <input id="reg-password" v-model="form.password" :type="showPw ? 'text' : 'password'" class="form-input" placeholder="••••••••" required minlength="8"/>
            <button type="button" class="pw-toggle" @click="showPw=!showPw">
              <component :is="showPw ? EyeOff : Eye" :size="20" />
            </button>
          </div>
        </div>

        <p v-if="error" class="form-error" style="text-align:center">{{ error }}</p>

        <button id="reg-submit" type="submit" class="btn btn-primary w-full btn-lg" :disabled="loading">
          <span v-if="loading" class="spinner"/>
          <span>{{ loading ? 'Creating account…' : 'Create account' }}</span>
        </button>
      </form>

      <p style="text-align:center;font-size:.875rem;color:var(--text-muted);margin-top:20px">
        Already have an account?
        <RouterLink to="/login" style="color:var(--accent-primary);font-weight:600">Sign in</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '../../stores/auth.js'
import { useNotificationStore } from '../../stores/notifications.js'
import { Vue3Lottie } from 'vue3-lottie'
import { Eye, EyeOff } from 'lucide-vue-next'

const router = useRouter()
const auth   = useAuthStore()
const notif  = useNotificationStore()
const form   = ref({ name:'', email:'', role:'employee', password:'' })
const loading = ref(false)
const error   = ref('')
const showPw  = ref(false)

async function handleRegister() {
  error.value = ''
  loading.value = true
  try {
    const user = await auth.register({
      name:                  form.value.name,
      email:                 form.value.email,
      password:              form.value.password,
      password_confirmation: form.value.password,
      role:                  form.value.role,
    })
    notif.success(`Welcome, ${user.name}!`)
    router.push(`/${user.role}`)
  } catch (e) {
    const errs = e.response?.data?.errors
    error.value = errs ? Object.values(errs).flat().join(' ') : 'Registration failed.'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.auth-page { min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;position:relative;overflow:hidden; }
.auth-bg   { position:fixed;inset:0;pointer-events:none; }
.bg-orb    { position:absolute;border-radius:50%;filter:blur(80px); }
.orb1 { width:500px;height:500px;top:-200px;left:-200px;background:radial-gradient(circle,rgba(79,142,247,.15) 0%,transparent 70%); }
.orb2 { width:400px;height:400px;bottom:-150px;right:-100px;background:radial-gradient(circle,rgba(0,210,255,.1) 0%,transparent 70%); }
.orb3 { width:300px;height:300px;top:50%;left:50%;transform:translate(-50%,-50%);background:radial-gradient(circle,rgba(99,102,241,.08) 0%,transparent 70%); }
.auth-card { width:100%;max-width:420px;padding:40px;position:relative;z-index:1;animation:slideUp .4s ease; }
.auth-logo { display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:28px; }
.logo-icon { width:40px;height:40px;background:transparent;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.25rem; }
.logo-text { font-size:1.375rem;font-weight:800; }
.auth-title { text-align:center;font-size:1.625rem;font-weight:800;margin-bottom:6px; }
.auth-form { display:flex;flex-direction:column;gap:18px; }

.pw-toggle { position:absolute;right:12px;top:50%;transform:translateY(-50%); background:none;border:none;cursor:pointer; color:var(--text-secondary); display:flex; align-items:center; transition:color var(--transition-fast); }
.pw-toggle:hover { color:var(--text-primary); }

@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
</style>
