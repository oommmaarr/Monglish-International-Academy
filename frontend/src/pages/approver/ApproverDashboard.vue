<template>
  <div>
    <div class="page-header">
      <div>
        <h1>Approver Dashboard</h1>
        <p class="page-subtitle">Your pending approvals and recent actions</p>
      </div>
    </div>

    <div class="grid grid-3" style="margin-bottom:32px">
      <div class="card stat-card card-interactive" style="cursor:pointer" @click="$router.push('/approver/pending')">
        <div class="stat-icon"><Hourglass :size="24" /></div>
        <div class="stat-value gradient-text">{{ store.pending.length }}</div>
        <div class="stat-label">Pending Actions</div>
      </div>
      <div class="card stat-card">
        <div class="stat-icon"><CheckCircle :size="24" /></div>
        <div class="stat-value gradient-text">{{ approvedCount }}</div>
        <div class="stat-label">Approved Total</div>
      </div>
      <div class="card stat-card">
        <div class="stat-icon"><XCircle :size="24" /></div>
        <div class="stat-value gradient-text">{{ rejectedCount }}</div>
        <div class="stat-label">Rejected Total</div>
      </div>
    </div>

    <!-- Pending quick view -->
    <div class="card" style="padding:24px;margin-bottom:24px">
      <div class="flex items-center justify-between mb-4">
        <h3>Pending Approvals <span v-if="store.pending.length" class="nav-badge" style="background:var(--status-pending);color:#000">{{ store.pending.length }}</span></h3>
        <RouterLink to="/approver/pending" class="btn btn-primary btn-sm">View All <ArrowRight :size="16" style="margin-left:4px" /></RouterLink>
      </div>
      <div v-if="store.pending.length===0" class="empty-state" style="padding:32px">
        <div class="empty-icon"><PartyPopper :size="32" /></div>
        <div class="empty-title" style="font-size:1.1rem">All caught up!</div>
        <div class="empty-desc">No pending approvals right now.</div>
      </div>
      <div v-else style="display:flex;flex-direction:column;gap:12px">
        <div v-for="p in store.pending.slice(0,3)" :key="p.id" class="pending-mini">
          <div>
            <div style="font-weight:700;font-size:.9rem;color:var(--text-primary)">{{ p.request_title }}</div>
            <div style="font-size:.8rem;color:var(--text-muted)">Step: {{ p.step_name }} · by {{ p.employee }}</div>
          </div>
          <div style="display:flex;gap:8px;align-items:center">
            <span style="font-size:.75rem;color:var(--status-pending);display:flex;align-items:center;gap:4px"><Clock :size="12" /> {{ p.sla_hours }}h SLA</span>
            <RouterLink to="/approver/pending" class="btn btn-primary btn-sm">Review</RouterLink>
          </div>
        </div>
      </div>
    </div>

    <!-- History preview -->
    <div class="card" style="padding:24px">
      <div class="flex items-center justify-between mb-4">
        <h3>Recent Actions</h3>
        <RouterLink to="/approver/history" class="btn btn-ghost btn-sm">Full history <ArrowRight :size="16" style="margin-left:4px" /></RouterLink>
      </div>
      <div style="display:flex;flex-direction:column;gap:0">
        <div v-for="h in historyPreview" :key="h.id" class="history-row">
          <div :class="['hist-dot', h.status==='approved'?'approved':'rejected']"/>
          <div style="flex:1">
            <div style="font-size:.875rem;font-weight:600;color:var(--text-primary)">{{ h.name }}</div>
            <div style="font-size:.75rem;color:var(--text-muted)">Request: {{ h.request_title }}</div>
          </div>
          <span :class="['badge', h.status==='approved'?'badge-approved':'badge-rejected']">{{ h.status }}</span>
        </div>
        <div v-if="historyPreview.length===0" style="color:var(--text-muted);text-align:center;padding:24px;font-size:.9rem">
          No history yet.
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { Hourglass, CheckCircle, XCircle, ArrowRight, PartyPopper, Clock } from 'lucide-vue-next'
import { useApprovalStore } from '../../stores/approvals.js'

const store = useApprovalStore()
onMounted(() => { store.fetchPending(); store.fetchHistory() })

const approvedCount  = computed(() => store.history.filter(h=>h.status==='approved').length)
const rejectedCount  = computed(() => store.history.filter(h=>h.status==='rejected').length)
const historyPreview = computed(() => store.history.slice(0,5))
</script>

<style scoped>
.pending-mini { display:flex;align-items:center;justify-content:space-between;padding:14px;background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.2);border-radius:var(--radius-md); }
.history-row  { display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-subtle); }
.history-row:last-child { border-bottom:none; }
.hist-dot  { width:8px;height:8px;border-radius:50%;flex-shrink:0; }
.hist-dot.approved { background:var(--status-approved); }
.hist-dot.rejected { background:var(--status-rejected); }
.nav-badge { display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:50%;font-size:.7rem;font-weight:700;margin-left:8px; }
</style>
