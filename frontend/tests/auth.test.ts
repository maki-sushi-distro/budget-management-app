import assert from 'node:assert/strict'
import test from 'node:test'
import { AuthError, loadUser, postAuth } from '../src/lib/auth.ts'

test('registration acquires CSRF before posting the backend fields with cookies', async () => {
  const calls: Array<{ url: string; init?: RequestInit }> = []
  Object.defineProperty(globalThis, 'document', { configurable: true, value: { cookie: 'XSRF-TOKEN=csrf%20token' } })
  globalThis.fetch = async (url, init) => {
    calls.push({ url: String(url), init })
    return calls.length === 1 ? new Response(null, { status: 204 }) : Response.json({ status: 'verification_required' }, { status: 201 })
  }
  const fields = { name: 'Maria', email: 'maria@example.com', password: 'a long passphrase', password_confirmation: 'a long passphrase' }
  assert.equal((await postAuth('/register', fields)).status, 'verification_required')
  assert.deepEqual(calls.map(c => c.url), ['/sanctum/csrf-cookie', '/api/v1/register'])
  assert.deepEqual(JSON.parse(String(calls[1].init?.body)), fields)
  assert.equal(calls[1].init?.credentials, 'include')
  assert.equal(new Headers(calls[1].init?.headers).get('X-XSRF-TOKEN'), 'csrf token')
})

test('CSRF failure prevents the state-changing request', async () => {
  let count = 0
  globalThis.fetch = async () => { count++; return new Response('Expired', { status: 419 }) }
  await assert.rejects(postAuth('/register', {}), (e: unknown) => e instanceof AuthError && e.status === 419)
  assert.equal(count, 1)
})

test('only an unauthenticated identity response is treated as signed out', async () => {
  globalThis.fetch = async () => new Response(null, { status: 401 })
  assert.equal(await loadUser(), null)
  globalThis.fetch = async () => new Response('Unavailable', { status: 503 })
  await assert.rejects(loadUser(), (e: unknown) => e instanceof AuthError && e.status === 503)
  globalThis.fetch = async () => Response.json({ data: { id: 'user-1', name: 'Maria', email: 'maria@example.com', email_verified: true } })
  assert.equal((await loadUser())?.email_verified, true)
})

test('validation codes are retained and OTP codes keep leading zeros', async () => {
  let sent = ''
  globalThis.fetch = async (url, init) => {
    if (String(url).includes('csrf-cookie')) return new Response(null, { status: 204 })
    sent = String(init?.body)
    return Response.json({ errors: { otp: ['otp_expired'] } }, { status: 422 })
  }
  await assert.rejects(postAuth('/email/verify-otp', { otp: '004821' }), (e: unknown) => e instanceof AuthError && e.errors.otp?.[0] === 'otp_expired')
  assert.equal(JSON.parse(sent).otp, '004821')
})

test('a successful HTML fallback or invalid user resource is rejected', async () => {
  globalThis.fetch = async () => new Response('<html>Landing fallback</html>')
  await assert.rejects(loadUser(), AuthError)
  globalThis.fetch = async () => Response.json({ data: { name: 'Missing identity fields' } })
  await assert.rejects(loadUser(), AuthError)
})
