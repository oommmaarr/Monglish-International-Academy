<template>
  <div style="max-width:760px">
    <div class="page-header">
      <div><h1>New Request</h1><p class="page-subtitle">Submit a request through an approval pipeline</p></div>
      <RouterLink to="/employee/requests" class="btn btn-secondary"><ArrowLeft :size="16" /> Back</RouterLink>
    </div>

    <form @submit.prevent="handleSubmit">
      <div class="card" style="padding:28px;display:flex;flex-direction:column;gap:20px">
        <div class="form-group">
          <label class="form-label">Request Title</label>
          <input v-model="form.title" class="form-input" placeholder="e.g. Purchase 5 Laptops" required />
        </div>

        <div class="form-group">
          <label class="form-label">Workflow Type</label>
          <select v-model="form.workflow_id" class="form-select" required>
            <option value="">— Select a pipeline —</option>
            <option v-for="wf in activeWorkflows" :key="wf.id" :value="wf.id">{{ wf.name }}</option>
          </select>
          <div v-if="selectedWorkflow" class="workflow-preview">
            <div class="section-title" style="margin-bottom:8px">Pipeline Steps</div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <div v-for="(step, i) in selectedWorkflow.steps" :key="step.id" style="display:flex;align-items:center;gap:6px">
                <div class="preview-step-pill" :class="step.type">
                  {{ step.name }} <span style="opacity:.6;font-size:.65rem">{{ step.approval_mode }}</span>
                </div>
                <span v-if="i < selectedWorkflow.steps.length-1" style="color:var(--text-muted)">
                  {{ step.group && selectedWorkflow.steps[i+1]?.group===step.group ? '⇄' : '→' }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- JSON Payload -->
        <div class="form-group">
          <label class="form-label">Request Payload (JSON)</label>
          <div class="json-editor-wrap">
            <textarea
              v-model="payloadStr"
              class="form-textarea code-block"
              rows="8"
              placeholder='{"item": "Laptop", "quantity": 5, "budget": 45000}'
              spellcheck="false"
              @input="validateJson"
            />
          </div>
          <p v-if="jsonError" class="form-error">{{ jsonError }}</p>
          <p v-else style="font-size:.75rem;color:var(--text-muted)">Enter a valid JSON object describing your request details.</p>
        </div>

        <div v-if="jsonError===null && payloadStr" class="payload-preview card" style="padding:16px">
          <div class="section-title">Payload Preview</div>
          <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px">
            <div v-for="(val, key) in parsedPayload" :key="key" class="payload-field">
              <span style="color:var(--text-muted);font-size:.75rem">{{ key }}</span>
              <span style="color:var(--text-primary);font-weight:600;font-size:.875rem">{{ val }}</span>
            </div>
          </div>
        </div>

        <div style="display:flex;gap:12px;justify-content:flex-end;padding-top:8px;border-top:1px solid var(--border-subtle)">
          <RouterLink to="/employee/requests" class="btn btn-secondary">Cancel</RouterLink>
          <button type="submit" class="btn btn-primary btn-lg" style="display:flex;align-items:center;gap:8px" :disabled="submitting||!!jsonError">
            <span v-if="submitting" class="spinner"/>
            <Send v-else :size="18" />
            {{ submitting ? 'Submitting…' : 'Submit Request' }}
          </button>
        </div>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { Send, ArrowLeft } from 'lucide-vue-next'
import { useWorkflowStore } from '../../stores/workflows.js'
import { useRequestStore }  from '../../stores/requests.js'
import { useAuthStore }     from '../../stores/auth.js'

const router    = useRouter()
const wfStore   = useWorkflowStore()
const reqStore  = useRequestStore()
const auth      = useAuthStore()
const submitting = ref(false)
const jsonError  = ref(undefined)
const payloadStr = ref('{\n  "item": "",\n  "quantity": 1,\n  "budget": 0,\n  "justification": ""\n}')

const form = ref({ title:'', workflow_id:'' })

onMounted(() => wfStore.fetchWorkflows())

const activeWorkflows  = computed(() => wfStore.workflows.filter(w=>w.status==='active'))
const selectedWorkflow = computed(() => form.value.workflow_id ? wfStore.workflows.find(w => w.id === form.value.workflow_id) : null)
const parsedPayload    = computed(() => { try { return JSON.parse(payloadStr.value) } catch { return {} } })

function validateJson() {
  try { JSON.parse(payloadStr.value); jsonError.value = null }
  catch(e) { jsonError.value = 'Invalid JSON: ' + e.message }
}

async function handleSubmit() {
  validateJson()
  if (jsonError.value) return
  submitting.value = true
  try {
    const req = await reqStore.createRequest({
      title: form.value.title,
      workflow_id: Number(form.value.workflow_id),
      payload: parsedPayload.value,
    })
    router.push(`/employee/requests/${req.id}`)
  } catch (e) {
    alert(e.response?.data?.message || 'Failed to submit request.')
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.workflow-preview { margin-top:12px;padding:14px;background:var(--bg-glass);border:1px solid var(--border-subtle);border-radius:var(--radius-md); }
.preview-step-pill { padding:4px 10px;border-radius:var(--radius-full);font-size:.75rem;font-weight:600; }
.preview-step-pill.sequential { background:rgba(79,142,247,.15);color:var(--accent-primary);border:1px solid rgba(79,142,247,.3); }
.preview-step-pill.parallel   { background:rgba(0,210,255,.15); color:var(--accent-cyan); border:1px solid rgba(0,210,255,.3);  }
.json-editor-wrap { border-radius:var(--radius-md);overflow:hidden; }
.payload-preview  { background:var(--bg-glass); }
.payload-field    { display:flex;flex-direction:column;gap:2px;background:var(--bg-elevated);padding:8px 12px;border-radius:var(--radius-md);min-width:100px; }
</style>
