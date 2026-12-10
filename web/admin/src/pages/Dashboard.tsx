import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { ActivityFeed } from '../components/ActivityFeed'
import { BarChart } from '../components/BarChart'
import { Icon } from '../components/Icon'

/** Dashboard card order: key => [label, admin path, icon]. The API only returns counts the user may see. */
const CARDS: Record<string, [string, string, string]> = {
  users: ['Users', '/users', 'users'],
  roles: ['Roles', '/roles', 'shield'],
}

/** `2026-12-07` as a calendar date, with no timezone shift. */
const day = (iso: string, options: Intl.DateTimeFormatOptions) => new Date(`${iso}T00:00:00`).toLocaleDateString('en-GB', options)

interface Overview {
  open_deals: number
  open_value: string
  won_this_month: number
  won_value_this_month: string
  win_rate: number | null
  new_leads: number
  overdue_tasks: number
}

const bdt = new Intl.NumberFormat('en-BD', { maximumFractionDigits: 0 })

/** The sales numbers; only for users with reports.view. */
function SalesTiles() {
  const overview = useQuery({ queryKey: ['reports', 'overview'], queryFn: async () => ((await api.request('GET', '/v1/reports/overview')) as { data: Overview }).data })
  const o = overview.data
  if (!o) return null

  const tiles: [string, string][] = [
    ['Open deals', String(o.open_deals)],
    ['Open pipeline (BDT)', bdt.format(Number(o.open_value))],
    ['Won this month (BDT)', bdt.format(Number(o.won_value_this_month))],
    ['Win rate, 12 months', o.win_rate === null ? '-' : `${o.win_rate}%`],
    ['New leads', String(o.new_leads)],
    ['Overdue tasks', String(o.overdue_tasks)],
  ]

  return (
    <div className="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6" aria-label="Sales numbers">
      {tiles.map(([label, value]) => (
        <Link key={label} to="/reports" className="card p-4 transition hover:border-primary-400">
          <p className="text-2xl font-bold">{value}</p>
          <p className="text-ink-muted">{label}</p>
        </Link>
      ))}
    </div>
  )
}

export function Dashboard() {
  const canReports = useAuth((s) => s.user?.permissions.includes('reports.view') ?? false)
  const name = useAuth((s) => s.user?.name)
  const counts = useQuery({
    queryKey: ['dashboard'],
    queryFn: async () => (await api.request('GET', '/v1/dashboard')) as { data: Record<string, number>; series?: { changes_by_day?: { date: string; count: number }[] } },
  })

  const changes = counts.data?.series?.changes_by_day

  return (
    <section className="space-y-6">
      <header className="rounded-2xl bg-gradient-to-br from-primary-600 to-primary-800 p-4 sm:p-6 text-white shadow-lg">
        <h1 className="text-2xl font-bold">Dashboard</h1>
        <p className="mt-1 text-white/85">Welcome back, {name}. Here is what is happening in your workspace.</p>
      </header>

      {canReports && <SalesTiles />}

      {counts.isError && (
        <p role="alert" className="text-danger">
          Could not load the counts.
        </p>
      )}

      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        {Object.entries(CARDS)
          .filter(([key]) => counts.data && key in counts.data.data)
          .map(([key, [label, path, icon]]) => (
            <Link key={key} to={path} className="card group p-4 transition hover:-translate-y-0.5 hover:border-primary-400 hover:shadow-md">
              <span className="flex size-10 items-center justify-center rounded-lg bg-primary-100 text-primary-600 transition group-hover:bg-primary-600 group-hover:text-white">
                <Icon name={icon} className="size-5" />
              </span>
              <p className="mt-3 text-3xl font-bold" data-testid={`count-${key}`}>
                {counts.data?.data[key]}
              </p>
              <p className="text-ink-muted">{label}</p>
            </Link>
          ))}
      </div>

      {changes && (
        <BarChart
          title="Changes in the last 14 days"
          valueLabel="Changes"
          data={changes.map((c) => ({ label: day(c.date, { day: 'numeric', month: 'long' }), short: day(c.date, { day: 'numeric', month: 'short' }), value: c.count }))}
        />
      )}

      <ActivityFeed />
    </section>
  )
}
