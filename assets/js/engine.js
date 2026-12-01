(() => {
  'use strict';

  const FRONT_3_START_DATE = '2015-09-01';

  const PRIZE_LABELS = {
    all: 'รวมทุกประเภท',
    top_2: '2 ตัวบน (ท้ายรางวัลที่ 1)',
    bottom_2: '2 ตัวล่าง',
    top_3: '3 ตัวบน (ท้ายรางวัลที่ 1)',
    front_3: 'เลขหน้า 3 ตัว',
    bottom_3: 'เลขท้าย 3 ตัว',
  };

  const VALID_PRIZE_TYPES = {
    2: ['all', 'top_2', 'bottom_2'],
    3: ['all', 'top_3', 'front_3', 'bottom_3'],
  };

  const VALID_MODES = {
    pure: 'สุ่มแท้ (Pure CSPRNG — โอกาสเท่ากันทุกเลข)',
    hot_weighted: 'ถ่วงน้ำหนักเลขออกบ่อย (Hot-Weighted)',
    cold_weighted: 'ถ่วงน้ำหนักเลขออกน้อย (Cold-Weighted)',
    overdue_weighted: 'ถ่วงน้ำหนักเลขเว้นช่วงนาน (Overdue-Weighted)',
    consistent_5_10_20: 'สูตรเสถียร 5–10–20 ปี (Multi-Window Consistent)',
    position_digit_weighted: 'สูตรเด่นแยกตามหลัก (Position-Digit Weighted)',
    hybrid_hot_overdue: 'สูตรผสม ฮิตแต่เว้นช่วง (Hot + Overdue Hybrid)',
    balanced_mix: 'สูตรจัดพอร์ตสมดุล (Hot + Overdue + Pure Mix)',
    upcoming_draw_weighted: 'สูตรวิเคราะห์งวดที่จะถึง (15 วันก่อนออก)',
  };

  const THAI_WEEKDAYS = {
    1: 'วันจันทร์',
    2: 'วันอังคาร',
    3: 'วันพุธ',
    4: 'วันพฤหัสบดี',
    5: 'วันศุกร์',
    6: 'วันเสาร์',
    7: 'วันอาทิตย์',
  };

  const THAI_MONTHS = {
    1: 'มกราคม',
    2: 'กุมภาพันธ์',
    3: 'มีนาคม',
    4: 'เมษายน',
    5: 'พฤษภาคม',
    6: 'มิถุนายน',
    7: 'กรกฎาคม',
    8: 'สิงหาคม',
    9: 'กันยายน',
    10: 'ตุลาคม',
    11: 'พฤศจิกายน',
    12: 'ธันวาคม',
  };

  const EXTERNAL_ARCHIVE_CSV_URL = 'https://raw.githubusercontent.com/heart/Data-Set-Thai-Lotto/master/lotto.csv';

  let datasetCache = null;
  let gloRecentFullCache = null;
  let externalArchiveMapCache = null;

  function pad(num, len) {
    return String(num).padStart(len, '0');
  }

  function sortDigits(str) {
    return String(str).split('').sort().join('');
  }

  function isoMinusYears(isoDate, years) {
    const [y, m, d] = isoDate.split('-').map(Number);
    const dt = new Date(Date.UTC(y - years, m - 1, d));
    return dt.toISOString().slice(0, 10);
  }

  function getIsoWeekday(isoDate) {
    const [y, m, d] = isoDate.split('-').map(Number);
    const jsDay = new Date(Date.UTC(y, m - 1, d)).getUTCDay(); // 0=Sun..6=Sat
    return jsDay === 0 ? 7 : jsDay; // 1=Mon..7=Sun
  }

  function getTodayBangkokIso() {
    const now = new Date();
    const bkk = new Date(now.getTime() + 7 * 3600 * 1000);
    return bkk.toISOString().slice(0, 10);
  }

  function diffDaysIso(fromIso, toIso) {
    const a = Date.parse(`${fromIso}T00:00:00Z`);
    const b = Date.parse(`${toIso}T00:00:00Z`);
    return Math.round((b - a) / 86400000);
  }

  function secureRandomInt(min, max) {
    const range = max - min + 1;
    if (range <= 1) return min;
    const arr = new Uint32Array(1);
    const limit = Math.floor(0x100000000 / range) * range;
    let r = 0;
    do {
      crypto.getRandomValues(arr);
      r = arr[0];
    } while (r >= limit);
    return min + (r % range);
  }

  function normalizePrizeType(digits, prizeType) {
    const d = digits === 3 ? 3 : 2;
    const p = String(prizeType || '').toLowerCase().trim();
    if (VALID_PRIZE_TYPES[d].includes(p)) return p;
    return d === 2 ? 'bottom_2' : 'top_3';
  }

  function extractNumbersForDraw(draw, digits, prizeType) {
    if (digits === 2) {
      if (prizeType === 'top_2') return draw.top_2 ? [draw.top_2] : [];
      if (prizeType === 'bottom_2') return draw.bottom_2 ? [draw.bottom_2] : [];
      return [draw.top_2, draw.bottom_2].filter(Boolean);
    }
    if (prizeType === 'top_3') return draw.top_3 ? [draw.top_3] : [];
    if (prizeType === 'front_3') return Array.isArray(draw.front_3) ? draw.front_3 : [];
    if (prizeType === 'bottom_3') return Array.isArray(draw.bottom_3) ? draw.bottom_3 : [];
    return [draw.top_3, ...(draw.front_3 || []), ...(draw.bottom_3 || [])].filter(Boolean);
  }

  function buildUniverse(digits, matchMode) {
    const max = digits === 3 ? 999 : 99;
    if (matchMode === 'exact') {
      const list = [];
      for (let i = 0; i <= max; i++) list.push(pad(i, digits));
      return list;
    }
    const set = new Set();
    for (let i = 0; i <= max; i++) set.add(sortDigits(pad(i, digits)));
    return [...set].sort();
  }

  function computeFrequencyMap(draws, digits, prizeType, cutoffDate, matchMode) {
    const map = new Map();
    for (const d of draws) {
      if (d.draw_date < cutoffDate) continue;
      const nums = extractNumbersForDraw(d, digits, prizeType);
      for (const raw of nums) {
        const key = matchMode === 'permutation' ? sortDigits(raw) : raw;
        let entry = map.get(key);
        if (!entry) {
          entry = { number: key, hit_count: 0, last_draw_date: d.draw_date, first_draw_date: d.draw_date };
          map.set(key, entry);
        }
        entry.hit_count++;
        if (d.draw_date > entry.last_draw_date) entry.last_draw_date = d.draw_date;
        if (d.draw_date < entry.first_draw_date) entry.first_draw_date = d.draw_date;
      }
    }
    return map;
  }

  async function loadData(forceBust = false) {
    if (datasetCache && !forceBust) return datasetCache;
    const url = forceBust ? `data/draws.json?t=${Date.now()}` : 'data/draws.json';
    const res = await fetch(url);
    if (!res.ok) throw new Error(`ไม่สามารถโหลดไฟล์ข้อมูล data/draws.json (HTTP ${res.status})`);
    const json = await res.json();
    const draws = (json.draws || []).map((d) => {
      const [y, m, day] = d.draw_date.split('-').map(Number);
      return {
        ...d,
        draw_year: y,
        draw_month: m,
        draw_day: day,
        weekday_iso: getIsoWeekday(d.draw_date),
        is_sample: false,
      };
    });
    draws.sort((a, b) => b.draw_date.localeCompare(a.draw_date));

    datasetCache = {
      updated_at: json.updated_at || new Date().toISOString(),
      source: json.source || 'GLO Official API + Historical Archive (2006–ปัจจุบัน)',
      draws,
    };
    return datasetCache;
  }

  function getDatasetSummary(data) {
    const draws = data.draws;
    return {
      total_draws: draws.length,
      min_date: draws.length ? draws[draws.length - 1].draw_date : null,
      max_date: draws.length ? draws[0].draw_date : null,
      sample_draws: 0,
      real_draws: draws.length,
      is_sample_dataset: false,
      latest_draw: draws[0] || null,
    };
  }

  function getFullNumberStats(data, digits, prizeType, years, matchMode = 'exact') {
    const d = digits === 3 ? 3 : 2;
    const pt = normalizePrizeType(d, prizeType);
    const y = Math.max(1, Math.min(30, Number(years) || 10));
    const mm = matchMode === 'permutation' ? 'permutation' : 'exact';

    const summary = getDatasetSummary(data);
    const anchorDate = summary.max_date || getTodayBangkokIso();
    const cutoffDate = isoMinusYears(anchorDate, y);

    const windowDraws = data.draws.filter((dr) => {
      if (dr.draw_date < cutoffDate) return false;
      if (pt === 'front_3') return dr.front_3 && dr.front_3.length > 0;
      return true;
    });
    const totalDraws = windowDraws.length;

    const dateIndexMap = new Map();
    windowDraws.forEach((dr, idx) => dateIndexMap.set(dr.draw_date, idx));

    const freqMap = computeFrequencyMap(windowDraws, d, pt, cutoffDate, mm);
    const universe = buildUniverse(d, mm);

    let totalOccurrences = 0;
    freqMap.forEach((v) => { totalOccurrences += v.hit_count; });

    let neverDrawnCount = 0;
    const allNumbers = universe.map((num) => {
      const info = freqMap.get(num);
      const hits = info ? info.hit_count : 0;
      const lastDate = info ? info.last_draw_date : null;
      const firstDate = info ? info.first_draw_date : null;
      if (hits === 0) neverDrawnCount++;
      const drawsSinceLast = hits === 0 ? totalDraws : (dateIndexMap.get(lastDate) ?? totalDraws);
      return {
        number: num,
        hit_count: hits,
        hit_rate_pct: totalDraws > 0 ? Number(((hits / totalDraws) * 100).toFixed(2)) : 0,
        share_pct: totalOccurrences > 0 ? Number(((hits / totalOccurrences) * 100).toFixed(3)) : 0,
        last_draw_date: lastDate,
        first_draw_date: firstDate,
        draws_since_last: drawsSinceLast,
      };
    });

    const avgFreq = universe.length > 0 ? Number((totalOccurrences / universe.length).toFixed(2)) : 0;
    let historicalNotice = null;
    if (d === 3 && ['front_3', 'bottom_3', 'all'].includes(pt) && cutoffDate < FRONT_3_START_DATE) {
      historicalNotice = pt === 'front_3'
        ? 'หมายเหตุ: รางวัลเลขหน้า 3 ตัวเริ่มออกครั้งแรกงวดวันที่ 1 ก.ย. 2558 (2015) สถิติจึงนับเฉพาะงวดที่มีรางวัลประเภทนี้จริง'
        : 'หมายเหตุ: ก่อนงวดวันที่ 1 ก.ย. 2558 (2015) สลากกินแบ่งมีเลขท้าย 3 ตัวจำนวน 4 รางวัล และยังไม่มีเลขหน้า 3 ตัว ระบบคำนวณตามข้อมูลจริงของแต่ละยุค';
    }

    return {
      meta: {
        digits: d,
        prize_type: pt,
        prize_label: PRIZE_LABELS[pt] || pt,
        years: y,
        match_mode: mm,
        cutoff_date: cutoffDate,
        latest_date: anchorDate,
        total_draws: totalDraws,
        total_occurrences: totalOccurrences,
        universe_size: universe.length,
        never_drawn_count: neverDrawnCount,
        avg_frequency: avgFreq,
        historical_notice: historicalNotice,
        is_sample_dataset: false,
      },
      all_numbers: allNumbers,
    };
  }

  function computeMultiWindowScoreMap(data, digits, prizeType, matchMode, anchorDate) {
    const windows = [5, 10, 20];
    const maps = {};
    const totals = {};
    for (const w of windows) {
      const cutoff = isoMinusYears(anchorDate, w);
      maps[w] = computeFrequencyMap(data.draws, digits, prizeType, cutoff, matchMode);
      let sum = 0;
      maps[w].forEach((v) => { sum += v.hit_count; });
      totals[w] = sum;
    }

    const result = new Map();
    maps[20].forEach((row20, num) => {
      const c5 = maps[5].get(num)?.hit_count || 0;
      const c10 = maps[10].get(num)?.hit_count || 0;
      const c20 = row20.hit_count;
      const r5 = totals[5] > 0 ? c5 / totals[5] : 0;
      const r10 = totals[10] > 0 ? c10 / totals[10] : 0;
      const r20 = totals[20] > 0 ? c20 / totals[20] : 0;
      const score = Number((((r5 * 0.4) + (r10 * 0.35) + (r20 * 0.25)) * 1000).toFixed(2));
      result.set(num, {
        number: num,
        hits_5y: c5,
        hits_10y: c10,
        hits_20y: c20,
        consistency_score: score,
        last_draw_date: row20.last_draw_date,
      });
    });
    return result;
  }

  function computeDigitDistribution(data, digits, prizeType, cutoffDate) {
    const overall = Array(10).fill(0);
    const positions = Array.from({ length: digits }, () => Array(10).fill(0));
    for (const dr of data.draws) {
      if (dr.draw_date < cutoffDate) continue;
      for (const num of extractNumbersForDraw(dr, digits, prizeType)) {
        if (num.length !== digits) continue;
        for (let p = 0; p < digits; p++) {
          const val = Number(num[p]);
          if (val >= 0 && val <= 9) {
            overall[val]++;
            positions[p][val]++;
          }
        }
      }
    }
    const labels = digits === 2 ? ['หลักสิบ', 'หลักหน่วย'] : ['หลักร้อย', 'หลักสิบ', 'หลักหน่วย'];
    return {
      overall,
      positions: positions.map((counts, i) => ({ label: labels[i], counts })),
    };
  }

  async function getStatsPayload({ digits = 2, prize_type = 'bottom_2', years = 10, mode = 'exact', limit = 25 }) {
    const data = await loadData();
    const full = getFullNumberStats(data, Number(digits), prize_type, Number(years), mode);
    const all = full.all_numbers;
    const meta = full.meta;
    const topLimit = Math.max(5, Math.min(100, Number(limit) || 25));

    const hot = [...all].sort((a, b) => (b.hit_count - a.hit_count) || (a.draws_since_last - b.draws_since_last) || a.number.localeCompare(b.number));
    const cold = [...all].sort((a, b) => (a.hit_count - b.hit_count) || (b.draws_since_last - a.draws_since_last) || a.number.localeCompare(b.number));
    const overdue = [...all].sort((a, b) => (b.draws_since_last - a.draws_since_last) || (b.hit_count - a.hit_count) || a.number.localeCompare(b.number));

    const multiMap = computeMultiWindowScoreMap(data, meta.digits, meta.prize_type, meta.match_mode, meta.latest_date);
    const comparison = [...multiMap.values()]
      .sort((a, b) => (b.consistency_score - a.consistency_score) || (b.hits_20y - a.hits_20y))
      .slice(0, 12);

    const summary = getDatasetSummary(data);

    return {
      ok: true,
      driver: 'github-pages',
      dataset: summary,
      sync_state: {
        last_sync_at: data.updated_at,
        last_glo_date: summary.max_date,
        last_status: 'ok',
        source: data.source,
      },
      stats: {
        meta,
        hot_numbers: hot.slice(0, topLimit),
        cold_numbers: cold.slice(0, topLimit),
        overdue_numbers: overdue.slice(0, topLimit),
        digit_distribution: computeDigitDistribution(data, meta.digits, meta.prize_type, meta.cutoff_date),
        multi_window_comparison: comparison,
      },
    };
  }

  // ==================== UPCOMING 15-DAY PRE-DRAW ENGINE ====================
  function classifyDaySlot(day) {
    if (day <= 5) return ['early', 'งวดต้นเดือน (วันที่ 1–2)', 1, 5];
    if (day <= 22) return ['mid', 'งวดกลางเดือน (วันที่ 15–17)', 14, 20];
    return ['late', 'งวดปลายเดือน (วันที่ 30–31)', 28, 31];
  }

  function generateUpcomingSchedule(todayIso, latestStored, count = 4) {
    const [ty, tm] = todayIso.split('-').map(Number);
    const options = [];
    for (let mOff = 0; mOff < 6 && options.length < count; mOff++) {
      const dt = new Date(Date.UTC(ty, tm - 1 + mOff, 1));
      const y = dt.getUTCFullYear();
      const m = dt.getUTCMonth() + 1;
      let days = [1, 16];
      if (m === 1) days = [17];
      else if (m === 5) days = [2, 16];
      else if (m === 12) days = [1, 16, 30];

      for (const d of days) {
        const iso = `${y}-${pad(m, 2)}-${pad(d, 2)}`;
        if (iso >= todayIso && (!latestStored || iso > latestStored)) {
          options.push({ date: iso, label: `${d} ${THAI_MONTHS[m]} ${y + 543}` });
          if (options.length >= count) break;
        }
      }
    }
    return options;
  }

  function resolveTargetDraw(data, explicitDate) {
    const todayIso = getTodayBangkokIso();
    const summary = getDatasetSummary(data);
    const upcomingOptions = generateUpcomingSchedule(todayIso, summary.max_date, 4);
    const targetIso = explicitDate && /^\d{4}-\d{2}-\d{2}$/.test(explicitDate)
      ? explicitDate
      : (upcomingOptions[0]?.date || todayIso);

    const [ty, tm, td] = targetIso.split('-').map(Number);
    const weekdayIso = getIsoWeekday(targetIso);
    const diff = diffDaysIso(todayIso, targetIso);
    const [slotKey, slotLabel, dayMin, dayMax] = classifyDaySlot(td);

    return {
      target_date: targetIso,
      thai_date: `${td} ${THAI_MONTHS[tm]} ${ty + 543}`,
      short_calendar_label: `${td} ${THAI_MONTHS[tm]}`,
      month: tm,
      month_name: THAI_MONTHS[tm],
      day: td,
      weekday_iso: weekdayIso,
      weekday_name: THAI_WEEKDAYS[weekdayIso],
      slot_key: slotKey,
      slot_label: slotLabel,
      slot_day_range: [dayMin, dayMax],
      days_remaining: diff,
      is_draw_day: diff === 0,
      within_15_days: diff >= 0 && diff <= 15,
      countdown_label: diff === 0
        ? 'วันออกรางวัลวันนี้!'
        : (diff > 0 ? `อีก ${diff} วันก่อนออกรางวัล` : 'งวดย้อนหลัง (โหมดวิเคราะห์)'),
      upcoming_options: upcomingOptions,
    };
  }

  function countSubsetFreq(draws, digits, prizeType) {
    const map = new Map();
    for (const d of draws) {
      for (const num of extractNumbersForDraw(d, digits, prizeType)) {
        let e = map.get(num);
        if (!e) {
          e = { number: num, count: 0, last_date: d.draw_date };
          map.set(num, e);
        }
        e.count++;
        if (d.draw_date > e.last_date) e.last_date = d.draw_date;
      }
    }
    return map;
  }

  function countSubsetDigits(draws, digits, prizeType) {
    const counts = Array(10).fill(0);
    for (const d of draws) {
      for (const num of extractNumbersForDraw(d, digits, prizeType)) {
        for (const ch of num) {
          const v = Number(ch);
          if (v >= 0 && v <= 9) counts[v]++;
        }
      }
    }
    return counts.map((count, i) => ({ digit: String(i), count })).sort((a, b) => b.count - a.count);
  }

  function formatSubsetList(freqMap, totalDraws) {
    return [...freqMap.values()]
      .map((r) => ({
        number: r.number,
        hit_count: r.count,
        hit_rate_pct: totalDraws > 0 ? Number(((r.count / totalDraws) * 100).toFixed(1)) : 0,
        last_draw_date: r.last_date,
      }))
      .sort((a, b) => (b.hit_count - a.hit_count) || b.last_draw_date.localeCompare(a.last_draw_date));
  }

  function analyzeFollowup(drawsDesc, digits, prizeType) {
    const valid = drawsDesc.filter((d) => extractNumbersForDraw(d, digits, prizeType).length > 0);
    if (valid.length < 2) {
      return { trigger_number: null, nextFreqMap: new Map(), public: { label: 'เลขตามหลังงวดล่าสุด', trigger_draw_date: null, matched_past_occurrences: 0, top_numbers: [] } };
    }
    const chrono = [...valid].reverse();
    const latest = chrono[chrono.length - 1];
    const triggerNums = extractNumbersForDraw(latest, digits, prizeType);
    const primaryTrigger = triggerNums[0] || null;
    const triggerSuffixes = triggerNums.map((n) => n.slice(-2));

    const nextMatches = [];
    for (let i = 0; i < chrono.length - 1; i++) {
      const currNums = extractNumbersForDraw(chrono[i], digits, prizeType);
      const hit = digits === 2
        ? currNums.some((n) => triggerNums.includes(n))
        : currNums.some((n) => triggerNums.includes(n) || triggerSuffixes.includes(n.slice(-2)));
      if (hit) nextMatches.push(chrono[i + 1]);
    }

    const nextFreqMap = countSubsetFreq(nextMatches, digits, prizeType);
    const triggerLabel = digits === 3 && primaryTrigger ? `ท้าย ${primaryTrigger.slice(-2)} (จาก ${primaryTrigger})` : (primaryTrigger || '-');

    return {
      trigger_number: primaryTrigger,
      nextFreqMap,
      public: {
        label: `เลขที่มักออกตามหลังงวดล่าสุด (${triggerLabel})`,
        trigger_draw_date: latest.draw_date,
        trigger_number: primaryTrigger,
        trigger_label: triggerLabel,
        matched_past_occurrences: nextMatches.length,
        top_numbers: formatSubsetList(nextFreqMap, nextMatches.length).slice(0, 10),
      },
    };
  }

  function computeUpcomingAnalysis(data, digits, prizeType, years = 20, targetDate = null) {
    const d = digits === 3 ? 3 : 2;
    const pt = normalizePrizeType(d, prizeType);
    const y = Math.max(5, Math.min(30, Number(years) || 20));
    const targetInfo = resolveTargetDraw(data, targetDate);

    const summary = getDatasetSummary(data);
    const anchorDate = summary.max_date || getTodayBangkokIso();
    const cutoffDate = isoMinusYears(anchorDate, y);

    const draws = data.draws.filter((dr) => dr.draw_date >= cutoffDate && extractNumbersForDraw(dr, d, pt).length > 0);
    const [dayMin, dayMax] = targetInfo.slot_day_range;

    const sameDateDraws = draws.filter((dr) => dr.draw_month === targetInfo.month && dr.draw_day >= dayMin && dr.draw_day <= dayMax);
    const sameMonthDraws = draws.filter((dr) => dr.draw_month === targetInfo.month);
    const sameWeekdayDraws = draws.filter((dr) => dr.weekday_iso === targetInfo.weekday_iso);
    const sameSlotDraws = draws.filter((dr) => dr.draw_day >= dayMin && dr.draw_day <= dayMax);

    const sameDateFreq = countSubsetFreq(sameDateDraws, d, pt);
    const sameMonthFreq = countSubsetFreq(sameMonthDraws, d, pt);
    const sameWeekdayFreq = countSubsetFreq(sameWeekdayDraws, d, pt);
    const sameSlotFreq = countSubsetFreq(sameSlotDraws, d, pt);
    const followup = analyzeFollowup(data.draws, d, pt);

    const fullStats = getFullNumberStats(data, d, pt, y, 'exact');
    const watchlist = fullStats.all_numbers.map((item) => {
      const num = item.number;
      const cDate = sameDateFreq.get(num)?.count || 0;
      const cMonth = sameMonthFreq.get(num)?.count || 0;
      const cWeek = sameWeekdayFreq.get(num)?.count || 0;
      const cSlot = sameSlotFreq.get(num)?.count || 0;
      const cFollow = followup.nextFreqMap.get(num)?.count || 0;

      const score = Number(((cDate * 4.5) + (cMonth * 2.2) + (cWeek * 1.8) + (cSlot * 0.7) + (cFollow * 3.5) + (item.hit_count * 0.35)).toFixed(2));
      const signals = [];
      if (cDate > 0) signals.push(`งวด ${targetInfo.short_calendar_label} (${cDate} ครั้ง)`);
      if (cMonth > 0) signals.push(`เดือน${targetInfo.month_name} (${cMonth} ครั้ง)`);
      if (cWeek > 0) signals.push(`${targetInfo.weekday_name} (${cWeek} ครั้ง)`);
      if (cFollow > 0 && followup.trigger_number) signals.push(`ตามหลัง ${followup.trigger_number} (${cFollow} ครั้ง)`);
      if (cSlot >= 2 && signals.length < 3) signals.push(`${targetInfo.slot_label} (${cSlot} ครั้ง)`);

      return {
        number: num,
        decision_score: score,
        same_date_hits: cDate,
        same_month_hits: cMonth,
        same_weekday_hits: cWeek,
        same_slot_hits: cSlot,
        followup_hits: cFollow,
        total_hits: item.hit_count,
        draws_since_last: item.draws_since_last,
        last_draw_date: item.last_draw_date,
        signals,
      };
    }).sort((a, b) => (b.decision_score - a.decision_score) || (b.same_date_hits - a.same_date_hits) || (b.total_hits - a.total_hits));

    return {
      target: targetInfo,
      meta: {
        digits: d,
        prize_type: pt,
        prize_label: PRIZE_LABELS[pt] || pt,
        years: y,
        cutoff_date: cutoffDate,
        total_draws_analyzed: draws.length,
      },
      dimensions: {
        same_calendar_draw: {
          label: `สถิติเฉพาะงวด ${targetInfo.short_calendar_label} ย้อนหลัง`,
          draw_count: sameDateDraws.length,
          top_numbers: formatSubsetList(sameDateFreq, sameDateDraws.length).slice(0, 12),
          hot_digits: countSubsetDigits(sameDateDraws, d, pt),
          history: sameDateDraws,
        },
        same_month: {
          label: `สถิติเดือน${targetInfo.month_name}ทั้งหมด`,
          draw_count: sameMonthDraws.length,
          top_numbers: formatSubsetList(sameMonthFreq, sameMonthDraws.length).slice(0, 12),
          hot_digits: countSubsetDigits(sameMonthDraws, d, pt),
        },
        same_weekday: {
          label: `สถิติหวยออก${targetInfo.weekday_name}`,
          draw_count: sameWeekdayDraws.length,
          top_numbers: formatSubsetList(sameWeekdayFreq, sameWeekdayDraws.length).slice(0, 12),
        },
        same_cycle_slot: {
          label: `สถิติ${targetInfo.slot_label}`,
          draw_count: sameSlotDraws.length,
          top_numbers: formatSubsetList(sameSlotFreq, sameSlotDraws.length).slice(0, 12),
        },
        post_latest_followup: followup.public,
      },
      decision_watchlist: watchlist.slice(0, 15),
      _all_watchlist: watchlist,
    };
  }

  async function getUpcomingPayload({ digits = 2, prize_type = 'bottom_2', years = 20, target_date = '' }) {
    const data = await loadData();
    const analysis = computeUpcomingAnalysis(data, Number(digits), prize_type, Number(years), target_date || null);
    delete analysis._all_watchlist;
    return { ok: true, upcoming: analysis };
  }

  // ==================== 9-FORMULA CSPRNG RANDOMIZER ENGINE ====================
  function computePermutations(numStr) {
    const chars = numStr.split('');
    const results = new Set();
    function permute(arr, l) {
      if (l === arr.length - 1) {
        results.add(arr.join(''));
        return;
      }
      for (let i = l; i < arr.length; i++) {
        [arr[l], arr[i]] = [arr[i], arr[l]];
        permute(arr, l + 1);
        [arr[l], arr[i]] = [arr[i], arr[l]];
      }
    }
    permute(chars, 0);
    results.delete(numStr);
    return [...results].sort();
  }

  function hasRepeatedDigits(str) {
    return new Set(str.split('')).size < str.length;
  }

  function isSequential(str) {
    const arr = str.split('').map(Number);
    let asc = true;
    let desc = true;
    for (let i = 1; i < arr.length; i++) {
      if (arr[i] !== arr[i - 1] + 1) asc = false;
      if (arr[i] !== arr[i - 1] - 1) desc = false;
    }
    return asc || desc;
  }

  function weightedPickIndex(pool) {
    const scale = 10000;
    let total = 0;
    for (const item of pool) total += Math.max(1, Math.round(item.weight * scale));
    const target = secureRandomInt(1, total);
    let running = 0;
    for (let i = 0; i < pool.length; i++) {
      running += Math.max(1, Math.round(pool[i].weight * scale));
      if (target <= running) return i;
    }
    return pool.length - 1;
  }

  function buildWeightedPool(candidates, mode, strength, extra) {
    let maxHits = 0;
    let maxGap = 0;
    for (const c of candidates) {
      if (c.hit_count > maxHits) maxHits = c.hit_count;
      if (c.draws_since_last > maxGap) maxGap = c.draws_since_last;
    }

    return candidates.map((c) => {
      let weight = 1.0;
      if (mode === 'upcoming_draw_weighted') {
        const sc = extra.upcomingScores?.get(c.number) || 0;
        weight = 1.0 + Math.pow(sc, strength);
      } else if (mode === 'consistent_5_10_20') {
        const sc = extra.multiWindow?.get(c.number)?.consistency_score || 0;
        weight = 1.0 + Math.pow(sc, strength);
      } else if (mode === 'position_digit_weighted' && extra.digitDist?.positions?.length) {
        let product = 1.0;
        c.number.split('').forEach((ch, idx) => {
          const counts = extra.digitDist.positions[idx]?.counts || [];
          const tot = Math.max(1, counts.reduce((a, b) => a + b, 0));
          const lift = ((counts[Number(ch)] || 0) / tot) * 10.0;
          product *= Math.max(0.25, lift);
        });
        weight = 0.5 + Math.pow(product, strength);
      } else if (mode === 'hybrid_hot_overdue') {
        const hotNorm = maxHits > 0 ? c.hit_count / maxHits : 0;
        const gapNorm = maxGap > 0 ? c.draws_since_last / maxGap : 0;
        const combined = (hotNorm * 0.55 + gapNorm * 0.45) * (c.hit_count > 0 ? 10.0 : 1.0);
        weight = 1.0 + Math.pow(combined, strength);
      } else if (mode === 'hot_weighted') {
        weight = 1.0 + Math.pow(c.hit_count, strength);
      } else if (mode === 'cold_weighted') {
        weight = 1.0 + Math.pow(Math.max(0, maxHits - c.hit_count), strength);
      } else if (mode === 'overdue_weighted') {
        weight = 1.0 + Math.pow(maxGap > 0 ? (c.draws_since_last / maxGap) * 10.0 : 0, strength);
      }
      return { ...c, weight: Math.max(0.0001, weight) };
    });
  }

  function formatPicked(item, probPct, strategy, includePerms) {
    const nums = item.number.split('').map(Number);
    const digitSum = nums.reduce((a, b) => a + b, 0);
    const evens = nums.filter((n) => n % 2 === 0).length;
    const odds = nums.length - evens;
    const tagMap = {
      hot_weighted: 'Hot',
      cold_weighted: 'Cold',
      overdue_weighted: 'Overdue',
      consistent_5_10_20: 'เสถียร 5-10-20 ปี',
      position_digit_weighted: 'เด่นตามหลัก',
      hybrid_hot_overdue: 'ฮิต+เว้นช่วง',
      upcoming_draw_weighted: 'เจาะงวดที่จะถึง',
      pure: 'Pure',
    };
    const out = {
      number: item.number,
      hit_count: item.hit_count,
      hit_rate_pct: item.hit_rate_pct,
      last_draw_date: item.last_draw_date,
      draws_since_last: item.draws_since_last,
      selection_weight_pct: probPct,
      strategy_tag: tagMap[strategy] || 'Pure',
      digit_sum: digitSum,
      parity_label: evens === nums.length ? 'คู่ล้วน' : (odds === nums.length ? 'คี่ล้วน' : `คู่ ${evens} / คี่ ${odds}`),
    };
    if (includePerms) out.permutations = computePermutations(item.number);
    return out;
  }

  async function getRandomPayload(options = {}) {
    const data = await loadData();
    const digits = Number(options.digits) === 3 ? 3 : 2;
    const prizeType = normalizePrizeType(digits, options.prize_type || (digits === 2 ? 'bottom_2' : 'top_3'));
    const years = Math.max(1, Math.min(30, Number(options.years) || 10));
    const mode = VALID_MODES[options.mode] ? options.mode : 'pure';
    let count = Math.max(1, Math.min(50, Number(options.count) || 6));
    const uniqueBatch = options.unique_batch !== false;
    const strength = Math.max(0.5, Math.min(5.0, Number(options.weight_strength) || 2.0));
    const includePerms = Boolean(options.include_permutations);

    const stats = getFullNumberStats(data, digits, prizeType, years, 'exact');

    // Apply all filters
    const activeFilters = [];
    const includeDigit = String(options.include_digit || '').replace(/\D+/g, '');
    const excludeDigits = String(options.exclude_digits || '').replace(/\D+/g, '');
    const excludeDigitSet = new Set(excludeDigits ? excludeDigits.split('') : []);
    const fixedPrefix = String(options.fixed_prefix || '').replace(/\D+/g, '');
    const fixedSuffix = String(options.fixed_suffix || '').replace(/\D+/g, '');
    const excludeDoubles = Boolean(options.exclude_doubles);
    const onlyDoubles = Boolean(options.only_doubles);
    const excludeSequential = Boolean(options.exclude_sequential);
    const excludeRecent = Math.max(0, Math.min(20, Number(options.exclude_recent_draws ?? (options.exclude_latest ? 1 : 0)) || 0));
    const parityPattern = String(options.parity_pattern || 'any').toLowerCase();
    const highLowPattern = String(options.high_low_pattern || 'any').toLowerCase();
    const sumMin = options.sum_min !== '' && options.sum_min !== undefined && options.sum_min !== null ? Number(options.sum_min) : null;
    const sumMax = options.sum_max !== '' && options.sum_max !== undefined && options.sum_max !== null ? Number(options.sum_max) : null;
    const minHits = Math.max(0, Number(options.min_hits) || 0);

    if (includeDigit) activeFilters.push(`เลขวิ่ง: ${[...new Set(includeDigit.split(''))].join(',')}`);
    if (excludeDigitSet.size) activeFilters.push(`เลขดับ: ${[...excludeDigitSet].join(',')}`);
    if (fixedPrefix) activeFilters.push(`ขึ้นต้น: ${fixedPrefix}`);
    if (fixedSuffix) activeFilters.push(`ลงท้าย: ${fixedSuffix}`);
    if (onlyDoubles) activeFilters.push('เฉพาะเลขเบิ้ล/หาม');
    else if (excludeDoubles) activeFilters.push('ตัดเลขเบิ้ล');
    if (excludeSequential) activeFilters.push('ตัดเลขเรียง');
    if (excludeRecent > 0) activeFilters.push(`ตัด ${excludeRecent} งวดล่าสุด`);
    if (parityPattern === 'all_even') activeFilters.push('คู่ล้วน');
    else if (parityPattern === 'all_odd') activeFilters.push('คี่ล้วน');
    else if (parityPattern === 'mixed') activeFilters.push('ผสมคู่-คี่');
    if (highLowPattern === 'all_high') activeFilters.push('สูงล้วน (5-9)');
    else if (highLowPattern === 'all_low') activeFilters.push('ต่ำล้วน (0-4)');
    else if (highLowPattern === 'mixed') activeFilters.push('ผสมสูง-ต่ำ');
    if (sumMin !== null || sumMax !== null) activeFilters.push(`ผลรวม: ${sumMin ?? 0}–${sumMax ?? digits * 9}`);
    if (minHits > 0) activeFilters.push(`เคยออก ≥ ${minHits} ครั้ง`);

    const excludeSet = new Set();
    const rawEx = String(options.exclude_numbers || '').trim();
    if (rawEx) {
      rawEx.split(/[\s,;]+/).forEach((tok) => {
        const cl = tok.replace(/\D+/g, '');
        if (cl && cl.length <= digits) excludeSet.add(pad(cl, digits));
      });
      if (excludeSet.size) activeFilters.push(`ตัดเลขเฉพาะ ${excludeSet.size} ชุด`);
    }

    if (excludeRecent > 0) {
      data.draws.slice(0, excludeRecent).forEach((dr) => {
        extractNumbersForDraw(dr, digits, prizeType).forEach((n) => excludeSet.add(n));
      });
    }

    const incChars = [...new Set(includeDigit.split(''))];
    const candidates = stats.all_numbers.filter((item) => {
      const num = item.number;
      if (excludeSet.has(num)) return false;
      if (minHits > 0 && item.hit_count < minHits) return false;
      if (incChars.length && !incChars.some((ch) => num.includes(ch))) return false;
      if (excludeDigitSet.size && num.split('').some((ch) => excludeDigitSet.has(ch))) return false;
      if (fixedPrefix && !num.startsWith(fixedPrefix)) return false;
      if (fixedSuffix && !num.endsWith(fixedSuffix)) return false;

      const rep = hasRepeatedDigits(num);
      if (onlyDoubles && !rep) return false;
      if (!onlyDoubles && excludeDoubles && rep) return false;
      if (excludeSequential && isSequential(num)) return false;

      const arr = num.split('').map(Number);
      const sum = arr.reduce((a, b) => a + b, 0);
      if (sumMin !== null && sum < sumMin) return false;
      if (sumMax !== null && sum > sumMax) return false;

      if (['all_even', 'all_odd', 'mixed'].includes(parityPattern)) {
        const ev = arr.filter((v) => v % 2 === 0).length;
        if (parityPattern === 'all_even' && ev !== digits) return false;
        if (parityPattern === 'all_odd' && ev !== 0) return false;
        if (parityPattern === 'mixed' && (ev === 0 || ev === digits)) return false;
      }
      if (['all_high', 'all_low', 'mixed'].includes(highLowPattern)) {
        const hi = arr.filter((v) => v >= 5).length;
        if (highLowPattern === 'all_high' && hi !== digits) return false;
        if (highLowPattern === 'all_low' && hi !== 0) return false;
        if (highLowPattern === 'mixed' && (hi === 0 || hi === digits)) return false;
      }
      return true;
    });

    if (!candidates.length) {
      return { ok: false, error: 'ไม่มีตัวเลขที่ตรงตามเงื่อนไขตัวกรองที่กำหนด กรุณาผ่อนปรนตัวกรองบางข้อแล้วลองใหม่' };
    }
    if (uniqueBatch && count > candidates.length) count = candidates.length;

    const extra = {};
    if (mode === 'consistent_5_10_20') {
      extra.multiWindow = computeMultiWindowScoreMap(data, digits, prizeType, 'exact', stats.meta.latest_date);
    } else if (mode === 'position_digit_weighted') {
      extra.digitDist = computeDigitDistribution(data, digits, prizeType, stats.meta.cutoff_date);
    } else if (mode === 'upcoming_draw_weighted') {
      const up = computeUpcomingAnalysis(data, digits, prizeType, Math.max(5, years), options.target_date || null);
      extra.upcomingScores = new Map(up._all_watchlist.map((w) => [w.number, w.decision_score]));
    }

    const picked = [];
    if (mode === 'balanced_mix') {
      const subModes = ['hot_weighted', 'overdue_weighted', 'pure'];
      const pools = {};
      const totals = {};
      for (const sm of subModes) {
        pools[sm] = buildWeightedPool(candidates, sm, strength, {});
        totals[sm] = pools[sm].reduce((a, b) => a + b.weight, 0);
      }
      const used = new Set();
      for (let i = 0; i < count; i++) {
        const sm = subModes[i % subModes.length];
        const pool = uniqueBatch ? pools[sm].filter((p) => !used.has(p.number)) : pools[sm];
        if (!pool.length) break;
        const chosen = pool[weightedPickIndex(pool)];
        const prob = totals[sm] > 0 ? Number(((chosen.weight / totals[sm]) * 100).toFixed(3)) : 0;
        picked.push(formatPicked(chosen, prob, sm, includePerms));
        used.add(chosen.number);
      }
    } else {
      const pool = buildWeightedPool(candidates, mode, strength, extra);
      const totalWeight = pool.reduce((a, b) => a + b.weight, 0);
      const working = [...pool];
      for (let i = 0; i < count; i++) {
        const idx = weightedPickIndex(working);
        const chosen = working[idx];
        const prob = totalWeight > 0 ? Number(((chosen.weight / totalWeight) * 100).toFixed(3)) : 0;
        picked.push(formatPicked(chosen, prob, mode, includePerms));
        if (uniqueBatch) {
          working.splice(idx, 1);
          if (!working.length) break;
        }
      }
    }

    return {
      ok: true,
      result: {
        meta: {
          digits,
          prize_type: prizeType,
          prize_label: PRIZE_LABELS[prizeType] || prizeType,
          years,
          mode,
          mode_label: VALID_MODES[mode],
          requested_count: Number(options.count) || 6,
          generated_count: picked.length,
          eligible_pool_size: candidates.length,
          total_draws_analyzed: stats.meta.total_draws,
          active_filters: activeFilters,
          generated_at: new Date().toISOString(),
        },
        numbers: picked,
      },
    };
  }

  async function getDrawsPayload({ page = 1, per_page = 15, year = '', search = '' }) {
    const data = await loadData();
    const y = year ? Number(year) : null;
    const q = String(search || '').trim();

    const filtered = data.draws.filter((d) => {
      if (y && d.draw_year !== y) return false;
      if (q) {
        const hay = [d.draw_date, d.first_prize, d.top_2, d.bottom_2, d.top_3, ...(d.front_3 || []), ...(d.bottom_3 || [])].join(' ');
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    const p = Math.max(1, Number(page) || 1);
    const pp = Math.max(5, Math.min(100, Number(per_page) || 15));
    const start = (p - 1) * pp;
    const availableYears = [...new Set(data.draws.map((d) => d.draw_year))].sort((a, b) => b - a);

    return {
      ok: true,
      draws: filtered.slice(start, start + pp),
      pagination: {
        page: p,
        per_page: pp,
        total: filtered.length,
        total_pages: Math.max(1, Math.ceil(filtered.length / pp)),
      },
      available_years: availableYears,
    };
  }

  async function refreshStaticData() {
    const data = await loadData(true);
    return {
      ok: true,
      dataset: getDatasetSummary(data),
      state: { last_sync_at: data.updated_at, last_status: 'ok' },
    };
  }

  function parseCsvRow(line) {
    const out = [];
    let cur = '';
    let inQuotes = false;
    for (let i = 0; i < line.length; i++) {
      const ch = line[i];
      if (ch === '"') {
        if (inQuotes && line[i + 1] === '"') {
          cur += '"';
          i++;
        } else {
          inQuotes = !inQuotes;
        }
      } else if (ch === ',' && !inQuotes) {
        out.push(cur.trim());
        cur = '';
      } else {
        cur += ch;
      }
    }
    out.push(cur.trim());
    return out;
  }

  function extractDigitsList(cell, len) {
    const re = new RegExp(`\\d{${len}}`, 'g');
    return String(cell || '').match(re) || [];
  }

  async function loadExternalArchiveMap() {
    if (externalArchiveMapCache) return externalArchiveMapCache;
    const res = await fetch(EXTERNAL_ARCHIVE_CSV_URL);
    if (!res.ok) throw new Error(`ดึงข้อมูลภายนอกไม่สำเร็จ (HTTP ${res.status})`);
    const text = await res.text();
    const lines = text.split(/\r?\n/);
    const map = new Map();

    for (let i = 1; i < lines.length; i++) {
      const line = lines[i].trim();
      if (!line) continue;
      const cols = parseCsvRow(line);
      if (cols.length < 10) continue;
      const date = cols[0];
      if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) continue;
      map.set(date, {
        draw_date: date,
        pdf_url: null,
        youtube_url: null,
        first_prize: pad(cols[1].replace(/\D+/g, ''), 6),
        front_3: extractDigitsList(cols[2], 3),
        bottom_3: extractDigitsList(cols[3], 3),
        bottom_2: pad(cols[4].replace(/\D+/g, ''), 2),
        nearby_1st: extractDigitsList(cols[5], 6),
        prize_2nd: extractDigitsList(cols[6], 6),
        prize_3rd: extractDigitsList(cols[7], 6),
        prize_4th: extractDigitsList(cols[8], 6),
        prize_5th: extractDigitsList(cols[9], 6),
      });
    }

    externalArchiveMapCache = map;
    return map;
  }

  async function loadGloRecentFull() {
    if (gloRecentFullCache) return gloRecentFullCache;
    try {
      const res = await fetch('data/glo_recent_full.json');
      if (!res.ok) return {};
      const json = await res.json();
      gloRecentFullCache = json.draws || {};
      return gloRecentFullCache;
    } catch {
      return {};
    }
  }

  async function getExternalDrawDetail(drawDate) {
    const data = await loadData();
    const targetDate = drawDate && /^\d{4}-\d{2}-\d{2}$/.test(drawDate)
      ? drawDate
      : (data.draws[0]?.draw_date || '');

    // 1. Check Official GLO recent full-prize cache (2025-2026, includes PDF + YouTube + all 168 prizes)
    const gloMap = await loadGloRecentFull();
    if (gloMap[targetDate]) {
      return {
        ok: true,
        source: 'สำนักงานสลากกินแบ่งรัฐบาล (GLO Official API)',
        draw: gloMap[targetDate],
      };
    }

    // 2. Live fetch from external CORS-enabled Open Dataset (2006-2024 complete prizes 1st-5th)
    try {
      const extMap = await loadExternalArchiveMap();
      if (extMap.has(targetDate)) {
        return {
          ok: true,
          source: 'แหล่งข้อมูลภายนอก: GitHub Open Dataset (heart/Data-Set-Thai-Lotto • ดึงสด)',
          draw: extMap.get(targetDate),
        };
      }
    } catch {
      // Fall through to local summary
    }

    // 3. Fallback to summary record in data/draws.json
    const basic = data.draws.find((d) => d.draw_date === targetDate);
    if (!basic) {
      return { ok: false, error: `ไม่พบข้อมูลงวดวันที่ ${targetDate}` };
    }

    const firstNum = Number(basic.first_prize);
    const nearby = !Number.isNaN(firstNum)
      ? [pad((firstNum + 999999) % 1000000, 6), pad((firstNum + 1) % 1000000, 6)]
      : [];

    return {
      ok: true,
      source: 'คลังข้อมูลสรุป LottoTH (บางรางวัลอาจต้องเชื่อมออนไลน์)',
      draw: {
        draw_date: basic.draw_date,
        pdf_url: null,
        youtube_url: null,
        first_prize: basic.first_prize,
        nearby_1st: nearby,
        front_3: basic.front_3 || [],
        bottom_3: basic.bottom_3 || [],
        bottom_2: basic.bottom_2 || '',
        prize_2nd: [],
        prize_3rd: [],
        prize_4th: [],
        prize_5th: [],
      },
    };
  }

  async function getAllDrawDates() {
    const data = await loadData();
    return data.draws.map((d) => d.draw_date);
  }

  function checkTicketAgainstDraw(rawTicket, draw) {
    const clean = String(rawTicket || '').replace(/\D+/g, '');
    if (clean.length !== 6) {
      return { valid: false, error: 'กรุณากรอกเลขสลาก 6 หลักให้ครบถ้วน' };
    }

    const wins = [];
    if (draw.first_prize === clean) {
      wins.push({ tier: 'รางวัลที่ 1', reward: 6000000 });
    }
    if ((draw.nearby_1st || []).includes(clean)) {
      wins.push({ tier: 'รางวัลข้างเคียงรางวัลที่ 1', reward: 100000 });
    }
    if ((draw.prize_2nd || []).includes(clean)) {
      wins.push({ tier: 'รางวัลที่ 2', reward: 200000 });
    }
    if ((draw.prize_3rd || []).includes(clean)) {
      wins.push({ tier: 'รางวัลที่ 3', reward: 80000 });
    }
    if ((draw.prize_4th || []).includes(clean)) {
      wins.push({ tier: 'รางวัลที่ 4', reward: 40000 });
    }
    if ((draw.prize_5th || []).includes(clean)) {
      wins.push({ tier: 'รางวัลที่ 5', reward: 20000 });
    }
    const front3 = clean.slice(0, 3);
    const back3 = clean.slice(-3);
    const back2 = clean.slice(-2);

    const f3Hits = (draw.front_3 || []).filter((n) => n === front3).length;
    if (f3Hits > 0) {
      wins.push({ tier: f3Hits > 1 ? `เลขหน้า 3 ตัว (${f3Hits} รางวัล)` : 'เลขหน้า 3 ตัว', reward: 4000 * f3Hits });
    }
    const b3Hits = (draw.bottom_3 || []).filter((n) => n === back3).length;
    if (b3Hits > 0) {
      wins.push({ tier: b3Hits > 1 ? `เลขท้าย 3 ตัว (${b3Hits} รางวัล)` : 'เลขท้าย 3 ตัว', reward: 4000 * b3Hits });
    }
    if (draw.bottom_2 && draw.bottom_2 === back2) {
      wins.push({ tier: 'เลขท้าย 2 ตัว', reward: 2000 });
    }

    const totalReward = wins.reduce((sum, w) => sum + w.reward, 0);
    return { valid: true, ticket: clean, wins, totalReward };
  }

  window.LotteryEngine = {
    getStatsPayload,
    getUpcomingPayload,
    getRandomPayload,
    getDrawsPayload,
    refreshStaticData,
    getExternalDrawDetail,
    getAllDrawDates,
    checkTicketAgainstDraw,
  };
})();
