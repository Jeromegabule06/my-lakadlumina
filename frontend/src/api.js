/**
 * FRONTEND -> PHP API BRIDGE
 * -------------------------------------------------------------------------
 * Components in App.jsx call api('login.php'), api('challenges.php'), etc.
 * This file is the single place that turns those calls into HTTP requests.
 *
 * IMPORTANT: use only relative /api/... paths.
 * - Vite localhost:5173 forwards /api to the XAMPP folder using vite.config.js.
 * - Online: the browser sends /api to the same domain hosting the React app.
 * No localhost hostname or deployment hostname is hard-coded here.
 */

const API_BASE = '/api'

/**
 * Shared request function:
 * 1. Builds the URL for the requested PHP file.
 * 2. Adds query-string parameters for GET filters and pagination.
 * 3. Sends JSON to PHP for POST/PUT requests.
 * 4. Includes the browser's PHP session cookie (credentials: same-origin).
 * 5. Converts the JSON response into a JavaScript object.
 * 6. Throws a useful error if PHP returns a non-2xx HTTP status.
 */
export async function api(path, { method = 'GET', body, params } = {}) {
  const cleanPath = String(path).replace(/^\/+/, '')
  let url = `${API_BASE}/${cleanPath}`

  if (params) {
    const query = new URLSearchParams()
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        query.append(key, value)
      }
    })
    const queryString = query.toString()
    if (queryString) url += `?${queryString}`
  }

  const options = {
    method,
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json' },
  }

  // GET and DELETE usually have no JSON body. POST and PUT send the form data.
  if (body !== undefined) options.body = JSON.stringify(body)

  const response = await fetch(url, options)

  // Some PHP errors may return an HTML error page, so JSON parsing is guarded.
  let result = {}
  try {
    result = await response.json()
  } catch {
    result = {}
  }

  if (!response.ok) {
    const error = new Error(result.error || result.message || `Request failed (${response.status})`)
    error.status = response.status
    throw error
  }

  return result
}
