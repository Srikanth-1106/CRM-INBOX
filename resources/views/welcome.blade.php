<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>CRM Inbox</title>
<meta name="description" content="CRM Inbox — manage Instagram and Facebook conversations in one place"/>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<style>
/* ── Reset & Variables ───────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --bg:        #0c0e1a;
  --surface:   #131629;
  --card:      #1c2040;
  --hover:     #202448;
  --border:    #282d54;
  --accent:    #6c63ff;
  --accent2:   #38bdf8;
  --ig:        #e1306c;
  --fb:        #1877f2;
  --text:      #e2e8f6;
  --muted:     #7c85a8;
  --success:   #34d399;
  --danger:    #f87171;
  --radius:    14px;
  --side:      310px;
  --hdr:       58px;
}

html, body { height: 100%; overflow: hidden; }
body {
  font-family: 'Inter', system-ui, sans-serif;
  background: var(--bg);
  color: var(--text);
  display: flex;
  flex-direction: column;
  height: 100vh;
}

/* ── Scrollbar ──────────────────────────────────── */
::-webkit-scrollbar { width: 5px; height: 5px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

/* ── Header ─────────────────────────────────────── */
header {
  height: var(--hdr);
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 0 20px;
  display: flex;
  align-items: center;
  gap: 16px;
  flex-shrink: 0;
  z-index: 10;
}

.logo {
  font-size: 18px;
  font-weight: 700;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  display: flex;
  align-items: center;
  gap: 8px;
  white-space: nowrap;
  text-decoration: none;
}
.logo-icon {
  width: 30px; height: 30px;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}

.search-box {
  flex: 1;
  max-width: 400px;
  position: relative;
}
.search-box input {
  width: 100%;
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 8px 12px 8px 36px;
  font-size: 13px;
  color: var(--text);
  outline: none;
  font-family: inherit;
  transition: border-color .2s, box-shadow .2s;
}
.search-box input::placeholder { color: var(--muted); }
.search-box input:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(108,99,255,.15);
}
.search-box svg {
  position: absolute;
  left: 10px; top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  pointer-events: none;
}

.live-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  color: var(--muted);
  white-space: nowrap;
  margin-left: auto;
}
.live-dot {
  width: 7px; height: 7px;
  border-radius: 50%;
  background: var(--success);
  animation: blink 2s ease-in-out infinite;
}
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

/* ── Layout ─────────────────────────────────────── */
.layout {
  display: flex;
  flex: 1;
  overflow: hidden;
}

/* ── Sidebar ─────────────────────────────────────── */
.sidebar {
  width: var(--side);
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  flex-shrink: 0;
}
.sidebar-top {
  padding: 14px 16px;
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.sidebar-title {
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .1em;
  color: var(--muted);
}
.count-pill {
  background: var(--accent);
  color: #fff;
  border-radius: 20px;
  padding: 2px 8px;
  font-size: 11px;
  font-weight: 600;
  min-width: 22px;
  text-align: center;
}

/* Conversation list */
.conv-list { flex: 1; overflow-y: auto; }
.conv-empty {
  text-align: center;
  padding: 48px 24px;
  color: var(--muted);
  font-size: 13px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.conv-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 13px 16px;
  cursor: pointer;
  border-bottom: 1px solid var(--border);
  transition: background .15s;
  position: relative;
  border-left: 3px solid transparent;
}
.conv-item:hover { background: var(--hover); }
.conv-item.active {
  background: rgba(108,99,255,.1);
  border-left-color: var(--accent);
}

/* Avatar */
.avatar {
  width: 42px; height: 42px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 15px;
  color: #fff;
  flex-shrink: 0;
  overflow: hidden;
}
.avatar img { width: 100%; height: 100%; object-fit: cover; }

.conv-info { flex: 1; min-width: 0; }
.conv-row1 {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 3px;
}
.conv-name {
  font-size: 13px;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.conv-time { font-size: 10px; color: var(--muted); white-space: nowrap; margin-left: 6px; }
.conv-row2 {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
}
.conv-preview {
  font-size: 12px;
  color: var(--muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  flex: 1;
}
.unread-badge {
  background: var(--accent);
  color: #fff;
  border-radius: 20px;
  padding: 1px 6px;
  font-size: 10px;
  font-weight: 700;
  flex-shrink: 0;
}
.conv-row3 {
  display: flex;
  align-items: center;
  gap: 5px;
  margin-top: 5px;
  flex-wrap: wrap;
}

/* Channel badges */
.ch-badge {
  font-size: 9px;
  font-weight: 700;
  padding: 2px 6px;
  border-radius: 5px;
  text-transform: uppercase;
  letter-spacing: .04em;
}
.ch-badge.instagram { background: rgba(225,48,108,.15); color: var(--ig); border: 1px solid rgba(225,48,108,.3); }
.ch-badge.facebook  { background: rgba(24,119,242,.15); color: var(--fb); border: 1px solid rgba(24,119,242,.3); }

/* Tag chip */
.tag-chip {
  font-size: 9px;
  font-weight: 500;
  padding: 2px 6px;
  border-radius: 5px;
  background: rgba(108,99,255,.15);
  color: var(--accent);
  white-space: nowrap;
}

/* ── Main panel ──────────────────────────────────── */
.main {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: var(--bg);
}

/* Empty state */
.empty-state {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 16px;
  color: var(--muted);
}
.empty-state svg { opacity: .25; }
.empty-state p { font-size: 15px; }

/* Chat header */
.chat-header {
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  padding: 12px 20px;
  display: flex;
  align-items: center;
  gap: 14px;
  flex-shrink: 0;
}
.chat-avatar { width: 38px; height: 38px; font-size: 13px; }
.chat-info { flex: 1; min-width: 0; }
.chat-name { font-size: 14px; font-weight: 600; margin-bottom: 2px; }
.chat-meta { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

/* Tag pills in header */
.tag-pills { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.tag-pill {
  display: flex;
  align-items: center;
  gap: 3px;
  background: rgba(108,99,255,.15);
  color: var(--accent);
  border-radius: 20px;
  padding: 2px 8px 2px 10px;
  font-size: 11px;
  font-weight: 500;
}
.tag-pill-remove {
  background: none; border: none; cursor: pointer;
  color: var(--accent); font-size: 13px; line-height: 1;
  padding: 0; display: flex; align-items: center;
  opacity: .7; transition: opacity .15s;
}
.tag-pill-remove:hover { opacity: 1; }
.add-tag-btn {
  background: none;
  border: 1px dashed var(--border);
  color: var(--muted);
  border-radius: 20px;
  padding: 2px 10px;
  font-size: 11px;
  font-family: inherit;
  cursor: pointer;
  transition: border-color .2s, color .2s;
}
.add-tag-btn:hover { border-color: var(--accent); color: var(--accent); }

/* ── Messages ────────────────────────────────────── */
#messagesList {
  flex: 1;
  overflow-y: auto;
  padding: 20px 24px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.msg { display: flex; flex-direction: column; max-width: 65%; }
.msg.inbound  { align-self: flex-start; align-items: flex-start; }
.msg.outbound { align-self: flex-end; align-items: flex-end; }
.msg-bubble {
  padding: 10px 14px;
  border-radius: 16px;
  font-size: 13.5px;
  line-height: 1.55;
  word-break: break-word;
}
.msg.inbound  .msg-bubble {
  background: var(--card);
  border-bottom-left-radius: 4px;
}
.msg.outbound .msg-bubble {
  background: linear-gradient(135deg, var(--accent) 0%, #7c3aed 100%);
  border-bottom-right-radius: 4px;
}
.msg-time {
  font-size: 10px;
  color: var(--muted);
  margin-top: 4px;
  padding: 0 4px;
}

/* Typing indicator */
.typing {
  align-self: flex-start;
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--muted);
  font-size: 11px;
  padding: 6px 12px;
  background: var(--card);
  border-radius: 14px;
  border-bottom-left-radius: 4px;
}
.typing-dots { display: flex; gap: 3px; align-items: center; }
.typing-dots span {
  width: 5px; height: 5px;
  border-radius: 50%;
  background: var(--muted);
  animation: tdots .9s ease-in-out infinite;
}
.typing-dots span:nth-child(2) { animation-delay: .18s; }
.typing-dots span:nth-child(3) { animation-delay: .36s; }
@keyframes tdots { 0%,60%,100%{transform:translateY(0)} 30%{transform:translateY(-5px)} }

/* Date separator */
.date-sep {
  align-self: center;
  font-size: 11px;
  color: var(--muted);
  background: var(--card);
  border-radius: 20px;
  padding: 3px 12px;
  margin: 6px 0;
}

/* ── Reply area ───────────────────────────────────── */
.reply-area {
  background: var(--surface);
  border-top: 1px solid var(--border);
  padding: 14px 20px;
  display: flex;
  gap: 10px;
  align-items: flex-end;
  flex-shrink: 0;
}
.reply-area textarea {
  flex: 1;
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 10px 14px;
  font-size: 13.5px;
  font-family: inherit;
  color: var(--text);
  resize: none;
  outline: none;
  min-height: 44px;
  max-height: 120px;
  line-height: 1.5;
  transition: border-color .2s, box-shadow .2s;
}
.reply-area textarea::placeholder { color: var(--muted); }
.reply-area textarea:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(108,99,255,.12);
}
.send-btn {
  width: 44px; height: 44px;
  background: linear-gradient(135deg, var(--accent), var(--accent2));
  border: none; border-radius: 12px;
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer;
  flex-shrink: 0;
  transition: opacity .2s, transform .1s, box-shadow .2s;
  box-shadow: 0 4px 14px rgba(108,99,255,.35);
}
.send-btn:hover { opacity: .9; box-shadow: 0 6px 18px rgba(108,99,255,.5); }
.send-btn:active { transform: scale(.93); }
.send-btn:disabled { opacity: .35; cursor: not-allowed; box-shadow: none; }

/* ── Modal ─────────────────────────────────────────── */
.modal-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,.65);
  backdrop-filter: blur(5px);
  display: flex;
  align-items: center; justify-content: center;
  z-index: 900;
}
.modal-box {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px;
  width: 340px;
  box-shadow: 0 25px 60px rgba(0,0,0,.5);
  animation: pop .18s ease;
}
@keyframes pop { from{transform:scale(.92);opacity:0} to{transform:scale(1);opacity:1} }
.modal-box h3 { font-size: 16px; font-weight: 600; margin-bottom: 16px; }
.modal-box input {
  width: 100%;
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--text);
  border-radius: 10px;
  padding: 10px 13px;
  font-size: 13.5px;
  font-family: inherit;
  outline: none;
  margin-bottom: 18px;
  transition: border-color .2s;
}
.modal-box input:focus { border-color: var(--accent); }
.modal-btns { display: flex; gap: 10px; justify-content: flex-end; }
.btn {
  padding: 8px 18px;
  border-radius: 9px; border: none;
  font-size: 13px; font-weight: 500;
  font-family: inherit;
  cursor: pointer;
  transition: opacity .2s;
}
.btn:hover { opacity: .85; }
.btn-primary { background: var(--accent); color: #fff; }
.btn-ghost { background: var(--surface); color: var(--text); border: 1px solid var(--border); }

/* ── Spinner ──────────────────────────────────────── */
.spinner {
  width: 22px; height: 22px;
  border: 2px solid var(--border);
  border-top-color: var(--accent);
  border-radius: 50%;
  animation: spin .7s linear infinite;
  display: inline-block;
}
@keyframes spin { to{ transform: rotate(360deg) } }
</style>
</head>
<body>

<!-- ── Header ──────────────────────────────── -->
<header>
  <div class="logo">
    <div class="logo-icon">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
    </div>
    CRM Inbox
  </div>

  <div class="search-box">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
    </svg>
    <input type="text" id="searchInput" placeholder="Search conversations…" autocomplete="off" oninput="onSearch()"/>
  </div>

  <div class="live-badge">
    <div class="live-dot"></div>
    Live
  </div>
</header>

<!-- ── Layout ──────────────────────────────── -->
<div class="layout">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-top">
      <span class="sidebar-title">Conversations</span>
      <span class="count-pill" id="convCount">0</span>
    </div>
    <div class="conv-list" id="convList">
      <div class="conv-empty"><div class="spinner"></div></div>
    </div>
  </aside>

  <!-- Main panel -->
  <div class="main" id="mainPanel">
    <div class="empty-state" id="emptyState">
      <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <p>Select a conversation to start</p>
    </div>
  </div>

</div>

<!-- ── Tag Modal ─────────────────────────────── -->
<div class="modal-overlay" id="tagModal" style="display:none" onclick="if(event.target===this)closeTagModal()">
  <div class="modal-box">
    <h3>Add Tag</h3>
    <input type="text" id="tagInput" placeholder="e.g. VIP, Support, Lead…"
           maxlength="50" onkeydown="if(event.key==='Enter')saveTag()"/>
    <div class="modal-btns">
      <button class="btn btn-ghost" onclick="closeTagModal()">Cancel</button>
      <button class="btn btn-primary" onclick="saveTag()">Add Tag</button>
    </div>
  </div>
</div>

<script>
// ── State ─────────────────────────────────────────
const API = '/api';
let conversations  = [];
let activeConvId   = null;
let activeContact  = null;
let pollTimer      = null;
let searchQuery    = '';
let tagSenderId    = null;

// ── Helpers ───────────────────────────────────────
function timeAgo(iso) {
  if (!iso) return '';
  const diff = Math.floor((Date.now() - new Date(iso)) / 1000);
  if (diff < 60)    return 'just now';
  if (diff < 3600)  return Math.floor(diff / 60) + 'm';
  if (diff < 86400) return Math.floor(diff / 3600) + 'h';
  return new Date(iso).toLocaleDateString();
}

function fmtTime(iso) {
  if (!iso) return '';
  return new Date(iso).toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
}

function initials(name) {
  if (!name) return '?';
  return name.trim().split(/\s+/).map(w => w[0]).join('').toUpperCase().slice(0, 2);
}

function avatarHTML(url, name) {
  return url
    ? `<img src="${url}" alt="${esc(name)}" onerror="this.style.display='none'">`
    : esc(initials(name));
}

function chClass(ch) {
  const c = (ch || '').toLowerCase();
  return c === 'facebook' ? 'facebook' : 'instagram';
}

function esc(s) {
  return String(s ?? '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Conversations ─────────────────────────────────
async function loadConversations() {
  try {
    const q = searchQuery ? '?search=' + encodeURIComponent(searchQuery) : '';
    const r = await fetch(API + '/conversations' + q);
    conversations = await r.json();
    renderSidebar();
  } catch (e) { console.warn('loadConversations', e); }
}

function renderSidebar() {
  const list = document.getElementById('convList');
  const count = document.getElementById('convCount');
  count.textContent = conversations.length;

  if (!conversations.length) {
    list.innerHTML = `<div class="conv-empty">
      <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
      </svg>
      <span>${searchQuery ? 'No results found' : 'No conversations yet'}</span>
    </div>`;
    return;
  }

  list.innerHTML = conversations.map(c => {
    const contact = c.contact || {};
    const name    = contact.name || c.sender_id;
    const ch      = chClass(c.channel);
    const tags    = (contact.tags || []).slice(0, 3)
                      .map(t => `<span class="tag-chip">${esc(t)}</span>`).join('');
    const active  = c.id === activeConvId ? 'active' : '';
    return `<div class="conv-item ${active}" id="ci-${c.id}" onclick="openConv('${c.id}')">
      <div class="avatar">${avatarHTML(contact.avatar, name)}</div>
      <div class="conv-info">
        <div class="conv-row1">
          <span class="conv-name">${esc(name)}</span>
          <span class="conv-time">${timeAgo(c.last_message_at)}</span>
        </div>
        <div class="conv-row2">
          <span class="conv-preview">${esc(c.last_message || '')}</span>
          ${c.unread_count > 0 ? `<span class="unread-badge">${c.unread_count}</span>` : ''}
        </div>
        <div class="conv-row3">
          <span class="ch-badge ${ch}">${ch === 'facebook' ? 'FB' : 'IG'}</span>
          ${tags}
        </div>
      </div>
    </div>`;
  }).join('');
}

function onSearch() {
  searchQuery = document.getElementById('searchInput').value.trim();
  loadConversations();
}

// ── Open Conversation ─────────────────────────────
async function openConv(id) {
  clearInterval(pollTimer);
  activeConvId = id;
  renderSidebar();   // highlight active

  const main = document.getElementById('mainPanel');
  main.innerHTML = `<div class="empty-state"><div class="spinner"></div></div>`;

  try {
    const r    = await fetch(`${API}/conversations/${id}/messages`);
    const data = await r.json();
    activeContact = data.contact;
    renderChatPanel(data);

    // clear unread on the sidebar item
    const conv = conversations.find(c => c.id === id);
    if (conv) { conv.unread_count = 0; renderSidebar(); }

    // poll for new messages every 5s
    pollTimer = setInterval(() => refreshMessages(id), 5000);
  } catch (e) { console.error('openConv', e); }
}

function renderChatPanel(data) {
  const conv    = data.conversation;
  const contact = data.contact || {};
  const name    = contact.name || conv.sender_id;
  const ch      = chClass(conv.channel);
  const tagPills = (contact.tags || []).map(t => `
    <span class="tag-pill">${esc(t)}
      <button class="tag-pill-remove" onclick="removeTag('${esc(conv.sender_id)}','${esc(t)}')" title="Remove tag">×</button>
    </span>`).join('');

  const main = document.getElementById('mainPanel');
  main.innerHTML = `
    <div class="chat-header">
      <div class="avatar chat-avatar">${avatarHTML(contact.avatar, name)}</div>
      <div class="chat-info">
        <div class="chat-name">${esc(name)}</div>
        <div class="chat-meta">
          <span class="ch-badge ${ch}">${ch === 'facebook' ? 'FACEBOOK' : 'INSTAGRAM'}</span>
        </div>
      </div>
      <div class="tag-pills" id="tagArea">
        ${tagPills}
        <button class="add-tag-btn" onclick="openTagModal('${esc(conv.sender_id)}')">+ Tag</button>
      </div>
    </div>
    <div id="messagesList" style="flex:1;overflow-y:auto;padding:20px 24px;display:flex;flex-direction:column;gap:10px;"></div>
    <div class="reply-area">
      <textarea id="replyInput" placeholder="Type a reply… (Enter to send, Shift+Enter for new line)"
                rows="1" oninput="autoResize(this)" onkeydown="handleKey(event)"></textarea>
      <button class="send-btn" id="sendBtn" onclick="sendReply()" title="Send">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
          <line x1="22" y1="2" x2="11" y2="13"/>
          <polygon points="22 2 15 22 11 13 2 9 22 2"/>
        </svg>
      </button>
    </div>`;

  renderMessages(data.messages);
  scrollToBottom();
  document.getElementById('replyInput').focus();
}

// ── Messages ──────────────────────────────────────
function renderMessages(msgs) {
  const el = document.getElementById('messagesList');
  if (!el) return;

  let lastDate = null;
  el.innerHTML = msgs.map(m => {
    const msgDate = m.timestamp ? new Date(m.timestamp).toDateString() : null;
    let sep = '';
    if (msgDate && msgDate !== lastDate) {
      sep = `<div class="date-sep">${new Date(m.timestamp).toLocaleDateString([], {month:'short', day:'numeric', year:'numeric'})}</div>`;
      lastDate = msgDate;
    }
    return sep + `<div class="msg ${esc(m.direction)}">
      <div class="msg-bubble">${esc(m.text)}</div>
      <div class="msg-time">${fmtTime(m.timestamp)}</div>
    </div>`;
  }).join('');
}

async function refreshMessages(id) {
  if (id !== activeConvId) return;
  try {
    const r    = await fetch(`${API}/conversations/${id}/messages`);
    const data = await r.json();
    renderMessages(data.messages);
    scrollToBottom();
    loadConversations(); // refresh sidebar counts
  } catch (e) {}
}

function scrollToBottom() {
  const el = document.getElementById('messagesList');
  if (el) el.scrollTop = el.scrollHeight;
}

function autoResize(el) {
  el.style.height = 'auto';
  el.style.height = Math.min(el.scrollHeight, 120) + 'px';
}

function handleKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendReply(); }
}

// ── Send Reply ────────────────────────────────────
async function sendReply() {
  const input = document.getElementById('replyInput');
  const btn   = document.getElementById('sendBtn');
  const text  = input.value.trim();
  if (!text || !activeConvId) return;

  input.value = ''; input.style.height = 'auto';
  btn.disabled = true;

  // Optimistic bubble
  const msgList = document.getElementById('messagesList');
  const tmpId   = 'tmp-' + Date.now();
  if (msgList) {
    const el = document.createElement('div');
    el.className = 'msg outbound';
    el.id = tmpId;
    el.innerHTML = `<div class="msg-bubble">${esc(text)}</div><div class="msg-time">Sending…</div>`;
    msgList.appendChild(el);
    scrollToBottom();
  }

  try {
    const r   = await fetch(`${API}/conversations/${activeConvId}/reply`, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body   : JSON.stringify({ message: text }),
    });
    const msg = await r.json();

    const tmp = document.getElementById(tmpId);
    if (tmp) tmp.querySelector('.msg-time').textContent = fmtTime(msg.timestamp);

    // Show typing indicator for incoming auto-response
    showTyping();
    loadConversations();
  } catch (e) {
    const tmp = document.getElementById(tmpId);
    if (tmp) tmp.querySelector('.msg-time').textContent = '⚠ Failed';
    console.error('sendReply', e);
  }

  btn.disabled = false;
  input.focus();
}

function showTyping() {
  const el = document.getElementById('messagesList');
  if (!el) return;
  const t = document.createElement('div');
  t.className = 'typing'; t.id = 'typingIndicator';
  t.innerHTML = `<span>Auto-response</span><div class="typing-dots"><span></span><span></span><span></span></div>`;
  el.appendChild(t); scrollToBottom();
  setTimeout(() => { const x = document.getElementById('typingIndicator'); if(x) x.remove(); }, 7000);
}

// ── Tags ──────────────────────────────────────────
function openTagModal(senderId) {
  tagSenderId = senderId;
  document.getElementById('tagInput').value = '';
  document.getElementById('tagModal').style.display = 'flex';
  setTimeout(() => document.getElementById('tagInput').focus(), 60);
}
function closeTagModal() {
  document.getElementById('tagModal').style.display = 'none';
}

async function saveTag() {
  const tag = (document.getElementById('tagInput').value || '').trim();
  if (!tag || !tagSenderId) return;

  const existing = (activeContact?.tags || []);
  if (existing.includes(tag)) { closeTagModal(); return; }
  const tags = [...existing, tag];

  try {
    const r    = await fetch(`${API}/contacts/${tagSenderId}/tags`, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body   : JSON.stringify({ tags }),
    });
    const data = await r.json();
    if (activeContact) activeContact.tags = data.tags;
    closeTagModal();
    if (activeConvId) openConv(activeConvId);
  } catch (e) { console.error('saveTag', e); }
}

async function removeTag(senderId, tag) {
  const tags = (activeContact?.tags || []).filter(t => t !== tag);
  try {
    const r    = await fetch(`${API}/contacts/${senderId}/tags`, {
      method : 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body   : JSON.stringify({ tags }),
    });
    const data = await r.json();
    if (activeContact) activeContact.tags = data.tags;
    if (activeConvId) openConv(activeConvId);
  } catch (e) { console.error('removeTag', e); }
}

// ── Bootstrap ─────────────────────────────────────
loadConversations();
setInterval(loadConversations, 8000);
</script>
</body>
</html>
