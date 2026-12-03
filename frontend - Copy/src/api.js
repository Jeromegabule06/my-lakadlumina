const BASE = (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1')
  ? 'http://localhost/gabule-system/api'
  : '/api';
export async function api(path, { method = 'GET', body, params } = {}) {
  let url = BASE + '/' + String(path).replace(/^\//, '');
  if (params) {
    const qs = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => {
      if (v !== undefined && v !== null && v !== '') qs.append(k, v);
    });
    const s = qs.toString();
    if (s) url += '?' + s;
  }
  const res = await fetch(url, {
    method, credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
    body: body ? JSON.stringify(body) : undefined,
  });
  let j = {};
  try { j = await res.json(); } catch { j = {}; }
  if (!res.ok) throw new Error(j.error || j.message || 'Server error');
  return j;
}