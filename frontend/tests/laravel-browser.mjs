// Real Laravel QA server with a dedicated PostgreSQL database and loopback-only mail capture.
// No production database, encryption keys, provider credentials or email transport are used.
import fs from 'node:fs'
import os from 'node:os'
import path from 'node:path'
import net from 'node:net'
import { spawn } from 'node:child_process'
import { fileURLToPath } from 'node:url'

const backend = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../backend')
const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'budget-planner-qa-'))

let sequence = 0
const smtp = net.createServer(socket => {
  socket.write('220 localhost QA mail capture\r\n')
  let buffer = '', data = false
  socket.on('data', chunk => {
    buffer += chunk.toString()
    while (buffer.includes('\r\n')) {
      if (data) {
        const end = buffer.indexOf('\r\n.\r\n')
        if (end < 0) return
        fs.writeFileSync(path.join(directory, `mail-${++sequence}.eml`), buffer.slice(0, end))
        buffer = buffer.slice(end + 5); data = false
        socket.write('250 Message captured locally\r\n')
      } else {
        const end = buffer.indexOf('\r\n'), line = buffer.slice(0, end)
        buffer = buffer.slice(end + 2)
        if (/^(EHLO|HELO)/i.test(line)) socket.write('250-localhost\r\n250 OK\r\n')
        else if (/^DATA$/i.test(line)) { data = true; socket.write('354 End with a dot\r\n') }
        else if (/^QUIT$/i.test(line)) { socket.end('221 Bye\r\n'); return }
        else socket.write('250 OK\r\n')
      }
    }
  })
  socket.on('error', () => {})
})
smtp.listen(2526, '127.0.0.1', () => {
  const server = spawn('php', [path.join(backend, 'tests/Support/postgres-qa.php'), ...process.argv.slice(2)], {
    cwd: backend, stdio: ['ignore', 'pipe', 'pipe'], windowsHide: true,
  })
  let childPid
  server.stdout.on('data', chunk => { const match = String(chunk).match(/QA_CHILD_PID=(\d+)/); if (match) childPid = Number(match[1]) })
  server.stdout.pipe(process.stdout)
  server.stderr.pipe(process.stderr)
  process.stdout.write(`Local Laravel QA backend: http://127.0.0.1:8000\nCaptured emails: ${directory}\nNo real email delivery.\n`)
  const stop = () => { if (childPid) { try { process.kill(childPid) } catch {} } server.kill(); smtp.close(); process.exit(0) }
  process.on('SIGINT', stop)
  process.on('SIGTERM', stop)
  server.on('exit', code => { smtp.close(); process.exit(code || 0) })
})
smtp.on('error', error => { process.stderr.write(error.message); process.exit(1) })
