<template>
  <div>
    <div class="page-header">
      <div><h1>Dead Letter Queue</h1><p class="page-subtitle">Inspect and retry failed background jobs</p></div>
      <button class="btn btn-secondary" @click="store.fetchJobs()" style="display:flex;align-items:center;gap:6px"><RefreshCw :size="14" /> Refresh</button>
    </div>

    <!-- Stats -->
    <div class="grid grid-3" style="margin-bottom:28px">
      <div class="card stat-card">
        <div class="stat-icon" style="background:rgba(239,68,68,.15)"><AlertOctagon :size="24" /></div>
        <div class="stat-value" style="color:var(--status-rejected)">{{ failedCount }}</div>
        <div class="stat-label">Failed Jobs</div>
      </div>
      <div class="card stat-card">
        <div class="stat-icon" style="background:rgba(245,158,11,.15)"><Hourglass :size="24" /></div>
        <div class="stat-value" style="color:var(--status-pending)">{{ retryingCount }}</div>
        <div class="stat-label">Retrying</div>
      </div>
      <div class="card stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,.15)"><CheckCircle :size="24" /></div>
        <div class="stat-value" style="color:var(--status-approved)">{{ resolvedCount }}</div>
        <div class="stat-label">Resolved</div>
      </div>
    </div>

    <div class="card">
      <div v-if="store.loading" style="padding:64px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>
      <div v-else-if="store.jobs.length===0" class="empty-state">
        <div class="empty-icon"><PartyPopper :size="48" /></div>
        <div class="empty-title">No failed jobs</div>
        <div class="empty-desc">All workers are running smoothly.</div>
      </div>
      <div v-else class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>#</th><th>Job Class</th><th>Queue</th><th>Error</th><th>Attempts</th><th>Failed At</th><th>Status</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="job in store.jobs" :key="job.id">
              <td style="color:var(--text-muted);font-size:.8rem">#{{ job.id }}</td>
              <td>
                <div style="font-weight:600;font-size:.875rem;color:var(--text-primary)">{{ shortClass(job.job_class) }}</div>
                <div style="font-size:.7rem;color:var(--text-muted)">{{ job.job_class }}</div>
              </td>
              <td><code style="font-size:.75rem;background:var(--bg-glass);padding:2px 8px;border-radius:4px;color:var(--accent-cyan)">{{ job.queue }}</code></td>
              <td>
                <div style="font-size:.8rem;color:var(--status-rejected);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" :title="job.error">
                  {{ job.error }}
                </div>
              </td>
              <td>
                <div class="attempts-bar">
                  <div v-for="n in 5" :key="n" :class="['attempt-dot', n<=job.attempts?'filled':'']"/>
                </div>
                <div style="font-size:.7rem;color:var(--text-muted);margin-top:2px">{{ job.attempts }}/5</div>
              </td>
              <td style="font-size:.75rem;color:var(--text-muted)">{{ formatDate(job.failed_at) }}</td>
              <td>
                <span :class="['badge', statusBadge(job.status)]">
                  <span class="badge-dot"/>{{ job.status }}
                </span>
              </td>
              <td>
                <div style="display:flex;gap:8px">
                  <button class="btn btn-success btn-sm" @click="store.retryJob(job.id)" :disabled="job.status==='resolved'" style="display:flex;align-items:center;gap:4px">
                    <RefreshCcw :size="14" /> Retry
                  </button>
                  <button class="btn btn-danger btn-icon btn-sm" @click="store.deleteJob(job.id)"><Trash2 :size="16" /></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Payload inspector -->
    <div class="card" style="padding:24px;margin-top:24px">
      <h3 style="margin-bottom:16px">Queue Configuration Reference</h3>
      <div class="grid grid-2" style="gap:16px">
        <div v-for="q in queues" :key="q.name" class="queue-info-card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <code style="color:var(--accent-cyan);font-size:.875rem">{{ q.name }}</code>
            <span class="badge badge-progress" style="font-size:.65rem">{{ q.priority }}</span>
          </div>
          <div style="font-size:.8rem;color:var(--text-muted)">{{ q.desc }}</div>
          <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:4px">
            <span v-for="j in q.jobs" :key="j" class="tag" style="font-size:.7rem">{{ j }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { useJobStore } from '../../stores/jobs.js'
import { RefreshCw, AlertOctagon, Hourglass, CheckCircle, PartyPopper, RefreshCcw, Trash2 } from 'lucide-vue-next'

const store = useJobStore()
onMounted(() => store.fetchJobs())

const failedCount   = computed(() => store.jobs.filter(j=>j.status==='failed').length)
const retryingCount = computed(() => store.jobs.filter(j=>j.status==='retrying').length)
const resolvedCount = computed(() => store.jobs.filter(j=>j.status==='resolved').length)

function shortClass(cls) { return cls.replace('Job','').replace(/([A-Z])/g,' $1').trim() }
function formatDate(iso)  { return new Date(iso).toLocaleString() }
function statusBadge(s)   { return {failed:'badge-rejected', retrying:'badge-pending', resolved:'badge-approved'}[s]||'badge-draft' }

const queues = [
  { name:'orchestration', priority:'HIGH',   desc:'Evaluates step completion and advances pipelines.',   jobs:['EvaluateStepCompletion','AdvancePipeline'] },
  { name:'steps',         priority:'HIGH',   desc:'Records approvals and updates step instance status.', jobs:['RecordApproval','UpdateStepStatus'] },
  { name:'notifications', priority:'MEDIUM', desc:'Sends Firebase, FCM, and SMTP email notifications.',  jobs:['SendFirebase','SendEmail','SendFCM'] },
  { name:'compensations', priority:'MEDIUM', desc:'Saga-style rollback for critical failures.',           jobs:['RunCompensation','RollbackStep'] },
  { name:'low',           priority:'LOW',    desc:'Projection rebuilds and maintenance scans.',           jobs:['RebuildProjection','EscalateTimeout','DetectStuck'] },
]
</script>

<style scoped>
.attempts-bar { display:flex;gap:3px; }
.attempt-dot  { width:8px;height:8px;border-radius:2px;background:var(--border-default); }
.attempt-dot.filled { background:var(--status-rejected); }
.queue-info-card { background:var(--bg-glass);border:1px solid var(--border-subtle);border-radius:var(--radius-md);padding:14px; }
</style>
