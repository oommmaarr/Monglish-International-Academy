<template>
  <div>
    <div class="page-header">
      <div><h1>User Management</h1><p class="page-subtitle">Create, activate, and manage user accounts</p></div>
      <button class="btn btn-primary" @click="showCreate=true">+ Add User</button>
    </div>

    <!-- Filters -->
    <div class="card" style="padding:16px 24px;margin-bottom:24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      <div style="position:relative; width:100%; max-width:260px">
        <Search :size="16" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted)" />
        <input v-model="search" class="form-input" placeholder="Search users…" style="padding-left:36px; width:100%" />
      </div>
      <select v-model="filterRole" class="form-select" style="max-width:160px">
        <option value="">All roles</option>
        <option value="admin">Admin</option>
        <option value="employee">Employee</option>
        <option value="approver">Approver</option>
      </select>
      <select v-model="filterStatus" class="form-select" style="max-width:160px">
        <option value="">All statuses</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
      </select>
      <span style="margin-left:auto;color:var(--text-muted);font-size:.85rem">{{ filtered.length }} users</span>
    </div>

    <!-- Table -->
    <div class="card">
      <div v-if="store.loading" style="padding:48px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>
      <div v-else-if="filtered.length===0" class="empty-state">
        <div class="empty-icon"><Users :size="48" /></div>
        <div class="empty-title">No users found</div>
        <div class="empty-desc">Try adjusting your filters.</div>
      </div>
      <div v-else class="table-wrapper">
        <table class="table">
          <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
          <tbody>
            <tr v-for="u in filtered" :key="u.id">
              <td>
                <div style="display:flex;align-items:center;gap:10px">
                  <div class="avatar avatar-sm">{{ initials(u.name) }}</div>
                  <div>
                    <div style="font-weight:600;color:var(--text-primary);font-size:.875rem">{{ u.name }}</div>
                    <div style="font-size:.75rem;color:var(--text-muted)">{{ u.email }}</div>
                  </div>
                </div>
              </td>
              <td><span class="tag" style="text-transform:capitalize">{{ u.role }}</span></td>
              <td><span :class="['badge', u.status==='active'?'badge-approved':u.status==='deleted'?'badge-rejected':'badge-draft']">
                <span class="badge-dot"/>{{ u.status }}</span></td>
              <td style="font-size:.8rem;color:var(--text-muted)">{{ u.created_at }}</td>
              <td>
                <div style="display:flex;gap:8px">
                  <button class="btn btn-ghost btn-icon btn-sm" title="Toggle status" @click="store.toggleStatus(u.id)">
                    <Lock v-if="u.status==='active'" :size="16" />
                    <Unlock v-else :size="16" />
                  </button>
                  <button class="btn btn-danger btn-icon btn-sm" title="Delete (soft)" @click="store.deleteUser(u.id)">
                    <Trash2 :size="16" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Create User Modal -->
    <Teleport to="body">
      <div v-if="showCreate" class="modal-backdrop" @click.self="showCreate=false">
        <div class="modal">
          <div class="modal-header">
            <h3>Create New User</h3>
            <button class="btn btn-ghost btn-icon btn-sm" @click="showCreate=false"><X :size="16" /></button>
          </div>
          <div class="modal-body">
            <form @submit.prevent="handleCreate" style="display:flex;flex-direction:column;gap:16px">
              <div class="form-group">
                <label class="form-label">Full Name</label>
                <input v-model="form.name" class="form-input" placeholder="John Doe" required />
              </div>
              <div class="form-group">
                <label class="form-label">Email</label>
                <input v-model="form.email" type="email" class="form-input" placeholder="john@company.com" required />
              </div>
              <div class="form-group">
                <label class="form-label">Role</label>
                <select v-model="form.role" class="form-select">
                  <option value="employee">Employee</option>
                  <option value="approver">Approver</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Status</label>
                <select v-model="form.status" class="form-select">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
              </div>
              <div class="modal-footer" style="padding:0;border:none;margin-top:8px">
                <button type="button" class="btn btn-secondary" @click="showCreate=false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="creating">
                  <span v-if="creating" class="spinner"/>Create User
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useUserStore } from '../../stores/users.js'
import { Search, Lock, Unlock, Trash2, Users, X } from 'lucide-vue-next'

const store  = useUserStore()
const search = ref('')
const filterRole   = ref('')
const filterStatus = ref('')
const showCreate   = ref(false)
const creating     = ref(false)
const form = ref({ name:'', email:'', role:'employee', status:'active' })

onMounted(() => store.fetchUsers())

const filtered = computed(() => store.users.filter(u => {
  if (u.status === 'deleted') return false
  if (search.value && !u.name.toLowerCase().includes(search.value.toLowerCase()) && !u.email.toLowerCase().includes(search.value.toLowerCase())) return false
  if (filterRole.value   && u.role   !== filterRole.value)   return false
  if (filterStatus.value && u.status !== filterStatus.value) return false
  return true
}))

function initials(name) { return name.split(' ').map(n=>n[0]).join('').toUpperCase().slice(0,2) }

async function handleCreate() {
  creating.value = true
  await store.createUser({ ...form.value })
  form.value = { name:'', email:'', role:'employee', status:'active' }
  showCreate.value = false
  creating.value   = false
}
</script>
