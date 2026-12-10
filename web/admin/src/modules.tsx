import { api } from './api'
import { ACTIVITY_TYPES, when } from './components/ActivityTimeline'
import type { CrudConfig, CrudField, Row } from './components/CrudPage'

/** "faqs.view" -> row "faqs", column "view". */
export function permissionOption(name: string) {
  const [group = name, ...action] = name.split('.')

  return { value: name, label: action.join('.') || name, group }
}

type Named = { id: number; name: string }
const idName = (item: Named) => ({ value: item.id, label: item.name })
const tagIds = (r: Row) => (Array.isArray(r.tags) ? (r.tags as Named[]).map((t) => String(t.id)) : [])
const tagNames = (r: Row) => (Array.isArray(r.tags) ? (r.tags as Named[]).map((t) => t.name).join(', ') : '')
const tagsField: CrudField = { name: 'tags', label: 'Tags', type: 'checkgroup', fromRow: tagIds, optionsFrom: { endpoint: '/v1/tags?per_page=100', map: idName } }
/** Who owns the record; the API limits the choice for users without view_all. */
const ownerField: CrudField = { name: 'owner_id', label: 'Owner', type: 'select', optionsFrom: { endpoint: '/v1/owners', map: idName } }
const companyField: CrudField = { name: 'company_id', label: 'Company', type: 'select', optionsFrom: { endpoint: '/v1/companies?per_page=100', map: idName } }
const ownerColumn = { key: 'owner_name', header: 'Owner' }
const tagsColumn = { key: 'tags', header: 'Tags', render: tagNames }
const LEAD_STATUSES = ['new', 'contacted', 'qualified', 'unqualified']
const asOptions = (values: string[]) => values.map((value) => ({ value, label: value }))

/**
 * Admin modules are data. Each entry becomes a route (`path`, gated by `${key}.view`) and a CrudPage.
 * Sidebar entries come from the API (/me/menus), so a module also needs its menu row seeded.
 */
export const modules: CrudConfig[] = [
  {
    key: 'users',
    path: '/users',
    title: 'Users',
    noun: 'User',
    endpoint: '/v1/users',
    search: true,
    filters: [{ name: 'status', label: 'Status', options: [{ value: 'active', label: 'Active' }, { value: 'suspended', label: 'Suspended' }] }],
    csv: { export: true, import: ['name', 'email', 'password'] },
    attachments: 'user',
    labels: (r) => ({ code: `USER:${r.id}`, title: String(r.name), lines: [String(r.email)] }),
    rowLabel: (r) => String(r.email),
    // The API refuses to edit or delete a superadmin; the buttons are simply not offered.
    rowCanEdit: (r) => !r.is_superadmin,
    rowCanDelete: (r) => !r.is_superadmin,
    rowActions: [
      {
        label: 'Suspend',
        icon: 'x',
        permission: 'users.update',
        show: (r) => !r.is_superadmin && r.status === 'active',
        confirm: (r) => `Suspend ${String(r.email)}? They are signed out everywhere and cannot sign in until reactivated.`,
        run: (r) => api.request('PATCH', `/v1/users/${r.id}/status`, { body: { status: 'suspended' } }),
        done: 'User suspended',
      },
      {
        label: 'Reactivate',
        icon: 'check',
        permission: 'users.update',
        show: (r) => r.status === 'suspended',
        run: (r) => api.request('PATCH', `/v1/users/${r.id}/status`, { body: { status: 'active' } }),
        done: 'User reactivated',
      },
      {
        label: 'Sign out everywhere',
        icon: 'log-out',
        permission: 'users.update',
        confirm: (r) => `Sign ${String(r.email)} out of every device?`,
        run: (r) => api.request('DELETE', `/v1/users/${r.id}/sessions`),
        done: 'Signed out everywhere',
      },
    ],
    columns: [
      { key: 'name', header: 'Name', sortable: true },
      { key: 'email', header: 'Email', sortable: true },
      { key: 'status', header: 'Status', render: (r) => (r.is_superadmin ? 'superadmin' : String(r.status)) },
      { key: 'roles', header: 'Roles', render: (r) => (Array.isArray(r.roles) ? r.roles.join(', ') : '') },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'email', label: 'Email', required: true },
      { name: 'password', label: 'Password', type: 'password', hint: 'At least 12 characters. When editing, leave blank to keep the current one.' },
      { name: 'roles', label: 'Roles', type: 'checkgroup', optionsFrom: { endpoint: '/v1/roles', map: (role: { name: string }) => ({ value: role.name, label: role.name }) } },
    ],
  },
  {
    // The matrix: one row per module, one column per action, built from /v1/permissions ("faqs.view" -> row faqs, column view).
    key: 'roles',
    path: '/roles',
    title: 'Roles',
    noun: 'Role',
    endpoint: '/v1/roles',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'permissions', header: 'Permissions', render: (r) => (Array.isArray(r.permissions) ? r.permissions.length : 0) },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true, hint: 'Lowercase letters, numbers, dashes and underscores.' },
      { name: 'permissions', label: 'Permissions', type: 'checkgroup', optionsFrom: { endpoint: '/v1/permissions', map: permissionOption } },
    ],
  },
  {
    // The tree, depth-first; drag reorders within the same parent. Seeded rows keep their path and permission and cannot be deleted;
    // custom rows (added here) can change both and be deleted.
    key: 'menus',
    path: '/menus',
    title: 'Menus',
    noun: 'Menu entry',
    endpoint: '/v1/menus',
    rowCanDelete: (r) => r.custom === true,
    reorder: { endpoint: '/v1/menus/reorder', group: (r) => r.parent_id ?? null },
    rowLabel: (r) => String(r.title),
    columns: [
      { key: 'title', header: 'Title', render: (r) => <span style={{ paddingLeft: `${Number(r.depth ?? 0) * 1.5}rem` }}>{String(r.title)}</span> },
      { key: 'path', header: 'Path' },
      { key: 'permission_name', header: 'Permission' },
      { key: 'active', header: 'Visible', render: (r) => (r.active ? 'Yes' : 'Hidden') },
    ],
    fields: [
      {
        name: 'parent_id',
        label: 'Group',
        type: 'select',
        hint: 'Leave empty for a top-level entry.',
        when: (_v, row) => row === null,
        optionsFrom: { endpoint: '/v1/menus', filter: (m: { permission_name: string | null }) => m.permission_name === null, map: (m: { id: number; title: string }) => ({ value: m.id, label: m.title }) },
      },
      { name: 'title', label: 'Title', required: true },
      { name: 'icon', label: 'Icon', type: 'icon', hint: 'Shown beside the menu entry in the sidebar.' },
      { name: 'active', label: 'Visible in the sidebar', type: 'checkbox', initial: true, hint: 'Hiding an entry hides its children too; the pages stay protected by permissions.' },
      {
        name: 'permission_name',
        label: 'Permission',
        type: 'select',
        hint: 'Who sees the link. Empty makes a group. You can only pick permissions you hold.',
        when: (_v, row) => row === null || row.custom === true,
        optionsFrom: { endpoint: '/v1/permissions', map: (name: string) => ({ value: name, label: name }) },
      },
      { name: 'path', label: 'Path', hint: 'For example /reports. Needed with a permission.', when: (_v, row) => row === null || row.custom === true },
    ],
  },
  {
    key: 'leads',
    path: '/leads',
    timeline: 'lead',
    email: 'lead',
    title: 'Leads',
    noun: 'Lead',
    endpoint: '/v1/leads',
    search: true,
    filters: [{ name: 'status', label: 'Status', options: asOptions([...LEAD_STATUSES, 'converted']) }],
    rowLabel: (r) => String(r.name),
    // A converted lead is history; the API refuses to change its status.
    rowCanEdit: (r) => r.status !== 'converted',
    rowActions: [
      {
        label: 'Convert to deal',
        icon: 'check',
        permission: 'deals.create',
        show: (r) => r.status !== 'converted',
        confirm: (r) => `Convert ${String(r.name)} into a deal? A lead converts once.`,
        run: (r) => api.request('POST', `/v1/leads/${r.id}/convert`, { body: {} }),
        done: 'Lead converted to a deal',
      },
    ],
    columns: [
      { key: 'name', header: 'Name', sortable: true },
      { key: 'company_name', header: 'Company' },
      { key: 'status', header: 'Status', sortable: true },
      { key: 'score', header: 'Score', sortable: true },
      ownerColumn,
      tagsColumn,
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'email', label: 'Email' },
      { name: 'phone', label: 'Phone' },
      { name: 'company_name', label: 'Company' },
      { name: 'source', label: 'Source' },
      { name: 'status', label: 'Status', type: 'select', initial: 'new', options: asOptions(LEAD_STATUSES), when: (_v, row) => row?.status !== 'converted' },
      { name: 'score', label: 'Score', type: 'number', hint: '0 to 100.' },
      ownerField,
      { name: 'notes', label: 'Notes', type: 'textarea' },
      tagsField,
    ],
  },
  {
    key: 'deals',
    path: '/deals',
    timeline: 'deal',
    title: 'Deals',
    noun: 'Deal',
    endpoint: '/v1/deals',
    csv: { export: true, import: ['title', 'amount', 'stage', 'status', 'expected_close_date', 'company', 'contact_email'] },
    search: true,
    filters: [{ name: 'status', label: 'Status', options: asOptions(['open', 'won', 'lost']) }],
    rowLabel: (r) => String(r.title),
    columns: [
      { key: 'title', header: 'Title', sortable: true },
      { key: 'company_name', header: 'Company' },
      { key: 'stage_name', header: 'Stage' },
      { key: 'amount', header: 'Amount (BDT)', sortable: true },
      { key: 'status', header: 'Status' },
      ownerColumn,
      tagsColumn,
    ],
    fields: [
      { name: 'title', label: 'Title', required: true },
      { name: 'pipeline_id', label: 'Pipeline', type: 'select', hint: 'Empty uses the default pipeline.', optionsFrom: { endpoint: '/v1/pipelines', map: idName } },
      {
        name: 'stage_id',
        label: 'Stage',
        type: 'select',
        hint: 'Empty uses the first stage of the pipeline. Must belong to the chosen pipeline.',
        optionsFrom: {
          endpoint: '/v1/pipelines',
          map: idName,
          flatten: (p: { name: string; stages: Named[] }) => p.stages.map((s) => ({ id: s.id, name: `${p.name} / ${s.name}` })) as never[],
        },
      },
      companyField,
      { name: 'contact_id', label: 'Contact', type: 'select', optionsFrom: { endpoint: '/v1/contacts?per_page=100', map: idName } },
      { name: 'amount', label: 'Amount (BDT)', type: 'number' },
      { name: 'expected_close_date', label: 'Expected close', type: 'date' },
      { name: 'status', label: 'Status', type: 'select', initial: 'open', options: asOptions(['open', 'won', 'lost']) },
      { name: 'lost_reason', label: 'Lost reason', when: (v) => v.status === 'lost' },
      ownerField,
      tagsField,
    ],
  },
  {
    key: 'companies',
    path: '/companies',
    timeline: 'company',
    title: 'Companies',
    noun: 'Company',
    endpoint: '/v1/companies',
    csv: { export: true, import: ['name', 'industry', 'website', 'email', 'phone', 'address'] },
    search: true,
    rowLabel: (r) => String(r.name),
    columns: [{ key: 'name', header: 'Name', sortable: true }, { key: 'industry', header: 'Industry' }, { key: 'phone', header: 'Phone' }, ownerColumn, tagsColumn],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'industry', label: 'Industry' },
      { name: 'website', label: 'Website' },
      { name: 'email', label: 'Email' },
      { name: 'phone', label: 'Phone' },
      { name: 'address', label: 'Address', type: 'textarea' },
      ownerField,
      tagsField,
    ],
  },
  {
    key: 'contacts',
    path: '/contacts',
    timeline: 'contact',
    email: 'contact',
    title: 'Contacts',
    noun: 'Contact',
    endpoint: '/v1/contacts',
    csv: { export: true, import: ['name', 'email', 'phone', 'job_title', 'company'] },
    search: true,
    rowLabel: (r) => String(r.name),
    columns: [{ key: 'name', header: 'Name', sortable: true }, { key: 'email', header: 'Email', sortable: true }, { key: 'company_name', header: 'Company' }, ownerColumn, tagsColumn],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'email', label: 'Email' },
      { name: 'phone', label: 'Phone' },
      { name: 'job_title', label: 'Job title' },
      companyField,
      ownerField,
      tagsField,
    ],
  },
  {
    key: 'pipelines',
    path: '/pipelines',
    title: 'Pipelines',
    noun: 'Pipeline',
    endpoint: '/v1/pipelines',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'is_default', header: 'Default', render: (r) => (r.is_default ? 'Yes' : '') },
      { key: 'stages', header: 'Stages', render: (r) => (Array.isArray(r.stages) ? (r.stages as Named[]).map((s) => s.name).join(' > ') : '') },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'is_default', label: 'Default pipeline', type: 'checkbox' },
      { name: 'stages', label: 'Stages', type: 'stages', initial: [{ name: 'New', probability: 10 }], hint: 'In board order, left to right. Probability is the chance of winning, 0 to 100.' },
    ],
  },
  {
    key: 'tags',
    path: '/tags',
    title: 'Tags',
    noun: 'Tag',
    endpoint: '/v1/tags',
    rowLabel: (r) => String(r.name),
    columns: [{ key: 'name', header: 'Name' }],
    fields: [{ name: 'name', label: 'Name', required: true }],
  },
  {
    key: 'activities',
    path: '/activities',
    title: 'Activities',
    noun: 'Activity',
    endpoint: '/v1/activities',
    search: true,
    filters: [
      { name: 'type', label: 'Type', options: ACTIVITY_TYPES },
      { name: 'state', label: 'State', options: asOptions(['open', 'done', 'overdue']) },
    ],
    rowLabel: (r) => String(r.subject),
    columns: [
      { key: 'type', header: 'Type' },
      { key: 'subject', header: 'Subject', sortable: true },
      { key: 'related_type', header: 'Record', render: (r) => (r.related_type ? `${String(r.related_type)} #${String(r.related_id)}` : '') },
      { key: 'due_at', header: 'Due', sortable: true, render: (r) => when(r.due_at as string | null) },
      { key: 'completed', header: 'State', render: (r) => (r.completed ? 'done' : r.overdue ? 'overdue' : 'open') },
      ownerColumn,
    ],
    fields: [
      { name: 'type', label: 'Type', type: 'select', required: true, initial: 'note', options: ACTIVITY_TYPES },
      { name: 'subject', label: 'Subject', required: true },
      { name: 'body', label: 'Details', type: 'textarea' },
      { name: 'related_type', label: 'Record type', type: 'select', hint: 'Optional: attach it to a lead, deal, contact or company.', options: asOptions(['lead', 'deal', 'contact', 'company']) },
      { name: 'related_id', label: 'Record ID', type: 'number' },
      { name: 'due_at', label: 'Due', type: 'datetime' },
      { name: 'completed', label: 'Done', type: 'checkbox' },
      ownerField,
    ],
  },
  {
    key: 'email_templates',
    path: '/email-templates',
    title: 'Email templates',
    noun: 'Template',
    endpoint: '/v1/email-templates',
    rowLabel: (r) => String(r.name),
    columns: [{ key: 'name', header: 'Name' }, { key: 'subject', header: 'Subject' }],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'subject', label: 'Subject', required: true, hint: 'Merge fields: {name}, {first_name}, {email}, {company}, {sender}.' },
      { name: 'body', label: 'Message', type: 'textarea', required: true, hint: 'Plain text. The same merge fields work here.' },
    ],
  },
  {
    // Read-only: sending happens from a contact or lead.
    key: 'email_logs',
    path: '/email-logs',
    title: 'Sent emails',
    noun: 'Email',
    endpoint: '/v1/email-logs',
    search: true,
    filters: [{ name: 'status', label: 'Status', options: asOptions(['sent', 'failed']) }],
    canCreate: false,
    canDelete: false,
    columns: [
      { key: 'subject', header: 'Subject' },
      { key: 'to_email', header: 'To', sortable: true },
      { key: 'related_type', header: 'Record', render: (r) => `${String(r.related_type)} #${String(r.related_id)}` },
      { key: 'status', header: 'Status' },
      { key: 'sent_at', header: 'Sent', render: (r) => when(r.sent_at as string | null) },
      ownerColumn,
    ],
    fields: [],
  },
  {
    // Which notifications exist is decided by the code; wording and channels are edited here.
    key: 'notification_templates',
    path: '/notification-templates',
    title: 'Notification templates',
    noun: 'Template',
    endpoint: '/v1/notification-templates',
    canCreate: false,
    canDelete: false,
    rowLabel: (r) => String(r.key),
    columns: [
      { key: 'key', header: 'Key' },
      { key: 'subject', header: 'Subject' },
      { key: 'channels', header: 'Sent as', render: (r) => [r.in_app && 'in-app', r.email && 'email'].filter(Boolean).join(', ') || 'off' },
    ],
    fields: [
      { name: 'subject', label: 'Subject', required: true },
      { name: 'body', label: 'Message', type: 'textarea', required: true, hint: 'Words in braces, such as {name}, are filled in when it is sent.' },
      { name: 'in_app', label: 'Show in the app', type: 'checkbox' },
      { name: 'email', label: 'Send by email', type: 'checkbox' },
    ],
  },
]
