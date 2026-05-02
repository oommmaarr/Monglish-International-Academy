<template>
  <div>
    <div class="page-header">
      <div>
        <h1>{{ request?.title || 'Request Detail' }}</h1>
        <p class="page-subtitle" v-if="request">{{ request.workflow_name }} · Submitted {{ relativeTime(request.created_at) }}</p>
      </div>
      <div style="display:flex;gap:12px;align-items:center">
        <div class="live-indicator"><span class="badge-dot"/>Real-time</div>
        <RouterLink to="/employee/requests" class="btn btn-secondary"><ArrowLeft :size="16" /> Back</RouterLink>
      </div>
    </div>

    <div v-if="store.loading" style="padding:80px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>

    <div v-else-if="!request" class="empty-state card" style="padding:64px">
      <div class="empty-icon"><SearchX :size="32" /></div>
      <div class="empty-title">Request not found</div>
    </div>

    <div v-else class="grid grid-2" style="align-items:start">
      <!-- Left: Pipeline Progress -->
      <div style="display:flex;flex-direction:column;gap:20px">
        <!-- Status Card -->
        <div class="card" style="padding:24px">
          <div class="flex items-center justify-between" style="margin-bottom:20px">
            <h3>Request Status</h3>
            <span :class="['badge', statusBadge(request.status)]" style="font-size:.85rem;padding:5px 14px">
              <span class="badge-dot"/>{{ request.status.replace('_',' ') }}
            </span>
          </div>
          <div class="progress-bar-wrap" style="height:8px;margin-bottom:8px">
            <div class="progress-bar-fill" :style="{ width: progressPct+'%' }"/>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:.8rem;color:var(--text-muted)">
            <span>Step {{ request.current_step }} of {{ request.total_steps }}</span>
            <span>{{ progressPct }}% complete</span>
          </div>
        </div>

        <!-- Step Pipeline -->
        <div class="card" style="padding:24px">
          <h3 style="margin-bottom:20px">Approval Pipeline</h3>
          <div class="pipeline-steps">
            <div v-for="(step, i) in request.steps" :key="step.id" class="pipeline-step-item">
              <!-- Connector -->
              <div v-if="i>0" :class="['pipe-connector', request.steps[i-1].status==='approved'?'done':'']">
                <div class="pipe-line"/>
                <span class="pipe-label">
                  {{ step.group && request.steps[i-1].group===step.group ? '⇄ parallel group' : '↓ sequential' }}
                </span>
              </div>

              <!-- Step node -->
              <div :class="['step-node', step.status]">
                <div class="step-node-left">
                  <div :class="['step-status-icon', step.status]">
                    <Check v-if="step.status==='approved'" :size="18" />
                    <X v-else-if="step.status==='rejected'" :size="18" />
                    <Clock v-else-if="step.status==='pending'" :size="18" />
                    <CircleDashed v-else-if="step.status==='waiting'" :size="18" />
                    <Minus v-else-if="step.status==='skipped'" :size="18" />
                    <HelpCircle v-else :size="18" />
                  </div>
                </div>
                <div class="step-node-body">
                  <div class="flex items-center gap-2" style="margin-bottom:6px">
                    <span style="font-weight:700;color:var(--text-primary)">{{ step.name }}</span>
                    <span class="tag" style="font-size:.7rem">{{ step.role }}</span>
                    <span class="badge" :class="step.approval_mode==='any'?'badge-progress':'badge-approved'" style="font-size:.62rem;padding:1px 6px">
                      {{ step.approval_mode.toUpperCase() }}
                    </span>
                    <span v-if="step.group" class="tag" style="font-size:.7rem;color:var(--accent-cyan)">⇄ {{ step.group }}</span>
                  </div>
                  <div v-if="step.approved_by" style="font-size:.8rem;color:var(--text-muted);display:flex;align-items:center;gap:4px">
                    <Check v-if="step.status==='approved'" :size="14" style="color:var(--status-approved)" />
                    <X v-else :size="14" style="color:var(--status-rejected)" />
                    <span :style="{color: step.status==='approved'?'var(--status-approved)':'var(--status-rejected)'}">
                      {{ step.status==='approved' ? 'Approved' : 'Rejected' }}
                    </span>
                    by {{ step.approved_by }}
                    <span v-if="step.approved_at"> · {{ relativeTime(step.approved_at) }}</span>
                  </div>
                  <div v-else-if="step.status==='pending'" style="font-size:.8rem;color:var(--status-pending);font-weight:500;display:flex;align-items:center;gap:4px">
                    <Hourglass :size="14" /> Awaiting approval from {{ step.role }}…
                  </div>
                  <div v-if="step.comment" style="margin-top:6px;padding:8px;background:var(--bg-glass);border-radius:var(--radius-sm);font-size:.8rem;color:var(--text-secondary);display:flex;align-items:flex-start;gap:6px">
                    <MessageSquare :size="14" style="margin-top:2px;flex-shrink:0" />
                    <span style="flex:1">{{ step.comment }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Details -->
      <div style="display:flex;flex-direction:column;gap:20px">
        <div v-if="rtEvent" class="rt-banner card">
          <RefreshCw :size="16" class="animate-spin" style="animation: pulse-dot 2s infinite" />
          <span style="flex:1;font-size:.875rem">{{ rtEvent.message }}</span>
          <button class="btn btn-ghost btn-icon btn-sm" @click="rtEvent=null"><X :size="16" /></button>
        </div>

        <!-- Payload -->
        <div class="card" style="padding:24px">
          <h3 style="margin-bottom:16px">Request Payload</h3>
          <div style="display:flex;flex-direction:column;gap:8px">
            <div v-for="(val, key) in request.payload" :key="key" class="payload-row">
              <span class="payload-key">{{ key }}</span>
              <span class="payload-val">{{ val }}</span>
            </div>
          </div>
          <div style="margin-top:16px">
            <div class="section-title">Raw JSON</div>
            <pre class="code-block" style="margin-top:8px;font-size:.75rem">{{ JSON.stringify(request.payload, null, 2) }}</pre>
          </div>
        </div>

        <!-- Meta info -->
        <div class="card" style="padding:24px;display:flex;flex-direction:column;gap:12px">
          <h3 style="margin-bottom:4px">Request Info</h3>
          <div class="info-row"><span class="info-key">Request ID</span><code style="color:var(--accent-cyan)">#{{ request.id }}</code></div>
          <div class="info-row"><span class="info-key">Submitted by</span><span>{{ request.employee_name }}</span></div>
          <div class="info-row"><span class="info-key">Pipeline</span><span class="tag">{{ request.workflow_name }}</span></div>
          <div class="info-row"><span class="info-key">Created</span><span style="color:var(--text-muted)">{{ new Date(request.created_at).toLocaleString() }}</span></div>
          <div class="info-row"><span class="info-key">Last updated</span><span style="color:var(--text-muted)">{{ new Date(request.updated_at).toLocaleString() }}</span></div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { SearchX, RefreshCw, X, Check, Clock, CircleDashed, Minus, HelpCircle, MessageSquare, Hourglass, ArrowLeft } from 'lucide-vue-next'
import { useRequestStore } from '../../stores/requests.js'

const route   = useRoute()
const store   = useRequestStore()
const rtEvent = ref(null)

onMounted(async () => {
  await store.fetchById(route.params.id)
  store.subscribeRealtime(route.params.id)
})
onUnmounted(() => store.unsubscribe())

const request     = computed(() => store.active)
const progressPct = computed(() => request.value ? Math.round(request.value.current_step/request.value.total_steps*100) : 0)

function statusBadge(s) {
  return { in_progress:'badge-progress', approved:'badge-approved', rejected:'badge-rejected' }[s] || 'badge-draft'
}
function relativeTime(iso) {
  const h = Math.floor((Date.now()-new Date(iso).getTime())/3600000)
  if (h<1) return 'just now'; if (h<24) return `${h}h ago`; return `${Math.floor(h/24)}d ago`
}
</script>

<style scoped>
.live-indicator { display:flex;align-items:center;gap:6px;font-size:.75rem;font-weight:600;color:var(--status-approved);background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);padding:4px 12px;border-radius:var(--radius-full); }
.rt-banner { padding:14px 18px;display:flex;align-items:center;gap:12px;border-color:rgba(79,142,247,.4)!important;background:rgba(79,142,247,.08)!important;animation:slideUp .3s ease; }
.pipeline-steps { display:flex;flex-direction:column; }
.pipe-connector { display:flex;align-items:center;gap:8px;padding:6px 20px; }
.pipe-line  { width:2px;height:24px;background:var(--border-default);margin:0 auto; }
.pipe-label { font-size:.7rem;color:var(--text-muted); }
.pipe-connector.done .pipe-line { background:var(--status-approved); }

.step-node { display:flex;gap:14px;padding:16px;border-radius:var(--radius-md);border:1px solid var(--border-subtle);background:var(--bg-glass); }
.step-node.approved { border-color:rgba(16,185,129,.4);background:rgba(16,185,129,.06); }
.step-node.rejected { border-color:rgba(239,68,68,.4); background:rgba(239,68,68,.06);  }
.step-node.pending  { border-color:rgba(245,158,11,.4);background:rgba(245,158,11,.06); }

.step-status-icon { width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.9rem;border:2px solid; }
.step-status-icon.approved { background:rgba(16,185,129,.2); color:var(--status-approved); border-color:var(--status-approved); }
.step-status-icon.rejected { background:rgba(239,68,68,.2);  color:var(--status-rejected); border-color:var(--status-rejected); }
.step-status-icon.pending  { background:rgba(245,158,11,.2); color:var(--status-pending);  border-color:var(--status-pending); animation:pulse-dot 1.5s infinite; }
.step-status-icon.waiting  { background:var(--bg-glass);     color:var(--text-muted);       border-color:var(--border-default); }
.step-status-icon.skipped  { background:var(--bg-glass);     color:var(--text-muted);       border-color:var(--border-default);opacity:.5; }

.step-node-body { flex:1; }
.payload-row { display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border-subtle); }
.payload-row:last-child { border-bottom:none; }
.payload-key { font-size:.8rem;font-weight:600;color:var(--text-muted);text-transform:capitalize; }
.payload-val { font-size:.875rem;font-weight:600;color:var(--text-primary); }
.info-row { display:flex;justify-content:space-between;align-items:center;font-size:.875rem; }
.info-key { color:var(--text-muted);font-weight:500; }
</style>
