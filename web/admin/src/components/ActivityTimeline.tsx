import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import type { Listing } from '../types'
import { FormField } from './FormField'
import { IconButton } from './IconButton'
import { toast } from './Toast'

export interface Activity {
  id: number
  type: string
  subject: string
  body: string | null
  due_at: string | null
  completed: boolean
  overdue: boolean
  owner_name: string | null
  created_at: string
}

export const ACTIVITY_TYPES = ['call', 'email', 'meeting', 'note', 'task'].map((value) => ({ value, label: value }))

export const when = (iso: string | null) => (iso ? new Date(iso).toLocaleString() : '')

/** The activities of one lead, deal, contact or company, newest first, with a quick add. Needs `activities.view`. */
export function ActivityTimeline({ type, id }: { type: string; id: number }) {
  const queryClient = useQueryClient()
  const can = useAuth((s) => s.can)
  const key = ['timeline', type, id]
  const [kind, setKind] = useState('note')
  const [subject, setSubject] = useState('')
  const [due, setDue] = useState('')
  const refresh = () => queryClient.invalidateQueries({ queryKey: key })

  const items = useQuery({
    queryKey: key,
    enabled: can('activities.view'),
    queryFn: async () => ((await api.request('GET', '/v1/activities', { query: { related_type: type, related_id: id, per_page: 50 } })) as Listing<Activity>).data,
  })

  const add = useMutation({
    mutationFn: () =>
      api.request('POST', '/v1/activities', {
        body: { type: kind, subject, related_type: type, related_id: id, ...(due ? { due_at: new Date(due).toISOString() } : {}) },
      }),
    onSuccess: () => {
      setSubject('')
      setDue('')
      void refresh()
    },
    onError: () => toast.error('Could not add the activity'),
  })
  const toggle = useMutation({
    mutationFn: (a: Activity) => api.request('PATCH', `/v1/activities/${a.id}`, { body: { completed: !a.completed } }),
    onSuccess: () => void refresh(),
    onError: () => toast.error('Could not update the task'),
  })

  if (!can('activities.view')) return null

  return (
    <fieldset className="space-y-2">
      <legend className="font-semibold">Timeline</legend>
      {items.data?.length === 0 && <p className="text-sm text-ink-muted">Nothing logged yet.</p>}
      <ul className="space-y-1">
        {items.data?.map((a) => (
          <li key={a.id} className="flex items-start gap-2">
            {a.type === 'task' && can('activities.update') && (
              <input type="checkbox" className="mt-1 size-4" aria-label={`Done: ${a.subject}`} checked={a.completed} onChange={() => toggle.mutate(a)} />
            )}
            <span className="flex-1">
              <span className="text-xs uppercase text-ink-muted">{a.type}</span> <span className={a.completed ? 'line-through' : ''}>{a.subject}</span>
              <span className="block text-xs text-ink-muted">
                {when(a.created_at)}
                {a.owner_name ? ` · ${a.owner_name}` : ''}
                {a.due_at ? ` · due ${when(a.due_at)}` : ''}
                {a.overdue ? <strong className="text-danger"> overdue</strong> : null}
              </span>
            </span>
          </li>
        ))}
      </ul>
      {can('activities.create') && (
        <div className="space-y-2 border-t border-line pt-2">
          <FormField label="Type" name="timeline-type" type="select" value={kind} onChange={(v) => setKind(String(v))} options={ACTIVITY_TYPES} />
          <FormField label="Subject" name="timeline-subject" value={subject} onChange={(v) => setSubject(String(v))} />
          {kind === 'task' && <FormField label="Due" name="timeline-due" type="datetime" value={due} onChange={(v) => setDue(String(v))} />}
          <IconButton showText variant="secondary" icon="plus" label="Add to timeline" disabled={subject.trim() === '' || add.isPending} onClick={() => add.mutate()} />
        </div>
      )}
    </fieldset>
  )
}
