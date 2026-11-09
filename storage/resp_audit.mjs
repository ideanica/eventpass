// Responsive visual audit via Chrome headless CDP.
// Env: BASE (default http://127.0.0.1:8099), MEMBER_COOKIE, ADMIN_COOKIE
import { spawn } from 'node:child_process';
import { mkdirSync, writeFileSync, rmSync } from 'node:fs';

const BASE = process.env.BASE || 'http://127.0.0.1:8099';
const OUT = 'C:/Users/LENOVO/AppData/Local/Temp/resp';
mkdirSync(OUT, { recursive: true });

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const PORT = 9334;
const profile = OUT + '/chrome-profile';
try { rmSync(profile, { recursive: true, force: true }); } catch {}

const chrome = spawn(CHROME, [
  '--headless=new', `--remote-debugging-port=${PORT}`,
  `--user-data-dir=${profile}`, '--no-first-run', '--no-default-browser-check',
  'about:blank',
], { stdio: 'ignore' });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function getWsUrl() {
  for (let i = 0; i < 50; i++) {
    try {
      const res = await fetch(`http://127.0.0.1:${PORT}/json/version`);
      const j = await res.json();
      if (j.webSocketDebuggerUrl) return j.webSocketDebuggerUrl;
    } catch {}
    await sleep(300);
  }
  throw new Error('chrome CDP not reachable');
}

let msgId = 0;
const pending = new Map();
let ws;
function send(method, params = {}, sessionId) {
  return new Promise((resolve, reject) => {
    const id = ++msgId;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params, ...(sessionId ? { sessionId } : {}) }));
  });
}

function onMessage(ev) {
  let m; try { m = JSON.parse(ev.data); } catch { return; }
  if (m.id && pending.has(m.id)) {
    const { resolve, reject } = pending.get(m.id);
    pending.delete(m.id);
    m.error ? reject(new Error(JSON.stringify(m.error))) : resolve(m.result);
  } else if (m.method === 'Target.targetCreated' && m.params?.targetInfo?.url === 'about:blank') {
    // ignore
  }
}

async function main() {
  const version = await getWsUrl();
  ws = new WebSocket(version);
  ws.addEventListener('message', onMessage);
  await new Promise((r) => ws.addEventListener('open', r));

  const { targetId } = await send('Target.createTarget', { url: 'about:blank' });
  const { sessionId } = await send('Target.attachToTarget', { targetId, flatten: true });
  const S = (method, params = {}) => send(method, params, sessionId);

  await S('Page.enable');
  await S('Network.enable');

  const cookieFor = (val) => ({
    name: 'laravel-session', value: val, domain: '127.0.0.1', path: '/',
    secure: false, httpOnly: true, sameSite: 'Lax',
  });

  const shots = JSON.parse(process.env.SHOTS || '[]');
  for (const shot of shots) {
    const cookie = shot.auth === 'admin' ? process.env.ADMIN_COOKIE : shot.auth === 'staff' ? process.env.STAFF_COOKIE : process.env.MEMBER_COOKIE;
    await S('Network.clearBrowserCookies');
    if (cookie) await S('Network.setCookie', cookieFor(cookie));
    await S('Emulation.setDeviceMetricsOverride', {
      width: shot.w, height: Math.max(shot.h || 844, 800), deviceScaleFactor: 1, mobile: shot.w < 700,
    });
    await S('Page.navigate', { url: BASE + shot.path });
    await sleep(1500);
    const { data } = await S('Page.captureScreenshot', { format: 'png', captureBeyondViewport: shot.full ? true : false });
    writeFileSync(`${OUT}/${shot.name}.png`, Buffer.from(data, 'base64'));
    console.log(`${shot.name} ok`);
  }

  ws.close();
  chrome.kill();
  process.exit(0);
}

main().catch((e) => { console.error(e); try { chrome.kill(); } catch {} process.exit(1); });
