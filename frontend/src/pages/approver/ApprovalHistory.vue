<template>
  <div>
    <div class="page-header">
      <div><h1>Approval History</h1><p class="page-subtitle">All your past approval decisions</p></div>
    </div>

    <!-- Filters -->
    <div class="card" style="padding:14px 20px;margin-bottom:24px;display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <div style="position:relative; width:100%; max-width:240px">
        <Search :size="16" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted)" />
        <input v-model="search" class="form-input" placeholder="Search requests…" style="padding-left:36px; width:100%" />
      </div>
      <select v-model="filterStatus" class="form-select" style="max-width:160px">
        <option value="">All decisions</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
      </select>
      <span style="margin-left:auto;font-size:.85rem;color:var(--text-muted)">{{ filtered.length }} actions</span>
    </div>

    <div v-if="store.loading" style="padding:80px;text-align:center"><div class="spinner spinner-lg" style="margin:auto"/></div>

    <div v-else-if="filtered.length===0" class="empty-state card" style="padding:64px">
      <div class="empty-icon"><ScrollText :size="32" /></div>
      <div class="empty-title">No history yet</div>
      <div class="empty-desc">Your approval decisions will appear here.</div>
    </div>

    <div v-else class="card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr><th>Step</th><th>Request</th><th>Employee</th><th>Decision</th><th>Comment</th><th>Date</th></tr>
          </thead>
          <tbody>
            <tr v-for="h in filtered" :key="h.id">
              <td>
                <div style="font-weight:600;color:var(--text-primary)">{{ h.name }}</div>
                <div style="font-size:.75rem;color:var(--text-muted)">Role: {{ h.role }}</div>
              </td>
              <td>
                <div style="font-weight:500">{{ h.request_title }}</div>
                <div style="font-size:.75rem;color:var(--text-muted)">Request #{{ h.request_id }}</div>
              </td>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <div class="avatar avatar-sm">{{ h.employee?.split(' ').map(n=>n[0]).join('') }}</div>
                  <span style="font-size:.875rem">{{ h.employee }}</span>
                </div>
              </td>
              <td>
                <span :class="['badge', h.status==='approved'?'badge-approved':'badge-rejected']">
                  <span class="badge-dot"/>{{ h.status }}
                </span>
              </td>
              <td style="max-width:180px">
                <span v-if="h.comment" style="font-size:.8rem;color:var(--text-secondary);font-style:italic">
                  "{{ h.comment }}"
                </span>
                <span v-else style="color:var(--text-muted);font-size:.8rem">—</span>
              </td>
              <td style="font-size:.8rem;color:var(--text-muted)">{{ formatDate(h.approved_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApprovalStore } from '../../stores/approvals.js'
import { Search, ScrollText } from 'lucide-vue-next'

const store        = useApprovalStore()
const search       = ref('')
const filterStatus = ref('')
onMounted(() => store.fetchHistory())

const filtered = computed(() => store.history.filter(h => {
  if (filterStatus.value && h.status !== filterStatus.value) return false
  if (search.value && !h.request_title?.toLowerCase().includes(search.value.toLowerCase()) &&
      !h.name?.toLowerCase().includes(search.value.toLowerCase())) return false
  return true
}))

function formatDate(iso) {
  if (!iso) return '—'
  return new Date(iso).toLocaleString()
}
</script>
