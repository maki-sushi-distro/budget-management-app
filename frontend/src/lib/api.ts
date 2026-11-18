const API_BASE = "/api/v1"
const SAFE_METHODS = new Set(["GET", "HEAD", "OPTIONS"])

function cookie(name: string): string | null {
  const prefix = `${encodeURIComponent(name)}=`
  const value = document.cookie
    .split("; ")
    .find((entry) => entry.startsWith(prefix))
    ?.slice(prefix.length)

  return value ? decodeURIComponent(value) : null
}

export function initializeCsrf(): Promise<Response> {
  return fetch("/sanctum/csrf-cookie", {
    credentials: "include",
    headers: { Accept: "application/json" },
  })
}

export function apiRequest(path: string, init: RequestInit = {}): Promise<Response> {
  const method = (init.method ?? "GET").toUpperCase()
  const headers = new Headers(init.headers)

  headers.set("Accept", "application/json")

  if (init.body && !(init.body instanceof FormData) && !headers.has("Content-Type")) {
    headers.set("Content-Type", "application/json")
  }

  if (!SAFE_METHODS.has(method)) {
    const token = cookie("XSRF-TOKEN")

    if (token) {
      headers.set("X-XSRF-TOKEN", token)
    }
  }

  const normalizedPath = path.startsWith("/") ? path : `/${path}`

  return fetch(`${API_BASE}${normalizedPath}`, {
    ...init,
    credentials: "include",
    headers,
  })
}

export function startGoogleAuthentication(): void {
  window.location.assign("/auth/google/redirect")
}
