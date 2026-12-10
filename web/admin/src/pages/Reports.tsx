import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { BarChart } from '../components/BarChart'

interface Stage { stage: string; probability: number; deals: number; value: string; weighted: string }
interface Month { month: string; rate?: number | null; average_days?: number | null; won?: number; lost?: number; deals?: number }
interface WinRate { rate: number | null; won: number; lost: number; months: Month[] }
interface Cycle { average_days: number | null; months: Month[] }
interface Source { source: string; leads: number; converted: number; rate: number | null }
interface PerUser { user_id: number; user: string; total: number; types: Record<string, number> }
interface Tasks { user_id: number; user: string; open: number; overdue: number; completed: number }

const bdt = new Intl.NumberFormat('en-BD', { maximumFractionDigits: 0 })
const monthLabel = (m: string) => new Date(`${m}-01T00:00:00`).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' })
const monthShort = (m: string) => new Date(`${m}-01T00:00:00`).toLocaleDateString('en-GB', { month: 'short' })

function useReport<T>(path: string, query: Record<string, unknown> = {}) {
  return useQuery({ queryKey: ['reports', path, query], queryFn: async () => ((await api.request('GET', `/v1/reports/${path}`, { query })) as { data: T }).data })
}

/** Sales reports: pipeline value, win rate, sales cycle, lead sources, activities and tasks per user. */
export function ReportsPage() {
  const [months, setMonths] = useState(9)
  const pipeline = useReport<Stage[]>('pipeline')
  const win = useReport<WinRate>('win-rate', { months })
  const cycle = useReport<Cycle>('sales-cycle', { months })
  const sources = useReport<Source[]>('leads-by-source', { months })
  const activities = useReport<PerUser[]>('activities', { days: 30 })
  const tasks = useReport<Tasks[]>('tasks', { days: 30 })

  return (
    <section className="space-y-6">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">Reports</h1>
        <label className="flex items-center gap-2">
          Period
          <select className="field" value={months} onChange={(e) => setMonths(Number(e.target.value))}>
            {[3, 6, 9, 12, 24].map((n) => (
              <option key={n} value={n}>
                Last {n} months
              </option>
            ))}
          </select>
        </label>
      </header>

      <div className="grid gap-6 lg:grid-cols-2">
        <BarChart
          title="Open pipeline value by stage (BDT)"
          variant="bars"
          valueLabel="Value"
          format={(v) => bdt.format(v)}
          data={(pipeline.data ?? []).map((s) => ({ label: `${s.stage} (${s.deals} deals, ${s.probability}%)`, short: s.stage, value: Number(s.value) }))}
        />
        <BarChart
          title={`Win rate by month${win.data?.rate == null ? '' : `: ${win.data.rate}% overall (${win.data.won} won, ${win.data.lost} lost)`}`}
          valueLabel="Win rate"
          format={(v) => `${v}%`}
          data={(win.data?.months ?? []).map((m) => ({ label: monthLabel(m.month), short: monthShort(m.month), value: m.rate ?? 0 }))}
        />
        <BarChart
          title={`Sales cycle, days to win${cycle.data?.average_days == null ? '' : `: ${cycle.data.average_days} on average`}`}
          valueLabel="Days"
          data={(cycle.data?.months ?? []).map((m) => ({ label: monthLabel(m.month), short: monthShort(m.month), value: m.average_days ?? 0 }))}
        />
        <BarChart
          title="Leads by source"
          variant="bars"
          valueLabel="Leads"
          data={(sources.data ?? []).map((s) => ({ label: `${s.source} (${s.converted} converted${s.rate === null ? '' : `, ${s.rate}%`})`, short: s.source, value: s.leads }))}
        />
      </div>

      <div className="grid gap-6 lg:grid-cols-2">
        <Table
          title="Activities per user, last 30 days"
          head={['User', 'Total', 'Calls', 'Emails', 'Meetings', 'Notes', 'Tasks']}
          rows={(activities.data ?? []).map((u) => [u.user, u.total, ...['call', 'email', 'meeting', 'note', 'task'].map((t) => u.types[t] ?? 0)])}
        />
        <Table title="Tasks per user" head={['User', 'Open', 'Overdue', 'Done, last 30 days']} rows={(tasks.data ?? []).map((u) => [u.user, u.open, u.overdue, u.completed])} />
      </div>
    </section>
  )
}

function Table({ title, head, rows }: { title: string; head: string[]; rows: (string | number)[][] }) {
  return (
    <div className="card overflow-x-auto p-4">
      <h2 className="mb-3 text-lg font-semibold">{title}</h2>
      {rows.length === 0 ? (
        <p className="text-ink-muted">No data for this period.</p>
      ) : (
        <table className="w-full text-left">
          <thead>
            <tr>
              {head.map((h) => (
                <th key={h} scope="col" className="py-1 pr-3 font-medium text-ink-muted">
                  {h}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => (
              <tr key={String(r[0])} className="border-t border-line">
                {r.map((c, i) => (
                  <td key={i} className="py-1 pr-3">
                    {c}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </div>
  )
}
