import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { CrudPage, type CrudConfig, type Row } from '../components/CrudPage'
import { toast } from '../components/Toast'
import type { Listing } from '../types'

interface Stage {
  id: number
  name: string
  probability: number
}
interface Pipeline {
  id: number
  name: string
  is_default: boolean
  stages: Stage[]
}

const money = new Intl.NumberFormat('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

/** Deals: a kanban board of the open deals in one pipeline, or the plain list. */
export function DealsPage({ config }: { config: CrudConfig }) {
  const [view, setView] = useState<'board' | 'list'>('board')
  const tab = (name: 'board' | 'list', label: string) => (
    <button type="button" role="tab" aria-selected={view === name} className={`btn ${view === name ? 'btn-primary' : 'btn-secondary'}`} onClick={() => setView(name)}>
      {label}
    </button>
  )

  return (
    <div className="space-y-4">
      <div role="tablist" aria-label="Deals view" className="flex gap-2">
        {tab('board', 'Board')}
        {tab('list', 'List')}
      </div>
      {view === 'board' ? <Board /> : <CrudPage config={config} />}
    </div>
  )
}

function Board() {
  const queryClient = useQueryClient()
  const can = useAuth((s) => s.can)
  const canMove = can('deals.update')
  const [chosen, setChosen] = useState<number | null>(null)
  const [dragging, setDragging] = useState<number | null>(null)

  const pipelines = useQuery({
    queryKey: ['board', 'pipelines'],
    queryFn: async () => ((await api.request('GET', '/v1/pipelines')) as Listing<Pipeline>).data,
  })
  const list = pipelines.data ?? []
  const pipeline = list.find((p) => p.id === chosen) ?? list.find((p) => p.is_default) ?? list[0]

  const deals = useQuery({
    queryKey: ['board', 'deals', pipeline?.id],
    enabled: pipeline !== undefined,
    queryFn: async () => ((await api.request('GET', '/v1/deals', { query: { pipeline_id: pipeline!.id, status: 'open', per_page: 100 } })) as Listing<Row>).data,
  })

  const move = useMutation({
    mutationFn: ({ id, stageId }: { id: number; stageId: number }) => api.request('PATCH', `/v1/deals/${id}`, { body: { stage_id: stageId } }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['board', 'deals'] }),
    onError: () => toast.error('Could not move the deal'),
  })
  const moveTo = (row: Row, stageId: number) => {
    if (row.stage_id !== stageId) move.mutate({ id: row.id, stageId })
  }

  if (pipelines.isPending) return <p role="status">Loading...</p>
  if (!pipeline) return <p>No pipeline yet. Create one under Pipelines.</p>

  const rows = deals.data ?? []

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">Deals</h1>
        <label className="flex items-center gap-2 text-sm text-ink-muted">
          Pipeline
          <select className="field !w-auto" value={pipeline.id} onChange={(e) => setChosen(Number(e.target.value))}>
            {list.map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </select>
        </label>
      </header>

      <div className="flex gap-3 overflow-x-auto pb-2">
        {pipeline.stages.map((stage) => {
          const cards = rows.filter((r) => r.stage_id === stage.id)
          const total = cards.reduce((sum, r) => sum + Number(r.amount ?? 0), 0)

          return (
            <div
              key={stage.id}
              role="group"
              aria-label={stage.name}
              className="w-72 shrink-0 space-y-2 rounded-lg border border-line bg-surface-muted p-3"
              onDragOver={(e) => canMove && e.preventDefault()}
              onDrop={(e) => {
                e.preventDefault()
                const card = rows.find((r) => r.id === dragging)
                setDragging(null)
                if (card && canMove) moveTo(card, stage.id)
              }}
            >
              <h2 className="flex items-baseline justify-between text-sm font-semibold">
                <span>
                  {stage.name} <span className="font-normal text-ink-muted">({cards.length})</span>
                </span>
                <span className="font-normal text-ink-muted">{money.format(total)}</span>
              </h2>
              {cards.map((r) => (
                <article key={r.id} draggable={canMove} onDragStart={() => setDragging(r.id)} onDragEnd={() => setDragging(null)} className="space-y-1 rounded-lg border border-line bg-surface p-3">
                  <h3 className="font-medium">{String(r.title)}</h3>
                  {r.company_name ? <p className="text-sm text-ink-muted">{String(r.company_name)}</p> : null}
                  <p className="text-sm">BDT {money.format(Number(r.amount ?? 0))}</p>
                  {r.owner_name ? <p className="text-xs text-ink-muted">{String(r.owner_name)}</p> : null}
                  {canMove && (
                    <select aria-label={`Move ${String(r.title)} to stage`} className="field" value={String(r.stage_id)} onChange={(e) => moveTo(r, Number(e.target.value))}>
                      {pipeline.stages.map((s) => (
                        <option key={s.id} value={s.id}>
                          {s.name}
                        </option>
                      ))}
                    </select>
                  )}
                </article>
              ))}
            </div>
          )
        })}
      </div>
    </section>
  )
}
