import { useState } from 'react'
import { api } from '../api'
import { IconButton } from './IconButton'
import { toast } from './Toast'

export interface ImportReport {
  imported: number
  skipped?: number
  /** Present for queued imports (answer 202): poll `/v1/imports/{id}` until `done` or `failed`. */
  id?: number
  status?: 'queued' | 'running' | 'done' | 'failed'
  errors: { line: number; column: string; message: string }[]
}

const wait = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms))

/** A queued import is polled until the worker has finished it; a synchronous one answers with the report directly. */
export async function finish(report: ImportReport, poll = 1500): Promise<ImportReport> {
  let current = report

  for (let i = 0; current.id !== undefined && (current.status === 'queued' || current.status === 'running') && i < 200; i++) {
    await wait(poll)
    current = ((await api.request('GET', `/v1/imports/${current.id}`)) as { data: ImportReport }).data
  }

  return current
}

/** Upload a CSV; on failure nothing is imported and every problem is listed with its line. */
export function CsvImport({ endpoint, columns, onDone }: { endpoint: string; columns: string[]; onDone: () => void }) {
  const [file, setFile] = useState<File | null>(null)
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState<string | null>(null)
  const [errors, setErrors] = useState<ImportReport['errors']>([])

  async function send() {
    if (!file) return
    setBusy(true)
    setMessage(null)
    setErrors([])
    const body = new FormData()
    body.append('file', file)

    try {
      const started = ((await api.request('POST', endpoint, { body })) as { data: ImportReport }).data
      if (started.status) setMessage('Import queued. This page updates when it is done.')
      const data = await finish(started)

      if (data.status === 'failed') {
        setMessage('Nothing was imported. Fix these and try again.')
        setErrors(data.errors)
        return
      }

      setMessage(null)
      toast.success(`Imported ${data.imported} rows${data.skipped ? `, skipped ${data.skipped} duplicates` : ''}`)
      onDone()
    } catch (error) {
      const failure = importFailure(error)
      setMessage(failure.message)
      setErrors(failure.errors)
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="space-y-3">
      <p className="text-ink-muted">
        A CSV file whose first line names the columns: <code>{columns.join(', ')}</code>.
      </p>
      <input type="file" accept=".csv,text/csv" aria-label="CSV file" onChange={(e) => setFile(e.target.files?.[0] ?? null)} />
      {message && (
        <p role="alert" className={errors.length > 0 || !busy ? 'text-danger' : 'text-ink-muted'}>
          {message}
        </p>
      )}
      {errors.length > 0 && (
        <ul className="max-h-60 overflow-y-auto text-sm">
          {errors.map((e) => (
            <li key={`${e.line}-${e.column}-${e.message}`}>
              Line {e.line}, {e.column}: {e.message}
            </li>
          ))}
        </ul>
      )}
      <div className="flex justify-end">
        <IconButton showText variant="primary" icon="upload" label="Import" disabled={!file || busy} onClick={() => void send()} />
      </div>
    </div>
  )
}

/** A refused import answers 422 with the row report; a bad file answers 422 with a `file` message. */
export function importFailure(error: unknown): { message: string; errors: ImportReport['errors'] } {
  const e = error as { body?: { data?: ImportReport }; details?: Record<string, string[]> }
  const errors = e.body?.data?.errors ?? []

  if (errors.length > 0) return { message: 'Nothing was imported. Fix these and try again.', errors }

  return { message: e.details?.file?.[0] ?? 'The import failed.', errors: [] }
}
