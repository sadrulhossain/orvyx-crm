import { describe, expect, it, vi } from 'vitest'

const request = vi.fn()
vi.mock('../api', () => ({ api: { request: (...args: unknown[]) => request(...args) } }))

const { finish } = await import('./CsvImport')

describe('finish', () => {
  it('returns a synchronous report as it is', async () => {
    const report = { imported: 3, errors: [] }

    expect(await finish(report, 0)).toBe(report)
    expect(request).not.toHaveBeenCalled()
  })

  it('polls a queued import until it is done', async () => {
    request.mockResolvedValueOnce({ data: { id: 7, status: 'running', imported: 0, errors: [] } }).mockResolvedValueOnce({ data: { id: 7, status: 'done', imported: 2, skipped: 1, errors: [] } })

    const result = await finish({ id: 7, status: 'queued', imported: 0, errors: [] }, 0)

    expect(result).toMatchObject({ status: 'done', imported: 2, skipped: 1 })
    expect(request).toHaveBeenCalledWith('GET', '/v1/imports/7')
  })
})
