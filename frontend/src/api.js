// The only file that talks to the server.

export class ApiError extends Error {
  constructor(message, status, errors) {
    super(message)
    this.status = status
    this.errors = errors ?? {}
  }
}

async function request(method, path, body) {
  const headers = {
    Accept: 'application/json',
    // Our CSRF protection. The server refuses changes without it.
    'X-Requested-With': 'iris',
    // ngrok's free plan shows a warning page to browsers. This header skips it
    // for API calls, which would otherwise receive that page instead of data.
    'ngrok-skip-browser-warning': '1',
  }

  const isUpload = body instanceof FormData
  if (body && !isUpload) headers['Content-Type'] = 'application/json'

  let response
  try {
    response = await fetch(`/api/${path}`, {
      method,
      headers,
      body: isUpload ? body : body && JSON.stringify(body),
    })
  } catch {
    throw new ApiError('Iris cannot be reached. Check your connection and that your computer is on.', 0)
  }

  const data = await response.json().catch(() => null)

  if (!response.ok || data === null) {
    // Logged out in the meantime (expired, or password changed): tell the app.
    if (response.status === 401 && path !== 'auth/login') window.dispatchEvent(new Event('iris:logged-out'))
    throw new ApiError(data?.message || 'Something went wrong on the server. Try again.', response.status, data?.errors)
  }

  return data
}

export const api = {
  get: (path) => request('GET', path),
  post: (path, body) => request('POST', path, body),
  put: (path, body) => request('PUT', path, body),
  patch: (path, body) => request('PATCH', path, body),
  delete: (path) => request('DELETE', path),
  uploadScan: (recordId, file) => {
    const form = new FormData()
    form.append('file', file)
    return request('POST', `records/${recordId}/attachments`, form)
  },
}
