import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api } from '../api'
import { useState } from 'react'
import { useAuth } from '../auth/store'
import { CrudPage, type CrudConfig } from '../components/CrudPage'
import { type Activity, when } from '../components/ActivityTimeline'
import { toast } from '../components/Toast'
import type { Listing } from '../types'

/** Activities: the signed-in user's open tasks first, or the full list. */
export function ActivitiesPage({ config }: { config: CrudConfig }) {
  const [view, setView] = useState<'tasks' | 'all'>('tasks')
  const tab = (name: 'tasks' | 'all', label: string) => (
    <button type="button" role="tab" aria-selected={view === name} className={`btn ${view === name ? 'btn-primary' : 'btn-secondary'}`} onClick={() => setView(name)}>
      {label}
    </button>
  )

  return (
    <div className="space-y-4">
      <div role="tablist" aria-label="Activities view" className="flex gap-2">
        {tab('tasks', 'My tasks')}
        {tab('all', 'All activities')}
      </div>
      {view === 'tasks' ? <MyTasks /> : <CrudPage config={config} />}
    </div>
  )
}

/** The signed-in user's open tasks, soonest due first; overdue ones are marked. Reminders arrive as notifications. */
function MyTasks() {
  const queryClient = useQueryClient()
  const me = useAuth((s) => s.user)
  const can = useAuth((s) => s.can)
  const key = ['my-tasks', me?.id]

  const tasks = useQuery({
    queryKey: key,
    enabled: me !== null,
    queryFn: async () => ((await api.request('GET', '/v1/activities', { query: { type: 'task', state: 'open', owner_id: me!.id, sort: 'due_at', per_page: 100 } })) as Listing<Activity>).data,
  })
  const done = useMutation({
    mutationFn: (task: Activity) => api.request('PATCH', `/v1/activities/${task.id}`, { body: { completed: true } }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: key }),
    onError: () => toast.error('Could not complete the task'),
  })

  const rows = tasks.data ?? []

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-semibold">My tasks</h1>
      {tasks.isPending ? <p role="status">Loading...</p> : null}
      {tasks.data && rows.length === 0 && <p>No open tasks.</p>}
      <ul className="space-y-2">
        {rows.map((t) => (
          <li key={t.id} className="flex items-start gap-3 rounded-lg border border-line bg-surface p-3">
            {can('activities.update') && <input type="checkbox" className="mt-1 size-4" aria-label={`Done: ${t.subject}`} checked={false} onChange={() => done.mutate(t)} />}
            <span className="flex-1">
              <span className="font-medium">{t.subject}</span>
              <span className="block text-sm text-ink-muted">
                {t.due_at ? `Due ${when(t.due_at)}` : 'No due date'}
                {t.overdue ? <strong className="text-danger"> · overdue</strong> : null}
              </span>
            </span>
          </li>
        ))}
      </ul>
    </section>
  )
}
