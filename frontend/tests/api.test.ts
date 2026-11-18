import assert from "node:assert/strict"
import test from "node:test"

import { apiRequest, initializeCsrf, startGoogleAuthentication } from "../src/lib/api.ts"

test("initializes CSRF and sends authenticated API requests through the Vercel proxy", async () => {
  const requests: Array<{ input: string; init?: RequestInit }> = []

  globalThis.fetch = async (input, init) => {
    requests.push({ input: String(input), init })

    return new Response(null, { status: 204 })
  }
  Object.defineProperty(globalThis, "document", {
    configurable: true,
    value: { cookie: "XSRF-TOKEN=secure%20token" },
  })

  await initializeCsrf()
  await apiRequest("/login", {
    method: "POST",
    body: JSON.stringify({ email: "person@example.com", password: "secret" }),
  })

  assert.equal(requests[0].input, "/sanctum/csrf-cookie")
  assert.equal(requests[0].init?.credentials, "include")
  assert.equal(requests[1].input, "/api/v1/login")
  assert.equal(requests[1].init?.credentials, "include")

  const headers = new Headers(requests[1].init?.headers)
  assert.equal(headers.get("Accept"), "application/json")
  assert.equal(headers.get("Content-Type"), "application/json")
  assert.equal(headers.get("X-XSRF-TOKEN"), "secure token")
})

test("starts Google authentication through the same-origin proxy", () => {
  let destination = ""

  Object.defineProperty(globalThis, "window", {
    configurable: true,
    value: { location: { assign: (url: string) => { destination = url } } },
  })

  startGoogleAuthentication()

  assert.equal(destination, "/auth/google/redirect")
})
