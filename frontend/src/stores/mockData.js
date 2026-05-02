// Mock data for all stores — swapped for real API when backend is ready
import { ref } from 'vue'

export const MOCK_USERS = ref([
  { id: 1, name: 'Ahmed Hassan',   email: 'ahmed@company.com',    role: 'admin',    status: 'active',   created_at: '2024-01-10' },
  { id: 2, name: 'Sara Mostafa',   email: 'sara@company.com',     role: 'employee', status: 'active',   created_at: '2024-02-05' },
  { id: 3, name: 'Mohamed Ali',    email: 'mohamed@company.com',  role: 'approver', status: 'active',   created_at: '2024-02-15' },
  { id: 4, name: 'Nour Ibrahim',   email: 'nour@company.com',     role: 'approver', status: 'active',   created_at: '2024-03-01' },
  { id: 5, name: 'Khalid Samir',   email: 'khalid@company.com',   role: 'employee', status: 'inactive', created_at: '2024-03-20' },
  { id: 6, name: 'Layla Fahmy',    email: 'layla@company.com',    role: 'approver', status: 'active',   created_at: '2024-04-01' },
])

export const MOCK_ROLES = ref([
  { id: 1, name: 'Manager',          slug: 'manager',   members: [3],    pipeline_refs: 2, created_at: '2024-01-01' },
  { id: 2, name: 'Finance Director', slug: 'finance',   members: [4],    pipeline_refs: 1, created_at: '2024-01-01' },
  { id: 3, name: 'CEO',              slug: 'ceo',       members: [6],    pipeline_refs: 1, created_at: '2024-01-01' },
  { id: 4, name: 'HR Manager',       slug: 'hr',        members: [3, 4], pipeline_refs: 0, created_at: '2024-02-01' },
  { id: 5, name: 'IT Director',      slug: 'it',        members: [],     pipeline_refs: 0, created_at: '2024-03-01' },
])

export const MOCK_WORKFLOWS = ref([
  {
    id: 1,
    name: 'Purchase Request',
    description: 'Standard purchase approval flow with finance review',
    status: 'active',
    created_at: '2024-01-15',
    steps: [
      { id: 's1', name: 'Manager Review',  role_id: 1, role: 'Manager',  order: 1, type: 'sequential', approval_mode: 'any', group: null,  sla_hours: 24 },
      { id: 's2', name: 'Finance Review',  role_id: 2, role: 'Finance Director', order: 2, type: 'parallel', approval_mode: 'all', group: 'g1', sla_hours: 48 },
      { id: 's3', name: 'Legal Review',    role_id: 4, role: 'HR Manager', order: 2, type: 'parallel', approval_mode: 'any', group: 'g1', sla_hours: 48 },
      { id: 's4', name: 'CEO Approval',    role_id: 3, role: 'CEO',     order: 3, type: 'sequential', approval_mode: 'any', group: null,  sla_hours: 72 },
    ]
  },
  {
    id: 2,
    name: 'Leave Request',
    description: 'Employee leave approval pipeline',
    status: 'active',
    created_at: '2024-02-01',
    steps: [
      { id: 's1', name: 'HR Approval',    role_id: 4, role: 'HR Manager', order: 1, type: 'sequential', approval_mode: 'any', group: null, sla_hours: 24 },
      { id: 's2', name: 'Manager Approval', role_id: 1, role: 'Manager', order: 2, type: 'sequential', approval_mode: 'any', group: null, sla_hours: 24 },
    ]
  },
  {
    id: 3,
    name: 'IT Asset Request',
    description: 'IT equipment procurement workflow',
    status: 'draft',
    created_at: '2024-04-10',
    steps: [
      { id: 's1', name: 'IT Review',       role_id: 5, role: 'IT Director', order: 1, type: 'sequential', approval_mode: 'any', group: null, sla_hours: 12 },
      { id: 's2', name: 'Finance Sign-off', role_id: 2, role: 'Finance Director', order: 2, type: 'sequential', approval_mode: 'all', group: null, sla_hours: 48 },
    ]
  },
])

export const MOCK_REQUESTS = ref([
  {
    id: 1,
    title: 'Purchase 10 Laptops',
    workflow_id: 1,
    workflow_name: 'Purchase Request',
    employee_id: 2,
    employee_name: 'Sara Mostafa',
    status: 'in_progress',
    current_step: 2,
    total_steps: 4,
    created_at: '2025-04-25T10:00:00Z',
    updated_at: '2025-04-26T14:30:00Z',
    payload: { item: 'Laptop Dell XPS 15', quantity: 10, budget: 85000, justification: 'Dev team expansion' },
    steps: [
      { id: 'si1', step_id: 's1', name: 'Manager Review',  role: 'Manager',  status: 'approved', approval_mode: 'any', approved_by: 'Mohamed Ali', approved_at: '2025-04-26T09:00:00Z', group: null },
      { id: 'si2', step_id: 's2', name: 'Finance Review',  role: 'Finance Director', status: 'pending', approval_mode: 'all', approved_by: null, approved_at: null, group: 'g1' },
      { id: 'si3', step_id: 's3', name: 'Legal Review',    role: 'HR Manager', status: 'pending', approval_mode: 'any', approved_by: null, approved_at: null, group: 'g1' },
      { id: 'si4', step_id: 's4', name: 'CEO Approval',    role: 'CEO',     status: 'waiting', approval_mode: 'any', approved_by: null, approved_at: null, group: null },
    ]
  },
  {
    id: 2,
    title: 'Annual Leave - 10 Days',
    workflow_id: 2,
    workflow_name: 'Leave Request',
    employee_id: 2,
    employee_name: 'Sara Mostafa',
    status: 'approved',
    current_step: 2,
    total_steps: 2,
    created_at: '2025-04-20T08:00:00Z',
    updated_at: '2025-04-22T16:00:00Z',
    payload: { leave_type: 'Annual', days: 10, from: '2025-05-01', to: '2025-05-10', reason: 'Family vacation' },
    steps: [
      { id: 'si1', step_id: 's1', name: 'HR Approval',     role: 'HR Manager', status: 'approved', approval_mode: 'any', approved_by: 'Mohamed Ali', approved_at: '2025-04-21T10:00:00Z', group: null },
      { id: 'si2', step_id: 's2', name: 'Manager Approval', role: 'Manager',   status: 'approved', approval_mode: 'any', approved_by: 'Nour Ibrahim', approved_at: '2025-04-22T15:00:00Z', group: null },
    ]
  },
  {
    id: 3,
    title: 'MacBook Pro for Designer',
    workflow_id: 1,
    workflow_name: 'Purchase Request',
    employee_id: 5,
    employee_name: 'Khalid Samir',
    status: 'rejected',
    current_step: 1,
    total_steps: 4,
    created_at: '2025-04-18T11:00:00Z',
    updated_at: '2025-04-19T09:00:00Z',
    payload: { item: 'MacBook Pro M3', quantity: 1, budget: 18000, justification: 'Design work' },
    steps: [
      { id: 'si1', step_id: 's1', name: 'Manager Review',  role: 'Manager', status: 'rejected', approval_mode: 'any', approved_by: 'Mohamed Ali', approved_at: '2025-04-19T09:00:00Z', group: null, comment: 'Budget exceeded quarterly limit.' },
      { id: 'si2', step_id: 's2', name: 'Finance Review',  role: 'Finance Director', status: 'skipped', approval_mode: 'all', approved_by: null, approved_at: null, group: 'g1' },
      { id: 'si3', step_id: 's3', name: 'Legal Review',    role: 'HR Manager', status: 'skipped', approval_mode: 'any', approved_by: null, approved_at: null, group: 'g1' },
      { id: 'si4', step_id: 's4', name: 'CEO Approval',    role: 'CEO',     status: 'skipped', approval_mode: 'any', approved_by: null, approved_at: null, group: null },
    ]
  },
  {
    id: 4,
    title: 'Conference Room Chairs x20',
    workflow_id: 1,
    workflow_name: 'Purchase Request',
    employee_id: 2,
    employee_name: 'Sara Mostafa',
    status: 'in_progress',
    current_step: 1,
    total_steps: 4,
    created_at: '2025-04-28T09:00:00Z',
    updated_at: '2025-04-28T09:00:00Z',
    payload: { item: 'Ergonomic Chair', quantity: 20, budget: 30000, justification: 'Office refurbishment' },
    steps: [
      { id: 'si1', step_id: 's1', name: 'Manager Review', role: 'Manager', status: 'pending', approval_mode: 'any', approved_by: null, approved_at: null, group: null },
      { id: 'si2', step_id: 's2', name: 'Finance Review', role: 'Finance Director', status: 'waiting', approval_mode: 'all', approved_by: null, approved_at: null, group: 'g1' },
      { id: 'si3', step_id: 's3', name: 'Legal Review',   role: 'HR Manager', status: 'waiting', approval_mode: 'any', approved_by: null, approved_at: null, group: 'g1' },
      { id: 'si4', step_id: 's4', name: 'CEO Approval',   role: 'CEO',     status: 'waiting', approval_mode: 'any', approved_by: null, approved_at: null, group: null },
    ]
  },
])

export const MOCK_PENDING_APPROVALS = ref([
  { id: 'pa1', request_id: 1, request_title: 'Purchase 10 Laptops',      step_id: 'si2', step_name: 'Finance Review',  role: 'Finance Director', employee: 'Sara Mostafa',  created_at: '2025-04-26T14:30:00Z', sla_hours: 48, payload: { item: 'Laptop Dell XPS 15', quantity: 10, budget: 85000 } },
  { id: 'pa2', request_id: 4, request_title: 'Conference Room Chairs x20', step_id: 'si1', step_name: 'Manager Review', role: 'Manager',          employee: 'Sara Mostafa', created_at: '2025-04-28T09:00:00Z', sla_hours: 24, payload: { item: 'Ergonomic Chair', quantity: 20, budget: 30000 } },
])

export const MOCK_DEAD_LETTER_JOBS = ref([
  { id: 1, job_class: 'SendFirebaseNotificationJob', queue: 'notifications', payload: { request_id: 3, event: 'step.rejected' }, failed_at: '2025-04-19T09:05:00Z', error: 'Firebase quota exceeded', attempts: 3, status: 'failed' },
  { id: 2, job_class: 'SendEmailNotificationJob',    queue: 'notifications', payload: { user_id: 2, template: 'approval_needed' }, failed_at: '2025-04-20T11:00:00Z', error: 'SMTP connection timeout', attempts: 5, status: 'failed' },
  { id: 3, job_class: 'EvaluateStepCompletionJob',   queue: 'orchestration', payload: { step_instance_id: 'si3', request_id: 1 }, failed_at: '2025-04-27T08:00:00Z', error: 'Deadlock detected on step_instances', attempts: 3, status: 'retrying' },
])

export const MOCK_AUDIT_LOG = ref([
  { id: 1, action: 'request.created',   actor: 'Sara Mostafa',   resource: 'Request #1', timestamp: '2025-04-25T10:00:00Z', meta: {} },
  { id: 2, action: 'step.approved',     actor: 'Mohamed Ali',    resource: 'Step: Manager Review', timestamp: '2025-04-26T09:00:00Z', meta: { comment: 'Looks good.' } },
  { id: 3, action: 'notification.sent', actor: 'System',         resource: 'Notification to Nour Ibrahim', timestamp: '2025-04-26T09:01:00Z', meta: {} },
  { id: 4, action: 'step.rejected',     actor: 'Mohamed Ali',    resource: 'Step: Manager Review (Req #3)', timestamp: '2025-04-19T09:00:00Z', meta: { reason: 'Budget exceeded' } },
  { id: 5, action: 'job.failed',        actor: 'System',         resource: 'SendFirebaseNotificationJob', timestamp: '2025-04-19T09:05:00Z', meta: { attempts: 3 } },
])

// Real-time is now handled via Firebase Realtime Database in requests.js store
