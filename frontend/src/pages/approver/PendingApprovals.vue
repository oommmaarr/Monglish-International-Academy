<template>
  <div>
    <div class="page-header">
      <div><h1>Pending Approvals</h1><p class="page-subtitle">Actions waiting for your review</p></div>
      <div class="live-indicator"><span class="badge-dot"/>Real-time</div>
    </div>

    <div v-if="store.loading" style="padding:80px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>

    <div v-else-if="store.pending.length===0" class="empty-state card" style="padding:80px">
      <div class="empty-icon"><PartyPopper :size="32" /></div>
      <div class="empty-title">All caught up!</div>
      <div class="empty-desc">No pending approvals right now. Check back later.</div>
    </div>

    <div v-else style="display:flex;flex-direction:column;gap:20px">
      <div v-for="item in store.pending" :key="item.id" class="approval-card card">
        <!-- Header -->
        <div class="approval-header">
          <div>
            <div style="font-size:1.1rem;font-weight:800;color:var(--text-primary)">{{ item.request_title }}</div>
            <div style="font-size:.8rem;color:var(--text-muted);margin-top:4px">
              Submitted by <strong style="color:var(--text-secondary)">{{ item.employee }}</strong>
              · Step: <strong style="color:var(--accent-primary)">{{ item.step_name }}</strong>
              · Role: <span class="tag">{{ item.role }}</span>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px">
            <span class="badge badge-pending"><span class="badge-dot"/>Pending</span>
            <span style="font-size:.75rem;color:var(--status-stuck);display:flex;align-items:center;gap:4px"><Clock :size="12" /> {{ item.sla_hours }}h SLA</span>
          </div>
        </div>

        <!-- Payload preview -->
        <div class="approval-payload">
          <div class="section-title">Request Details</div>
          <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:8px">
            <div v-for="(val, key) in item.payload" :key="key" class="payload-chip">
              <span style="color:var(--text-muted);font-size:.7rem;text-transform:capitalize">{{ key }}</span>
              <span style="font-weight:700;font-size:.9rem;color:var(--text-primary)">{{ val }}</span>
            </div>
          </div>
        </div>

        <!-- Comment input -->
        <div class="approval-comment">
          <label class="form-label">Comment (optional)</label>
          <textarea
            v-model="comments[item.id]"
            class="form-textarea"
            rows="2"
            :placeholder="`Add a note for Request #${item.request_id}…`"
            style="font-size:.875rem"
          />
        </div>

        <!-- Actions -->
        <div class="approval-actions">
          <div style="font-size:.75rem;color:var(--text-muted)">
            Submitted {{ relativeTime(item.created_at) }}
          </div>
          <div style="display:flex;gap:12px">
            <button
              class="btn btn-danger"
              :disabled="acting===item.id"
              @click="handleAction(item, 'rejected')"
              style="display:flex;align-items:center;gap:6px"
            >
              <span v-if="acting===item.id" class="spinner"/>
              <X v-else :size="16" /> Reject
            </button>
            <button
              class="btn btn-success"
              :disabled="acting===item.id"
              @click="handleAction(item, 'approved')"
              style="display:flex;align-items:center;gap:6px"
            >
              <span v-if="acting===item.id" class="spinner"/>
              <Check v-else :size="16" /> Approve
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Action Confirm Modal -->
    <Teleport to="body">
      <div v-if="confirmModal" class="modal-backdrop" @click.self="confirmModal=null">
        <div class="modal">
          <div class="modal-header">
            <h3 style="display:flex;align-items:center;gap:8px">
              <CheckCircle v-if="confirmModal.action==='approved'" :size="20" style="color:var(--status-approved)" />
              <XCircle v-else :size="20" style="color:var(--status-rejected)" />
              {{ confirmModal.action==='approved' ? 'Confirm Approval' : 'Confirm Rejection' }}
            </h3>
            <button class="btn btn-ghost btn-icon btn-sm" @click="confirmModal=null"><X :size="16" /></button>
          </div>
          <div class="modal-body">
            <p style="color:var(--text-secondary);margin-bottom:16px">
              You are about to <strong style="color:var(--text-primary)">{{ confirmModal.action }}</strong>
              the step "<strong style="color:var(--text-primary)">{{ confirmModal.item.step_name }}</strong>"
              for request "<strong style="color:var(--text-primary)">{{ confirmModal.item.request_title }}</strong>".
            </p>
            <div v-if="confirmModal.action==='rejected'" style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:var(--radius-md);padding:12px;font-size:.85rem;color:var(--status-rejected);display:flex;gap:8px;align-items:flex-start">
              <AlertTriangle :size="16" style="flex-shrink:0;margin-top:2px" />
              <span>Rejecting will terminate the entire pipeline and mark all subsequent steps as skipped.</span>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-secondary" @click="confirmModal=null">Cancel</button>
            <button
              :class="['btn', confirmModal.action==='approved'?'btn-success':'btn-danger']"
              @click="executeAction"
              :disabled="acting"
            >
              <span v-if="acting" class="spinner"/>
              Confirm {{ confirmModal.action==='approved' ? 'Approval' : 'Rejection' }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { PartyPopper, Clock, X, Check, CheckCircle, XCircle, AlertTriangle } from 'lucide-vue-next'
import { useApprovalStore } from '../../stores/approvals.js'

const store   = useApprovalStore()
const comments     = ref({})
const acting       = ref(null)
const confirmModal = ref(null)

onMounted(() => store.fetchPending())

function handleAction(item, action) {
  confirmModal.value = { item, action }
}

async function executeAction() {
  const { item, action } = confirmModal.value
  acting.value = item.id
  confirmModal.value = null
  await store.submitAction(item.request_id, item.step_id, action, comments.value[item.id] || '')
  delete comments.value[item.id]
  acting.value = null
}

function relativeTime(iso) {
  const h = Math.floor((Date.now()-new Date(iso).getTime())/3600000)
  if (h<1) return 'just now'; if (h<24) return `${h}h ago`; return `${Math.floor(h/24)}d ago`
}
</script>

<style scoped>
.live-indicator { display:flex;align-items:center;gap:6px;font-size:.75rem;font-weight:600;color:var(--status-approved);background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);padding:4px 12px;border-radius:var(--radius-full); }
.approval-card  { overflow:hidden; }
.approval-header  { display:flex;align-items:flex-start;justify-content:space-between;padding:20px 24px;border-bottom:1px solid var(--border-subtle); }
.approval-payload { padding:16px 24px;border-bottom:1px solid var(--border-subtle);background:var(--bg-glass); }
.approval-comment { padding:16px 24px;border-bottom:1px solid var(--border-subtle); }
.approval-actions { display:flex;align-items:center;justify-content:space-between;padding:16px 24px; }
.payload-chip { display:flex;flex-direction:column;gap:2px;background:var(--bg-elevated);padding:8px 14px;border-radius:var(--radius-md);min-width:80px; }
</style>
