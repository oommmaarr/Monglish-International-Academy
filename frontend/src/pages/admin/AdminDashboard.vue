<template>
  <div>
    <div class="page-header">
      <div>
        <h1>Admin Dashboard</h1>
        <p class="page-subtitle">System overview and pipeline health</p>
      </div>
      <RouterLink to="/admin/workflows/create" class="btn btn-primary">+ New Workflow</RouterLink>
    </div>

    <!-- Stats grid -->
    <div class="grid grid-4" style="margin-bottom:32px">
      <div v-for="stat in stats" :key="stat.label" class="card stat-card card-interactive">
        <div class="stat-icon">
          <component :is="stat.icon" :size="24" />
        </div>
        <div class="stat-value gradient-text">{{ stat.value }}</div>
        <div class="stat-label">{{ stat.label }}</div>
        <div :class="['stat-trend', stat.trend > 0 ? 'up':'down']">
          {{ stat.trend > 0 ? '↑':'↓' }} {{ Math.abs(stat.trend) }}% this week
        </div>
      </div>
    </div>

    <div class="grid grid-2">
      <!-- Recent Requests -->
      <div class="card" style="padding:24px">
        <div class="flex items-center justify-between mb-4" style="flex-wrap: wrap; gap: 8px;">
          <h3>Recent Requests</h3>
          <RouterLink to="/admin/reports" class="btn btn-ghost btn-sm">View all <ArrowRight :size="16" /></RouterLink>
        </div>
        <div class="table-wrapper">
          <table class="table">
            <thead><tr><th>Title</th><th>Workflow</th><th>Status</th><th>Updated</th></tr></thead>
            <tbody>
              <tr v-for="r in recentRequests" :key="r.id">
                <td style="font-weight:600;color:var(--text-primary)">{{ r.title }}</td>
                <td><span class="tag">{{ r.workflow_name }}</span></td>
                <td><span :class="['badge', statusBadge(r.status)]"><span class="badge-dot"/>{{ r.status }}</span></td>
                <td style="font-size:.8rem">{{ relativeTime(r.updated_at) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Active Workflows -->
      <div class="card" style="padding:24px">
        <div class="flex items-center justify-between mb-4" style="flex-wrap: wrap; gap: 8px;">
          <h3>Pipeline Health</h3>
          <RouterLink to="/admin/workflows" class="btn btn-ghost btn-sm">Manage <ArrowRight :size="16" /></RouterLink>
        </div>
        <div style="display:flex;flex-direction:column;gap:16px">
          <div v-for="wf in workflows.workflows.slice(0,3)" :key="wf.id" class="wf-health-item">
            <div class="flex items-center justify-between" style="margin-bottom:8px">
              <div>
                <div style="font-weight:600;font-size:.9rem;color:var(--text-primary)">{{ wf.name }}</div>
                <div style="font-size:.75rem;color:var(--text-muted)">{{ wf.steps.length }} steps</div>
              </div>
              <span :class="['badge', wf.status === 'active' ? 'badge-approved':'badge-draft']">{{ wf.status }}</span>
            </div>
            <div class="progress-bar-wrap">
              <div class="progress-bar-fill" :style="{ width: wf.status === 'active' ? '100%':'40%' }" />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- DLQ Alert -->
    <div v-if="failedJobs > 0" class="dlq-alert card" style="margin-top:24px;padding:20px">
      <div class="flex items-center gap-3" style="flex-wrap: wrap;">
        <AlertTriangle color="var(--status-stuck)" :size="28" />
        <div style="flex:1; min-width: 200px;">
          <div style="font-weight:700;color:var(--status-stuck)">{{ failedJobs }} jobs in Dead Letter Queue</div>
          <div style="font-size:.8rem;color:var(--text-muted)">Workers failed to process these jobs after max retries.</div>
        </div>
        <RouterLink to="/admin/jobs" class="btn btn-sm" style="background:rgba(249,115,22,.15);color:var(--status-stuck);border-color:rgba(249,115,22,.3)">Inspect & Retry <ArrowRight :size="16" /></RouterLink>
      </div>
    </div>

    <!-- Audit Trail -->
    <div class="card" style="padding:24px;margin-top:24px">
      <h3 style="margin-bottom:16px">Recent Audit Events</h3>
      <div style="display:flex;flex-direction:column;gap:0">
        <div v-for="(ev, i) in auditLog" :key="ev.id" class="audit-row">
          <div class="audit-dot" :class="`audit-${ev.action.split('.')[0]}`" />
          <div style="flex:1">
            <span style="font-weight:600;font-size:.875rem;color:var(--text-primary)">{{ ev.actor }}</span>
            <span style="color:var(--text-muted);font-size:.8rem"> — {{ ev.action }}</span>
            <div style="font-size:.75rem;color:var(--text-muted)">{{ ev.resource }}</div>
          </div>
          <div style="font-size:.75rem;color:var(--text-muted)">{{ relativeTime(ev.timestamp) }}</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useWorkflowStore } from '../../stores/workflows.js'
import { useRequestStore }  from '../../stores/requests.js'
import { useJobStore }      from '../../stores/jobs.js'
import { MOCK_AUDIT_LOG }   from '../../stores/mockData.js'
import { ClipboardList, Hourglass, CheckCircle, AlertOctagon, AlertTriangle, ArrowRight } from 'lucide-vue-next'

const workflows = useWorkflowStore()
const requests  = useRequestStore()
const jobs      = useJobStore()

onMounted(() => { workflows.fetchWorkflows(); requests.fetchRequests(); jobs.fetchJobs() })

const recentRequests = computed(() => [...requests.requests].sort((a,b) => new Date(b.updated_at)-new Date(a.updated_at)).slice(0,5))
const failedJobs     = computed(() => jobs.jobs.filter(j => j.status==='failed').length)
const auditLog       = computed(() => MOCK_AUDIT_LOG.value.slice().reverse().slice(0,5))

const stats = computed(() => [
  { icon: ClipboardList, label:'Total Requests',    value: requests.requests.length,                                      trend: 12  },
  { icon: Hourglass,     label:'In Progress',       value: requests.requests.filter(r=>r.status==='in_progress').length,  trend: 5   },
  { icon: CheckCircle,   label:'Approved This Week', value: requests.requests.filter(r=>r.status==='approved').length,    trend: 8   },
  { icon: AlertOctagon,         label:'Failed Jobs',       value: failedJobs.value,                                              trend: -2  },
])

function statusBadge(s) {
  return { in_progress:'badge-progress', approved:'badge-approved', rejected:'badge-rejected', draft:'badge-draft' }[s] || 'badge-draft'
}
function relativeTime(iso) {
  const diff = Date.now() - new Date(iso).getTime()
  const h = Math.floor(diff/3600000)
  if (h < 1) return 'Just now'
  if (h < 24) return `${h}h ago`
  return `${Math.floor(h/24)}d ago`
}
</script>

<style scoped>
.wf-health-item { padding:12px; background:var(--bg-glass); border-radius:var(--radius-md); }
.dlq-alert { border-color:rgba(249,115,22,.3) !important; background:rgba(249,115,22,.05) !important; }
.audit-row { display:flex;align-items:flex-start;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-subtle); }
.audit-row:last-child { border-bottom:none; }
.audit-dot { width:8px;height:8px;border-radius:50%;margin-top:6px;flex-shrink:0;background:var(--text-muted); }
.audit-request { background:var(--status-progress) !important; }
.audit-step    { background:var(--status-approved) !important; }
.audit-job     { background:var(--status-rejected) !important; }
.audit-notification { background:var(--status-pending) !important; }
</style>
