<template>
  <div>
    <div class="page-header">
      <div>
        <h1>Welcome back, <span class="gradient-text">{{ auth.user?.name?.split(' ')[0] }}</span> 👋</h1>
        <p class="page-subtitle">Track your requests and pipeline progress</p>
      </div>
      <RouterLink to="/employee/requests/new" class="btn btn-primary">+ New Request</RouterLink>
    </div>

    <div class="grid grid-4" style="margin-bottom:32px">
      <div v-for="s in stats" :key="s.label" class="card stat-card card-interactive">
        <div class="stat-icon">
          <component :is="s.icon" :size="24" />
        </div>
        <div class="stat-value gradient-text">{{ s.value }}</div>
        <div class="stat-label">{{ s.label }}</div>
      </div>
    </div>

    <div class="grid grid-2">
      <!-- Recent requests -->
      <div class="card" style="padding:24px">
        <div class="flex items-center justify-between mb-4">
          <h3>My Recent Requests</h3>
          <RouterLink to="/employee/requests" class="btn btn-ghost btn-sm">View all <ArrowRight :size="16" /></RouterLink>
        </div>
        <div style="display:flex;flex-direction:column;gap:12px">
          <RouterLink v-for="r in recentRequests" :key="r.id" :to="`/employee/requests/${r.id}`" class="request-card-mini card-interactive" style="text-decoration:none">
            <div class="flex items-center justify-between">
              <div style="font-weight:600;font-size:.9rem;color:var(--text-primary)">{{ r.title }}</div>
              <span :class="['badge', statusBadge(r.status)]">{{ r.status.replace('_',' ') }}</span>
            </div>
            <div style="margin-top:8px">
              <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                <span style="font-size:.75rem;color:var(--text-muted)">{{ r.workflow_name }}</span>
                <span style="font-size:.75rem;color:var(--text-muted)">Step {{ r.current_step }}/{{ r.total_steps }}</span>
              </div>
              <div class="progress-bar-wrap">
                <div class="progress-bar-fill" :style="{ width: (r.current_step/r.total_steps*100)+'%' }"/>
              </div>
            </div>
          </RouterLink>
          <div v-if="recentRequests.length===0" class="empty-state" style="padding:24px">
            <div class="empty-icon"><ClipboardList :size="32" /></div>
            <div class="empty-title" style="font-size:1rem">No requests yet</div>
          </div>
        </div>
      </div>

      <!-- Activity feed -->
      <div class="card" style="padding:24px">
        <h3 style="margin-bottom:16px">Activity Feed <span class="live-dot">● Live</span></h3>
        <div style="display:flex;flex-direction:column;gap:0">
          <div v-for="step in recentActivity" :key="step.id" class="activity-row">
            <div :class="['activity-dot', `activity-${step.status}`]"/>
            <div style="flex:1">
              <div style="font-size:.875rem;color:var(--text-primary);font-weight:500">{{ step.name }}</div>
              <div style="font-size:.75rem;color:var(--text-muted)">{{ step.approved_by || 'Awaiting approval' }} · {{ step.role }}</div>
            </div>
            <span :class="['badge', statusBadge(step.status)]" style="font-size:.65rem">{{ step.status }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { ClipboardList, Hourglass, CheckCircle, XCircle, ArrowRight } from 'lucide-vue-next'
import { useAuthStore }    from '../../stores/auth.js'
import { useRequestStore } from '../../stores/requests.js'

const auth     = useAuthStore()
const requests = useRequestStore()
onMounted(() => requests.fetchRequests(2))

const recentRequests = computed(() => [...requests.requests].sort((a,b)=>new Date(b.updated_at)-new Date(a.updated_at)).slice(0,4))
const recentActivity = computed(() => {
  const acts = []
  requests.requests.forEach(r => r.steps.forEach(s => { if(s.status!=='waiting') acts.push(s) }))
  return acts.slice(0,6)
})
const stats = computed(() => [
  { icon: ClipboardList, label:'Total Requests',  value: requests.requests.length },
  { icon: Hourglass, label:'In Progress',     value: requests.requests.filter(r=>r.status==='in_progress').length },
  { icon: CheckCircle, label:'Approved',         value: requests.requests.filter(r=>r.status==='approved').length },
  { icon: XCircle, label:'Rejected',         value: requests.requests.filter(r=>r.status==='rejected').length },
])

function statusBadge(s) {
  return { in_progress:'badge-progress', approved:'badge-approved', rejected:'badge-rejected', pending:'badge-pending', waiting:'badge-draft', skipped:'badge-draft' }[s] || 'badge-draft'
}
</script>

<style scoped>
.request-card-mini { padding:14px;background:var(--bg-glass);border:1px solid var(--border-subtle);border-radius:var(--radius-md);display:block;transition:all var(--transition-fast); }
.request-card-mini:hover { border-color:var(--border-active);background:var(--bg-card-hover); }
.activity-row { display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-subtle); }
.activity-row:last-child { border-bottom:none; }
.activity-dot { width:8px;height:8px;border-radius:50%;flex-shrink:0; }
.activity-pending  { background:var(--status-pending); }
.activity-approved { background:var(--status-approved); }
.activity-rejected { background:var(--status-rejected); }
.activity-waiting  { background:var(--text-muted); }
.live-dot { font-size:.65rem;color:var(--status-approved);margin-left:8px;animation:pulse-dot 2s infinite; }
</style>
