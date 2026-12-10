import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { toast } from '../components/Toast'

type Kind = 'contacts' | 'companies'
type Record_ = { id: number } & Record<string, string | number | null>

const FIELDS: Record<Kind, [string, string][]> = {
  contacts: [['name', 'Name'], ['email', 'Email'], ['phone', 'Phone'], ['job_title', 'Job title']],
  companies: [['name', 'Name'], ['industry', 'Industry'], ['website', 'Website'], ['email', 'Email'], ['phone', 'Phone'], ['address', 'Address']],
}

/** Records that share an email or phone number, with a merge screen: pick the record to keep and the value of each field. */
export function DuplicatesPage() {
  const can = useAuth((s) => s.can)
  const [kind, setKind] = useState<Kind>('contacts')
  const groups = useQuery({
    queryKey: ['duplicates', kind],
    queryFn: async () => ((await api.request('GET', `/v1/${kind}/duplicates`)) as { data: { records: Record_[] }[] }).data,
  })
  const tab = (name: Kind, label: string) => (
    <button type="button" role="tab" aria-selected={kind === name} className={`btn ${kind === name ? 'btn-primary' : 'btn-secondary'}`} onClick={() => setKind(name)}>
      {label}
    </button>
  )

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-semibold">Duplicates</h1>
      <p className="text-ink-muted">Records with the same email or phone number. Choose the record to keep and the value of each field, then merge: deals, activities, files and tags move to the kept record.</p>
      <div role="tablist" aria-label="Record type" className="flex gap-2">
        {tab('contacts', 'Contacts')}
        {tab('companies', 'Companies')}
      </div>
      {!can(`${kind}.delete`) && <p role="status" className="text-ink-muted">Merging removes records, so it needs the delete permission for {kind}.</p>}
      {groups.isPending ? (
        <p role="status">Loading...</p>
      ) : groups.data?.length === 0 ? (
        <p>No duplicates found.</p>
      ) : (
        groups.data?.map((g) => <MergeCard key={g.records.map((r) => r.id).join('-')} kind={kind} records={g.records} canMerge={can(`${kind}.delete`)} />)
      )}
    </section>
  )
}

function MergeCard({ kind, records, canMerge }: { kind: Kind; records: Record_[]; canMerge: boolean }) {
  const queryClient = useQueryClient()
  const [keep, setKeep] = useState(records[0]!.id)
  const [picked, setPicked] = useState<Record<string, number>>({})
  const fields = FIELDS[kind]
  // The chosen record, else the kept one, else the first record that has a value for the field.
  const source = (field: string) =>
    records.find((r) => r.id === picked[field]) ?? records.find((r) => r.id === keep && r[field] != null) ?? records.find((r) => r[field] != null) ?? records[0]!

  const merge = useMutation({
    mutationFn: () =>
      api.request('POST', `/v1/${kind}/merge`, {
        body: { keep_id: keep, merge_ids: records.filter((r) => r.id !== keep).map((r) => r.id), values: Object.fromEntries(fields.map(([f]) => [f, source(f)[f] ?? null])) },
      }),
    onSuccess: () => {
      toast.success('Merged')
      void queryClient.invalidateQueries({ queryKey: ['duplicates'] })
    },
    onError: () => toast.error('Could not merge'),
  })

  return (
    <div className="card space-y-3 overflow-x-auto p-4">
      <table className="w-full text-left">
        <thead>
          <tr>
            <th scope="col" className="py-1 pr-3 font-medium text-ink-muted">Field</th>
            {records.map((r) => (
              <th key={r.id} scope="col" className="py-1 pr-3 font-medium">
                <label className="flex items-center gap-2">
                  <input type="radio" name={`keep-${records[0]!.id}`} checked={keep === r.id} onChange={() => { setKeep(r.id); setPicked({}) }} />
                  Keep #{r.id}
                </label>
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {fields.map(([field, label]) => (
            <tr key={field} className="border-t border-line">
              <th scope="row" className="py-1 pr-3 font-normal text-ink-muted">{label}</th>
              {records.map((r) => (
                <td key={r.id} className="py-1 pr-3">
                  <label className="flex items-center gap-2">
                    <input type="radio" name={`${field}-${records[0]!.id}`} aria-label={`${label} from #${r.id}`} checked={source(field).id === r.id} disabled={r[field] == null} onChange={() => setPicked({ ...picked, [field]: r.id })} />
                    {r[field] ?? ''}
                  </label>
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
      <div className="flex justify-end">
        <button type="button" className="btn btn-primary" disabled={!canMerge || merge.isPending} onClick={() => merge.mutate()}>
          Merge into #{keep}
        </button>
      </div>
    </div>
  )
}
