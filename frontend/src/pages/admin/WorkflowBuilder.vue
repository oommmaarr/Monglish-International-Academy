<template>
  <div>
    <div class="page-header">
      <div>
        <h1>{{ isEdit ? 'Edit Workflow' : 'New Workflow' }}</h1>
        <p class="page-subtitle">Design a configurable approval pipeline</p>
      </div>
      <RouterLink to="/admin/workflows" class="btn btn-secondary">← Back</RouterLink>
    </div>

    <div class="grid grid-2" style="align-items:start">
      <!-- Left: Form -->
      <div style="display:flex;flex-direction:column;gap:20px">
        <div class="card" style="padding:24px;display:flex;flex-direction:column;gap:16px">
          <h3>Pipeline Info</h3>
          <div class="form-group">
            <label class="form-label">Workflow Name</label>
            <input v-model="form.name" class="form-input" placeholder="e.g. Purchase Request" required />
          </div>
          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea v-model="form.description" class="form-textarea" placeholder="Describe the purpose of this workflow…" rows="2"/>
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select v-model="form.status" class="form-select">
              <option value="active">Active</option>
              <option value="draft">Draft</option>
            </select>
          </div>
        </div>

        <!-- Steps builder -->
        <div class="card" style="padding:24px">
          <div class="flex items-center justify-between" style="margin-bottom:16px">
            <h3>Pipeline Steps</h3>
            <button class="btn btn-secondary btn-sm" @click="addStep">+ Add Step</button>
          </div>

          <div v-if="form.steps.length===0" class="empty-state" style="padding:24px">
            <div class="empty-icon">📋</div>
            <div class="empty-title" style="font-size:1rem">No steps yet</div>
            <div class="empty-desc">Add steps to define the approval flow.</div>
          </div>

          <div v-else style="display:flex;flex-direction:column;gap:12px">
            <div v-for="(step, i) in form.steps" :key="step.id" class="step-builder-card">
              <div class="step-number">{{ i+1 }}</div>
              <div style="flex:1;display:flex;flex-direction:column;gap:10px">
                <div style="display:flex;gap:10px">
                  <div class="form-group" style="flex:1">
                    <label class="form-label">Step Name</label>
                    <input v-model="step.name" class="form-input" placeholder="e.g. Manager Review" />
                  </div>
                  <div class="form-group" style="flex:1">
                    <label class="form-label">Role</label>
                    <select v-model="step.role_id" class="form-select">
                      <option v-for="r in roles.roles" :key="r.id" :value="r.id">{{ r.name }}</option>
                    </select>
                  </div>
                </div>
                <div style="display:flex;gap:10px">
                  <div class="form-group" style="flex:1">
                    <label class="form-label">Execution Type</label>
                    <select v-model="step.type" class="form-select">
                      <option value="sequential">Sequential</option>
                      <option value="parallel">Parallel</option>
                    </select>
                  </div>
                  <div class="form-group" style="flex:1">
                    <label class="form-label">Approval Mode</label>
                    <select v-model="step.approval_mode" class="form-select">
                      <option value="any">Any (first wins)</option>
                      <option value="all">All (everyone must)</option>
                    </select>
                  </div>
                  <div class="form-group" style="flex:1">
                    <label class="form-label">Group (parallel)</label>
                    <input v-model="step.group" class="form-input" placeholder="e.g. g1" :disabled="step.type!=='parallel'" />
                  </div>
                </div>
                <div class="form-group">
                  <label class="form-label">SLA (hours)</label>
                  <input v-model.number="step.sla_hours" type="number" class="form-input" min="1" style="max-width:120px"/>
                </div>
              </div>
              <button class="btn btn-danger btn-icon btn-sm" @click="removeStep(i)" style="align-self:flex-start">✕</button>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: Live Preview -->
      <div class="card" style="padding:24px;position:sticky;top:80px">
        <h3 style="margin-bottom:20px">Live Preview</h3>
        <div v-if="form.steps.length===0" style="color:var(--text-muted);text-align:center;padding:32px;font-size:.9rem">
          Add steps to see the pipeline preview
        </div>
        <div v-else class="pipeline-preview">
          <div v-for="(step, i) in form.steps" :key="step.id" class="preview-step">
            <div v-if="i>0" class="preview-connector">
              <div class="connector-line"/>
              <span class="connector-label">{{ step.group && form.steps[i-1].group===step.group ? '⇄ parallel' : '↓ sequential' }}</span>
              <div class="connector-line"/>
            </div>
            <div :class="['preview-node', step.type]">
              <div class="preview-node-header">
                <span class="preview-type-icon">{{ step.type==='parallel'?'⇄':'→' }}</span>
                <span style="font-weight:700;font-size:.9rem">{{ step.name || 'Unnamed Step' }}</span>
              </div>
              <div class="preview-node-meta">
                <span class="tag">{{ roles.roles.find(r=>r.id===step.role_id)?.name || 'No role' }}</span>
                <span class="badge" :class="step.approval_mode==='any'?'badge-progress':'badge-approved'" style="font-size:.65rem">
                  {{ step.approval_mode==='any'?'ANY':'ALL' }}
                </span>
                <span v-if="step.sla_hours" style="font-size:.7rem;color:var(--text-muted)">⏱ {{ step.sla_hours }}h SLA</span>
              </div>
            </div>
          </div>
        </div>

        <div style="margin-top:24px;border-top:1px solid var(--border-subtle);padding-top:20px;display:flex;gap:12px">
          <button class="btn btn-secondary" style="flex:1" @click="$router.push('/admin/workflows')">Cancel</button>
          <button class="btn btn-primary" style="flex:1" :disabled="saving" @click="handleSave">
            <span v-if="saving" class="spinner"/>{{ isEdit?'Save Changes':'Create Workflow' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useWorkflowStore } from '../../stores/workflows.js'
import { useRoleStore }     from '../../stores/roles.js'
import { useNotificationStore } from '../../stores/notifications.js'

const route  = useRoute()
const router = useRouter()
const store  = useWorkflowStore()
const roles  = useRoleStore()
const notif  = useNotificationStore()
const saving = ref(false)
const isEdit = computed(() => !!route.params.id)

const form = ref({ name:'', description:'', status:'active', steps:[] })

onMounted(async () => {
  await roles.fetchRoles()
  if (isEdit.value) {
    await store.fetchWorkflows()
    const wf = store.getById(route.params.id)
    if (wf) form.value = { ...wf, steps: wf.steps.map(s=>({...s})) }
  }
})

function addStep() {
  form.value.steps.push({ id:`s${Date.now()}`, name:'', role_id: roles.roles[0]?.id || null, type:'sequential', approval_mode:'any', group:null, sla_hours:24 })
}
function removeStep(i) { form.value.steps.splice(i, 1) }

async function handleSave() {
  if (!form.value.name) return notif.error('Workflow name is required.')
  saving.value = true
  if (isEdit.value) { await store.updateWorkflow(+route.params.id, form.value); notif.success('Workflow updated!') }
  else              { await store.createWorkflow(form.value);                    notif.success('Workflow created!') }
  saving.value = false
  router.push('/admin/workflows')
}
</script>

<style scoped>
.step-builder-card {
  display:flex; gap:12px; align-items:flex-start;
  padding:16px; background:var(--bg-glass); border:1px solid var(--border-subtle);
  border-radius:var(--radius-md);
}
.step-number {
  width:28px;height:28px;border-radius:50%;background:var(--accent-gradient);
  display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:700;
  color:#fff;flex-shrink:0;margin-top:26px;
}

.pipeline-preview { display:flex;flex-direction:column;align-items:stretch; }
.preview-connector { display:flex;align-items:center;gap:8px;margin:4px 0;padding:0 16px; }
.connector-line  { flex:1;height:1px;background:var(--border-default); }
.connector-label { font-size:.7rem;color:var(--text-muted);white-space:nowrap; }

.preview-node {
  border-radius:var(--radius-md); padding:14px 16px;
  border:1px solid var(--border-default);
}
.preview-node.sequential { background:rgba(79,142,247,.08); border-color:rgba(79,142,247,.3); }
.preview-node.parallel   { background:rgba(0,210,255,.08);  border-color:rgba(0,210,255,.3); }
.preview-node-header { display:flex;align-items:center;gap:8px;margin-bottom:8px; }
.preview-type-icon   { font-size:1rem; }
.preview-node-meta   { display:flex;align-items:center;gap:8px;flex-wrap:wrap; }
</style>
