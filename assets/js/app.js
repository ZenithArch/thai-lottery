(() => {
  'use strict';

  const PAGE_META = {
    dashboardSection: {
      title: 'ภาพรวมสถิติสลากฯ',
      sub: 'ผลรางวัลงวดล่าสุด และเลขออกบ่อยจากข้อมูลจริงย้อนหลัง 20 ปี',
      showFilterBar: true,
      showMatchMode: true,
      showKpis: true,
    },
    upcomingSection: {
      title: 'เจาะสถิติงวดที่จะถึง',
      sub: 'วิเคราะห์ 15 วันก่อนออก จากงวดวันเดียวกัน เดือนเดียวกัน วันในสัปดาห์ และเลขตามหลังงวดก่อน',
      showFilterBar: true,
      showMatchMode: false,
      showKpis: false,
    },
    randomizerSection: {
      title: 'สุ่มตัวเลขตามสถิติ',
      sub: 'แตะเลือกสูตรลัดยอดนิยมด้านบนเพื่อสุ่มทันที หรือเปิดตั้งค่าตัวกรองละเอียดด้านล่าง',
      showFilterBar: false,
      showMatchMode: false,
      showKpis: false,
    },
    statsSection: {
      title: 'สถิติ & ผลรางวัลย้อนหลัง',
      sub: 'ดูอันดับเลขออกบ่อย–หายไปนาน หรือค้นหาผลสลากกินแบ่งรัฐบาลย้อนหลัง 20 ปี',
      showFilterBar: true,
      showMatchMode: true,
      showKpis: false,
    },
  };

  const PRIZE_OPTIONS = {
    2: [
      { value: 'bottom_2', label: '2 ตัวล่าง' },
      { value: 'top_2', label: '2 ตัวบน (ท้ายรางวัลที่ 1)' },
      { value: 'all', label: 'รวม 2 ตัว (บน+ล่าง)' },
    ],
    3: [
      { value: 'top_3', label: '3 ตัวบน (ท้ายรางวัลที่ 1)' },
      { value: 'front_3', label: 'เลขหน้า 3 ตัว' },
      { value: 'bottom_3', label: 'เลขท้าย 3 ตัว' },
      { value: 'all', label: 'รวม 3 ตัวทั้งหมด' },
    ],
  };

  const PRESETS = {
    upcomingDraw: {
      years: 20,
      mode: 'upcoming_draw_weighted',
      strength: 2.0,
      exclude_doubles: false,
      only_doubles: false,
      exclude_sequential: false,
      exclude_recent_draws: 1,
      parity_pattern: 'any',
      high_low_pattern: 'any',
      min_hits: '',
      include_permutations: true,
    },
    consistent20: {
      years: 20,
      mode: 'consistent_5_10_20',
      strength: 2.0,
      exclude_doubles: true,
      only_doubles: false,
      exclude_sequential: false,
      exclude_recent_draws: 1,
      parity_pattern: 'any',
      high_low_pattern: 'any',
      min_hits: 1,
      include_permutations: true,
    },
    hybridHotOverdue: {
      years: 10,
      mode: 'hybrid_hot_overdue',
      strength: 2.5,
      exclude_doubles: false,
      only_doubles: false,
      exclude_sequential: false,
      exclude_recent_draws: 3,
      parity_pattern: 'any',
      high_low_pattern: 'any',
      min_hits: 1,
      include_permutations: true,
    },
    positionDigit: {
      years: 10,
      mode: 'position_digit_weighted',
      strength: 2.0,
      exclude_doubles: true,
      only_doubles: false,
      exclude_sequential: true,
      exclude_recent_draws: 1,
      parity_pattern: 'any',
      high_low_pattern: 'any',
      min_hits: '',
      include_permutations: true,
    },
    balancedPortfolio: {
      years: 20,
      mode: 'balanced_mix',
      strength: 2.0,
      exclude_doubles: true,
      only_doubles: false,
      exclude_sequential: false,
      exclude_recent_draws: 3,
      parity_pattern: 'mixed',
      high_low_pattern: 'mixed',
      min_hits: '',
      include_permutations: false,
    },
    pureFair: {
      years: 10,
      mode: 'pure',
      strength: 1.0,
      exclude_doubles: false,
      only_doubles: false,
      exclude_sequential: false,
      exclude_recent_draws: 0,
      parity_pattern: 'any',
      high_low_pattern: 'any',
      min_hits: '',
      include_permutations: false,
    },
  };

  const state = {
    activeSection: 'dashboardSection',
    statsPane: 'paneRankings',
    stats: {
      digits: 2,
      prize_type: 'bottom_2',
      years: 10,
      mode: 'exact',
      rankingTab: 'hot',
      wideChartMode: 'compare',
      lastData: null,
      lastDataset: null,
      lastSyncState: null,
    },
    upcoming: {
      target_date: '',
      lastData: null,
    },
    history: {
      page: 1,
      totalPages: 1,
      year: '',
      search: '',
      yearsLoaded: false,
    },
    extDraw: {
      dates: [],
      currentDate: '',
      currentDraw: null,
      checkedTicket: '',
    },
    quickRandomNum: '',
    lastRandomNumbers: [],
    rollHistory: [],
    charts: {
      dashHot: null,
      dashWide: null,
    },
  };

  const $ = (id) => document.getElementById(id);

  const IS_STATIC_HOST =
    window.location.hostname.endsWith('.github.io') ||
    window.location.protocol === 'file:' ||
    window.location.pathname.endsWith('.html');

  async function requestApi(kind, payload = {}) {
    if (IS_STATIC_HOST && window.LotteryEngine) {
      if (kind === 'stats') return window.LotteryEngine.getStatsPayload(payload);
      if (kind === 'upcoming') return window.LotteryEngine.getUpcomingPayload(payload);
      if (kind === 'random') return window.LotteryEngine.getRandomPayload(payload);
      if (kind === 'draws') return window.LotteryEngine.getDrawsPayload(payload);
      if (kind === 'sync') return window.LotteryEngine.refreshStaticData();
    }

    try {
      let res;
      if (kind === 'stats' || kind === 'upcoming' || kind === 'draws') {
        const qs = new URLSearchParams(
          Object.entries(payload).reduce((acc, [k, v]) => {
            if (v !== '' && v !== null && v !== undefined) acc[k] = String(v);
            return acc;
          }, {})
        );
        res = await fetch(`api/${kind}.php?${qs.toString()}`);
      } else {
        res = await fetch(`api/${kind}.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
      }
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const contentType = res.headers.get('content-type') || '';
      if (!contentType.includes('application/json')) throw new Error('Non-JSON response');
      return await res.json();
    } catch (err) {
      if (window.LotteryEngine) {
        if (kind === 'stats') return window.LotteryEngine.getStatsPayload(payload);
        if (kind === 'upcoming') return window.LotteryEngine.getUpcomingPayload(payload);
        if (kind === 'random') return window.LotteryEngine.getRandomPayload(payload);
        if (kind === 'draws') return window.LotteryEngine.getDrawsPayload(payload);
        if (kind === 'sync') return window.LotteryEngine.refreshStaticData();
      }
      throw err;
    }
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function formatThaiDate(iso) {
    if (!iso) return '-';
    const parts = String(iso).slice(0, 10).split('-');
    if (parts.length !== 3) return iso;
    const months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    const y = parseInt(parts[0], 10) + 543;
    const m = months[parseInt(parts[1], 10) - 1] || parts[1];
    const d = parseInt(parts[2], 10);
    return `${d} ${m} ${y}`;
  }

  function formatThaiDateTime(iso) {
    if (!iso) return '-';
    const dt = new Date(iso);
    if (Number.isNaN(dt.getTime())) return iso;
    return dt.toLocaleString('th-TH', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function populatePrizeSelect(selectEl, digits, preferred) {
    const opts = PRIZE_OPTIONS[digits] || PRIZE_OPTIONS[2];
    selectEl.innerHTML = opts.map((o) => `<option value="${o.value}">${o.label}</option>`).join('');
    selectEl.value = preferred && opts.some((o) => o.value === preferred) ? preferred : opts[0].value;
  }

  function setGroupActive(container, value) {
    container.querySelectorAll('.pill-opt').forEach((btn) => {
      btn.classList.toggle('active', String(btn.dataset.value) === String(value));
    });
  }

  function updatePageContext(sectionId) {
    const meta = PAGE_META[sectionId] || PAGE_META.dashboardSection;
    $('pageHeading').textContent = meta.title;
    $('pageSubheading').textContent = meta.sub;
    $('heroKpisBlock').classList.toggle('hidden', !meta.showKpis);

    // Hide shared filter bar on Randomizer OR when viewing Draw Detail / Archive sub-panes
    const hideFilter =
      !meta.showFilterBar ||
      (sectionId === 'statsSection' && (state.statsPane === 'paneArchive' || state.statsPane === 'paneDrawDetail'));
    $('sharedFilterBar').classList.toggle('hidden', hideFilter);
    $('globalMatchModeGroup').classList.toggle('hidden', !meta.showMatchMode);
  }

  function switchView(sectionId, statsSubPane = null) {
    state.activeSection = sectionId;

    document.querySelectorAll('.nav-pill, .mnav-btn').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.section === sectionId);
    });
    document.querySelectorAll('.view-section').forEach((sec) => {
      sec.classList.toggle('active', sec.id === sectionId);
    });

    if (sectionId === 'statsSection' && statsSubPane) {
      switchStatsSubPane(statsSubPane);
    } else {
      updatePageContext(sectionId);
    }

    if (sectionId === 'upcomingSection') {
      loadUpcoming();
    } else if (sectionId === 'statsSection' && state.statsPane === 'paneArchive') {
      loadHistory(state.history.page);
    } else if (sectionId === 'statsSection' && state.statsPane === 'paneDrawDetail') {
      loadExternalDrawDetail(state.extDraw.currentDate);
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function switchStatsSubPane(paneId) {
    state.statsPane = paneId;
    $('statsArchiveSwitch').querySelectorAll('.mini-sw').forEach((b) => {
      b.classList.toggle('active', b.dataset.pane === paneId);
    });
    document.querySelectorAll('#statsSection .sub-pane').forEach((p) => {
      p.classList.toggle('active', p.id === paneId);
    });
    updatePageContext('statsSection');
    if (paneId === 'paneArchive') {
      loadHistory(state.history.page);
    } else if (paneId === 'paneDrawDetail') {
      loadExternalDrawDetail(state.extDraw.currentDate);
    }
  }

  function configureChartDefaults() {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "'Google Sans', 'Noto Sans Thai', system-ui, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#6b6b66';
  }

  function renderMobileDrawCardsHtml(rows) {
    if (!rows || !rows.length) {
      return '<div class="empty-placeholder">ไม่พบข้อมูลงวดรางวัล</div>';
    }
    return rows
      .map(
        (d) => `
        <div class="m-draw-card">
          <div class="m-draw-top">
            <span class="m-draw-date">${formatThaiDate(d.draw_date)}</span>
            <span class="m-draw-first">${escapeHtml(d.first_prize)}</span>
          </div>
          <div class="m-draw-grid">
            <div class="m-draw-cell">
              <span>2 ตัวบน</span>
              <strong>${escapeHtml(d.top_2)}</strong>
            </div>
            <div class="m-draw-cell hl">
              <span>2 ตัวล่าง</span>
              <strong>${escapeHtml(d.bottom_2)}</strong>
            </div>
            <div class="m-draw-cell">
              <span>หน้า 3 ตัว</span>
              <strong>${d.front_3 && d.front_3.length ? escapeHtml(d.front_3.join(' ')) : '-'}</strong>
            </div>
            <div class="m-draw-cell">
              <span>ท้าย 3 ตัว</span>
              <strong>${d.bottom_3 && d.bottom_3.length ? escapeHtml(d.bottom_3.join(' ')) : '-'}</strong>
            </div>
          </div>
          <button type="button" class="m-draw-action-btn" data-open-draw="${escapeHtml(d.draw_date)}">ดูครบทุกรางวัล (รางวัลที่ 1–5) →</button>
        </div>`
      )
      .join('');
  }

  // ==================== LOAD REAL STATS & DASHBOARD ====================
  async function loadStats() {
    const { digits, prize_type, years, mode } = state.stats;

    try {
      const json = await requestApi('stats', { digits, prize_type, years, mode, limit: 25 });
      if (!json.ok) throw new Error(json.error || 'โหลดข้อมูลสถิติไม่สำเร็จ');

      state.stats.lastData = json.stats;
      state.stats.lastDataset = json.dataset;
      state.stats.lastSyncState = json.sync_state;

      renderHeaderAndMeta(json.dataset, json.sync_state, json.stats);
      renderBentoDashboard(json.dataset, json.sync_state, json.stats);
      renderDeepStatsTable();
      loadUpcoming();
    } catch (err) {
      const bar = $('globalNoticeBar');
      bar.textContent = `เกิดข้อผิดพลาดในการโหลดข้อมูล: ${err.message}`;
      bar.className = 'inline-notice notice-err';
      bar.classList.remove('hidden');
    }
  }

  function renderHeaderAndMeta(dataset, syncState, stats) {
    const meta = stats.meta;
    const top1 = stats.hot_numbers[0];

    $('heroTotalDraws').textContent = dataset.total_draws.toLocaleString();
    $('heroTopNum').textContent = top1 ? top1.number : '-';
    $('heroTopNumLabel').textContent = top1 ? `ออกบ่อยสุด (${top1.hit_count} ครั้ง)` : 'ออกบ่อยสุด';
    $('heroWindowDraws').textContent = meta.total_draws.toLocaleString();
    $('heroWindowLabel').textContent = `งวดในรอบ ${meta.years} ปี`;

    const noticeBar = $('globalNoticeBar');
    if (meta.historical_notice) {
      noticeBar.textContent = meta.historical_notice;
      noticeBar.className = 'inline-notice';
      noticeBar.classList.remove('hidden');
    } else {
      noticeBar.classList.add('hidden');
    }
  }

  function renderBentoDashboard(dataset, syncState, stats) {
    configureChartDefaults();
    const meta = stats.meta;

    if (dataset.latest_draw) {
      const ld = dataset.latest_draw;
      $('dashLatestDate').textContent = `งวดวันที่ ${formatThaiDate(ld.draw_date)}`;
      $('dashLatestFirst').textContent = ld.first_prize;
      $('dashLatestBottom2').textContent = ld.bottom_2 || '-';
      $('dashLatestFront3').textContent = ld.front_3 && ld.front_3.length ? ld.front_3.join(' / ') : '-';
      $('dashLatestBottom3').textContent = ld.bottom_3 && ld.bottom_3.length ? ld.bottom_3.join(' / ') : '-';
      $('dashLatestTop2').textContent = `2 บน: ${ld.top_2}`;
    }

    const top1 = stats.hot_numbers[0];
    $('dashTopHitsBig').textContent = top1 ? `${top1.hit_count} ครั้ง` : '-';
    $('dashHotSubtitle').textContent = `${meta.prize_label} • ${meta.years} ปี`;
    renderDashHotChart(stats.hot_numbers.slice(0, 10));

    const renderMiniList = (items, rightFmt) =>
      `<div class="acc-chip-list">` +
      items
        .slice(0, 5)
        .map(
          (item) => `
          <div class="acc-mini-row">
            <span class="acc-num-badge">${escapeHtml(item.number)}</span>
            <span>${rightFmt(item)}</span>
          </div>`
        )
        .join('') +
      `</div>`;

    $('accHotList').innerHTML = renderMiniList(stats.hot_numbers, (i) => `<strong>${i.hit_count}</strong> ครั้ง (${i.hit_rate_pct}%)`);
    $('accOverdueList').innerHTML = renderMiniList(stats.overdue_numbers, (i) => `หายไป <strong>${i.draws_since_last}</strong> งวด`);
    $('accColdList').innerHTML = renderMiniList(stats.cold_numbers, (i) => (i.hit_count === 0 ? 'ยังไม่เคยออก' : `${i.hit_count} ครั้ง`));
    $('accSyncInfo').innerHTML = `
      <div><strong>แหล่งข้อมูล:</strong> สำนักงานสลากกินแบ่งรัฐบาล (GLO API) + คลังย้อนหลัง 20 ปี</div>
      <div style="margin-top:4px"><strong>ซิงค์ล่าสุด:</strong> ${escapeHtml(formatThaiDateTime(syncState?.last_sync_at))}</div>
      <div style="margin-top:4px"><strong>งวดล่าสุด:</strong> ${escapeHtml(formatThaiDate(dataset.max_date))}</div>
    `;

    $('coverageDateRange').textContent = `ข้อมูลจริง ${formatThaiDate(dataset.min_date)} – ${formatThaiDate(dataset.max_date)} (${dataset.real_draws} งวด)`;
    const consistent = (stats.multi_window_comparison || []).slice(0, 6);
    $('darkBoardCount').textContent = `${consistent.length}/${consistent.length}`;
    $('darkConsistentList').innerHTML = consistent
      .map(
        (item, idx) => `
        <div class="dark-task-item">
          <div class="dark-task-left">
            <div class="dark-num-circle">${escapeHtml(item.number)}</div>
            <div class="dark-task-info">
              <span class="dark-task-title">อันดับ #${idx + 1} • ออก ${item.hits_20y} ครั้ง (20 ปี)</span>
              <span class="dark-task-meta">5 ปี: ${item.hits_5y} • 10 ปี: ${item.hits_10y} • ล่าสุด ${formatThaiDate(item.last_draw_date)}</span>
            </div>
          </div>
          <span class="dark-check-dot"><svg class="ic ic-xs"><use href="#ic-check" /></svg></span>
        </div>`
      )
      .join('');

    renderDashWideChart();
  }

  function renderDashHotChart(items) {
    if (typeof Chart === 'undefined') return;
    const ctx = $('dashHotChart').getContext('2d');
    if (state.charts.dashHot) state.charts.dashHot.destroy();

    state.charts.dashHot = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: items.map((i) => i.number),
        datasets: [
          {
            label: 'จำนวนครั้งที่ออก',
            data: items.map((i) => i.hit_count),
            backgroundColor: items.map((_, i) => (i === 0 ? '#f8d052' : '#222222')),
            borderRadius: 999,
            borderSkipped: false,
            barThickness: 12,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: {
            ticks: { color: '#6b6b66', font: { family: 'JetBrains Mono', size: 11, weight: '600' } },
            grid: { display: false },
            border: { display: false },
          },
          y: { beginAtZero: true, display: false, grid: { display: false } },
        },
      },
    });
  }

  function renderDashWideChart() {
    if (typeof Chart === 'undefined' || !state.stats.lastData) return;
    const ctx = $('dashWideChart').getContext('2d');
    if (state.charts.dashWide) state.charts.dashWide.destroy();

    const stats = state.stats.lastData;

    if (state.stats.wideChartMode === 'digit') {
      $('wideChartTitle').textContent = 'สถิติเลขโดด 0–9 แยกตามหลัก';
      $('wideChartSub').textContent = `${stats.meta.prize_label} • ย้อนหลัง ${stats.meta.years} ปี`;

      const palette = ['#222222', '#f8d052', '#a8a8a3'];
      state.charts.dashWide = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
          datasets: stats.digit_distribution.positions.map((pos, idx) => ({
            label: pos.label,
            data: pos.counts,
            backgroundColor: palette[idx % palette.length],
            borderRadius: 8,
          })),
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { labels: { usePointStyle: true, pointStyle: 'circle', color: '#1c1c1c' } } },
          scales: {
            x: { grid: { display: false }, border: { display: false }, ticks: { color: '#1c1c1c', font: { family: 'JetBrains Mono', weight: '600' } } },
            y: { beginAtZero: true, grid: { color: 'rgba(28, 28, 28, 0.06)' }, border: { display: false }, ticks: { precision: 0 } },
          },
        },
      });
      return;
    }

    $('wideChartTitle').textContent = 'เทียบความถี่ 5 ปี / 10 ปี / 20 ปี';
    $('wideChartSub').textContent = 'เลขที่ออกสม่ำเสมอครบทั้ง 3 ช่วงเวลา';

    const items = (stats.multi_window_comparison || []).slice(0, 10);
    state.charts.dashWide = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: items.map((i) => i.number),
        datasets: [
          { label: '5 ปี', data: items.map((i) => i.hits_5y), backgroundColor: '#f8d052', borderRadius: 7 },
          { label: '10 ปี', data: items.map((i) => i.hits_10y), backgroundColor: '#222222', borderRadius: 7 },
          { label: '20 ปี', data: items.map((i) => i.hits_20y), backgroundColor: '#b5b5ae', borderRadius: 7 },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { labels: { usePointStyle: true, pointStyle: 'circle', color: '#1c1c1c' } } },
        scales: {
          x: { grid: { display: false }, border: { display: false }, ticks: { color: '#1c1c1c', font: { family: 'JetBrains Mono', weight: '600' } } },
          y: { beginAtZero: true, grid: { color: 'rgba(28, 28, 28, 0.06)' }, border: { display: false }, ticks: { precision: 0 } },
        },
      },
    });
  }

  // ==================== QUICK RING RANDOMIZER ====================
  async function runQuickRandom() {
    const dial = $('quickRingDial');
    dial.classList.add('rolling');

    try {
      const json = await requestApi('random', {
        digits: state.stats.digits,
        prize_type: state.stats.prize_type,
        years: state.stats.years,
        mode: 'consistent_5_10_20',
        count: 1,
        exclude_recent_draws: 1,
      });
      if (json.ok && json.result.numbers.length) {
        const pick = json.result.numbers[0];
        state.quickRandomNum = pick.number;
        $('quickRandNumber').textContent = pick.number;
        $('quickRandCaption').textContent = `ออก ${pick.hit_count} ครั้ง (${state.stats.years} ปี)`;
      }
    } catch (_) {
      $('quickRandCaption').textContent = 'ลองแตะอีกครั้ง';
    } finally {
      setTimeout(() => dial.classList.remove('rolling'), 300);
    }
  }

  // ==================== UPCOMING 15-DAY PRE-DRAW ANALYTICS ====================
  async function loadUpcoming() {
    const { digits, prize_type, years } = state.stats;

    try {
      const json = await requestApi('upcoming', {
        digits,
        prize_type,
        years,
        target_date: state.upcoming.target_date || '',
      });
      if (!json.ok) throw new Error(json.error || 'โหลดข้อมูลวิเคราะห์งวดที่จะถึงไม่สำเร็จ');

      state.upcoming.lastData = json.upcoming;
      renderUpcomingView(json.upcoming);
    } catch (err) {
      $('teaserTitle').textContent = `โหลดข้อมูลวิเคราะห์งวดที่จะถึงไม่สำเร็จ: ${err.message}`;
    }
  }

  function renderDimNumberPills(list, emptyMsg = 'ยังไม่มีข้อมูลซ้ำในช่วงปีนี้') {
    if (!list || !list.length) return `<span class="muted-caption">${escapeHtml(emptyMsg)}</span>`;
    return list
      .slice(0, 10)
      .map(
        (item, idx) => `
        <span class="dim-num-pill ${idx < 2 ? 'is-top' : ''}">
          <strong>${escapeHtml(item.number)}</strong>
          <span>${item.hit_count} ครั้ง</span>
        </span>`
      )
      .join('');
  }

  function renderHotDigitChips(digitsList, prefix = 'เลขเด่น:') {
    if (!digitsList || !digitsList.length) return '';
    return (
      `<span class="muted-caption">${prefix}</span>` +
      digitsList
        .slice(0, 5)
        .map((d) => `<span class="hot-digit-chip mono">${escapeHtml(d.digit)} <span>(${d.count})</span></span>`)
        .join('')
    );
  }

  function renderUpcomingView(data) {
    const t = data.target;
    const meta = data.meta;
    const dims = data.dimensions;
    const watchlist = data.decision_watchlist || [];

    const topWatchNums = watchlist.slice(0, 4).map((w) => w.number).join(', ');
    $('teaserCountdown').textContent = t.countdown_label;
    $('teaserTitle').innerHTML = `งวด <strong>${escapeHtml(t.thai_date)} (${escapeHtml(t.weekday_name)})</strong> • เลขเด่น ${escapeHtml(meta.prize_label)}: <strong class="mono">${escapeHtml(topWatchNums || '-')}</strong>`;

    $('upCountdownPill').textContent = t.countdown_label;
    $('upWeekdayPill').textContent = t.weekday_name;
    $('upSlotPill').textContent = t.slot_label;
    $('upTargetHeading').textContent = `เจาะสถิติงวดวันที่ ${t.thai_date}`;
    $('upMetaCaption').textContent = `อ้างอิง ${meta.prize_label} • ข้อมูลจริง ${meta.years} ปี (${meta.total_draws_analyzed} งวด)`;
    $('upCustomDate').value = t.target_date;

    $('upQuickDatePills').innerHTML = (t.upcoming_options || [])
      .map(
        (opt) => `
        <button type="button" class="up-date-pill ${opt.date === t.target_date ? 'active' : ''}" data-date="${opt.date}">
          ${escapeHtml(opt.label)}
        </button>`
      )
      .join('');

    const d1 = dims.same_calendar_draw;
    $('dimSameDateTitle').textContent = d1.label;
    $('dimSameDateSub').textContent = `ดูเฉพาะ ${meta.prize_label} ย้อนหลัง ${meta.years} ปี`;
    $('dimSameDateCount').textContent = `${d1.draw_count} งวด`;
    $('dimSameDateDigits').innerHTML = renderHotDigitChips(d1.hot_digits, 'เลขโดดมาบ่อย:');
    $('dimSameDateNums').innerHTML = renderDimNumberPills(d1.top_numbers);

    const d2 = dims.same_month;
    $('dimSameMonthTitle').textContent = d2.label;
    $('dimSameMonthSub').textContent = `รวมทุกงวดในเดือน${t.month_name}`;
    $('dimSameMonthCount').textContent = `${d2.draw_count} งวด`;
    $('dimSameMonthDigits').innerHTML = renderHotDigitChips(d2.hot_digits, 'เด่นประจำเดือน:');
    $('dimSameMonthNums').innerHTML = renderDimNumberPills(d2.top_numbers);

    const d3 = dims.same_weekday;
    $('dimWeekdayTitle').textContent = d3.label;
    $('dimWeekdaySub').textContent = `ทุกงวดที่ออกตรงกับ${t.weekday_name}`;
    $('dimWeekdayCount').textContent = `${d3.draw_count} งวด`;
    $('dimWeekdayNums').innerHTML = renderDimNumberPills(d3.top_numbers);

    const d4 = dims.post_latest_followup;
    $('dimFollowupTitle').textContent = d4.label;
    $('dimFollowupSub').textContent = d4.trigger_draw_date
      ? `อ้างอิงงวด ${formatThaiDate(d4.trigger_draw_date)} — เคยออกซ้ำ ${d4.matched_past_occurrences} ครั้งในอดีต`
      : 'ยังไม่มีข้อมูลเปรียบเทียบ';
    $('dimFollowupCount').textContent = `${d4.matched_past_occurrences} ครั้ง`;
    $('dimFollowupNums').innerHTML = renderDimNumberPills(d4.top_numbers, 'ยังไม่มีข้อมูลการออกตามหลัง');

    $('upSameDateTableTitle').textContent = `ผลรางวัลย้อนหลังเฉพาะงวด ${t.short_calendar_label}`;
    $('upSameDateTableBadge').textContent = `${(d1.history || []).length} งวดจริง`;
    const histRows = d1.history || [];
    $('upSameDateTableBody').innerHTML = histRows.length
      ? histRows
          .map(
            (r) => `
          <tr>
            <td><strong>${formatThaiDate(r.draw_date)}</strong></td>
            <td class="mono"><strong>${escapeHtml(r.first_prize)}</strong></td>
            <td class="mono">${escapeHtml(r.top_2)}</td>
            <td><span class="num-pill-table">${escapeHtml(r.bottom_2)}</span></td>
            <td class="mono">${escapeHtml(r.top_3)}</td>
            <td class="mono">${r.front_3.length ? escapeHtml(r.front_3.join(', ')) : '<span class="muted-caption">-</span>'}</td>
            <td class="mono">${escapeHtml(r.bottom_3.join(', '))}</td>
          </tr>`
          )
          .join('')
      : '<tr><td colspan="7" style="text-align:center;color:var(--text-muted)">ไม่พบข้อมูลงวดปฏิทินนี้ในช่วงปีที่เลือก</td></tr>';
    $('upSameDateMobileCards').innerHTML = renderMobileDrawCardsHtml(histRows);

    const top10 = watchlist.slice(0, 10);
    $('upWatchlistSub').textContent = `${meta.prize_label} • งวด ${t.short_calendar_label} (${t.weekday_name})`;
    $('upWatchlistCount').textContent = `Top ${top10.length}`;
    $('upWatchlistBody').innerHTML = top10
      .map(
        (item, idx) => `
        <div class="dark-task-item">
          <div class="dark-task-left">
            <div class="dark-num-circle">${escapeHtml(item.number)}</div>
            <div class="dark-task-info">
              <span class="dark-task-title">อันดับ #${idx + 1} • รวม ${item.total_hits} ครั้ง • หาย ${item.draws_since_last} งวด</span>
              <div class="watch-signals">
                ${(item.signals || []).slice(0, 3).map((s) => `<span class="watch-sig-pill">${escapeHtml(s)}</span>`).join('')}
              </div>
            </div>
          </div>
          <span class="dark-score-badge">${item.decision_score}</span>
        </div>`
      )
      .join('');
  }

  // ==================== DEEP STATS TABLE + MOBILE CARDS ====================
  function renderDeepStatsTable() {
    const stats = state.stats.lastData;
    if (!stats) return;

    const meta = stats.meta;
    $('statsMetaSummary').textContent = `${meta.prize_label} • ย้อนหลัง ${meta.years} ปี (${meta.total_draws} งวด)`;
    $('statsAvgTag').textContent = `เฉลี่ย ${meta.avg_frequency} ครั้ง/เลข`;
    $('statsNeverTag').textContent = `ยังไม่เคยออก ${meta.never_drawn_count} เลข`;

    const tab = state.stats.rankingTab;
    const thead = $('rankingTableHead');
    const tbody = $('rankingTableBody');
    const mCards = $('rankingMobileCards');

    if (tab === 'consistency') {
      thead.innerHTML = `
        <tr>
          <th>อันดับ</th>
          <th>ตัวเลข</th>
          <th>5 ปี</th>
          <th>10 ปี</th>
          <th>20 ปี</th>
          <th>คะแนนสม่ำเสมอ</th>
          <th>ออกล่าสุด</th>
        </tr>`;
      const rows = stats.multi_window_comparison || [];
      tbody.innerHTML = rows
        .map(
          (r, i) => `
          <tr>
            <td class="mono">#${i + 1}</td>
            <td><span class="num-pill-table">${escapeHtml(r.number)}</span></td>
            <td class="mono">${r.hits_5y} ครั้ง</td>
            <td class="mono">${r.hits_10y} ครั้ง</td>
            <td class="mono"><strong>${r.hits_20y} ครั้ง</strong></td>
            <td class="mono">${r.consistency_score}</td>
            <td>${formatThaiDate(r.last_draw_date)}</td>
          </tr>`
        )
        .join('');

      mCards.innerHTML = rows
        .map(
          (r, i) => `
          <div class="m-rank-card">
            <div class="m-rank-left">
              <span class="m-rank-pos">#${i + 1}</span>
              <span class="num-pill-table">${escapeHtml(r.number)}</span>
              <div class="m-rank-info">
                <span class="m-rank-main">5ปี: ${r.hits_5y} • 10ปี: ${r.hits_10y} • 20ปี: ${r.hits_20y}</span>
                <span class="m-rank-sub">ออกล่าสุด ${formatThaiDate(r.last_draw_date)}</span>
              </div>
            </div>
            <strong class="mono">${r.consistency_score}</strong>
          </div>`
        )
        .join('');
      return;
    }

    thead.innerHTML = `
      <tr>
        <th>อันดับ</th>
        <th>ตัวเลข</th>
        <th>ความถี่ที่ออก</th>
        <th>สัดส่วนต่องวด</th>
        <th>หายไปล่าสุด</th>
        <th>ออกครั้งล่าสุด</th>
      </tr>`;

    const listMap = { hot: stats.hot_numbers, cold: stats.cold_numbers, overdue: stats.overdue_numbers };
    const rows = listMap[tab] || [];
    const maxHits = Math.max(1, ...rows.map((r) => r.hit_count));

    tbody.innerHTML = rows
      .map((r, i) => {
        const barWidth = Math.round((r.hit_count / maxHits) * 84);
        return `
        <tr>
          <td class="mono">#${i + 1}</td>
          <td><span class="num-pill-table">${escapeHtml(r.number)}</span></td>
          <td class="mono">
            <strong>${r.hit_count}</strong> ครั้ง
            ${r.hit_count > 0 ? `<span class="bar-inline" style="width:${barWidth}px"></span>` : ''}
          </td>
          <td class="mono">${r.hit_rate_pct}%</td>
          <td class="mono">${r.draws_since_last} งวด</td>
          <td>${r.last_draw_date ? formatThaiDate(r.last_draw_date) : 'ยังไม่เคยออกในช่วงนี้'}</td>
        </tr>`;
      })
      .join('');

    mCards.innerHTML = rows
      .map(
        (r, i) => `
        <div class="m-rank-card">
          <div class="m-rank-left">
            <span class="m-rank-pos">#${i + 1}</span>
            <span class="num-pill-table">${escapeHtml(r.number)}</span>
            <div class="m-rank-info">
              <span class="m-rank-main">ออก ${r.hit_count} ครั้ง (${r.hit_rate_pct}%)</span>
              <span class="m-rank-sub">${r.last_draw_date ? `ล่าสุด ${formatThaiDate(r.last_draw_date)}` : 'ยังไม่เคยออกในช่วงนี้'}</span>
            </div>
          </div>
          <span class="soft-tag mono">หาย ${r.draws_since_last} งวด</span>
        </div>`
      )
      .join('');
  }

  // ==================== RANDOMIZER STUDIO ====================
  function setActiveFormula(mode) {
    $('randMode').value = mode;
    let shortLabel = 'ออกบ่อยสุด';
    $('formulaGrid').querySelectorAll('.formula-card').forEach((card) => {
      const isAct = card.dataset.mode === mode;
      card.classList.toggle('active', isAct);
      if (isAct && card.dataset.short) shortLabel = card.dataset.short;
    });
    $('selectedFormulaName').textContent = shortLabel;
    $('weightStrengthGroup').classList.toggle('hidden', mode === 'pure');
  }

  function resetRandomizerFilters() {
    $('randIncludeDigit').value = '';
    $('randExcludeDigits').value = '';
    $('randPrefix').value = '';
    $('randSuffix').value = '';
    $('randExcludeRecent').value = '1';
    $('randParity').value = 'any';
    $('randHighLow').value = 'any';
    $('randSumMin').value = '';
    $('randSumMax').value = '';
    $('randMinHits').value = '';
    $('randExcludeNumbers').value = '';
    $('randExcludeDoubles').checked = false;
    $('randOnlyDoubles').checked = false;
    $('randExcludeSeq').checked = false;
    $('randUniqueBatch').checked = true;
    $('randIncludePermutations').checked = true;
  }

  function applyPreset(presetKey) {
    const p = PRESETS[presetKey];
    if (!p) return;

    resetRandomizerFilters();
    $('randYears').value = String(p.years);
    setActiveFormula(p.mode);
    $('randStrength').value = String(p.strength);
    $('randStrengthVal').textContent = `${p.strength.toFixed(1)}x`;
    $('randExcludeDoubles').checked = p.exclude_doubles;
    $('randOnlyDoubles').checked = p.only_doubles;
    $('randExcludeSeq').checked = p.exclude_sequential;
    $('randExcludeRecent').value = String(p.exclude_recent_draws);
    $('randParity').value = p.parity_pattern;
    $('randHighLow').value = p.high_low_pattern;
    $('randMinHits').value = p.min_hits !== '' ? String(p.min_hits) : '';
    $('randIncludePermutations').checked = p.include_permutations;

    runRandomizer();
  }

  function getBallStyleClass(tag) {
    if (tag === 'Hot' || tag === 'เสถียร 5-10-20 ปี' || tag === 'เจาะงวดที่จะถึง') return '';
    if (tag === 'Pure' || tag === 'Cold') return 'ball-ivory';
    return 'ball-dark';
  }

  async function runRandomizer(e) {
    if (e) e.preventDefault();
    const errBox = $('randomErrorBox');
    errBox.classList.add('hidden');

    const payload = {
      digits: parseInt($('randDigits').value, 10),
      prize_type: $('randPrizeType').value,
      years: parseInt($('randYears').value, 10),
      target_date: state.upcoming.target_date || '',
      count: parseInt($('randCount').value, 10) || 6,
      mode: $('randMode').value,
      weight_strength: parseFloat($('randStrength').value) || 2.0,
      include_digit: $('randIncludeDigit').value.trim(),
      exclude_digits: $('randExcludeDigits').value.trim(),
      fixed_prefix: $('randPrefix').value.trim(),
      fixed_suffix: $('randSuffix').value.trim(),
      exclude_recent_draws: parseInt($('randExcludeRecent').value, 10) || 0,
      parity_pattern: $('randParity').value,
      high_low_pattern: $('randHighLow').value,
      sum_min: $('randSumMin').value.trim(),
      sum_max: $('randSumMax').value.trim(),
      min_hits: $('randMinHits').value.trim(),
      exclude_numbers: $('randExcludeNumbers').value.trim(),
      exclude_doubles: $('randExcludeDoubles').checked,
      only_doubles: $('randOnlyDoubles').checked,
      exclude_sequential: $('randExcludeSeq').checked,
      unique_batch: $('randUniqueBatch').checked,
      include_permutations: $('randIncludePermutations').checked,
    };

    try {
      const json = await requestApi('random', payload);
      if (!json.ok) throw new Error(json.error || 'สุ่มตัวเลขไม่สำเร็จ');

      const { meta, numbers } = json.result;
      state.lastRandomNumbers = numbers.map((n) => n.number);

      $('randMetaSummary').textContent = `${meta.mode_label.split('(')[0].trim()} • ${meta.prize_label} ${meta.years} ปี (${meta.total_draws_analyzed} งวดจริง) • ผ่านเงื่อนไข ${meta.eligible_pool_size} เลข`;
      $('btnCopyRandom').disabled = numbers.length === 0;

      const chipsWrap = $('activeFilterChips');
      if (meta.active_filters && meta.active_filters.length) {
        chipsWrap.innerHTML = meta.active_filters.map((f) => `<span class="active-chip">${escapeHtml(f)}</span>`).join('');
        chipsWrap.classList.remove('hidden');
      } else {
        chipsWrap.classList.add('hidden');
      }

      $('randomBallsGrid').innerHTML = numbers
        .map((item, idx) => {
          const styleClass = getBallStyleClass(item.strategy_tag);
          const permHtml =
            item.permutations && item.permutations.length
              ? `<div class="perm-box">
                  <span>กลับ / โต๊ด:</span>
                  <div class="perm-chips">
                    ${item.permutations.map((p) => `<span class="perm-chip">${escapeHtml(p)}</span>`).join('')}
                  </div>
                 </div>`
              : '';

          return `
            <div class="ball-card" style="animation-delay:${idx * 35}ms">
              <span class="ball-tag">${escapeHtml(item.strategy_tag)}</span>
              <div class="ball-circle ${styleClass}">${escapeHtml(item.number)}</div>
              <div class="ball-sub-badges">
                <span class="mini-pill mono">รวม ${item.digit_sum}</span>
                <span class="mini-pill">${escapeHtml(item.parity_label)}</span>
              </div>
              <div class="ball-meta">
                <span>ออก ${meta.years} ปี: <strong>${item.hit_count} ครั้ง</strong></span>
                <span>หายไป: <strong>${item.draws_since_last} งวด</strong></span>
              </div>
              ${permHtml}
            </div>`;
        })
        .join('');

      state.rollHistory.unshift({
        time: new Date().toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }),
        modeLabel: meta.mode_label.split('(')[0].trim(),
        digits: meta.digits,
        numbers: numbers.map((n) => n.number),
      });
      if (state.rollHistory.length > 6) state.rollHistory.pop();
      renderRollHistory();

      // On mobile, smoothly scroll output card into view when submitted from form below
      if (window.innerWidth <= 960 && e) {
        $('randomBallsGrid').scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    } catch (err) {
      errBox.textContent = err.message;
      errBox.classList.remove('hidden');
    }
  }

  function renderRollHistory() {
    const card = $('rollHistoryCard');
    const list = $('rollHistoryList');
    if (!state.rollHistory.length) {
      card.classList.add('hidden');
      return;
    }
    card.classList.remove('hidden');
    list.innerHTML = state.rollHistory
      .map(
        (h) => `
      <div class="roll-history-row">
        <div>
          <strong>${escapeHtml(h.modeLabel)}</strong>
          <span class="dark-sub"> • ${h.digits} ตัว (${h.time})</span>
        </div>
        <div class="roll-history-nums">
          ${h.numbers.map((n) => `<span class="dark-num-pill">${escapeHtml(n)}</span>`).join('')}
        </div>
      </div>`
      )
      .join('');
  }

  // ==================== HISTORICAL DRAWS ====================
  async function loadHistory(page = 1) {
    state.history.page = page;

    try {
      const json = await requestApi('draws', {
        page,
        per_page: 15,
        year: state.history.year,
        search: state.history.search,
      });
      if (!json.ok) throw new Error(json.error);

      if (!state.history.yearsLoaded && Array.isArray(json.available_years)) {
        const yearSel = $('historyYearFilter');
        yearSel.innerHTML =
          '<option value="">ทุกปี</option>' +
          json.available_years.map((y) => `<option value="${y}">พ.ศ. ${y + 543} (${y})</option>`).join('');
        state.history.yearsLoaded = true;
      }

      const tbody = $('historyTableBody');
      if (!json.draws.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--text-muted)">ไม่พบข้อมูลงวดรางวัล</td></tr>';
      } else {
        tbody.innerHTML = json.draws
          .map(
            (d) => `
          <tr>
            <td><strong>${formatThaiDate(d.draw_date)}</strong></td>
            <td class="mono"><strong>${escapeHtml(d.first_prize)}</strong></td>
            <td class="mono">${escapeHtml(d.top_2)}</td>
            <td><span class="num-pill-table">${escapeHtml(d.bottom_2)}</span></td>
            <td class="mono">${escapeHtml(d.top_3)}</td>
            <td class="mono">${d.front_3.length ? escapeHtml(d.front_3.join(', ')) : '<span class="muted-caption">-</span>'}</td>
            <td class="mono">${escapeHtml(d.bottom_3.join(', '))}</td>
            <td><button type="button" class="btn-table-detail" data-open-draw="${escapeHtml(d.draw_date)}">ดูทุกรางวัล</button></td>
          </tr>`
          )
          .join('');
      }
      $('historyMobileCards').innerHTML = renderMobileDrawCardsHtml(json.draws);

      const pg = json.pagination;
      state.history.totalPages = Math.max(1, pg.total_pages);
      $('historyPageInfo').textContent = `หน้า ${pg.page} / ${state.history.totalPages} (ทั้งหมด ${pg.total.toLocaleString()} งวดจริง)`;
      $('btnPrevPage').disabled = pg.page <= 1;
      $('btnNextPage').disabled = pg.page >= state.history.totalPages;
    } catch (err) {
      $('historyTableBody').innerHTML = `<tr><td colspan="7">${escapeHtml(err.message)}</td></tr>`;
    }
  }

  // ==================== EXTERNAL PER-DRAW FULL PRIZES & TICKET CHECKER ====================
  async function ensureExternalDatesLoaded() {
    if (state.extDraw.dates.length) return state.extDraw.dates;
    if (window.LotteryEngine && typeof window.LotteryEngine.getAllDrawDates === 'function') {
      state.extDraw.dates = await window.LotteryEngine.getAllDrawDates();
    }
    const sel = $('extDrawSelect');
    if (sel && state.extDraw.dates.length) {
      sel.innerHTML = state.extDraw.dates
        .map((dt) => `<option value="${dt}">งวด ${formatThaiDate(dt)}</option>`)
        .join('');
    }
    return state.extDraw.dates;
  }

  async function fetchExternalDrawPayload(dateIso) {
    if (!IS_STATIC_HOST) {
      try {
        const res = await fetch(`api/external_draw.php?date=${encodeURIComponent(dateIso || 'latest')}`);
        const ct = res.headers.get('content-type') || '';
        if (res.ok && ct.includes('application/json')) {
          const json = await res.json();
          if (json.ok && json.draw) return json;
        }
      } catch {
        // Fall through to browser external source fetcher
      }
    }
    if (window.LotteryEngine && typeof window.LotteryEngine.getExternalDrawDetail === 'function') {
      return window.LotteryEngine.getExternalDrawDetail(dateIso);
    }
    return { ok: false, error: 'ไม่สามารถดึงผลรางวัลจากแหล่งภายนอกได้' };
  }

  async function loadExternalDrawDetail(requestedDate = '') {
    const bodyEl = $('extDrawBody');
    const sourceEl = $('extDrawSource');
    const dates = await ensureExternalDatesLoaded();

    const targetDate = requestedDate || state.extDraw.currentDate || dates[0] || '';
    state.extDraw.currentDate = targetDate;

    const sel = $('extDrawSelect');
    if (sel && targetDate) sel.value = targetDate;

    const idx = dates.indexOf(targetDate);
    $('btnExtPrevDraw').disabled = idx < 0 || idx >= dates.length - 1;
    $('btnExtNextDraw').disabled = idx <= 0;

    sourceEl.textContent = 'กำลังดึงข้อมูลครบทุกรางวัลจากแหล่งภายนอก...';
    bodyEl.innerHTML = '<div class="bento-card empty-placeholder">กำลังดึงผลสลากกินแบ่งรัฐบาลครบทุกรางวัล...</div>';

    try {
      const json = await fetchExternalDrawPayload(targetDate);
      if (!json.ok || !json.draw) {
        throw new Error(json.error || 'ไม่พบข้อมูลผลรางวัลสำหรับงวดนี้');
      }

      state.extDraw.currentDraw = json.draw;
      $('extDrawTitle').textContent = `ผลสลากกินแบ่งรัฐบาล งวดวันที่ ${formatThaiDate(json.draw.draw_date)}`;
      sourceEl.textContent = `แหล่งข้อมูล: ${json.source || 'GLO Official API'}`;

      const links = [];
      if (json.draw.pdf_url) {
        links.push(`<a href="${escapeHtml(json.draw.pdf_url)}" target="_blank" rel="noopener noreferrer" class="ext-link-pill">ใบตรวจสลาก PDF ↗</a>`);
      }
      if (json.draw.youtube_url) {
        links.push(`<a href="${escapeHtml(json.draw.youtube_url)}" target="_blank" rel="noopener noreferrer" class="ext-link-pill">วิดีโอออกรางวัล ↗</a>`);
      }
      $('extOfficialLinks').innerHTML = links.join('');

      renderExternalDrawPrizes(json.draw, state.extDraw.checkedTicket);
      if (state.extDraw.checkedTicket) {
        renderTicketCheckResult(state.extDraw.checkedTicket, json.draw);
      } else {
        $('ticketCheckResult').classList.add('hidden');
      }
    } catch (err) {
      sourceEl.textContent = 'ดึงข้อมูลไม่สำเร็จ';
      bodyEl.innerHTML = `<div class="bento-card inline-notice notice-err">${escapeHtml(err.message)}</div>`;
    }
  }

  function renderPrizeTierCard(title, rewardText, numbers, matchedTicket = '', collapsible = false, defaultOpen = false) {
    if (!numbers || !numbers.length) return '';
    const hasHit = matchedTicket && numbers.includes(matchedTicket);
    const chipsHtml = numbers
      .map((n) => `<span class="ext-prize-chip ${n === matchedTicket ? 'matched-ticket' : ''}">${escapeHtml(n)}</span>`)
      .join('');

    if (collapsible) {
      return `
        <details class="bento-card" ${defaultOpen || hasHit ? 'open' : ''}>
          <summary class="acc-summary">
            <span><strong>${escapeHtml(title)}</strong> <span class="muted-caption">(${numbers.length} รางวัล • ${escapeHtml(rewardText)})</span></span>
            <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
          </summary>
          <div class="ext-prize-grid" style="margin-top:12px">${chipsHtml}</div>
        </details>`;
    }

    return `
      <article class="bento-card">
        <div class="card-top-row">
          <div>
            <h3 class="bento-title">${escapeHtml(title)}</h3>
            <p class="muted-caption">${numbers.length} รางวัล • ${escapeHtml(rewardText)}</p>
          </div>
        </div>
        <div class="ext-prize-grid">${chipsHtml}</div>
      </article>`;
  }

  function renderExternalDrawPrizes(draw, matchedTicket = '') {
    const t6 = matchedTicket && matchedTicket.length === 6 ? matchedTicket : '';
    const f3 = t6 ? t6.slice(0, 3) : '';
    const b3 = t6 ? t6.slice(-3) : '';
    const b2 = t6 ? t6.slice(-2) : '';

    const nearbyHtml = (draw.nearby_1st || [])
      .map((n) => `<span class="dark-num-pill" style="${n === t6 ? 'outline:2px solid #fff;' : ''}">${escapeHtml(n)}</span>`)
      .join('');

    const front3Html = (draw.front_3 || []).length
      ? draw.front_3.map((n) => `<span class="ext-running-num ${n === f3 ? 'matched-ticket' : ''}">${escapeHtml(n)}</span>`).join('')
      : '<span class="muted-caption">ไม่มี (ก่อน 1 ก.ย. 2558)</span>';

    const bottom3Html = (draw.bottom_3 || [])
      .map((n) => `<span class="ext-running-num ${n === b3 ? 'matched-ticket' : ''}">${escapeHtml(n)}</span>`)
      .join('');

    const topSection = `
      <div class="ext-top-grid">
        <article class="bento-card ext-first-card">
          <span class="ext-first-label">รางวัลที่ 1</span>
          <strong class="ext-first-big mono">${escapeHtml(draw.first_prize || '------')}</strong>
          <span class="ext-reward-tag">รางวัลละ 6,000,000 บาท</span>
          ${nearbyHtml ? `
            <div class="ext-nearby-row">
              <span class="dark-sub">รางวัลข้างเคียงรางวัลที่ 1 (100,000 บาท)</span>
              <div class="ext-nearby-nums">${nearbyHtml}</div>
            </div>` : ''}
        </article>

        <article class="bento-card ext-running-card">
          <div class="ext-running-box hl-gold">
            <div class="ext-running-meta">
              <strong>เลขท้าย 2 ตัว</strong>
              <span>รางวัลละ 2,000 บาท</span>
            </div>
            <div class="ext-running-nums">
              <span class="ext-running-num ${draw.bottom_2 === b2 ? 'matched-ticket' : ''}">${escapeHtml(draw.bottom_2 || '--')}</span>
            </div>
          </div>

          <div class="ext-running-box">
            <div class="ext-running-meta">
              <strong>เลขหน้า 3 ตัว</strong>
              <span>รางวัลละ 4,000 บาท</span>
            </div>
            <div class="ext-running-nums">${front3Html}</div>
          </div>

          <div class="ext-running-box">
            <div class="ext-running-meta">
              <strong>เลขท้าย 3 ตัว</strong>
              <span>รางวัลละ 4,000 บาท</span>
            </div>
            <div class="ext-running-nums">${bottom3Html}</div>
          </div>
        </article>
      </div>`;

    const tiersHtml =
      renderPrizeTierCard('รางวัลที่ 2', 'รางวัลละ 200,000 บาท', draw.prize_2nd, t6, false) +
      renderPrizeTierCard('รางวัลที่ 3', 'รางวัลละ 80,000 บาท', draw.prize_3rd, t6, false) +
      renderPrizeTierCard('รางวัลที่ 4', 'รางวัลละ 40,000 บาท', draw.prize_4th, t6, true, false) +
      renderPrizeTierCard('รางวัลที่ 5', 'รางวัลละ 20,000 บาท', draw.prize_5th, t6, true, false);

    $('extDrawBody').innerHTML = topSection + tiersHtml;
  }

  function renderTicketCheckResult(rawTicket, draw) {
    const box = $('ticketCheckResult');
    if (!window.LotteryEngine || typeof window.LotteryEngine.checkTicketAgainstDraw !== 'function') return;
    const res = window.LotteryEngine.checkTicketAgainstDraw(rawTicket, draw);
    box.classList.remove('hidden', 'is-win', 'is-miss');

    if (!res.valid) {
      box.classList.add('is-miss');
      box.textContent = res.error;
      return;
    }

    if (res.wins.length) {
      box.classList.add('is-win');
      const details = res.wins.map((w) => `${w.tier} (${w.reward.toLocaleString()} บาท)`).join(' + ');
      box.innerHTML = `ยินดีด้วย! สลากหมายเลข <strong class="mono">${escapeHtml(res.ticket)}</strong> ถูกรางวัล: <strong>${escapeHtml(details)}</strong> • รวมเงินรางวัล <strong>${res.totalReward.toLocaleString()} บาท</strong>`;
    } else {
      box.classList.add('is-miss');
      box.innerHTML = `สลากหมายเลข <strong class="mono">${escapeHtml(res.ticket)}</strong> ไม่ถูกรางวัลในงวดวันที่ ${formatThaiDate(draw.draw_date)}`;
    }
  }

  // ==================== AUTO SYNC ====================
  async function triggerAutoSync(force = true) {
    const btn = $('btnAutoSync');
    const icon = $('syncIcon');
    const text = $('syncBtnText');
    btn.disabled = true;
    icon.classList.add('spinning');
    text.textContent = 'กำลังอัปเดต...';

    try {
      const json = await requestApi('sync', { mode: 'latest', force });
      if (!json.ok) throw new Error(json.error || 'อัปเดตไม่สำเร็จ');

      state.history.yearsLoaded = false;
      await loadStats();
      text.textContent = 'อัปเดตแล้ว ✓';
      setTimeout(() => (text.textContent = 'อัปเดตผล'), 2200);
    } catch (_) {
      text.textContent = 'ลองใหม่';
      setTimeout(() => (text.textContent = 'อัปเดตผล'), 2200);
    } finally {
      btn.disabled = false;
      icon.classList.remove('spinning');
    }
  }

  // ==================== INIT ====================
  function init() {
    populatePrizeSelect($('globalPrizeType'), 2, 'bottom_2');
    populatePrizeSelect($('randPrizeType'), 2, 'bottom_2');
    updatePageContext('dashboardSection');

    // Desktop & Mobile Bottom Navigation
    document.querySelectorAll('.nav-pill, .mnav-btn').forEach((btn) => {
      btn.addEventListener('click', () => switchView(btn.dataset.section));
    });

    $('brandHomeLink').addEventListener('click', (e) => {
      e.preventDefault();
      switchView('dashboardSection');
    });

    document.querySelectorAll('[data-goto]').forEach((btn) => {
      btn.addEventListener('click', () => switchView(btn.dataset.goto));
    });

    document.querySelectorAll('[data-goto-history]').forEach((btn) => {
      btn.addEventListener('click', () => switchView('statsSection', 'paneArchive'));
    });

    $('btnAutoSync').addEventListener('click', () => triggerAutoSync(true));

    // Shared Filter Bar
    $('globalDigitsToggle').addEventListener('click', (e) => {
      const btn = e.target.closest('.pill-opt');
      if (!btn) return;
      const digits = parseInt(btn.dataset.value, 10);
      state.stats.digits = digits;
      setGroupActive($('globalDigitsToggle'), digits);
      populatePrizeSelect($('globalPrizeType'), digits);
      state.stats.prize_type = $('globalPrizeType').value;
      loadStats();
    });

    $('globalYearsToggle').addEventListener('click', (e) => {
      const btn = e.target.closest('.pill-opt');
      if (!btn) return;
      state.stats.years = parseInt(btn.dataset.value, 10);
      setGroupActive($('globalYearsToggle'), state.stats.years);
      loadStats();
    });

    $('globalPrizeType').addEventListener('change', (e) => {
      state.stats.prize_type = e.target.value;
      loadStats();
    });

    $('globalMatchModeToggle').addEventListener('click', (e) => {
      const btn = e.target.closest('.pill-opt');
      if (!btn) return;
      state.stats.mode = btn.dataset.value;
      setGroupActive($('globalMatchModeToggle'), state.stats.mode);
      loadStats();
    });

    // Home Wide Chart Toggle
    $('wideChartSwitch').addEventListener('click', (e) => {
      const btn = e.target.closest('.mini-sw');
      if (!btn) return;
      $('wideChartSwitch').querySelectorAll('.mini-sw').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      state.stats.wideChartMode = btn.dataset.chart;
      renderDashWideChart();
    });

    // Quick Ring
    $('btnQuickRoll').addEventListener('click', runQuickRandom);
    $('btnQuickCopy').addEventListener('click', async () => {
      if (!state.quickRandomNum) return;
      try {
        await navigator.clipboard.writeText(state.quickRandomNum);
        $('quickRandCaption').textContent = 'คัดลอกเลขแล้ว ✓';
      } catch (_) {
        alert(`เลขสุ่ม: ${state.quickRandomNum}`);
      }
    });

    // Upcoming Date Picker & 1-Click Random
    $('upQuickDatePills').addEventListener('click', (e) => {
      const btn = e.target.closest('.up-date-pill');
      if (!btn) return;
      state.upcoming.target_date = btn.dataset.date || '';
      loadUpcoming();
    });

    $('upCustomDate').addEventListener('change', (e) => {
      state.upcoming.target_date = e.target.value || '';
      loadUpcoming();
    });

    $('btnRandomFromUpcoming').addEventListener('click', () => {
      $('randDigits').value = String(state.stats.digits);
      populatePrizeSelect($('randPrizeType'), state.stats.digits, state.stats.prize_type);
      $('randYears').value = String(state.stats.years);
      $('randSumMax').placeholder = state.stats.digits === 3 ? '27' : '18';
      applyPreset('upcomingDraw');
      switchView('randomizerSection');
    });

    // Stats & Archive 2-Way Switch
    $('statsArchiveSwitch').addEventListener('click', (e) => {
      const btn = e.target.closest('.mini-sw');
      if (!btn) return;
      switchStatsSubPane(btn.dataset.pane);
    });

    $('rankingSubTabs').addEventListener('click', (e) => {
      const btn = e.target.closest('.mini-sw');
      if (!btn) return;
      $('rankingSubTabs').querySelectorAll('.mini-sw').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      state.stats.rankingTab = btn.dataset.tab;
      renderDeepStatsTable();
    });

    $('btnSendToRandomizer').addEventListener('click', () => {
      $('randDigits').value = String(state.stats.digits);
      populatePrizeSelect($('randPrizeType'), state.stats.digits, state.stats.prize_type);
      $('randYears').value = String(state.stats.years);
      $('randSumMax').placeholder = state.stats.digits === 3 ? '27' : '18';
      switchView('randomizerSection');
      runRandomizer();
    });

    // Randomizer Controls
    $('presetChips').addEventListener('click', (e) => {
      const btn = e.target.closest('.preset-chip');
      if (!btn) return;
      applyPreset(btn.dataset.preset);
    });

    $('formulaGrid').addEventListener('click', (e) => {
      const card = e.target.closest('.formula-card');
      if (!card) return;
      setActiveFormula(card.dataset.mode);
    });

    $('randDigits').addEventListener('change', (e) => {
      const digits = parseInt(e.target.value, 10);
      populatePrizeSelect($('randPrizeType'), digits);
      $('randPrefix').maxLength = digits - 1;
      $('randSuffix').maxLength = digits - 1;
      $('randSumMax').placeholder = digits === 3 ? '27' : '18';
    });

    $('randExcludeDoubles').addEventListener('change', (e) => {
      if (e.target.checked) $('randOnlyDoubles').checked = false;
    });
    $('randOnlyDoubles').addEventListener('change', (e) => {
      if (e.target.checked) $('randExcludeDoubles').checked = false;
    });

    $('randStrength').addEventListener('input', (e) => {
      $('randStrengthVal').textContent = `${parseFloat(e.target.value).toFixed(1)}x`;
    });

    $('btnResetFilters').addEventListener('click', resetRandomizerFilters);
    $('randomizerForm').addEventListener('submit', runRandomizer);
    $('btnReroll').addEventListener('click', () => runRandomizer());

    $('btnClearRollHistory').addEventListener('click', () => {
      state.rollHistory = [];
      renderRollHistory();
    });

    $('btnCopyRandom').addEventListener('click', async () => {
      if (!state.lastRandomNumbers.length) return;
      const text = state.lastRandomNumbers.join(', ');
      try {
        await navigator.clipboard.writeText(text);
        const lbl = $('btnCopyRandom').querySelector('span');
        if (lbl) {
          lbl.textContent = 'คัดลอกแล้ว';
          setTimeout(() => (lbl.textContent = 'คัดลอก'), 1600);
        }
      } catch (_) {
        alert(`ผลสุ่ม: ${text}`);
      }
    });

    // External Per-Draw Controls & Ticket Checker
    $('extDrawSelect').addEventListener('change', (e) => {
      loadExternalDrawDetail(e.target.value);
    });

    $('btnExtPrevDraw').addEventListener('click', () => {
      const idx = state.extDraw.dates.indexOf(state.extDraw.currentDate);
      if (idx >= 0 && idx < state.extDraw.dates.length - 1) {
        loadExternalDrawDetail(state.extDraw.dates[idx + 1]);
      }
    });

    $('btnExtNextDraw').addEventListener('click', () => {
      const idx = state.extDraw.dates.indexOf(state.extDraw.currentDate);
      if (idx > 0) {
        loadExternalDrawDetail(state.extDraw.dates[idx - 1]);
      }
    });

    $('ticketCheckForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const val = $('ticketCheckInput').value.replace(/\D+/g, '');
      $('ticketCheckInput').value = val;
      state.extDraw.checkedTicket = val;
      if (state.extDraw.currentDraw) {
        renderExternalDrawPrizes(state.extDraw.currentDraw, val);
        renderTicketCheckResult(val, state.extDraw.currentDraw);
      }
    });

    // Delegate "ดูทุกรางวัล" clicks from Archive table, Mobile cards, and Upcoming past table
    document.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-open-draw]');
      if (!btn) return;
      const dateIso = btn.dataset.openDraw;
      if (!dateIso) return;
      state.extDraw.currentDate = dateIso;
      state.extDraw.checkedTicket = '';
      $('ticketCheckInput').value = '';
      switchView('statsSection', 'paneDrawDetail');
    });

    // History Filters
    $('btnHistorySearch').addEventListener('click', () => {
      state.history.year = $('historyYearFilter').value;
      state.history.search = $('historySearch').value.trim();
      loadHistory(1);
    });
    $('historyYearFilter').addEventListener('change', () => {
      state.history.year = $('historyYearFilter').value;
      loadHistory(1);
    });
    $('btnPrevPage').addEventListener('click', () => loadHistory(Math.max(1, state.history.page - 1)));
    $('btnNextPage').addEventListener('click', () => loadHistory(Math.min(state.history.totalPages, state.history.page + 1)));

    // Initial load
    loadStats().then(() => runQuickRandom());
  }

  document.addEventListener('DOMContentLoaded', init);
})();
