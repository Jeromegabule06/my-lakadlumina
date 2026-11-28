/* eslint-disable */
import { useState, useRef } from "react";
import "./App.css";
export default function App() {
  const [page, setPage] = useState("login");
  const [user, setUser] = useState(null);
  const [email, setEmail] = useState("");
  const [pass, setPass] = useState("");
  const [showPass, setShowPass] = useState(false);
  const [name, setName] = useState("");
  const [logs, setLogs] = useState([
    { id: 1, steps: 4743, distance_km: 3.0, status: "FAIL", notes: "Morning walk Divisoria", log_date: "2022-09-01" },
    { id: 2, steps: 12340, distance_km: 8.5, status: "PASS", notes: "Rio de Oro Sunset", log_date: "2022-09-03" },
    { id: 3, steps: 10980, distance_km: 7.2, status: "PASS", notes: "Gaston Park", log_date: "2022-09-05" },
  ]);
  const [steps, setSteps] = useState("");
  const [dist, setDist] = useState("");
  const [notes, setNotes] = useState("");
  const [chal, setChal] = useState("");
  const [editId, setEditId] = useState(null);
  const [toast, setToast] = useState("");
  const [search, setSearch] = useState("");
  const [pic, setPic] = useState("");
  const [modal, setModal] = useState(false);
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [joined, setJoined] = useState([1]);
  const [pageNum, setPageNum] = useState(1);
  const fileRef = useRef(null);
  const API = "http://localhost/gabule-system/api";
  const T = (t) => { setToast(t); setTimeout(() => setToast(""), 4000); };
  const isOrganizer = user?.role === "Organizer";
  const [participants, setParticipants] = useState([
    { id: 1, name: "Ireneo Dagatan", email: "ireneodagatan@gmail.com", student_id: "2026-0001" },
    { id: 2, name: "Jonathan Villanueva", email: "jonathanvillanueva@gmail.com", student_id: "2026-0002" },
    { id: 3, name: "Popoy Puasan", email: "popoypuasan@gmail.com", student_id: "2026-0003" },
    { id: 4, name: "Lord Bernales", email: "lordbernales@gmail.com", student_id: "2026-0004" },
  ]);
  const [pName, setPName] = useState("");
  const [pEmail, setPEmail] = useState("");
  const [pId, setPId] = useState("");
  const [pEditId, setPEditId] = useState(null);
  const [CH, setCH] = useState([
    { id: 1, t: "Divisoria to Gaston Park Walk", d: "Historic heart of CDO.", km: 2.5, pts: 500, e: "🏛", loc: "Downtown CDO", start_date: "2026-01-01", end_date: "2026-12-31" },
    { id: 2, t: "Rio de Oro Boulevard Sunset Walk", d: "Golden-hour walk along river.", km: 5, pts: 800, e: "🌅", loc: "Rio de Oro Blvd", start_date: "2026-01-01", end_date: "2026-12-31" },
    { id: 3, t: "Uptown to Downtown Challenge", d: "Ultimate CDO endurance walk.", km: 12, pts: 1200, e: "🏙", loc: "Uptown - Downtown", start_date: "2026-01-01", end_date: "2026-12-31" },
  ]);
  const [cTitle, setCTitle] = useState("");
  const [cDesc, setCDesc] = useState("");
  const [cLoc, setCLoc] = useState("");
  const [cKm, setCKm] = useState("");
  const [cStart, setCStart] = useState("");
  const [cEnd, setCEnd] = useState("");
  const [cEditId, setCEditId] = useState(null);
  const [showCForm, setShowCForm] = useState(false);
  const login = async () => {
    if (!email || !pass) return T("Enter email and password");
    try {
      const r = await fetch(API + "/users.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ action: "login", email, password: pass }) });
      const d = await r.json();
      if (d.ok && d.user) { setUser(d.user); setPage("dashboard"); T("Welcome, " + d.user.name); return; }
    } catch (err) { console.log(err); }
    if (email === "admin@admin.com") setUser({ id: 1, name: "Jerome Gabule", email, role: "Organizer" });
    else if (email === "jonathanvillanueva@gmail.com") setUser({ id: 3, name: "Jonathan Villanueva", email, role: "Participant", participant_id: 2 });
    else if (email === "popoypuasan@gmail.com") setUser({ id: 4, name: "Popoy Puasan", email, role: "Participant", participant_id: 3 });
    else if (email === "lordbernales@gmail.com") setUser({ id: 5, name: "Lord Bernales", email, role: "Participant", participant_id: 4 });
    else setUser({ id: 2, name: "Ireneo Dagatan", email, role: "Participant", participant_id: 1 });
    setPage("dashboard");
    T("Welcome!");
  };
  const register = async () => {
    if (!name || !email || !pass) return T("Fill all fields");
    try { await fetch(API + "/users.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ action: "register", name, email, password: pass }) }); } catch (err) { console.log(err); }
    T("Account created! Please log in.");
    setPage("login");
  };
  const logout = () => { setUser(null); setPage("login"); };
  const saveLog = async () => {
    if (!steps || !dist) return T("Enter steps and distance");
    const s = parseInt(steps);
    const d = parseFloat(dist);
    const status = s >= 10000 ? "PASS" : "FAIL";
    try {
      const r = await fetch(API + "/daily_logs.php", { method: editId ? "PUT" : "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ user_id: user?.id || 1, role: user?.role, steps: s, distance_km: d, distance: d, challenge_id: chal ? Number(chal) : 1, participant_id: user?.participant_id || 1, log_date: new Date().toISOString().slice(0, 10), notes: notes || "Walk in CDO", id: editId }) });
      const data = await r.json();
      if (r.status === 409 || r.status === 403) { T(data.error); return; }
    } catch (err) { console.log(err); }
    if (editId) { setLogs(logs.map((l) => l.id === editId ? { ...l, steps: s, distance_km: d, status, notes } : l)); T("Walk updated!"); }
    else { setLogs([{ id: Date.now(), steps: s, distance_km: d, status, notes: notes || "Walk in CDO", log_date: new Date().toISOString().slice(0, 10) }, ...logs]); T(status === "FAIL" ? "FAIL - Need 10000 steps" : "PASS! Great walk!"); }
    setSteps(""); setDist(""); setNotes(""); setChal(""); setEditId(null);
  };
  const doEdit = (l) => { setSteps(String(l.steps)); setDist(String(l.distance_km)); setNotes(l.notes || ""); setEditId(l.id); setPage("dashboard"); };
  const doDelete = async (id) => {
    if (!window.confirm("Delete this walk?")) return;
    try { await fetch(API + "/daily_logs.php", { method: "DELETE", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ id, user_id: user?.id, role: user?.role }) }); } catch (err) { console.log(err); }
    setLogs(logs.filter((l) => l.id !== id));
    T("Walk deleted");
  };
  const doJoin = (id) => {
    if (joined.includes(id)) { setJoined(joined.filter((x) => x !== id)); T("Left challenge"); }
    else { setJoined([...joined, id]); T("Joined challenge!"); }
  };
  const pickImg = (e) => {
    const f = e.target.files ? e.target.files[0] : null;
    if (!f) return;
    const reader = new FileReader();
    reader.onload = (ev) => { setPic(ev.target.result); T("Profile picture updated!"); };
    reader.readAsDataURL(f);
  };
  const saveChallenge = async () => {
    if (!isOrganizer) return T("Organizer only");
    if (!cTitle || !cStart || !cEnd) return T("Fill title, start and end date");
    const payload = { title: cTitle, description: cDesc, location: cLoc, distance_km: parseFloat(cKm || 0), points: 500, start_date: cStart, end_date: cEnd, role: "Organizer", created_by: user?.id, id: cEditId };
    try { await fetch(API + "/challenges.php", { method: cEditId ? "PUT" : "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(payload) }); } catch (err) { console.log(err); }
    if (cEditId) setCH(CH.map((c) => c.id === cEditId ? { ...c, t: cTitle, d: cDesc, loc: cLoc, km: parseFloat(cKm || 0), start_date: cStart, end_date: cEnd } : c));
    else setCH([...CH, { id: Date.now(), t: cTitle, d: cDesc, loc: cLoc, km: parseFloat(cKm || 0), pts: 500, e: "🏆", start_date: cStart, end_date: cEnd }]);
    setCTitle(""); setCDesc(""); setCLoc(""); setCKm(""); setCStart(""); setCEnd(""); setCEditId(null); setShowCForm(false);
    T("Challenge saved!");
  };
  const editChallenge = (c) => { setCTitle(c.t); setCDesc(c.d); setCLoc(c.loc); setCKm(String(c.km)); setCStart(c.start_date); setCEnd(c.end_date); setCEditId(c.id); setShowCForm(true); };
  const deleteChallenge = async (id) => {
    if (!window.confirm("Delete this challenge?")) return;
    try { await fetch(API + "/challenges.php", { method: "DELETE", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ id, role: "Organizer" }) }); } catch (err) { console.log(err); }
    setCH(CH.filter((c) => c.id !== id));
    T("Challenge deleted");
  };
  const saveParticipant = async () => {
    if (!isOrganizer) return T("Organizer only");
    if (!pName || !pEmail) return T("Fill name and email");
    try { await fetch(API + "/participants.php", { method: pEditId ? "PUT" : "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ name: pName, email: pEmail, student_id: pId, role: "Organizer", id: pEditId }) }); } catch (err) { console.log(err); }
    if (pEditId) setParticipants(participants.map((p) => p.id === pEditId ? { ...p, name: pName, email: pEmail, student_id: pId } : p));
    else setParticipants([...participants, { id: Date.now(), name: pName, email: pEmail, student_id: pId }]);
    setPName(""); setPEmail(""); setPId(""); setPEditId(null);
    T("Participant saved!");
  };
  const deleteParticipant = async (id) => {
    if (!window.confirm("Remove this participant?")) return;
    try { await fetch(API + "/participants.php", { method: "DELETE", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ id, role: "Organizer" }) }); } catch (err) { console.log(err); }
    setParticipants(participants.filter((p) => p.id !== id));
    T("Participant removed");
  };
  const WALKERS = [
    { name: "Ireneo Dagatan", steps: 12340, km: "12 km" },
    { name: "Jonathan Villanueva", steps: 11230, km: "11 km" },
    { name: "Popoy Puasan", steps: 10980, km: "12 km" },
    { name: "Lord Bernales", steps: 10450, km: "11 km" },
  ];
  const filteredWalkers = WALKERS.filter((w) => w.name.toLowerCase().includes(search.toLowerCase()));
  const filteredLogs = logs.filter((l) => (l.notes || "").toLowerCase().includes(search.toLowerCase()));
  const filteredParticipants = participants.filter((p) => p.name.toLowerCase().includes(search.toLowerCase()) || p.email.toLowerCase().includes(search.toLowerCase()));
  const perPage = 5;
  const totalPages = Math.max(1, Math.ceil(filteredLogs.length / perPage));
  const pagedLogs = filteredLogs.slice((pageNum - 1) * perPage, pageNum * perPage);
  if (page === "login" || page === "register") {
    const isLogin = page === "login";
    return (
      <div className="auth-page">{toast && <div className="toast">{toast}</div>}
        <header className="auth-topbar"><div className="brand"><div className="logo">✦</div><b>LakadLumina</b><span className="badge-gold">CDO • PHILIPPINES</span></div><div><button onClick={() => setPage("login")} className="btn-ghost">Log in</button> <button onClick={() => setPage("register")} className="btn-dark">Get Started →</button></div></header>
        <div className="auth-grid"><div className="hero"><span className="hero-pill">● CAGAYAN DE ORO • NOW LIVE</span><h1>Walk the city.<br />Move the world.<br /><span className="gold">Live in gold.</span></h1><p>Walk together. Grow stronger. Explore CDO.</p><div className="hero-stats"><div><b>4</b><span>Participants</span></div><div><b>86K km</b><span>Distance walked</span></div><div><b>4.9 ★</b><span>User rating</span></div></div></div>
        <div className="auth-form-wrap"><div className="auth-form"><h2>{isLogin ? "Welcome back" : "Create your account"}</h2><p className="muted">{isLogin ? "Log in to continue your journey." : "Join the CDO walking community."}</p>{!isLogin && (<><label>Full Name</label><input className="input" placeholder="Ireneo Dagatan" onChange={(e) => setName(e.target.value)} /></>)}<label>Email Address</label><input className="input" placeholder="admin@admin.com" value={email} onChange={(e) => setEmail(e.target.value)} /><label>Password</label><div className="pass-wrap"><input className="input" type={showPass ? "text" : "password"} placeholder="••••••••" value={pass} onChange={(e) => setPass(e.target.value)} onKeyDown={(e) => { if (e.key === "Enter") { if (isLogin) login(); else register(); } }} /><button type="button" className="eye-btn" onClick={() => setShowPass(!showPass)}>{showPass ? "🙈" : "👁"}</button></div><button onClick={isLogin ? login : register} className="btn-dark btn-full">{isLogin ? "Continue →" : "Create Account →"}</button><p className="center muted">{isLogin ? "Don't have an account? " : "Already have an account? "}<span onClick={() => setPage(isLogin ? "register" : "login")} className="link">{isLogin ? "Sign up" : "Sign in"}</span></p></div></div></div>
      </div>
    );
  }
  const total = logs.reduce((s, l) => s + Number(l.steps || 0), 0);
  const totalKm = logs.reduce((s, l) => s + Number(l.distance_km || 0), 0);
  const go = (p) => { setPage(p); setSidebarOpen(false); setPageNum(1); };
  return (
    <div className="layout">{toast && <div className="toast">{toast}</div>}
      <input ref={fileRef} type="file" accept="image/*" hidden onChange={pickImg} />
      <aside className={"sidebar " + (sidebarOpen ? "open" : "")}>
        <div className="side-brand"><div className="logo">✦</div><div><b>LakadLumina</b><span>CDO • PHILIPPINES</span></div></div>
        <div className="side-user" onClick={() => setModal(true)}>{pic ? <img src={pic} className="avatar" alt="" /> : <div className="avatar avatar-grad">J</div>}<div className="side-user-info"><b>{user.name}</b><span>{user.email}</span><div className="side-rank">{isOrganizer ? "👑 ORGANIZER" : "🏆 Participant"} • {total.toLocaleString()} pts</div></div></div>
        <p className="side-section">MENU</p>
        <nav className="side-nav">
          <button onClick={() => go("dashboard")} className={"side-item " + (page === "dashboard" ? "active" : "")}><span className="side-icon">📊</span><span className="side-label">Dashboard</span></button>
          <button onClick={() => go("challenges")} className={"side-item " + (page === "challenges" ? "active" : "")}><span className="side-icon">🏆</span><span className="side-label">Challenges</span>{joined.length > 0 && <span className="side-badge">{joined.length}</span>}</button>
          <button onClick={() => go("participants")} className={"side-item " + (page === "participants" ? "active" : "")}><span className="side-icon">👥</span><span className="side-label">Participants</span><span className="side-badge">{participants.length}</span></button>
          <button onClick={() => go("leaderboard")} className={"side-item " + (page === "leaderboard" ? "active" : "")}><span className="side-icon">🥇</span><span className="side-label">Leaderboard</span></button>
          <button onClick={() => go("walks")} className={"side-item " + (page === "walks" ? "active" : "")}><span className="side-icon">🚶</span><span className="side-label">My Walks</span>{logs.length > 0 && <span className="side-badge">{logs.length}</span>}</button>
        </nav>
        <p className="side-section">ACCOUNT</p>
        <button onClick={() => setModal(true)} className="side-item"><span className="side-icon">👤</span><span className="side-label">My Profile</span><span>→</span></button>
        <button onClick={() => fileRef.current && fileRef.current.click()} className="side-item"><span className="side-icon">📷</span><span className="side-label">Change Photo</span></button>
        <div className="side-promo"><span>🔥</span><b>{isOrganizer ? "Organizer Panel" : "Daily Goal"}</b><p>{isOrganizer ? "Manage challenges & participants" : Math.min(100, Math.round((total / 10000) * 100)) + "% of 10,000 steps"}</p><div className="progress light"><div style={{ width: Math.min(100, Math.round((total / 10000) * 100)) + "%" }} /></div><button onClick={() => go(isOrganizer ? "challenges" : "dashboard")}>{isOrganizer ? "Manage Challenges →" : "Log a Walk →"}</button></div>
        <button onClick={logout} className="side-logout">🚪 Log Out</button>
      </aside>
      {sidebarOpen && <div className="sidebar-overlay" onClick={() => setSidebarOpen(false)} />}
      <div className="main">
        <header className="main-topbar"><button className="hamburger" onClick={() => setSidebarOpen(true)}>☰</button><div className="top-search"><span>🔍</span><input placeholder="Search walks, participants..." value={search} onChange={(e) => setSearch(e.target.value)} /></div><div className="top-right"><span className="top-location">📍 Cagayan de Oro • {isOrganizer ? "ORGANIZER" : "PARTICIPANT"}</span><button onClick={() => setModal(true)} className="top-profile">{pic ? <img src={pic} className="avatar sm" alt="" /> : <div className="avatar sm avatar-grad">J</div>}<span>{user.name.split(" ")[0]}</span></button></div></header>
        {modal && (<div onClick={() => setModal(false)} className="modal-bg"><div onClick={(e) => e.stopPropagation()} className="modal"><h2>My Profile</h2><p className="muted">{isOrganizer ? "Organizer • Cagayan de Oro" : "Cagayan de Oro City • Walker"}</p><div className="modal-avatar">{pic ? <img src={pic} alt="" /> : <div className="avatar xl avatar-grad">J</div>}<button onClick={() => fileRef.current && fileRef.current.click()} className="cam">📷</button></div><b className="big">{user.name}</b><div className="muted">{user.email} • {user.role}</div><div className="chips"><span>{isOrganizer ? "👑 Organizer" : "🏆 Participant"}</span><span>{total.toLocaleString()} steps</span><span>{totalKm.toFixed(1)} km</span></div><button onClick={() => fileRef.current && fileRef.current.click()} className="btn-dark btn-full">📸 Choose Photo</button><button onClick={() => setModal(false)} className="btn-light btn-full">Close</button></div></div>)}
        <main className="content">
          {page === "dashboard" && (
            <div>
              <div className="pic-top">
                <div className="card pic-main">
                  <div className="pic-main-top"><div><span className="pic-label">TOTAL DISTANCE</span><h1>3 <span>km</span></h1><p className="pic-sub">Today • Cagayan de Oro</p></div><div className="pic-runner">🏃</div><div className="pic-avg"><span className="pic-label">AVERAGE</span><h2>4,743 <span>steps</span></h2><p className="pic-sub">1 Sep - 07 Sep 2022</p></div></div>
                  <div className="pic-chart-head"><div><h3>Progress</h3><p className="muted small">1 Sep 2022 - 07 Sep 2022</p></div><div className="legend"><span><i className="dot blue"></i>Food Foot</span><span><i className="dot teal"></i>Sedentary</span><span><i className="dot green"></i>Water</span></div></div>
                  <div className="chart-box"><div className="chart-bar" style={{ height: "60%" }}></div><div className="chart-bar" style={{ height: "90%" }}></div><div className="chart-bar" style={{ height: "45%" }}></div><div className="chart-bar" style={{ height: "80%" }}></div><div className="chart-bar" style={{ height: "55%" }}></div><div className="chart-bar" style={{ height: "95%" }}></div><div className="chart-bar" style={{ height: "70%" }}></div></div>
                  <div className="chart-x">{["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"].map((d) => (<span key={d}>{d}</span>))}</div>
                </div>
                <div className="card pic-walkers"><div className="flex-between"><h3>👥 Walkers</h3><span className="badge-dark small">07 Sep 2022</span></div><p className="muted small">Top walkers this week</p><div className="walkers-list">{filteredWalkers.map((w, i) => (<div key={i} className="walker-row"><span className="walker-num">{i + 1}</span><div className="walker-avatar" style={{ background: ["#F97316", "#3B82F6", "#EC4899", "#10B981"][i % 4] }}>{w.name[0]}</div><div className="walker-info"><b>{w.name}</b><span>{w.steps.toLocaleString()} steps</span></div><span className="walker-km">{w.km}</span></div>))}</div><button onClick={() => go("leaderboard")} className="btn-light btn-full">View All →</button></div>
                <div className="pic-right">
                  <div className="card mini-card"><div className="mini-top"><div><span className="pic-label">LEADERBOARD</span><h3>12 km</h3><p className="muted small">Ireneo Dagatan • Top</p></div><div className="mini-ava">🏆</div></div><div className="progress light"><div style={{ width: "92%" }} /></div><span className="muted small">92% of goal</span></div>
                  <div className="card mini-card"><div className="mini-top"><div><span className="pic-label">DISTANCE</span><h3>11 km</h3><p className="muted small">Jonathan Villanueva</p></div><div className="mini-ava">🥈</div></div><div className="progress light"><div style={{ width: "78%" }} /></div><span className="muted small">78% of goal</span></div>
                  <div className="card mini-card"><div className="mini-top"><div><span className="pic-label">STREAK</span><h3>15 days</h3><p className="muted small">10:57:21 • Keep going!</p></div><div className="mini-ava">🔥</div></div><button onClick={() => go("challenges")} className="btn-dark btn-full">{isOrganizer ? "Manage Challenges →" : "Join Challenge →"}</button></div>
                </div>
              </div>
              <div className="card log-box"><h3>{editId ? "Edit Walk" : "Log a Walk"}</h3><p className="muted">Need <b>10,000 steps</b> to PASS — 1 log per day per challenge</p><div className="log-row"><input className="input" placeholder="Steps • e.g. 12000" value={steps} onChange={(e) => setSteps(e.target.value)} /><input className="input" placeholder="Distance (km) • e.g. 8.5" value={dist} onChange={(e) => setDist(e.target.value)} /><button onClick={saveLog} className="btn-dark">{editId ? "Update Walk" : "+ Log Walk"}</button></div><input className="input" placeholder="Notes • e.g. Morning walk sa Divisoria" value={notes} onChange={(e) => setNotes(e.target.value)} /><select value={chal} onChange={(e) => setChal(e.target.value)} className="input"><option value="">-- Choose Challenge --</option>{CH.map((c) => (<option key={c.id} value={c.id}>{c.e} {c.t} - {c.km} km • {c.start_date} to {c.end_date}</option>))}</select><div className="quick-tips"><button onClick={() => { setSteps("5000"); setDist("3.5"); }}>Try 5000 = FAIL ❌</button><button onClick={() => { setSteps("12000"); setDist("8.5"); }}>Try 12000 = PASS ✅</button></div></div>
              <div className="card" style={{ marginTop: 16 }}><h3>Recent Walks 🚶 — Page {pageNum} of {totalPages}</h3>{pagedLogs.map((l) => (<div key={l.id} className="walk-item"><div className="flex-between"><b>{Number(l.steps).toLocaleString()} steps • {l.status}</b><span className={l.status === "PASS" ? "badge-pass" : "badge-fail"}>{l.distance_km} km</span></div><div className="muted small">{l.log_date} • {l.notes}</div><div className="row-gap"><button onClick={() => doEdit(l)} className="btn-mini blue">Edit</button><button onClick={() => doDelete(l.id)} className="btn-mini red">{isOrganizer ? "Remove (Suspicious)" : "Delete"}</button></div></div>))}<div className="row-gap"><button disabled={pageNum <= 1} onClick={() => setPageNum(pageNum - 1)} className="btn-light">← Prev</button><button disabled={pageNum >= totalPages} onClick={() => setPageNum(pageNum + 1)} className="btn-light">Next →</button></div></div>
            </div>
          )}
          {page === "challenges" && (
            <div>
              <div className="flex-between head"><div><h2>Challenges in CDO {isOrganizer && <span className="badge-gold">ORGANIZER</span>}</h2><p className="muted">Create, edit and manage challenges in CDO.</p></div>{isOrganizer && <button onClick={() => { setShowCForm(!showCForm); setCEditId(null); setCTitle(""); }} className="btn-dark">+ Create Challenge</button>}</div>
              {isOrganizer && showCForm && (<div className="card" style={{ marginBottom: 16 }}><h3>{cEditId ? "Edit Challenge" : "Create Challenge"}</h3><input className="input" placeholder="Title" value={cTitle} onChange={(e) => setCTitle(e.target.value)} /><input className="input" placeholder="Description" value={cDesc} onChange={(e) => setCDesc(e.target.value)} /><input className="input" placeholder="Location" value={cLoc} onChange={(e) => setCLoc(e.target.value)} /><div className="log-row"><input className="input" placeholder="Distance km" value={cKm} onChange={(e) => setCKm(e.target.value)} /><input className="input" type="date" value={cStart} onChange={(e) => setCStart(e.target.value)} /><input className="input" type="date" value={cEnd} onChange={(e) => setCEnd(e.target.value)} /></div><button onClick={saveChallenge} className="btn-dark btn-full">{cEditId ? "Update Challenge" : "Create Challenge"}</button></div>)}
              <div className="ch-grid">{CH.map((c) => { const j = joined.includes(c.id); return (<div key={c.id} className="card ch-card"><div className="flex-between"><span className="emoji">{c.e}</span><span className={j ? "badge-pass" : "badge-gold"}>{j ? "✓ JOINED" : "OPEN"}</span></div><b className="ch-title">{c.t}</b><p className="muted">{c.d}</p><p className="muted small">📅 {c.start_date} to {c.end_date}</p><div className="tags"><span>🎯 {c.km} km</span><span>⭐ {c.pts} pts</span><span>📍 {c.loc}</span></div><div className="row-gap"><button onClick={() => doJoin(c.id)} className={j ? "btn-light" : "btn-dark"} style={{ flex: 1 }}>{j ? "Joined ✓" : "Join →"}</button>{isOrganizer && (<><button onClick={() => editChallenge(c)} className="btn-mini blue">Edit</button><button onClick={() => deleteChallenge(c.id)} className="btn-mini red">Delete</button></>)}</div></div>); })}</div>
            </div>
          )}
          {page === "participants" && (
            <div>
              <div className="flex-between head"><div><h2>Participants {isOrganizer && <span className="badge-gold">ORGANIZER ONLY</span>}</h2><p className="muted">Ireneo, Jonathan, Popoy, Lord</p></div>{isOrganizer && <span className="badge-dark">Total: {participants.length}</span>}</div>
              {isOrganizer && (<div className="card" style={{ marginBottom: 16 }}><h3>{pEditId ? "Edit Participant" : "+ Add Participant"}</h3><div className="log-row"><input className="input" placeholder="Name" value={pName} onChange={(e) => setPName(e.target.value)} /><input className="input" placeholder="Email" value={pEmail} onChange={(e) => setPEmail(e.target.value)} /><input className="input" placeholder="Student ID" value={pId} onChange={(e) => setPId(e.target.value)} /><button onClick={saveParticipant} className="btn-dark">{pEditId ? "Update" : "+ Add"}</button></div></div>)}
              <div className="card">{filteredParticipants.map((p) => (<div key={p.id} className="leader-row"><div className="leader-left"><div className="walker-avatar" style={{ background: "#0F172A" }}>{p.name[0]}</div><div><b>{p.name}</b><div className="muted small">{p.email} • {p.student_id}</div></div></div><div className="row-gap">{isOrganizer && (<><button onClick={() => { setPName(p.name); setPEmail(p.email); setPId(p.student_id); setPEditId(p.id); }} className="btn-mini blue">Edit</button><button onClick={() => deleteParticipant(p.id)} className="btn-mini red">Delete</button></>)}</div></div>))}</div>
            </div>
          )}
          {page === "walks" && (<div className="card" style={{ marginTop: 18 }}><h3>My Walks</h3><p className="muted">{logs.length} walks • {total} steps • {totalKm.toFixed(1)} km</p>{pagedLogs.map((l) => (<div key={l.id} className="walk-item"><div className="flex-between"><b>{l.steps} steps • {l.status}</b><span className={l.status === "PASS" ? "badge-pass" : "badge-fail"}>{l.distance_km} km</span></div><div className="muted small">{l.log_date} • {l.notes}</div><div className="row-gap"><button onClick={() => doEdit(l)} className="btn-mini blue">Edit</button><button onClick={() => doDelete(l.id)} className="btn-mini red">Delete</button></div></div>))}</div>)}
          {page === "leaderboard" && (<div><div className="flex-between head"><div><h2>Leaderboard — CDO</h2><p className="muted">Total steps per challenge.</p></div></div><div className="card">{WALKERS.map((w, i) => (<div key={i} className="leader-row"><div className="leader-left"><span className="medal">{i === 0 ? "🥇" : i === 1 ? "🥈" : i === 2 ? "🥉" : i + 1}</span><div className="walker-avatar" style={{ background: ["#F97316", "#3B82F6", "#EC4899", "#10B981"][i] }}>{w.name[0]}</div><div><b>{w.name}</b><div className="muted small">📍 CDO</div></div></div><div className="right"><b>{w.steps.toLocaleString()} steps</b><div className="muted small">{w.km}</div></div></div>))}</div></div>)}
        </main>
      </div>
    </div>
  );
}
