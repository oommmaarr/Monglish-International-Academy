<template>
  <div>
    <div class="page-header">
      <div><h1>My Requests</h1><p class="page-subtitle">All your submitted workflow requests</p></div>
      <RouterLink to="/employee/requests/new" class="btn btn-primary">+ New Request</RouterLink>
    </div>

    <!-- Filters -->
    <div class="card" style="padding:14px 20px;margin-bottom:24px;display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <div style="position:relative; width:100%; max-width:240px">
        <Search :size="16" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted)" />
        <input v-model="search" class="form-input" placeholder="Search requests…" style="padding-left:36px; width:100%" />
      </div>
      <select v-model="filterStatus" class="form-select" style="max-width:160px">
        <option value="">All statuses</option>
        <option value="in_progress">In Progress</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
      </select>
      <span style="margin-left:auto;color:var(--text-muted);font-size:.85rem">{{ filtered.length }} requests</span>
    </div>

    <div v-if="store.loading" style="padding:80px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>

    <div v-else-if="filtered.length===0" class="empty-state card" style="padding:64px">
      <div class="empty-icon">📋</div>
      <div class="empty-title">No requests found</div>
      <div class="empty-desc">Submit your first request to get started.</div>
      <RouterLink to="/employee/requests/new" class="btn btn-primary" style="margin-top:12px">New Request</RouterLink>
    </div>

    <div v-else style="display:flex;flex-direction:column;gap:16px">
      <RouterLink
        v-for="r in filtered" :key="r.id"
        :to="`/employee/requests/${r.id}`"
        class="request-row card card-interactive"
        style="text-decoration:none;padding:20px 24px;display:block"
      >
        <div class="flex items-center justify-between" style="margin-bottom:12px">
          <div>
            <div style="font-size:1.05rem;font-weight:700;color:var(--text-primary)">{{ r.title }}</div>
            <div style="font-size:.8rem;color:var(--text-muted);margin-top:2px">
              <span class="tag" style="margin-right:8px">{{ r.workflow_name }}</span>
              Submitted {{ relativeTime(r.created_at) }}
            </div>
          </div>
          <span :class="['badge', statusBadge(r.status)]"><span class="badge-dot"/>{{ r.status.replace('_',' ') }}</span>
        </div>

        <!-- Step progress timeline -->
        <div class="steps-timeline">
          <div v-for="(step, i) in r.steps" :key="step.id" class="timeline-step">
            <div :class="['timeline-dot', step.status]"/>
            <div v-if="i < r.steps.length-1" :class="['timeline-line', step.status==='approved'?'done':'']"/>
          </div>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:6px">
          <span style="font-size:.75rem;color:var(--text-muted)">Step {{ r.current_step }} of {{ r.total_steps }}</span>
          <span style="font-size:.75rem;color:var(--text-muted)">Updated {{ relativeTime(r.updated_at) }}</span>
        </div>
      </RouterLink>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useRequestStore } from '../../stores/requests.js'
import { Search } from 'lucide-vue-next'

const store       = useRequestStore()
const search      = ref('')
const filterStatus = ref('')
onMounted(() => store.fetchRequests(2))

const filtered = computed(() => store.requests.filter(r => {
  if (search.value && !r.title.toLowerCase().includes(search.value.toLowerCase())) return false
  if (filterStatus.value && r.status !== filterStatus.value) return false
  return true
}))

function statusBadge(s) {
  return { in_progress:'badge-progress', approved:'badge-approved', rejected:'badge-rejected' }[s] || 'badge-draft'
}
function relativeTime(iso) {
  const h = Math.floor((Date.now()-new Date(iso).getTime())/3600000)
  if (h<1) return 'just now'; if (h<24) return `${h}h ago`; return `${Math.floor(h/24)}d ago`
}
</script>

<style scoped>
.steps-timeline { display:flex;align-items:center;gap:0; }
.timeline-step  { display:flex;align-items:center;flex:1; }
.timeline-step:last-child { flex:none; }
.timeline-dot   { width:12px;height:12px;border-radius:50%;flex-shrink:0;border:2px solid var(--border-default);background:var(--bg-base); }
.timeline-dot.approved { background:var(--status-approved);border-color:var(--status-approved); }
.timeline-dot.rejected { background:var(--status-rejected);border-color:var(--status-rejected); }
.timeline-dot.pending  { background:var(--status-pending); border-color:var(--status-pending);animation:pulse-dot 1.5s infinite; }
.timeline-dot.waiting  { background:var(--bg-elevated);border-color:var(--border-default); }
.timeline-dot.skipped  { background:var(--text-muted);border-color:var(--text-muted); }
.timeline-line { flex:1;height:2px;background:var(--border-default); }
.timeline-line.done { background:var(--status-approved); }
</style>
