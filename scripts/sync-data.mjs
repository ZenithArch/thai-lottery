import fs from 'node:fs';
import path from 'node:path';

const GLO_LATEST_URL = 'https://www.glo.or.th/api/lottery/getLatestLottery';
const GLO_RESULT_URL = 'https://www.glo.or.th/api/checking/getLotteryResult';
const DATA_PATH = path.resolve('data/draws.json');

function pad(val, len) {
  return String(val ?? '').replace(/\D+/g, '').padStart(len, '0');
}

function parseGloNode(node) {
  const date = String(node?.date ?? '').trim();
  const data = node?.data;
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date) || !data) return null;

  const firstRaw = String(data.first?.number?.[0]?.value ?? '').trim();
  const bottom2Raw = String(data.last2?.number?.[0]?.value ?? '').trim();
  if (!/^\d+$/.test(firstRaw) || !/^\d+$/.test(bottom2Raw)) return null;

  const first = pad(firstRaw, 6);
  const bottom2 = pad(bottom2Raw, 2);
  const front3 = (data.last3f?.number ?? [])
    .map((n) => String(n?.value ?? '').trim())
    .filter((v) => /^\d+$/.test(v))
    .map((v) => pad(v, 3));
  const bottom3 = (data.last3b?.number ?? [])
    .map((n) => String(n?.value ?? '').trim())
    .filter((v) => /^\d+$/.test(v))
    .map((v) => pad(v, 3));

  return {
    draw_date: date,
    first_prize: first,
    top_2: first.slice(-2),
    bottom_2: bottom2,
    top_3: first.slice(-3),
    front_3: front3,
    bottom_3: bottom3,
  };
}

async function postJson(url, payload) {
  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'User-Agent': 'Mozilla/5.0 (compatible; LottoTH-AutoSync/2.0)',
    },
    body: JSON.stringify(payload),
  });
  if (!res.ok) throw new Error(`HTTP ${res.status} from ${url}`);
  return res.json();
}

async function main() {
  const existing = fs.existsSync(DATA_PATH)
    ? JSON.parse(fs.readFileSync(DATA_PATH, 'utf8'))
    : { draws: [] };

  const byDate = new Map();
  for (const d of existing.draws ?? []) {
    if (d?.draw_date) byDate.set(d.draw_date, d);
  }

  const latestJson = await postJson(GLO_LATEST_URL, {});
  const latestDraw = parseGloNode(latestJson?.response);
  if (!latestDraw) {
    throw new Error('Could not parse latest draw from GLO API');
  }

  const prevDates = [...byDate.keys()].sort();
  const prevMax = prevDates[prevDates.length - 1] ?? latestDraw.draw_date;
  byDate.set(latestDraw.draw_date, latestDraw);

  // Backfill any missed draws between prevMax and latestDraw.draw_date
  if (latestDraw.draw_date > prevMax) {
    const start = new Date(`${prevMax.slice(0, 7)}-01T00:00:00Z`);
    const end = new Date(`${latestDraw.draw_date}T00:00:00Z`);
    const candidates = [];

    for (let cur = new Date(start); cur <= end; cur.setUTCMonth(cur.getUTCMonth() + 1)) {
      const y = String(cur.getUTCFullYear());
      const m = String(cur.getUTCMonth() + 1).padStart(2, '0');
      const days = ['01', '02', '15', '16', '17'];
      if (m === '12') days.push('30', '31');
      for (const d of days) {
        const iso = `${y}-${m}-${d}`;
        if (iso > prevMax && iso <= latestDraw.draw_date && !byDate.has(iso)) {
          candidates.push({ date: d, month: m, year: y });
        }
      }
    }

    for (const c of candidates) {
      try {
        const r = await postJson(GLO_RESULT_URL, c);
        const parsed = parseGloNode(r?.response?.result);
        if (parsed) byDate.set(parsed.draw_date, parsed);
      } catch {
        // Ignore non-draw dates
      }
    }
  }

  const sortedDraws = [...byDate.values()].sort((a, b) => b.draw_date.localeCompare(a.draw_date));
  const payload = {
    updated_at: new Date().toISOString(),
    source: 'GLO Official API + Historical Archive (2006–ปัจจุบัน)',
    total_draws: sortedDraws.length,
    min_date: sortedDraws[sortedDraws.length - 1]?.draw_date ?? null,
    max_date: sortedDraws[0]?.draw_date ?? null,
    draws: sortedDraws,
  };

  fs.mkdirSync(path.dirname(DATA_PATH), { recursive: true });
  fs.writeFileSync(DATA_PATH, JSON.stringify(payload, null, 2) + '\n', 'utf8');
  console.log(`Synced ${sortedDraws.length} real draws (${payload.min_date} .. ${payload.max_date})`);
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
