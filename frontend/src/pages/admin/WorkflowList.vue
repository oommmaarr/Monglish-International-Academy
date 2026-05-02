<template>
  <div>
    <div class="page-header">
      <div><h1>Workflows</h1><p class="page-subtitle">Define and manage approval pipeline templates</p></div>
      <RouterLink to="/admin/workflows/create" class="btn btn-primary">+ New Workflow</RouterLink>
    </div>

    <div v-if="store.loading" style="padding:80px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>

    <div v-else class="grid grid-2">
      <div v-for="wf in store.workflows" :key="wf.id" class="card card-interactive" style="padding:24px">
        <div class="flex items-center justify-between" style="margin-bottom:16px">
          <div>
            <h3 style="margin-bottom:4px">{{ wf.name }}</h3>
            <p style="font-size:.8rem;margin:0">{{ wf.description }}</p>
          </div>
          <span :class="['badge', wf.status==='active'?'badge-approved':'badge-draft']">{{ wf.status }}</span>
        </div>

        <!-- Steps preview -->
        <div class="steps-preview">
          <div v-for="(step, i) in wf.steps" :key="step.id" class="step-chip-row">
            <div v-if="i>0 && step.group && wf.steps[i-1].group===step.group" class="parallel-join"><ArrowLeftRight :size="14" /></div>
            <div v-else-if="i>0" class="step-arrow"><ArrowDown :size="14" /></div>
            <div :class="['step-chip', step.type==='parallel'?'parallel':'sequential']">
              <span class="step-chip-icon" style="display:flex;align-items:center">
                <ArrowLeftRight v-if="step.type==='parallel'" :size="14" />
                <ArrowRight v-else :size="14" />
              </span>
              <span>{{ step.name }}</span>
              <span class="step-chip-mode">{{ step.approval_mode }}</span>
            </div>
          </div>
        </div>

        <div class="flex gap-2" style="margin-top:16px;border-top:1px solid var(--border-subtle);padding-top:16px">
          <span style="font-size:.8rem;color:var(--text-muted);flex:1">{{ wf.steps.length }} steps · Created {{ wf.created_at }}</span>
          <RouterLink :to="`/admin/workflows/${wf.id}`" class="btn btn-secondary btn-sm" style="display:flex;align-items:center;gap:4px">
            <Edit :size="14" /> Edit
          </RouterLink>
          <button class="btn btn-sm" @click="toggleStatus(wf)"
            :style="wf.status==='active'?'background:rgba(239,68,68,.1);color:var(--status-rejected);border-color:rgba(239,68,68,.3)':'background:rgba(16,185,129,.1);color:var(--status-approved);border-color:rgba(16,185,129,.3)'">
            {{ wf.status==='active'?'Deactivate':'Activate' }}
          </button>
        </div>
      </div>
    </div>

    <div v-if="!store.loading && store.workflows.length===0" class="empty-state">
      <div class="empty-icon"><Workflow :size="48" /></div>
      <div class="empty-title">No workflows yet</div>
      <div class="empty-desc">Create your first approval pipeline to get started.</div>
      <RouterLink to="/admin/workflows/create" class="btn btn-primary" style="margin-top:8px">Create Workflow</RouterLink>
    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useWorkflowStore } from '../../stores/workflows.js'
import { useNotificationStore } from '../../stores/notifications.js'
import { ArrowLeftRight, ArrowDown, ArrowRight, Edit, Workflow } from 'lucide-vue-next'

const store = useWorkflowStore()
const notif = useNotificationStore()
onMounted(() => store.fetchWorkflows())

async function toggleStatus(wf) {
  const newStatus = wf.status === 'active' ? 'draft' : 'active'
  await store.updateWorkflow(wf.id, { status: newStatus })
  notif.success(`Workflow ${newStatus === 'active' ? 'activated' : 'deactivated'}.`)
}
</script>

<style scoped>
.steps-preview { display:flex; flex-direction:column; gap:4px; }
.step-chip-row { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
.step-arrow    { color:var(--text-muted); font-size:.9rem; padding-left:12px; }
.parallel-join { color:var(--accent-cyan); font-size:.9rem; padding-left:12px; }
.step-chip {
  display:inline-flex; align-items:center; gap:8px;
  padding:6px 12px; border-radius:var(--radius-md);
  font-size:.8rem; font-weight:600;
}
.step-chip.sequential { background:rgba(79,142,247,.1); border:1px solid rgba(79,142,247,.25); color:var(--accent-primary); }
.step-chip.parallel   { background:rgba(0,210,255,.1);  border:1px solid rgba(0,210,255,.25);  color:var(--accent-cyan); }
.step-chip-icon { font-size:.9rem; }
.step-chip-mode {
  font-size:.65rem; font-weight:700; text-transform:uppercase;
  background:var(--bg-glass); padding:1px 6px; border-radius:var(--radius-full);
  color:var(--text-muted);
}
</style>
