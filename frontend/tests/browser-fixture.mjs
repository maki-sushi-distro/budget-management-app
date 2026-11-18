// Local UI test fixture only. No database, mail, credentials, or real Google access.
import { createServer } from 'node:http'
import { randomUUID } from 'node:crypto'

const sessions = new Map()
createServer(async (req, res) => {
  const send = (status, body, headers = {}) => { res.writeHead(status, { 'Content-Type': 'application/json', ...headers }); res.end(JSON.stringify(body)) }
  const sid = req.headers.cookie?.match(/fixture-session=([^;]+)/)?.[1]
  const user = sessions.get(sid)
  if (req.url === '/sanctum/csrf-cookie') { res.writeHead(204, { 'Set-Cookie': 'XSRF-TOKEN=fixture-only; Path=/; SameSite=Lax' }); res.end(); return }
  if (req.url === '/api/v1/me') { send(user ? 200 : 401, user ? { data: user } : { message: 'Unauthenticated' }); return }
  if (req.url === '/auth/google/redirect') { res.writeHead(302, { Location: '/signup?oauth_error=fixture_only' }); res.end(); return }
  let raw = ''
  for await (const chunk of req) raw += chunk
  let body
  try { body = JSON.parse(raw || '{}') } catch { send(400, {}); return }
  if (req.url === '/api/v1/register') {
    if (body.email === 'used@example.com') { send(422, { errors: { email: ['registration_unavailable'] } }); return }
    const id = randomUUID()
    sessions.set(id, { id, name: body.name, email: body.email, email_verified: false })
    send(201, { status: 'verification_required' }, { 'Set-Cookie': `fixture-session=${id}; Path=/; HttpOnly; SameSite=Lax` }); return
  }
  if (req.url === '/api/v1/login') {
    send(422, { errors: { email: ['invalid_credentials'] } }); return
  }
  if (req.url === '/api/v1/email/verify-otp') {
    if (!user) { send(401, {}); return }
    if (body.otp !== '004821') { send(422, { errors: { otp: ['otp_invalid'] } }); return }
    user.email_verified = true; send(200, { status: 'verified' }); return
  }
  if (req.url === '/api/v1/email/resend-otp') { send(user ? 200 : 401, { status: 'otp_sent' }); return }
  if (req.url === '/api/v1/logout') { sessions.delete(sid); send(200, { status: 'logged_out' }); return }
  send(404, {})
}).listen(8000, '127.0.0.1', () => process.stdout.write('Synthetic UI fixture on 127.0.0.1:8000. OTP 004821. Stop after browser QA.\n'))
