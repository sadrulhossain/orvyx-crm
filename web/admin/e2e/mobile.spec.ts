import { expect, test } from '@playwright/test'

const email = process.env.E2E_EMAIL ?? ''
const password = process.env.E2E_PASSWORD ?? ''

// A phone: the main sales screens must fit the width (no sideways scrolling of the page itself).
test.use({ viewport: { width: 375, height: 812 } })

test('pipeline, tasks and contacts fit a phone screen', async ({ page }) => {
  test.skip(!email || !password, 'set E2E_EMAIL and E2E_PASSWORD')

  await page.goto('/')
  await page.waitForURL(/\/login/, { timeout: 30_000 })
  await page.getByLabel('Email').fill(email)
  await page.getByLabel('Password').fill(password)
  await page.getByRole('button', { name: 'Sign in' }).click()
  await expect(page.getByRole('heading', { name: 'Dashboard' })).toBeVisible()

  for (const [path, heading] of [
    ['/deals', 'Deals'],
    ['/activities', 'My tasks'],
    ['/contacts', 'Contacts'],
    ['/reports', 'Reports'],
  ] as const) {
    await page.goto(path)
    await expect(page.getByRole('heading', { name: heading }).first()).toBeVisible({ timeout: 30_000 })
    await page.waitForLoadState('networkidle')
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
    expect(overflow, `${path} is wider than the screen by ${overflow}px`).toBeLessThanOrEqual(0)
    await page.screenshot({ path: `e2e/.results/mobile${path.replace('/', '-')}.png` })
  }
})
