import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import type { Listing } from '../types'
import { when } from './ActivityTimeline'
import { FormField } from './FormField'
import { IconButton } from './IconButton'
import { toast } from './Toast'

interface Template {
  id: number
  name: string
}
interface Sent {
  id: number
  subject: string
  status: string
  to_email: string
  sent_at: string | null
}

/** Send a template to a contact or lead and see what was sent. Needs `email_logs.create`; the record must have an email address. */
export function EmailPanel({ type, id }: { type: string; id: number }) {
  const queryClient = useQueryClient()
  const can = useAuth((s) => s.can)
  const [template, setTemplate] = useState('')
  const key = ['emails', type, id]

  const templates = useQuery({
    queryKey: ['email-templates'],
    enabled: can('email_logs.create') && can('email_templates.view'),
    queryFn: async () => ((await api.request('GET', '/v1/email-templates')) as Listing<Template>).data,
  })
  const sent = useQuery({
    queryKey: key,
    enabled: can('email_logs.view'),
    queryFn: async () => ((await api.request('GET', '/v1/email-logs', { query: { related_type: type, related_id: id, per_page: 20 } })) as Listing<Sent>).data,
  })
  const send = useMutation({
    mutationFn: () => api.request('POST', '/v1/email-logs', { body: { email_template_id: Number(template), related_type: type, related_id: id } }) as Promise<{ data: Sent }>,
    onSuccess: (res) => {
      if (res.data.status === 'sent') toast.success('Email sent')
      else toast.error('The email could not be sent; it is in the log as failed')
      void queryClient.invalidateQueries({ queryKey: key })
      void queryClient.invalidateQueries({ queryKey: ['timeline', type, id] })
    },
    onError: (error) => toast.error(error instanceof Error && error.message ? error.message : 'Could not send the email'),
  })

  if (!can('email_logs.view') && !can('email_logs.create')) return null

  return (
    <fieldset className="space-y-2">
      <legend className="font-semibold">Email</legend>
      {sent.data?.length === 0 && <p className="text-sm text-ink-muted">No emails sent yet.</p>}
      <ul className="space-y-1">
        {sent.data?.map((e) => (
          <li key={e.id} className="text-sm">
            {e.subject} <span className="text-ink-muted">to {e.to_email} · {e.status === 'sent' ? when(e.sent_at) : <strong className="text-danger">failed</strong>}</span>
          </li>
        ))}
      </ul>
      {can('email_logs.create') && (
        <div className="space-y-2 border-t border-line pt-2">
          <FormField label="Template" name="email-template" type="select" value={template} onChange={(v) => setTemplate(String(v))} options={(templates.data ?? []).map((t) => ({ value: t.id, label: t.name }))} />
          <IconButton showText variant="secondary" icon="check" label="Send email" disabled={template === '' || send.isPending} onClick={() => send.mutate()} />
        </div>
      )}
    </fieldset>
  )
}
