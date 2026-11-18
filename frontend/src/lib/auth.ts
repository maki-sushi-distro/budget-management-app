import { apiRequest, getCsrfToken, initializeCsrf } from './api.ts'

export type Account = { id: string; name: string; email: string; email_verified: boolean }

export class AuthError extends Error {
  status: number
  errors: Record<string, string[]>
  code: string

  constructor(status: number, errors: Record<string, string[]> = {}, code = '') {
    super('The account request could not be completed.')
    this.status = status
    this.errors = errors
    this.code = code
  }
}

async function readResponse(response: Response): Promise<Record<string, unknown>> {
  const data: unknown = await response.json().catch(() => null)
  if (!response.ok) {
    const errors: Record<string, string[]> = {}
    if (data && typeof data === 'object' && 'errors' in data && data.errors && typeof data.errors === 'object') {
      for (const [key, value] of Object.entries(data.errors)) {
        if (Array.isArray(value) && value.every(item => typeof item === 'string')) errors[key] = value
      }
    }
    const code = data && typeof data === 'object' && 'code' in data && typeof data.code === 'string' ? data.code : ''
    throw new AuthError(response.status, errors, code)
  }
  if (!data || typeof data !== 'object' || Array.isArray(data)) throw new AuthError(502, {}, 'auth_response_invalid')
  return data as Record<string, unknown>
}

export async function loadUser(): Promise<Account | null> {
  const response = await apiRequest('/me')
  if (response.status === 401) return null
  const { data } = await readResponse(response)
  if (!data || typeof data !== 'object' || !('id' in data) || typeof data.id !== 'string'
    || !('name' in data) || typeof data.name !== 'string' || !('email' in data) || typeof data.email !== 'string'
    || !('email_verified' in data) || typeof data.email_verified !== 'boolean') throw new AuthError(502)
  return data as Account
}

export async function postAuth(path: string, fields: Record<string, string> = {}): Promise<{ status: string }> {
  const csrf = await initializeCsrf()
  if (!csrf.ok) throw new AuthError(csrf.status)
  if (csrf.status !== 204) throw new AuthError(502, {}, 'auth_response_invalid')
  if (!getCsrfToken()) throw new AuthError(419, {}, 'session_cookie_unavailable')
  const data = await readResponse(await apiRequest(path, { method: 'POST', body: JSON.stringify(fields) }))
  if (typeof data.status !== 'string') throw new AuthError(502)
  return { status: data.status }
}

export function authMessage(error: unknown): string {
  if (!(error instanceof AuthError)) return 'We couldn’t connect. Check your connection and try again.'
  if (error.code === 'verification_delivery_unavailable') return 'We couldn’t send the verification email. Please try again shortly.'
  if (error.code === 'account_configuration_unavailable') return 'Account registration is temporarily unavailable. Please try again later.'
  if (error.code === 'session_cookie_unavailable') return 'Your browser couldn’t set a session cookie. Allow cookies for this site, then try again.'
  if (error.code === 'auth_response_invalid') return 'The account service returned an unexpected response. Please try again shortly.'
  if (error.status === 419) return 'We couldn’t confirm your browser session. Refresh the page and try again.'
  if (error.status === 401) return 'Your session ended. Log in again to continue.'
  if (error.status === 429) return 'Too many attempts. Wait a minute before trying again.'
  if (error.status >= 500) return 'The account service is unavailable. Please try again shortly.'
  return 'We couldn’t complete that request. Check the details below and try again.'
}

const messages: Record<string, string> = {
  registration_unavailable: 'We couldn’t register these details. Try logging in or use a different email.',
  invalid_credentials: 'Check your email and password and try again.',
  otp_invalid: 'That code doesn’t match. Check all six digits.',
  otp_expired: 'That code expired. Request a new code.',
  otp_attempts_exhausted: 'This code has reached its attempt limit. Request a new code.',
  otp_unavailable: 'Request a new code to continue.',
  otp_cooldown: 'Please wait 60 seconds before requesting another code.',
}

export function fieldMessage(value: string): string {
  return messages[value] ?? (value.includes('_') ? 'Check this value and try again.' : value)
}

const sentKey = 'budget-planner-verification-sent-at'
let lastSentAt = 0

export function markVerificationSent(): void {
  lastSentAt = Date.now()
  try { sessionStorage.setItem(sentKey, String(lastSentAt)) } catch { /* The server owns cooldown enforcement. */ }
}

export function clearVerificationCooldown(): void {
  lastSentAt = 0
  try { sessionStorage.removeItem(sentKey) } catch { /* Storage must not block verification or logout. */ }
}

export function readVerificationCooldown(): number {
  let stored = 0
  try { stored = Number(sessionStorage.getItem(sentKey)) || 0 } catch { /* Use this page's timestamp. */ }
  const now = Date.now()
  const timestamp = Math.max(lastSentAt, stored > 0 && stored <= now ? stored : 0)
  return Math.min(60, Math.max(0, Math.ceil((timestamp + 60_000 - now) / 1000)))
}

export function validateRegistration(fields: Record<string, string>): Record<string, string> {
  const errors: Record<string, string> = {}
  if (!fields.name?.trim()) errors.name = 'Enter your full name.'
  else if (Array.from(fields.name.trim()).length > 100) errors.name = 'Use 100 characters or fewer.'
  const length = Array.from(fields.password ?? '').length
  if (length < 12 || length > 128) errors.password = 'Use 12–128 characters.'
  if (fields.password !== fields.password_confirmation) errors.password_confirmation = 'Your passwords don’t match.'
  return errors
}

export function oauthMessage(reason: string | null): string {
  if (reason === 'state') return 'Google sign-in couldn’t be confirmed. Start again using the Google button; don’t refresh the callback page.'
  if (reason === 'cancelled') return 'Google sign-in was cancelled. You can try again or use the form.'
  if (reason === 'provider') return 'Google sign-in is temporarily unavailable. Try again shortly or use the form.'
  if (reason === 'identity') return 'Google couldn’t finish setting up this account. Try again or use the form.'
  return 'Google sign-up wasn’t completed. Try again or use the form.'
}
