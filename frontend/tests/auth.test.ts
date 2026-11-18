import assert from 'node:assert/strict'
import test from 'node:test'
import { AuthError, authMessage, clearVerificationCooldown, loadUser, markVerificationSent, oauthMessage, postAuth, readVerificationCooldown, validateRegistration } from '../src/lib/auth.ts'

test('a first-visit session failure does not incorrectly claim the session expired', () => {
  const message = authMessage(new AuthError(419))
  assert.match(message, /confirm.*session/i)
  assert.doesNotMatch(message, /expired/i)
})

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

test('blocked browser storage cannot turn successful verification steps into errors', () => {
  Object.defineProperty(globalThis, 'sessionStorage', { configurable: true, get() { throw new Error('Storage blocked') } })
  assert.doesNotThrow(markVerificationSent)
  assert.ok(readVerificationCooldown() > 0)
  assert.doesNotThrow(clearVerificationCooldown)
  assert.equal(readVerificationCooldown(), 0)
  Reflect.deleteProperty(globalThis, 'sessionStorage')
})

test('missing CSRF cookie prevents submitting registration without a usable token', async () => {
  Object.defineProperty(globalThis, 'document', { configurable: true, value: { cookie: '' } })
  let requests = 0
  globalThis.fetch = async () => { requests++; return new Response(null, { status: 204 }) }
  await assert.rejects(postAuth('/register', {}), (error: unknown) => error instanceof AuthError && error.code === 'session_cookie_unavailable')
  assert.equal(requests, 1)
})

test('an HTML fallback at the CSRF endpoint is not accepted as initialization', async () => {
  Object.defineProperty(globalThis, 'document', { configurable: true, value: { cookie: 'XSRF-TOKEN=old' } })
  let requests = 0
  globalThis.fetch = async () => { requests++; return new Response('<html>Frontend fallback</html>') }
  await assert.rejects(postAuth('/register', {}), (error: unknown) => error instanceof AuthError && error.code === 'auth_response_invalid')
  assert.equal(requests, 1)
})

test('mail delivery failures show a specific safe recovery message', async () => {
  Object.defineProperty(globalThis, 'document', { configurable: true, value: { cookie: 'XSRF-TOKEN=csrf' } })
  globalThis.fetch = async url => String(url).includes('csrf-cookie')
    ? new Response(null, { status: 204 })
    : Response.json({ code: 'verification_delivery_unavailable' }, { status: 503 })
  await assert.rejects(postAuth('/register', {}), (error: unknown) => error instanceof AuthError && /verification email/i.test(authMessage(error)))
})

test('registration validates character limits and rejects blank names and mismatched passwords', () => {
  const base = { name: 'Example', email: 'example@example.org', password: 'a'.repeat(12), password_confirmation: 'a'.repeat(12) }
  assert.deepEqual(validateRegistration(base), {})
  assert.ok(validateRegistration({ ...base, name: '   ' }).name)
  assert.deepEqual(validateRegistration({ ...base, name: '😀'.repeat(100) }), {})
  assert.ok(validateRegistration({ ...base, name: '😀'.repeat(101) }).name)
  assert.ok(validateRegistration({ ...base, password: 'short', password_confirmation: 'short' }).password)
  assert.ok(validateRegistration({ ...base, password_confirmation: 'different' }).password_confirmation)
  assert.ok(validateRegistration({ ...base, password: 'a'.repeat(129) }).password)
  assert.ok(validateRegistration({ ...base, password: '😀'.repeat(6), password_confirmation: '😀'.repeat(6) }).password)
})

test('OAuth state failures explain starting a fresh sign-in rather than replaying the callback', () => {
  assert.match(oauthMessage('state'), /start.*again/i)
  assert.match(oauthMessage('cancelled'), /cancelled/i)
  assert.doesNotMatch(oauthMessage('<script>unsafe</script>'), /unsafe|script/i)
})
