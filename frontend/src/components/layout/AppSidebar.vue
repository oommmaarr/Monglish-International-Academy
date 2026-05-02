<template>
  <div v-if="isMobile && !collapsed" class="mobile-overlay" @click="collapsed = true"></div>
  
  <div v-if="isMobile" class="mobile-topbar">
    <button class="mobile-menu-btn" @click="collapsed = false">
      <Menu :size="24" />
    </button>
    <div class="mobile-logo-text">
      Workflow<span class="gradient-text">OS</span>
    </div>
  </div>

  <aside :class="['sidebar', { collapsed: collapsed && !isMobile, 'mobile-open': isMobile && !collapsed }]">
    <!-- Logo -->
    <div class="sidebar-logo">
      <Transition name="fade-slide">
        <div v-if="!collapsed || isMobile" class="logo-icon">
          <Vue3Lottie animationLink="/animation/workManagement.json" :width="36" :height="36" />
        </div>
      </Transition>
      <Transition name="fade-slide">
        <span v-if="!collapsed || isMobile" class="logo-text">Workflow<span class="gradient-text">OS</span></span>
      </Transition>
      <button v-if="!isMobile" class="collapse-btn" @click="collapsed = !collapsed" :title="collapsed ? 'Expand' : 'Collapse'">
        <ChevronRight v-if="collapsed" :size="16" />
        <ChevronLeft v-else :size="16" />
      </button>
    </div>

    <!-- User pill -->
    <div class="sidebar-user">
      <div class="avatar">{{ auth.initials }}</div>
      <Transition name="fade-slide">
        <div v-if="!collapsed || isMobile" class="user-info">
          <div class="user-name">{{ auth.user?.name }}</div>
          <div class="user-role">{{ auth.role }}</div>
        </div>
      </Transition>
    </div>

    <div class="divider" style="margin: 0 16px;" />

    <!-- Nav -->
    <nav class="sidebar-nav">
      <div v-for="group in navGroups" :key="group.label">
        <Transition name="fade-slide">
          <div v-if="!collapsed || isMobile" class="section-title" style="padding: 0 16px;">{{ group.label }}</div>
        </Transition>
        <RouterLink
          v-for="item in group.items"
          :key="item.to"
          :to="item.to"
          :class="['nav-item', { active: isActive(item.to) }]"
          :title="(collapsed && !isMobile) ? item.label : ''"
          @click="isMobile && (collapsed = true)"
        >
          <component :is="item.icon" :size="20" class="nav-icon" style="background:transparent" />
          <Transition name="fade-slide">
            <span v-if="!collapsed || isMobile" class="nav-label">{{ item.label }}</span>
          </Transition>
          <Transition name="fade-slide">
            <span v-if="(!collapsed || isMobile) && item.badge" class="nav-badge">{{ item.badge }}</span>
          </Transition>
        </RouterLink>
      </div>
    </nav>

    <!-- Bottom logout -->
    <div class="sidebar-footer">
      <button class="nav-item logout-btn" @click="handleLogout">
        <LogOut :size="20" class="nav-icon" style="background:transparent" />
        <Transition name="fade-slide">
          <span v-if="!collapsed || isMobile" class="nav-label">Logout</span>
        </Transition>
      </button>
    </div>
  </aside>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/auth.js'
import { useApprovalStore } from '../../stores/approvals.js'
import { Vue3Lottie } from 'vue3-lottie'
import { Home, BarChart2, Users, Shield, Workflow, AlertOctagon, ClipboardList, Plus, Hourglass, History, LogOut, ChevronLeft, ChevronRight, Menu } from 'lucide-vue-next'

const props = defineProps({ role: { type: String, required: true } })
const auth     = useAuthStore()
const route    = useRoute()
const router   = useRouter()
const approvals = useApprovalStore()
const collapsed = ref(false)
const isMobile = ref(false)

function handleResize() {
  const mobile = window.innerWidth <= 768
  if (mobile !== isMobile.value) {
    isMobile.value = mobile
    collapsed.value = mobile
  }
}
onMounted(() => {
  handleResize()
  window.addEventListener('resize', handleResize)
})
onUnmounted(() => {
  window.removeEventListener('resize', handleResize)
})

const adminNav = [
  { label: 'Overview', items: [
    { to: '/admin/dashboard', icon: Home, label: 'Dashboard' },
    { to: '/admin/reports',   icon: BarChart2, label: 'Reports'   },
  ]},
  { label: 'Management', items: [
    { to: '/admin/users',     icon: Users, label: 'Users'     },
    { to: '/admin/roles',     icon: Shield,  label: 'Roles'     },
    { to: '/admin/workflows', icon: Workflow, label: 'Workflows' },
  ]},
  { label: 'System', items: [
    { to: '/admin/jobs',      icon: AlertOctagon, label: 'Dead Letter Queue' },
  ]},
]

const employeeNav = [
  { label: 'My Workspace', items: [
    { to: '/employee/dashboard', icon: Home, label: 'Dashboard'   },
    { to: '/employee/requests',  icon: ClipboardList, label: 'My Requests' },
    { to: '/employee/requests/new', icon: Plus, label: 'New Request' },
  ]},
]

const approverNav = computed(() => [
  { label: 'Approvals', items: [
    { to: '/approver/dashboard', icon: Home, label: 'Dashboard' },
    { to: '/approver/pending',   icon: Hourglass, label: 'Pending', badge: approvals.pending.length || null },
    { to: '/approver/history',   icon: History, label: 'History'  },
  ]},
])

const navGroups = computed(() => {
  if (props.role === 'admin')    return adminNav
  if (props.role === 'employee') return employeeNav
  return approverNav.value
})

function isActive(path) {
  if (path === route.path) return true
  if (path !== `/${props.role}/dashboard` && route.path.startsWith(path)) return true
  return false
}

async function handleLogout() { await auth.logout(); router.push('/login') }
</script>

<style scoped>
.sidebar {
  position: fixed; top: 0; left: 0; bottom: 0;
  width: var(--sidebar-width);
  background: var(--bg-surface);
  border-right: 1px solid var(--border-subtle);
  display: flex; flex-direction: column;
  z-index: 100;
  transition: width var(--transition-normal), transform var(--transition-normal);
}
.sidebar.collapsed { width: var(--sidebar-collapsed); }

.sidebar-logo {
  display: flex; align-items: center; gap: 10px;
  padding: 20px 16px 16px;
  flex-shrink: 0;
  position: relative;
  min-height: 72px;
}
.logo-icon {
  width: 36px; height: 36px; border-radius: 10px;
  background: transparent;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.logo-text { font-size: 1.125rem; font-weight: 800; color: var(--text-primary); white-space: nowrap; }
.collapse-btn {
  position: absolute; right: 15px; top: 26px; z-index: 10;
  background: var(--bg-surface); border: 1px solid var(--border-subtle);
  color: var(--text-muted); border-radius: 6px; width: 24px; height: 24px;
  cursor: pointer; font-size: 0.75rem; display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; transition: all var(--transition-fast);
}
.collapse-btn:hover { background: var(--bg-glass-hover); color: var(--text-primary); }
.sidebar.collapsed .collapse-btn {
  right: 50%;
  transform: translateX(50%);
}

@media (max-width: 768px) {
  .sidebar {
    transform: translateX(-100%);
    width: 260px !important;
  }
  .sidebar.mobile-open {
    transform: translateX(0);
    box-shadow: 4px 0 24px rgba(0,0,0,0.5);
  }
  .mobile-overlay {
    position: fixed; inset: 0; background: rgba(6,11,24,0.7); backdrop-filter: blur(4px); z-index: 90;
  }
  .mobile-topbar {
    position: fixed; top: 0; left: 0; right: 0; height: 64px;
    background: var(--bg-surface); border-bottom: 1px solid var(--border-subtle);
    display: flex; align-items: center; padding: 0 16px; gap: 12px; z-index: 80;
  }
  .mobile-menu-btn {
    background: transparent; border: none; color: var(--text-primary);
    width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;
    cursor: pointer; border-radius: 8px; margin-left: -8px;
  }
  .mobile-menu-btn:active { background: var(--bg-glass); }
  .mobile-logo-text { font-size: 1.125rem; font-weight: 800; color: var(--text-primary); margin-top: -2px; }
}

.sidebar-user {
  display: flex; align-items: center; gap: 10px;
  padding: 12px 16px; flex-shrink: 0;
}
.user-info { overflow: hidden; }
.user-name  { font-size: .875rem; font-weight: 600; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-role  { font-size: .7rem; color: var(--text-muted); text-transform: capitalize; font-weight: 500; }

.sidebar-nav { flex: 1; overflow-y: auto; padding: 8px 0; display: flex; flex-direction: column; gap: 2px; }
.section-title { font-size: .65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: var(--text-muted); padding: 12px 16px 4px; white-space: nowrap; }

.nav-item {
  display: flex; align-items: center; gap: 10px;
  padding: 9px 16px; margin: 0 8px; border-radius: var(--radius-md);
  color: var(--text-secondary); font-size: .875rem; font-weight: 500;
  cursor: pointer; border: none; background: transparent; width: calc(100% - 16px);
  text-decoration: none; transition: all var(--transition-fast); position: relative;
}
.nav-item:hover { background: var(--bg-glass); color: var(--text-primary); }
.nav-item.active {
  background: var(--accent-soft);
  color: var(--accent-primary);
  font-weight: 600;
}
.nav-item.active::before {
  content: ''; position: absolute; left: -8px; top: 50%; transform: translateY(-50%);
  width: 3px; height: 60%; background: var(--accent-gradient); border-radius: 0 3px 3px 0;
}
.nav-icon  { font-size: 1.05rem; flex-shrink: 0; width: 20px; text-align: center; }
.nav-label { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.nav-badge {
  margin-left: auto; background: var(--status-pending);
  color: #000; font-size: .65rem; font-weight: 700;
  padding: 1px 6px; border-radius: var(--radius-full); flex-shrink: 0;
}

.sidebar-footer { padding: 12px 0; border-top: 1px solid var(--border-subtle); flex-shrink: 0; }
.logout-btn { color: var(--status-rejected) !important; }
.logout-btn:hover { background: rgba(239,68,68,.1) !important; }

/* Transition */
.fade-slide-enter-active { transition: opacity .2s, transform .2s; }
.fade-slide-leave-active { transition: opacity .1s; }
.fade-slide-enter-from   { opacity: 0; transform: translateX(-6px); }
.fade-slide-leave-to     { opacity: 0; }
</style>
