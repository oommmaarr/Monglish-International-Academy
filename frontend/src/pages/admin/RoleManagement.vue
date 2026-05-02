<template>
  <div>
    <div class="page-header">
      <div><h1>Role Management</h1><p class="page-subtitle">Define dynamic roles for approval pipelines</p></div>
      <button class="btn btn-primary" @click="showCreate=true">+ New Role</button>
    </div>

    <div class="grid grid-3" style="margin-bottom:32px">
      <div class="card stat-card">
        <div class="stat-icon"><Shield :size="24" /></div>
        <div class="stat-value gradient-text">{{ store.roles.length }}</div>
        <div class="stat-label">Total Roles</div>
      </div>
      <div class="card stat-card">
        <div class="stat-icon"><Users :size="24" /></div>
        <div class="stat-value gradient-text">{{ totalMembers }}</div>
        <div class="stat-label">Total Members</div>
      </div>
      <div class="card stat-card">
        <div class="stat-icon"><Workflow :size="24" /></div>
        <div class="stat-value gradient-text">{{ totalRefs }}</div>
        <div class="stat-label">Pipeline References</div>
      </div>
    </div>

    <div class="card">
      <div v-if="store.loading" style="padding:48px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>
      <div v-else class="table-wrapper">
        <table class="table">
          <thead><tr><th>Role</th><th>Slug</th><th>Members</th><th>Pipeline Refs</th><th>Created</th><th>Actions</th></tr></thead>
          <tbody>
            <tr v-for="r in store.roles" :key="r.id">
              <td>
                <div style="font-weight:700;color:var(--text-primary)">{{ r.name }}</div>
              </td>
              <td><code style="font-size:.8rem;background:var(--bg-glass);padding:2px 8px;border-radius:4px;color:var(--accent-cyan)">{{ r.slug }}</code></td>
              <td>
                <div style="display:flex;align-items:center;gap:4px">
                  <div v-for="m in r.members.slice(0,3)" :key="m" class="avatar avatar-sm" :title="`User #${m}`">U{{ m }}</div>
                  <span v-if="r.members.length>3" style="font-size:.75rem;color:var(--text-muted)">+{{ r.members.length-3 }}</span>
                  <span v-if="r.members.length===0" style="font-size:.8rem;color:var(--text-muted)">No members</span>
                </div>
              </td>
              <td>
                <span v-if="r.pipeline_refs>0" class="badge badge-progress">{{ r.pipeline_refs }} pipeline(s)</span>
                <span v-else style="color:var(--text-muted);font-size:.8rem">—</span>
              </td>
              <td style="font-size:.8rem;color:var(--text-muted)">{{ r.created_at }}</td>
              <td>
                <div style="display:flex;gap:8px">
                  <button class="btn btn-secondary btn-sm" style="display:flex;align-items:center;gap:4px" @click="startEdit(r)">
                    <Edit :size="14" /> Edit
                  </button>
                  <button
                    class="btn btn-danger btn-sm btn-icon"
                    :disabled="r.pipeline_refs>0"
                    :title="r.pipeline_refs>0?'Cannot delete: used in pipeline':'Delete role'"
                    @click="handleDelete(r.id)"
                  ><Trash2 :size="16" /></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <Teleport to="body">
      <div v-if="showCreate||editTarget" class="modal-backdrop" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h3>{{ editTarget ? 'Edit Role' : 'Create New Role' }}</h3>
            <button class="btn btn-ghost btn-icon btn-sm" @click="closeModal"><X :size="16" /></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="handleSave" style="display:flex;flex-direction:column;gap:16px">
              <div class="form-group">
                <label class="form-label">Role Name</label>
                <input v-model="form.name" class="form-input" placeholder="e.g. Finance Director" required />
              </div>
              <div class="form-group">
                <label class="form-label">Slug (identifier)</label>
                <input v-model="form.slug" class="form-input" placeholder="e.g. finance_director" required />
              </div>
              <div class="modal-footer" style="padding:0;border:none;margin-top:8px">
                <button type="button" class="btn btn-secondary" @click="closeModal">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="saving">
                  <span v-if="saving" class="spinner"/>{{ editTarget?'Save':'Create' }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Delete error toast handled by store -->
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoleStore } from '../../stores/roles.js'
import { useNotificationStore } from '../../stores/notifications.js'
import { Shield, Users, Workflow, Edit, Trash2, X } from 'lucide-vue-next'

const store  = useRoleStore()
const notif  = useNotificationStore()
const showCreate = ref(false)
const editTarget = ref(null)
const saving     = ref(false)
const form = ref({ name:'', slug:'' })

onMounted(() => store.fetchRoles())

const totalMembers = computed(() => store.roles.reduce((s,r)=>s+r.members.length, 0))
const totalRefs    = computed(() => store.roles.reduce((s,r)=>s+r.pipeline_refs, 0))

function startEdit(r)  { editTarget.value = r; form.value = { name:r.name, slug:r.slug }; showCreate.value = false }
function closeModal()  { showCreate.value = false; editTarget.value = null; form.value = { name:'', slug:'' } }

async function handleSave() {
  saving.value = true
  if (editTarget.value) {
    await store.updateRole(editTarget.value.id, form.value)
    notif.success('Role updated!')
  } else {
    await store.createRole({ ...form.value, members: [] })
    notif.success('Role created!')
  }
  closeModal()
  saving.value = false
}

async function handleDelete(id) {
  try { await store.deleteRole(id) } catch(e) { notif.error(e.message) }
}
</script>
