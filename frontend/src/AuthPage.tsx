import { useEffect, useRef, useState, type FormEvent } from 'react'
import { ArrowLeft, Check, Eye, EyeOff, House, LayoutDashboard, LockKeyhole, LogOut, UserRound, Wallet } from 'lucide-react'
import { startGoogleAuthentication } from './lib/api'
import { AuthError, authMessage, clearVerificationCooldown, fieldMessage, loadUser, markVerificationSent, oauthMessage, postAuth, readVerificationCooldown, validateRegistration, type Account } from './lib/auth'
import './AuthPage.css'

function GoogleButton({ busy }: { busy: boolean }) {
  const [starting, setStarting] = useState(false)
  const lock = useRef(false)
  useEffect(() => {
    const reset = () => { lock.current = false; setStarting(false) }
    window.addEventListener('pageshow', reset)
    return () => window.removeEventListener('pageshow', reset)
  }, [])
  return <button className="auth-button auth-secondary" type="button" disabled={busy || starting} onClick={() => {
    if (lock.current) return
    lock.current = true; setStarting(true); startGoogleAuthentication()
  }}>
    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24"><path fill="currentColor" d="M21.6 12.2c0-.7-.1-1.4-.2-2.1H12v4h5.4a4.6 4.6 0 0 1-2 3v2.5h3.3c1.9-1.8 2.9-4.3 2.9-7.4ZM12 22c2.7 0 5-.9 6.7-2.4L15.4 17c-.9.6-2 1-3.4 1-2.6 0-4.8-1.8-5.6-4.2H3v2.6A10 10 0 0 0 12 22ZM6.4 13.8a6 6 0 0 1 0-3.6V7.6H3a10 10 0 0 0 0 8.8l3.4-2.6ZM12 6c1.5 0 2.8.5 3.8 1.5l2.9-2.9A9.5 9.5 0 0 0 12 2a10 10 0 0 0-9 5.6l3.4 2.6A6 6 0 0 1 12 6Z" /></svg>
    {starting ? 'Opening Google…' : 'Continue with Google'}
  </button>
}

function PasswordField({ label, name, hint, error, busy }: { label: string; name: string; hint?: string; error?: string; busy: boolean }) {
  const [visible, setVisible] = useState(false)
  return <div className="auth-field">
    <label htmlFor={name}>{label}</label>
    <div className="password-control">
      <input id={name} name={name} type={visible ? 'text' : 'password'} autoComplete={name === 'login_password' ? 'current-password' : 'new-password'} required minLength={name === 'login_password' ? undefined : 12} maxLength={256} disabled={busy} aria-invalid={!!error} aria-describedby={error || hint ? `${name}-hint` : undefined} />
      <button type="button" className="password-visibility" aria-label={visible ? `Hide ${label.toLowerCase()}` : `Show ${label.toLowerCase()}`} aria-pressed={visible} onClick={() => setVisible(!visible)}>{visible ? <EyeOff aria-hidden="true" /> : <Eye aria-hidden="true" />}</button>
    </div>
    {(error || hint) && <p className={error ? 'field-error' : 'auth-hint'} id={`${name}-hint`}>{error || hint}</p>}
  </div>
}

export default function AuthPage() {
  const path = window.location.pathname.replace(/\/$/, '')
  const login = path === '/login'
  const verification = path === '/verify-email'
  const dashboard = path === '/dashboard'
  const [user, setUser] = useState<Account | null>(null)
  const [loading, setLoading] = useState(true)
  const [bootError, setBootError] = useState('')
  const [pending, setPending] = useState(false)
  const [message, setMessage] = useState('')
  const [success, setSuccess] = useState('')
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [retry, setRetry] = useState(0)
  const [online, setOnline] = useState(navigator.onLine)
  const [seconds, setSeconds] = useState(0)
  const alert = useRef<HTMLDivElement>(null)
  const submitting = useRef(false)
  const [oauthError, setOauthError] = useState(() => new URLSearchParams(window.location.search).get('oauth_error'))

  useEffect(() => {
    let alive = true
    loadUser().then(account => {
      if (!alive) return
      if (account?.email_verified && !dashboard) { window.location.replace('/dashboard'); return }
      if (account && !account.email_verified && !verification) { window.location.replace('/verify-email'); return }
      setUser(account)
      setLoading(false)
    }).catch(error => { if (alive) { setBootError(authMessage(error)); setLoading(false) } })
    return () => { alive = false }
  }, [dashboard, verification, retry])

  useEffect(() => {
    const update = () => setOnline(navigator.onLine)
    window.addEventListener('online', update)
    window.addEventListener('offline', update)
    return () => { window.removeEventListener('online', update); window.removeEventListener('offline', update) }
  }, [])

  useEffect(() => {
    if (!verification) return
    const tick = () => {
      setSeconds(readVerificationCooldown())
    }
    tick()
    const timer = window.setInterval(tick, 1000)
    return () => window.clearInterval(timer)
  }, [verification])

  useEffect(() => { if (message) alert.current?.focus() }, [message])

  function rememberSent() { markVerificationSent(); setSeconds(60) }

  function showError(error: unknown) {
    setMessage(authMessage(error))
    if (error instanceof AuthError) {
      setErrors(Object.fromEntries(Object.entries(error.errors).map(([field, messages]) => [field, fieldMessage(messages[0] ?? '')])))
      if (error.errors.otp?.includes('otp_cooldown')) rememberSent()
    }
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (submitting.current || !online) return
    setMessage(''); setSuccess(''); setErrors({})
    const data = new FormData(event.currentTarget)
    const value = (key: string) => String(data.get(key) ?? '')
    if (!login && !verification) {
      const validation = validateRegistration(Object.fromEntries(data.entries()) as Record<string, string>)
      if (Object.keys(validation).length) { setErrors(validation); setMessage('Check the highlighted fields.'); return }
    }
    submitting.current = true
    setPending(true)
    try {
      if (verification) {
        const result = await postAuth('/email/verify-otp', { otp: value('otp') })
        if (result.status !== 'verified') throw new AuthError(502)
        clearVerificationCooldown()
        window.location.assign('/dashboard')
      } else if (login) {
        const result = await postAuth('/login', { email: value('email'), password: value('login_password') })
        if (!['authenticated', 'verification_required'].includes(result.status)) throw new AuthError(502)
        window.location.assign(result.status === 'authenticated' ? '/dashboard' : '/verify-email')
      } else {
        const result = await postAuth('/register', { name: value('name'), email: value('email'), password: value('password'), password_confirmation: value('password_confirmation') })
        if (result.status !== 'verification_required') throw new AuthError(502)
        rememberSent()
        window.location.assign('/verify-email')
      }
    } catch (error) { showError(error) } finally { submitting.current = false; setPending(false) }
  }

  async function resend() {
    if (submitting.current || !online || seconds > 0) return
    submitting.current = true
    setPending(true); setMessage(''); setErrors({}); setSuccess('')
    try {
      const result = await postAuth('/email/resend-otp')
      if (result.status === 'verified') { clearVerificationCooldown(); window.location.assign('/dashboard'); return }
      if (result.status !== 'otp_sent') throw new AuthError(502)
      rememberSent(); setSuccess('A new code has been sent. Use the most recent email.')
    } catch (error) { showError(error) } finally { submitting.current = false; setPending(false) }
  }

  async function logout() {
    if (submitting.current || !online) return
    submitting.current = true
    setPending(true); setMessage('')
    try { await postAuth('/logout'); clearVerificationCooldown(); window.location.assign('/login') }
    catch (error) { showError(error) }
    finally { submitting.current = false; setPending(false) }
  }

  const busy = pending || loading || !online
  const sessionMissing = !loading && !bootError && !user && (verification || dashboard)

  return <div className="account-layout">
    <aside className="account-sidebar">
      <a className="account-brand" href="/"><Wallet aria-hidden="true" />Budget Planner</a>
      <div className="account-intro"><p className="account-eyebrow">Built for student life</p><h2>Make every peso count.</h2><p>Plan your allowance. Record what you spend. Keep a clear view of what is left.</p></div>
      <nav aria-label="Account navigation">
        <a href="/"><House aria-hidden="true" />Home</a>
        {dashboard && <><a href="/dashboard" aria-current="page"><LayoutDashboard aria-hidden="true" />Overview</a><a href="#account"><UserRound aria-hidden="true" />Your account</a></>}
      </nav>
      <p className="account-security"><LockKeyhole aria-hidden="true" />Financial data is stored encrypted.</p>
    </aside>
    <main className="account-main">
      <a className="account-back" href="/"><ArrowLeft aria-hidden="true" />Back to home</a>
      <section className="auth-panel" aria-labelledby="account-title">
        <header><p className="account-eyebrow">{dashboard ? 'Your account' : verification ? 'One more step' : login ? 'Welcome back' : 'Start with a plan'}</p><h1 id="account-title">{dashboard ? user?.email_verified ? 'Your account is ready.' : 'Your account' : verification ? 'Check your email' : login ? 'Log in' : 'Create your account'}</h1><p>{dashboard ? user?.email_verified ? 'You’re signed in to Budget Planner.' : 'Checking access to your account.' : verification ? `Enter the six-digit code${user ? ` sent to ${user.email}` : ' from your email'}.` : login ? 'Pick up where you left off.' : 'A clearer view of your allowance starts here.'}</p></header>
        {!online && <div className="auth-notice" role="status">You’re offline. Connect to continue; your form entries are still here.</div>}
        {(message || oauthError !== null) && <div className="auth-error" role="alert" ref={alert} tabIndex={-1}>{message || oauthMessage(oauthError)}{errors.request && <p>{errors.request}</p>}</div>}
        {success && <p className="auth-notice" role="status"><Check aria-hidden="true" />{success}</p>}
        {loading ? <div className="auth-loading" role="status"><span className="auth-skeleton" /><span className="auth-skeleton" /><p>Checking your session…</p></div>
          : bootError ? <div role="alert"><p>{bootError}</p><button className="auth-button auth-secondary" type="button" onClick={() => { setBootError(''); setLoading(true); setRetry(retry + 1) }}>Try again</button></div>
          : sessionMissing ? <div className="auth-notice"><p>Your session ended. Log in to continue.</p><a href="/login">Log in</a><span> · </span><a href="/signup">Create an account</a></div>
          : dashboard && user ? <div className="account-details" id="account"><div className="account-verified"><Check aria-hidden="true" />Email verified</div><dl><div><dt>Name</dt><dd>{user.name}</dd></div><div><dt>Email</dt><dd>{user.email}</dd></div></dl><p>Your account is ready for budgeting. The planner and expense screens are still being built.</p><button className="auth-button auth-secondary" type="button" onClick={logout} disabled={busy}><LogOut aria-hidden="true" />{pending ? 'Logging out…' : 'Log out'}</button></div>
          : <>
            <form onSubmit={submit} onInput={event => {
              const name = (event.target as HTMLInputElement).name
              setMessage(''); setSuccess(''); setOauthError(null)
              setErrors(previous => { const next = { ...previous }; delete next[name]; return next })
            }} aria-busy={pending}>
              {verification ? <div className="auth-field"><label htmlFor="otp">Verification code</label><input id="otp" name="otp" className="otp-input" type="text" inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{6}" minLength={6} maxLength={6} required disabled={busy} aria-invalid={!!errors.otp} aria-describedby="otp-help" /><p id="otp-help" className={errors.otp ? 'field-error' : 'auth-hint'}>{errors.otp || 'Six digits. The code expires after 10 minutes.'}</p></div>
                : <>{!login && <div className="auth-field"><label htmlFor="name">Full name</label><input id="name" name="name" autoComplete="name" required maxLength={200} disabled={busy} aria-invalid={!!errors.name} aria-describedby={errors.name ? 'name-error' : undefined} />{errors.name && <p className="field-error" id="name-error">{errors.name}</p>}</div>}
                  <div className="auth-field"><label htmlFor="email">Email</label><input id="email" name="email" type="email" autoComplete="email" required maxLength={254} disabled={busy} aria-invalid={!!errors.email} aria-describedby={errors.email ? 'email-error' : undefined} />{errors.email && <p className="field-error" id="email-error">{errors.email}</p>}</div>
                  <PasswordField label="Password" name={login ? 'login_password' : 'password'} hint={login ? undefined : 'Use 12–128 characters.'} error={errors.password} busy={busy} />
                  {!login && <PasswordField label="Confirm password" name="password_confirmation" error={errors.password_confirmation} busy={busy} />}
                </>}
              <button className="auth-button auth-primary" disabled={busy} type="submit">{pending ? 'Please wait…' : verification ? 'Verify email' : login ? 'Log in' : 'Create account'}</button>
            </form>
            {verification ? <div className="verification-actions"><button className="auth-link-button" type="button" disabled={busy || seconds > 0} onClick={resend}>{seconds > 0 ? `Resend code in ${seconds}s` : 'Resend code'}</button><button className="auth-link-button" type="button" disabled={busy} onClick={logout}>Use a different account</button></div>
              : <><div className="auth-divider"><span>or</span></div><GoogleButton busy={busy} /><p className="auth-switch">{login ? 'New here?' : 'Already have an account?'} <a href={login ? '/signup' : '/login'}>{login ? 'Create an account' : 'Log in'}</a></p></>}
          </>}
        <p className="auth-encryption"><LockKeyhole aria-hidden="true" />Financial data is stored encrypted.</p>
      </section>
    </main>
  </div>
}
