/**
 * LAKAD LUMINA FRONTEND
 * -------------------------------------------------------------------------
 * This file is the React screen/controller for the application.
 *
 * useState stores what the user currently sees (login, tab, forms, lists).
 * useEffect loads data when the signed-in user, selected challenge, or page
 * changes. Every api(...) call goes through ./api.js and reaches a PHP file
 * inside the root /api folder.
 *
 * Examples of the connection:
 * - login form -> api('login.php') -> PHP session -> setUser(...)
 * - challenge list -> api('challenges.php') -> MySQL -> setChs(...)
 * - step log form -> api('daily_logs.php') -> PHP validation -> MySQL
 * - leaderboard -> api('leaderboard.php') -> SQL totals -> setBoard(...)
 *
 * React is responsible for display and interaction. PHP must still validate
 * every important rule because a user can bypass React and call the API directly.
 */
import { useState, useEffect } from 'react';
import './App.css';
import { api } from './api';

const GOAL = 10000;
const today = () => new Date().toLocaleDateString('en-CA');
// force redeploy 2 - Dec 2
const DEMO_ACCOUNTS = [
  { key: 'organizer', emoji: '👑', name: 'Jerome Gabule', role: 'ORGANIZER', email: 'admin@admin.com', password: 'admin@123', desc: 'Create challenges • Manage walkers' },
  { key: 'participant', emoji: '🚶', name: 'Ireneo Dagatan', role: 'PARTICIPANT', email: 'ireneodagatan@gmail.com', password: 'student@123', desc: 'Sample participant' },
];
const WORLD = [
  { flag: '🇵🇭', city: 'Manila', walkers: '12,480' },
  { flag: '🇯🇵', city: 'Tokyo', walkers: '8,210' },
  { flag: '🇦🇪', city: 'Dubai', walkers: '6,340' },
  { flag: '🇬🇧', city: 'London', walkers: '5,120' },
  { flag: '🇺🇸', city: 'New York', walkers: '4,890' },
];

function weeklySteps(logs) {
  const now = new Date();
  const monday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - ((now.getDay() + 6) % 7));
  const totals = [0, 0, 0, 0, 0, 0, 0];
  logs.forEach((l) => {
    const [y, m, d] = String(l.log_date).split('-').map(Number);
    const diff = Math.round((new Date(y, m - 1, d) - monday) / 86400000);
    if (diff >= 0 && diff < 7) totals[diff] += parseInt(l.steps) || 0;
  });
  return totals;
}

function Pager({ meta, page, setPage }) {
  const pages = Math.max(1, Math.ceil((meta?.total || 0) / (meta?.limit || 20)));
  if (pages <= 1) return null;
  return (
    <div className="pager">
      <button className="btn-light" disabled={page <= 1} onClick={() => setPage(page - 1)}>← Prev</button>
      <span className="muted">Page {page} of {pages}</span>
      <button className="btn-light" disabled={page >= pages} onClick={() => setPage(page + 1)}>Next →</button>
    </div>
  );
}

export default function App() {
  const [user, setUser] = useState(null);
  const [booting, setBooting] = useState(true);
  const [view, setView] = useState('login');
  const [tab, setTab] = useState('dashboard');
  const [auth, setAuth] = useState({ name: '', email: '', password: '' });
  const [showPass, setShowPass] = useState(false);
  const [msg, setMsg] = useState('');
  const [busy, setBusy] = useState(false);
  const [sidebar, setSidebar] = useState(false);
  const [q, setQ] = useState('');
  const [page, setPage] = useState(1);
  const [tick, setTick] = useState(0);
  const [cid, setCid] = useState(0);
  const [chs, setChs] = useState({ data: [] });
  const [board, setBoard] = useState([]);
  const [logs, setLogs] = useState({ data: [], total: 0, total_steps: 0 });
  const [people, setPeople] = useState({ data: [] });
  const [steps, setSteps] = useState('');
  const [note, setNote] = useState(''); // ADD ONLY — notes input for Log your steps
  const [logDate, setLogDate] = useState(today());
  const [editLog, setEditLog] = useState(null);
  const [chForm, setChForm] = useState(null);
  const [pForm, setPForm] = useState(null);
  const [tempPw, setTempPw] = useState(null);
  const [demoKey, setDemoKey] = useState('organizer');
  // ===== PROFILE IMAGE-PICKER (top-right, like screenshot) — saved in browser, no backend change =====
  const [avatarUrl, setAvatarUrl] = useState(() => { try { return localStorage.getItem('lakad-avatar') || ''; } catch { return ''; } });
  const onPickAvatar = (e) => { const f = e.target.files && e.target.files[0]; if (!f) return; const rd = new FileReader(); rd.onload = () => { const url = rd.result; setAvatarUrl(url); try { localStorage.setItem('lakad-avatar', url); } catch {} }; rd.readAsDataURL(f); };

  const isOrg = String(user?.role || '').toLowerCase() === 'organizer';
  const refresh = () => setTick((t) => t + 1);
  const onErr = (e) => { setMsg(e.message); if (e.status === 401) { setUser(null); setView('login'); } };
  const run = async (fn, ok) => {
    setBusy(true);
    try { const r = await fn(); if (ok) setMsg(typeof ok === 'function' ? ok(r) : ok); refresh(); return r; }
    catch (e) { onErr(e); } finally { setBusy(false); }
  };
  const go = (t) => { setTab(t); setQ(''); setPage(1); setSidebar(false); };

  useEffect(() => { if (!msg) return; const t = setTimeout(() => setMsg(''), 4500); return () => clearTimeout(t); }, [msg]);
  // On page refresh, ask PHP whether the browser still has a valid session.
  // If the session cookie is valid, users.php?me=1 returns the signed-in user.
  useEffect(() => { api('users.php', { params: { me: 1 } }).then((j) => { setUser(j.user); setView('app'); }).catch(() => {}).finally(() => setBooting(false)); }, []);
  // CHALLENGE DATA:
  // When a user signs in or opens the Challenges tab, request challenge rows.
  // PHP adds `joined` based on the current session user; React stores them in chs.
  useEffect(() => {
    if (!user) return; const on = tab === 'challenges';
    api('challenges.php', { params: { search: on ? q : '', page: on ? page : 1 } }).then((j) => { setChs(j); setCid((c) => c || (j.data.find((x) => x.joined) || j.data[0])?.id || 0); }).catch(onErr);
  }, [user, tab, q, page, tick]);
  // LEADERBOARD DATA:
  // The selected challenge ID is sent to leaderboard.php. SQL calculates totals;
  // React only saves and displays the returned ranking.
  useEffect(() => { if (!user || !cid) return; api('leaderboard.php', { params: { challenge_id: cid } }).then((j) => setBoard(j.data)).catch(onErr); }, [user, cid, tick]);
  // DAILY LOG DATA:
  // Load logs only when a signed-in user has selected a challenge and is viewing
  // the dashboard/logs. The PHP endpoint scopes participant results to that user.
  useEffect(() => {
    if (!user || !cid || !['logs', 'dashboard'].includes(tab)) return; const on = tab === 'logs';
    api('daily_logs.php', { params: { challenge_id: cid, search: on ? q : '', page: on ? page : 1 } }).then(setLogs).catch(onErr);
  }, [user, cid, tab, q, page, tick]);
  // PARTICIPANT DIRECTORY:
  // Only show/request this organizer tool when the session role is Organizer.
  // participants.php independently checks the role again on the server.
  useEffect(() => { if (!isOrg || tab !== 'participants') return; api('participants.php', { params: { search: q, page } }).then(setPeople).catch(onErr); }, [isOrg, tab, q, page, tick]);

  // Login/register form handler. Credentials travel to PHP; React never
  // compares passwords itself. PHP verifies the hash and creates the session.
  const submitAuth = async (e, override) => {
    e?.preventDefault();
    const creds = override || auth;
    setBusy(true); setMsg('');
    try {
      if (view === 'login') {
        const j = await api('login.php', { method: 'POST', body: { email: creds.email, password: creds.password } });
        setCid(0); setTab('dashboard'); setUser(j.user); setView('app');
      } else {
        await api('users.php', { method: 'POST', body: { action: 'register', ...creds } });
        setMsg('Registered! You can log in now.'); setView('login');
      }
    } catch (err) { setMsg(err.message); }
    setBusy(false);
  };

  // 1-tap demo login: fill form + submit through your REAL login.php
  const useDemo = (acc) => {
    setDemoKey(acc.key);
    setAuth({ name: acc.name, email: acc.email, password: acc.password });
    setView('login');
    submitAuth(null, { email: acc.email, password: acc.password });
  };

  const logout = async () => {
    try { await api('users.php', { method: 'POST', body: { action: 'logout' } }); } catch {}
    setUser(null); setView('login'); setCid(0); setAuth({ name: '', email: '', password: '' }); setMsg('');
  };

  const joinChallenge = (id) => run(() => api('challenges.php', { method: 'PUT', body: { id, action: 'join' } }), 'You joined the challenge.');
  const saveLog = (e) => { e.preventDefault(); run(async () => { const j = await api('daily_logs.php', { method: 'POST', body: { challenge_id: cid, log_date: logDate, steps: Number(steps), notes: note } }); setSteps(''); setNote(''); return j; }, (j) => `Log saved: ${j.status} (${j.status === 'PASS' ? '10,000 steps or more' : 'under 10,000 steps'})`); };
  const updateLog = () => run(async () => { await api('daily_logs.php', { method: 'PUT', body: { id: editLog.id, steps: Number(editLog.steps), notes: editLog.notes || '' } }); setEditLog(null); }, 'Log updated.');
  const deleteLog = (l) => { if (window.confirm(`Delete the log for ${l.log_date}?`)) run(() => api('daily_logs.php', { method: 'DELETE', body: { id: l.id } }), 'Log deleted.'); };
  const saveChallenge = (e) => { e.preventDefault(); run(async () => { await api('challenges.php', { method: chForm.id ? 'PUT' : 'POST', body: chForm }); setChForm(null); }, chForm.id ? 'Challenge updated.' : 'Challenge created.'); };
  const deleteChallenge = (c) => { if (!window.confirm(`Delete "${c.title}"? Its joins and logs are deleted too.`)) return; run(async () => { await api('challenges.php', { method: 'DELETE', body: { id: c.id } }); if (String(c.id) === String(cid)) setCid(0); }, 'Challenge deleted.'); };
  const saveParticipant = (e) => { e.preventDefault(); run(async () => { const j = await api('participants.php', { method: pForm.id ? 'PUT' : 'POST', body: pForm }); if (j.temp_password) setTempPw({ name: pForm.name, pw: j.temp_password }); setPForm(null); }, pForm.id ? 'Participant updated.' : 'Participant added.'); };
  const deleteParticipant = (p) => { if (window.confirm(`Delete ${p.name}? Their logs and login are deleted too.`)) run(() => api('participants.php', { method: 'DELETE', body: { id: p.id } }), 'Participant deleted.'); };

  const cur = chs.data.find((c) => String(c.id) === String(cid));
  const mine = logs.data.filter((l) => String(l.user_id) === String(user?.id));
  const todayLog = mine.find((l) => l.log_date === today());
  const myRankIdx = board.findIndex((r) => String(r.user_id) === String(user?.id));
  const week = weeklySteps(mine);
  const canLog = !isOrg && cur && cur.status === 'Active' && cur.joined;
  const picker = (<select className="input" value={cid} onChange={(e) => { setCid(Number(e.target.value)); setPage(1); }}>{chs.data.map((c) => <option key={c.id} value={c.id}>{c.title}</option>)}</select>);

  if (booting) return null;

  if (view !== 'app') {
    const isLogin = view === 'login';
    return (
      <div className="auth-page">
        <div className="auth-topbar">
          <div className="brand"><div className="logo">🚶</div><div className="brand-text"><b>LakadLumina</b><span>Municipal wellness tracker</span></div></div>
          {isLogin ? (<span className="top-welcome">Welcome back</span>) : (<button className="btn-ghost" onClick={() => { setView('login'); setMsg(''); }}>Log in</button>)}
        </div>
        <div className="auth-grid">
          <div className="hero">
            <h1>Know where your<br />steps go <span className="gold-word">before</span><br />the day ends.</h1>
            <p>Walk More. Live in <span className="gold-word">Gold</span>.</p>
          </div>
          <div className="auth-form-wrap">
            <form className="auth-form" onSubmit={(e) => submitAuth(e)}>
              <h2>{isLogin ? 'Welcome back' : 'Create account'}</h2>
              <p className="muted">{isLogin ? 'Welcome back — log in to continue your challenge' : 'Join LakadLumina today — fill in your details below'}</p>
              {!isLogin && (<><label>Full name</label><input className="input" value={auth.name} onChange={(e) => setAuth({ ...auth, name: e.target.value })} required /></>)}
              <label>Email</label>
              <input className="input" type="email" value={auth.email} onChange={(e) => setAuth({ ...auth, email: e.target.value })} required />
              <label>Password</label>
              <div className="pass-wrap">
                <input className="input" type={showPass ? 'text' : 'password'} minLength={isLogin ? undefined : 6} value={auth.password} onChange={(e) => setAuth({ ...auth, password: e.target.value })} required />
                <button type="button" className="eye-btn" onClick={() => setShowPass(!showPass)}>{showPass ? '🙈' : '👁'}</button>
              </div>
              {msg && <p className="muted">{msg}</p>}
              <button className="btn-dark btn-full btn-demo" disabled={busy}>{busy ? 'Please wait...' : isLogin ? 'Log in' : 'Register'}</button>
              {isLogin && (
                <p className="demo-text">Demo accounts: <button type="button" className="demo-link" onClick={() => useDemo(DEMO_ACCOUNTS[0])} disabled={busy}>admin@admin.com / admin@123 · admin</button>{' '}<button type="button" className="demo-link" onClick={() => useDemo(DEMO_ACCOUNTS[1])} disabled={busy}>ireneodagatan@gmail.com / student@123 · participant</button></p>
              )}
              <p className="auth-switch">{isLogin ? (<>No account yet? <button type="button" className="link" onClick={() => { setView('register'); setMsg(''); }}>Create account</button></>) : (<>Already registered? <button type="button" className="link" onClick={() => { setView('login'); setMsg(''); }}>Log in</button></>)}</p>
            </form>
          </div>
        </div>
      </div>
    );
  }

  const nav = [
    ['dashboard', '🏠', 'Dashboard'],
    ['logs', '📝', isOrg ? 'All logs' : 'My logs', logs.total],
    ['leaderboard', '🏆', 'Leaderboard', board.length],
    ['challenges', '🎯', 'Challenges'],
    ...(isOrg ? [['participants', '👥', 'Participants']] : []),
  ];

  return (
    <div className="layout">
      {sidebar && <div className="sidebar-overlay" onClick={() => setSidebar(false)}></div>}
      <aside className={`sidebar ${sidebar ? 'open' : ''}`}>
        <div className="side-brand"><div className="logo">🚶</div><div><b>LakadLumina</b><span>MUNICIPAL WELLNESS</span></div></div>
        <div className="side-user">
          <label className="avatar-picker side-avatar-picker" title="Change profile photo — click to pick an image"><input type="file" accept="image/*" className="avatar-input" onChange={onPickAvatar} />{avatarUrl ? (<img src={avatarUrl} alt="" className="avatar-img" />) : (<div className="avatar avatar-grad">{user.name.charAt(0)}</div>)}<span className="avatar-cam">📷</span></label>
          <div className="side-user-info"><b>{user.name}</b><span>{user.email}</span><span className="side-rank">{isOrg ? 'Organizer' : 'Participant'}</span></div>
        </div>
        <p className="side-section">MENU</p>
        <div className="side-nav">
          {nav.map(([id, icon, label, badge]) => (
            <button key={id} className={`side-item ${tab === id ? 'active' : ''}`} onClick={() => go(id)}>
              <span className="side-icon">{icon}</span><span className="side-label">{label}</span>
              {badge > 0 && <span className="side-badge">{badge}</span>}
            </button>
          ))}
        </div>
        <button className="side-logout" onClick={logout}>Log out</button>
      </aside>
      <div className="main">
        <div className="main-topbar">
          <button className="hamburger" onClick={() => setSidebar(true)}>☰</button>
          {['logs', 'challenges', 'participants'].includes(tab) && (<div className="top-search">🔍 <input placeholder="Search..." value={q} onChange={(e) => { setQ(e.target.value); setPage(1); }} /></div>)}
          <div className="top-right"><div className="top-profile"><div className="avatar sm avatar-grad">{user.name.charAt(0)}</div><div className="top-profile-info"><b>{user.name}</b><span>{user.email}</span><small>{user.role}</small></div></div></div>
        </div>
        {msg && <div className="toast">{msg}</div>}
        <div className="content">
          {tab === 'dashboard' && (
            <div className="dash-dark">
              <div className="kpi-dash"><div className="kpi-dash-head"><div><h2>Walking KPI Dashboard</h2><p>Live performance — total steps, logs &amp; top walkers</p></div></div><div className="kpi-grid"><div className="kpi-card-dark"><span>Total Steps</span><b>{(logs.total_steps || 0).toLocaleString()}</b><small>{isOrg ? 'Everyone in this challenge' : 'Your total'}</small></div><div className="kpi-card-dark"><span>Total Logs</span><b>{logs.total || 0}</b><small>Daily logs submitted</small></div><div className="kpi-card-dark"><span>Walkers</span><b>{board.length}</b><small>Joined this challenge</small></div><div className="kpi-card-dark"><span>Daily Goal</span><b>{GOAL.toLocaleString()}</b><small>Steps = PASS</small></div></div><div className="kpi-charts"><div className="kpi-chart-card"><h3>Steps Trend — This Week</h3><div className="kpi-bars">{week.map((v, i) => (<div key={i} className="kpi-bar-col"><div className="kpi-bar" style={{ height: Math.max(6, Math.min(100, (v / GOAL) * 100)) + '%' }}></div><span>{['Mon','Tue','Wed','Thu','Fri','Sat','Sun'][i]}</span><small>{v >= 1000 ? (v/1000).toFixed(1)+'k' : v}</small></div>))}</div></div><div className="kpi-chart-card"><h3>Top Walkers</h3><div className="kpi-rows">{board.length === 0 ? <p className="muted">Nobody has joined yet.</p> : board.slice(0, 5).map((r) => (<div key={r.id} className="kpi-row"><span className="kpi-row-name">{r.name}</span><div className="kpi-row-bar"><div style={{ width: Math.max(4, ((r.total_steps || 0) / Math.max(1, board[0]?.total_steps || 1)) * 100) + '%' }}></div></div><b>{(r.total_steps || 0).toLocaleString()}</b></div>))}</div></div><div className="kpi-chart-card"><h3>PASS vs Under Goal</h3><div className="kpi-donut" style={{ '--pass': ((logs.data.filter((l) => l.status === 'PASS').length / Math.max(1, logs.data.length)) * 100) + '%' }}><div className="kpi-donut-center"><b>{logs.data.length ? Math.round((logs.data.filter((l) => l.status === 'PASS').length / logs.data.length) * 100) : 0}%</b><span>PASS</span></div></div><div className="kpi-legend"><span><i className="dot pass"></i>PASS</span><span><i className="dot fail"></i>Under 10K</span></div></div></div></div>

              {picker}
              <div className="pic-top">
                <div className="card">
                  <div className="pic-main-top">
                    <div className="pic-main"><span className="pic-label">{isOrg ? 'TOTAL STEPS (EVERYONE)' : 'MY TOTAL STEPS'}</span><h1>{(logs.total_steps || 0).toLocaleString()} <span>steps</span></h1><p className="pic-sub">{GOAL.toLocaleString()} steps in a day = PASS</p></div>
                    <div className="pic-runner">🏃</div>
                  </div>
                  {!isOrg && (<><div className="pic-chart-head"><h3>This week</h3></div><div className="chart-box">{week.map((s, i) => <div key={i} className="chart-bar" title={`${s.toLocaleString()} steps`} style={{ height: Math.max(4, Math.min(100, (s / GOAL) * 100)) + '%' }}></div>)}</div><div className="chart-x"><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span></div></>)}
                </div>
                <div className="card"><span className="pic-label">TOP WALKERS</span><div className="walkers-list">{board.length === 0 ? <p className="muted">Nobody has joined this challenge yet.</p> : board.slice(0, 4).map((r) => (<div key={r.id} className="walker-row"><span className="walker-num">{r.rank}</span><div className="walker-avatar" style={{ background: '#0EA5E9' }}>{r.name.charAt(0)}</div><div className="walker-info"><b>{r.name}</b><span>{r.total_steps.toLocaleString()} steps</span></div><span className="walker-km">{Number(r.total_km).toFixed(1)} km</span></div>))}</div></div>
                <div className="pic-right">
                  <div className="card mini-card"><span className="pic-label">TODAY</span><h3>{isOrg ? '—' : todayLog?.status || '—'}</h3><p className="muted">{isOrg ? 'Organizers do not log steps' : todayLog ? `${todayLog.steps} steps` : 'No log yet today'}</p>{!isOrg && todayLog && (todayLog.notes ? <span className="notes-badge" title={todayLog.notes}>📝 Notes: {todayLog.notes}</span> : <span className="notes-badge notes-empty">📝 No notes</span>)}</div>
                  <div className="card mini-card"><span className="pic-label">{isOrg ? 'WALKERS' : 'MY RANK'}</span><h3>{isOrg ? board.length : myRankIdx >= 0 ? `#${myRankIdx + 1}` : '—'}</h3><p className="muted">{isOrg ? 'In this challenge' : myRankIdx >= 0 ? 'Keep walking!' : 'Join to get ranked'}</p></div>
                </div>
              </div>
              {!isOrg && (
                <div className="card">
                  <div className="head"><h2>Log your steps</h2><p className="muted">{cur ? `${cur.title}: ${cur.start_date} to ${cur.end_date}` : 'No challenge selected'}</p></div>
                  {canLog ? (<form onSubmit={saveLog}><div className="log-row"><input className="input" type="date" min={cur.start_date} max={today() < cur.end_date ? today() : cur.end_date} value={logDate} onChange={(e) => setLogDate(e.target.value)} required /><input className="input" type="number" min="0" max="100000" placeholder="e.g. 12000" value={steps} onChange={(e) => setSteps(e.target.value)} required /><input className="input notes-input" type="text" maxLength={255} placeholder="Notes... (optional) e.g. Morning walk in CDO" value={note} onChange={(e) => setNote(e.target.value)} /><button className="btn-dark" disabled={busy}>{busy ? 'Saving...' : 'Save log'}</button></div><div className="quick-tips">{[5000, 8000, 10000, 12000, 15000].map((v) => <button key={v} type="button" onClick={() => setSteps(String(v))}>{v.toLocaleString()} steps</button>)}</div></form>) : (<div className="notice">{!cur ? 'There is no challenge yet.' : cur.status !== 'Active' ? `This challenge is ${cur.status.toLowerCase()}, so logging is closed.` : 'Join this challenge to start logging steps.'}{cur && cur.status === 'Active' && !cur.joined && <> <button className="btn-mini blue" onClick={() => joinChallenge(cur.id)}>Join challenge</button></>}</div>)}
                </div>
              )}
            </div>
          )}
          {tab === 'logs' && (
            <div className="card">
              {picker}
              <div className="head"><h2>{isOrg ? 'All logs' : 'My logs'}</h2><p className="muted">{logs.total} found{q && ` for "${q}"`} · <span className="notes-badge">📝 {logs.data.filter((l) => l.notes).length} with notes</span></p></div>
              {logs.data.length === 0 ? <p className="muted">No logs yet.</p> : logs.data.map((l) => { const own = String(l.user_id) === String(user.id); const editing = editLog?.id === l.id; return (<div key={l.id} className="walk-item flex-between"><span>📅 {l.log_date} · <b>{l.name}</b> · {editing ? <input className="input" style={{ width: 120, margin: 0 }} type="number" min="0" value={editLog.steps} onChange={(e) => setEditLog({ ...editLog, steps: e.target.value })} /> : <b>{Number(l.steps).toLocaleString()} steps</b>}{editing ? <input className="input notes-input" style={{ width: 200, margin: 0 }} type="text" maxLength={255} placeholder="Notes... (optional)" value={editLog.notes || ''} onChange={(e) => setEditLog({ ...editLog, notes: e.target.value })} /> : (l.notes ? <span className="log-notes"><span className="notes-badge" title={l.notes}>📝 Notes</span> {l.notes}</span> : <span className="notes-badge notes-empty" title="Walay notes ani nga log">📝 No notes</span>)}</span><span className="row-actions"><span className={l.status === 'PASS' ? 'badge-pass' : 'badge-fail'}>{l.status}</span>{editing ? (<><button className="btn-mini blue" onClick={updateLog}>Save</button><button className="btn-mini" onClick={() => setEditLog(null)}>Cancel</button></>) : (<>{!isOrg && own && <button className="btn-mini blue" onClick={() => setEditLog({ id: l.id, steps: l.steps, notes: l.notes || '' })}>Edit</button>}{(isOrg || own) && <button className="btn-mini red" onClick={() => deleteLog(l)}>Delete</button>}</>)}</span></div>); })}
              <Pager meta={logs} page={page} setPage={setPage} />
            </div>
          )}
          {tab === 'leaderboard' && (
            <div className="card">
              {picker}
              <div className="head"><h2>🏆 Leaderboard</h2><p className="muted">Total steps in this challenge, highest first</p></div>
              {board.length === 0 ? <p className="muted">Nobody has joined yet.</p> : board.map((r) => (<div key={r.id} className="leader-row" style={String(r.user_id) === String(user.id) ? { background: '#FEF3C7', borderRadius: 12, padding: '14px 10px' } : undefined}><div className="leader-left"><span className="medal">{r.rank === 1 ? '🥇' : r.rank === 2 ? '🥈' : r.rank === 3 ? '🥉' : `#${r.rank}`}</span><div className="avatar sm avatar-grad">{r.name.charAt(0)}</div><div><b>{r.name}</b><div className="small muted">{r.total_steps.toLocaleString()} steps · {r.pass_days} PASS days</div></div></div><div className="right"><b>{Number(r.total_km).toFixed(1)} km</b></div></div>))}
            </div>
          )}
          {tab === 'challenges' && (
            <div className="card">
              <div className="head flex-between"><div><h2>🎯 Challenges</h2><p className="muted">{chs.total || 0} found</p></div>{isOrg && <button className="btn-dark" onClick={() => setChForm(chForm ? null : { title: '', description: '', location: '', start_date: '', end_date: '', status: 'Active' })}>{chForm ? 'Close' : '+ New challenge'}</button>}</div>
              {isOrg && chForm && (<form className="form-grid" onSubmit={saveChallenge}><input className="input" placeholder="Title" required value={chForm.title} onChange={(e) => setChForm({ ...chForm, title: e.target.value })} /><input className="input" placeholder="Location" value={chForm.location || ''} onChange={(e) => setChForm({ ...chForm, location: e.target.value })} /><input className="input" placeholder="Description" value={chForm.description || ''} onChange={(e) => setChForm({ ...chForm, description: e.target.value })} /><input className="input" type="date" required value={chForm.start_date} onChange={(e) => setChForm({ ...chForm, start_date: e.target.value })} /><input className="input" type="date" required value={chForm.end_date} onChange={(e) => setChForm({ ...chForm, end_date: e.target.value })} /><select className="input" value={chForm.status} onChange={(e) => setChForm({ ...chForm, status: e.target.value })}><option>Active</option><option>Completed</option><option>Cancelled</option></select><button className="btn-dark" disabled={busy}>{chForm.id ? 'Update' : 'Create'} challenge</button></form>)}
              {chs.data.length === 0 ? <p className="muted">No challenges match.</p> : chs.data.map((c) => (<div key={c.id} className="walk-item flex-between"><div><b>{c.title}</b> <span className={c.status === 'Active' ? 'badge-pass' : 'badge-gold'}>{c.status}</span><div className="muted">{c.start_date} to {c.end_date} · {c.participant_count} joined</div>{c.description && <div className="muted">{c.description}</div>}</div><div className="row-actions">{isOrg ? (<><button className="btn-mini blue" onClick={() => setChForm({ ...c })}>Edit</button><button className="btn-mini red" onClick={() => deleteChallenge(c)}>Delete</button></>) : c.joined ? <span className="badge-dark">Joined</span> : c.status === 'Active' ? <button className="btn-mini blue" onClick={() => joinChallenge(c.id)}>Join</button> : <span className="muted">Closed</span>}</div></div>))}
              <Pager meta={chs} page={page} setPage={setPage} />
            </div>
          )}
          {tab === 'participants' && isOrg && (
            <div className="card">
              <div className="head flex-between"><div><h2>👥 Participants</h2><p className="muted">{people.total || 0} found</p></div><button className="btn-dark" onClick={() => setPForm(pForm ? null : { name: '', email: '', student_id: '' })}>{pForm ? 'Close' : '+ Add participant'}</button></div>
              {tempPw && <div className="notice">Login for <b>{tempPw.name}</b>: temporary password <b>{tempPw.pw}</b>. Write it down now, it will not be shown again. <button className="btn-mini" onClick={() => setTempPw(null)}>Got it</button></div>}
              {pForm && (<form className="form-grid" onSubmit={saveParticipant}><input className="input" placeholder="Full name" required value={pForm.name} onChange={(e) => setPForm({ ...pForm, name: e.target.value })} /><input className="input" type="email" placeholder="Email" required value={pForm.email} onChange={(e) => setPForm({ ...pForm, email: e.target.value })} /><input className="input" placeholder="Student ID" value={pForm.student_id || ''} onChange={(e) => setPForm({ ...pForm, student_id: e.target.value })} /><button className="btn-dark" disabled={busy}>{pForm.id ? 'Update' : 'Add'} participant</button></form>)}
              {people.data.length === 0 ? <p className="muted">No participants match.</p> : people.data.map((p) => (<div key={p.id} className="walk-item flex-between"><span><b>{p.name}</b> <span className="muted">{p.email}{p.student_id && ` · ${p.student_id}`}</span></span><span className="row-actions"><button className="btn-mini blue" onClick={() => setPForm({ ...p })}>Edit</button><button className="btn-mini red" onClick={() => deleteParticipant(p)}>Delete</button></span></div>))}
              <Pager meta={people} page={page} setPage={setPage} />
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
