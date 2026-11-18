import { apiRequest, initializeCsrf } from './api.ts'

export type Account = { id: string; name: string; email: string; email_verified: boolean }

export class AuthError extends Error {
  status: number
  errors: Record<string, string[]>

  constructor(status: number, errors: Record<string, string[]> = {}) {
    super('The account request could not be completed.')
    this.status = status
    this.errors = errors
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
    throw new AuthError(response.status, errors)
  }
  if (!data || typeof data !== 'object' || Array.isArray(data)) throw new AuthError(502)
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
  const data = await readResponse(await apiRequest(path, { method: 'POST', body: JSON.stringify(fields) }))
  if (typeof data.status !== 'string') throw new AuthError(502)
  return { status: data.status }
}

export function authMessage(error: unknown): string {
  if (!(error instanceof AuthError)) return 'We couldn’t connect. Check your connection and try again.'
  if (error.status === 419) return 'Your session expired. Refresh the page, then try again.'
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
