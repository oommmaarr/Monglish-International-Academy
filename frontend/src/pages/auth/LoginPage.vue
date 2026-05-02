<template>
  <div class="auth-page">
    <div class="auth-bg">
      <div class="bg-orb orb1" /><div class="bg-orb orb2" /><div class="bg-orb orb3" />
    </div>

    <div class="auth-card card">
      <!-- Logo -->
      <div class="auth-logo">
        <div class="logo-icon">
          <Vue3Lottie animationLink="/animation/workManagement.json" :width="60" :height="60" />
        </div>
        <span class="logo-text">Workflow<span class="gradient-text">OS</span></span>
      </div>

      <h1 class="auth-title">Welcome back</h1>
      <p style="color:var(--text-muted);font-size:.875rem;text-align:center;margin-bottom:28px;">Sign in to your account to continue</p>

      <!-- Demo accounts -->
      <div class="demo-pills">
        <button v-for="d in demos" :key="d.role" class="demo-pill" @click="fillDemo(d)">
          {{ d.role }}
        </button>
      </div>

      <form @submit.prevent="handleLogin" class="auth-form">
        <div class="form-group">
          <label class="form-label">Email address</label>
          <input id="login-email" v-model="form.email" type="email" class="form-input" placeholder="you@company.com" required />
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div style="position:relative">
            <input id="login-password" v-model="form.password" :type="showPw ? 'text':'password'" class="form-input" placeholder="••••••••" required />
            <button type="button" class="pw-toggle" @click="showPw=!showPw">
              <component :is="showPw ? EyeOff : Eye" :size="20" />
            </button>
          </div>
        </div>

        <p v-if="error" class="form-error" style="text-align:center">{{ error }}</p>

        <button id="login-submit" type="submit" class="btn btn-primary w-full btn-lg" :disabled="loading">
          <span v-if="loading" class="spinner" />
          <span>{{ loading ? 'Signing in…' : 'Sign in' }}</span>
        </button>
      </form>

      <p style="text-align:center;font-size:.875rem;color:var(--text-muted);margin-top:20px">
        Don't have an account?
        <RouterLink to="/register" style="color:var(--accent-primary);font-weight:600">Register</RouterLink>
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

const form   = ref({ email: '', password: '' })
const loading = ref(false)
const error   = ref('')
const showPw  = ref(false)

const demos = [
  { role: 'Admin',    email: 'ahmed@company.com',   password: 'password', appRole: 'admin',    name: 'Ahmed Hassan' },
  { role: 'Employee', email: 'sara@company.com',    password: 'password', appRole: 'employee', name: 'Sara Mostafa' },
  { role: 'Approver', email: 'mohamed@company.com', password: 'password', appRole: 'approver', name: 'Mohamed Ali' },
]

function fillDemo(d) { form.value.email = d.email; form.value.password = d.password }

async function handleLogin() {
  error.value = ''
  loading.value = true
  try {
    const user = await auth.login(form.value.email, form.value.password)
    notif.success(`Welcome back, ${user.name}!`)
    router.push(`/${user.role}`)
  } catch (e) {
    error.value = e.response?.data?.message || 'Invalid email or password.'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.auth-page { min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; position:relative; overflow:hidden; }
.auth-bg   { position:fixed; inset:0; pointer-events:none; }
.bg-orb    { position:absolute; border-radius:50%; filter:blur(80px); animation:float 6s ease-in-out infinite; }
.orb1 { width:500px;height:500px; top:-200px; left:-200px;  background:radial-gradient(circle, rgba(79,142,247,.15) 0%, transparent 70%); }
.orb2 { width:400px;height:400px; bottom:-150px;right:-100px; background:radial-gradient(circle, rgba(0,210,255,.1) 0%, transparent 70%); animation-delay:2s; }
.orb3 { width:300px;height:300px; top:50%;left:50%;transform:translate(-50%,-50%); background:radial-gradient(circle, rgba(99,102,241,.08) 0%, transparent 70%); animation-delay:4s; }

.auth-card { width:100%; max-width:420px; padding:40px; position:relative; z-index:1; animation:slideUp .4s ease; }
.auth-logo { display:flex; align-items:center; justify-content:center; gap:10px; margin-bottom:28px; }
.logo-icon { width:40px;height:40px; background:transparent; border-radius:12px; display:flex;align-items:center;justify-content:center; font-size:1.25rem; }
.logo-text { font-size:1.375rem; font-weight:800; }
.auth-title { text-align:center; font-size:1.625rem; font-weight:800; margin-bottom:6px; }
.auth-form { display:flex; flex-direction:column; gap:18px; }

.demo-pills { display:flex; gap:8px; justify-content:center; margin-bottom:24px; flex-wrap:wrap; }
.demo-pill {
  padding:6px 14px; border-radius:var(--radius-full);
  background:var(--bg-glass); border:1px solid var(--border-default);
  color:var(--text-secondary); font-size:.8rem; font-weight:600; cursor:pointer;
  transition:all var(--transition-fast);
}
.demo-pill:hover { background:var(--accent-soft); border-color:var(--border-active); color:var(--accent-primary); }

.pw-toggle { position:absolute;right:12px;top:50%;transform:translateY(-50%); background:none;border:none;cursor:pointer; color:var(--text-secondary); display:flex; align-items:center; transition:color var(--transition-fast); }
.pw-toggle:hover { color:var(--text-primary); }

@keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }
@keyframes slideUp { from{opacity:0;transform:translateY(24px)} to{opacity:1;transform:translateY(0)} }
</style>
