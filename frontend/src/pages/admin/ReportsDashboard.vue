<template>
  <div>
    <div class="page-header">
      <div><h1>Reports</h1><p class="page-subtitle">System-wide analytics and request metrics</p></div>
    </div>

    <!-- Top KPIs -->
    <div class="grid grid-4" style="margin-bottom:32px">
      <div class="card stat-card card-interactive" v-for="k in kpis" :key="k.label">
        <div class="stat-icon">
          <component :is="k.icon" :size="24" />
        </div>
        <div class="stat-value gradient-text">{{ k.value }}</div>
        <div class="stat-label">{{ k.label }}</div>
      </div>
    </div>

    <div class="grid grid-2" style="margin-bottom:24px">
      <!-- Status breakdown -->
      <div class="card" style="padding:24px">
        <h3 style="margin-bottom:20px">Request Status Breakdown</h3>
        <div style="display:flex;flex-direction:column;gap:14px">
          <div v-for="s in statusBreakdown" :key="s.label" class="breakdown-row">
            <div style="display:flex;justify-content:space-between;margin-bottom:6px">
              <span style="font-size:.875rem;font-weight:600;color:var(--text-secondary)">{{ s.label }}</span>
              <span style="font-size:.875rem;font-weight:700;color:var(--text-primary)">{{ s.count }} <span style="color:var(--text-muted);font-weight:400">({{ s.pct }}%)</span></span>
            </div>
            <div class="progress-bar-wrap">
              <div class="progress-bar-fill" :style="{ width: s.pct+'%', background: s.color }"/>
            </div>
          </div>
        </div>
      </div>

      <!-- Workflow usage -->
      <div class="card" style="padding:24px">
        <h3 style="margin-bottom:20px">Workflow Usage</h3>
        <div style="display:flex;flex-direction:column;gap:12px">
          <div v-for="wf in workflowUsage" :key="wf.name" class="wf-usage-row">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
              <span style="font-size:.875rem;font-weight:600">{{ wf.name }}</span>
              <div style="display:flex;align-items:center;gap:8px">
                <span style="font-size:.875rem;color:var(--text-muted)">{{ wf.count }} requests</span>
                <span class="badge badge-approved" style="font-size:.65rem">{{ wf.approval_rate }}% approved</span>
              </div>
            </div>
            <div class="progress-bar-wrap">
              <div class="progress-bar-fill" :style="{ width: (wf.count/totalReqs*100).toFixed(0)+'%' }"/>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- All requests table -->
    <div class="card" style="padding:24px">
      <div class="flex items-center justify-between" style="margin-bottom:16px; flex-wrap: wrap; gap: 16px;">
        <h3>All Requests</h3>
        <div style="position:relative; max-width:100%; width:100%; flex: 1; min-width: 220px;">
          <Search :size="16" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted)" />
          <input v-model="search" class="form-input" placeholder="Search…" style="padding-left:36px; width:100%"/>
        </div>
      </div>
      <div class="table-wrapper">
        <table class="table">
          <thead><tr><th>ID</th><th>Title</th><th>Employee</th><th>Workflow</th><th>Steps</th><th>Status</th><th>Created</th></tr></thead>
          <tbody>
            <tr v-for="r in filteredRequests" :key="r.id">
              <td style="color:var(--text-muted);font-size:.8rem">#{{ r.id }}</td>
              <td style="font-weight:600;color:var(--text-primary)">{{ r.title }}</td>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <div class="avatar avatar-sm">{{ r.employee_name.split(' ').map(n=>n[0]).join('') }}</div>
                  <span style="font-size:.875rem">{{ r.employee_name }}</span>
                </div>
              </td>
              <td><span class="tag">{{ r.workflow_name }}</span></td>
              <td>
                <div style="display:flex;align-items:center;gap:6px">
                  <div class="progress-bar-wrap" style="width:60px">
                    <div class="progress-bar-fill" :style="{ width: (r.current_step/r.total_steps*100)+'%' }"/>
                  </div>
                  <span style="font-size:.75rem;color:var(--text-muted)">{{ r.current_step }}/{{ r.total_steps }}</span>
                </div>
              </td>
              <td><span :class="['badge', statusBadge(r.status)]"><span class="badge-dot"/>{{ r.status }}</span></td>
              <td style="font-size:.8rem;color:var(--text-muted)">{{ r.created_at.split('T')[0] }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRequestStore } from '../../stores/requests.js'
import { ClipboardList, CheckCircle, XCircle, Hourglass, Search } from 'lucide-vue-next'

const store  = useRequestStore()
const search = ref('')
onMounted(() => store.fetchRequests())

const totalReqs = computed(() => store.requests.length)
const kpis = computed(() => [
  { icon: ClipboardList, label:'Total Requests',   value: totalReqs.value },
  { icon: CheckCircle,   label:'Approved',          value: store.requests.filter(r=>r.status==='approved').length },
  { icon: XCircle,       label:'Rejected',          value: store.requests.filter(r=>r.status==='rejected').length },
  { icon: Hourglass,     label:'In Progress',       value: store.requests.filter(r=>r.status==='in_progress').length },
])

const statusBreakdown = computed(() => {
  const map = { approved:'#10b981', rejected:'#ef4444', in_progress:'#4f8ef7', draft:'#6b7280' }
  return Object.entries(map).map(([status,color]) => {
    const count = store.requests.filter(r=>r.status===status).length
    return { label: status.replace('_',' '), count, pct: totalReqs.value ? +((count/totalReqs.value)*100).toFixed(0) : 0, color }
  })
})

const workflowUsage = computed(() => {
  const map = {}
  store.requests.forEach(r => {
    if (!map[r.workflow_name]) map[r.workflow_name] = { name:r.workflow_name, count:0, approved:0 }
    map[r.workflow_name].count++
    if (r.status==='approved') map[r.workflow_name].approved++
  })
  return Object.values(map).map(w => ({ ...w, approval_rate: w.count ? Math.round(w.approved/w.count*100) : 0 }))
})

const filteredRequests = computed(() => store.requests.filter(r =>
  !search.value || r.title.toLowerCase().includes(search.value.toLowerCase()) || r.employee_name.toLowerCase().includes(search.value.toLowerCase())
))

function statusBadge(s) {
  return { in_progress:'badge-progress', approved:'badge-approved', rejected:'badge-rejected' }[s] || 'badge-draft'
}
</script>
