// One place for every request to the PHP API.
// Always a relative /api path: Vite forwards it to XAMPP locally (see vite.config.js),
// and on staging/production /api is on the same domain. Never hard-code http://localhost.
// credentials: 'include' sends the PHP session cookie, so the server knows who is logged in.
const BASE = '/api';

export class ApiError extends Error {
  constructor(message, status) {
    super(message);
    this.status = status;
  }
}

export async function api(file, { method = 'GET', body, params } = {}) {
  const clean = Object.entries(params || {}).filter(([, v]) => v !== '' && v != null);
  const qs = clean.length ? '?' + new URLSearchParams(clean) : '';
  let res;
  try {
    res = await fetch(`${BASE}/${file}${qs}`, {
      method,
      credentials: 'include',
      headers: body ? { 'Content-Type': 'application/json' } : undefined,
      body: body ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError('Cannot reach the server. Is XAMPP running?', 0);
  }
  let json = null;
  try { json = await res.json(); } catch { /* PHP sent something that is not JSON */ }
  if (!res.ok || json?.ok === false) {
    throw new ApiError(json?.error || `Request failed (${res.status})`, res.status);
  }
  return json;
}