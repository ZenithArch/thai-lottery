<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <title>LottoTH | สถิติสลากกินแบ่งรัฐบาล 5–10–20 ปี &amp; สุ่มเลข</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,opsz,wght@0,17..18,400..700;1,17..18,400..700&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css?v=3" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
  <script src="assets/js/engine.js?v=3" defer></script>
  <script src="assets/js/app.js?v=3" defer></script>
</head>
<body>
  <!-- Reusable Minimalist SVG Icon Sprite (1.75px clean stroke) -->
  <svg xmlns="http://www.w3.org/2000/svg" class="svg-sprite" aria-hidden="true">
    <symbol id="ic-home" viewBox="0 0 24 24">
      <rect x="3" y="3" width="7" height="7" rx="2" />
      <rect x="14" y="3" width="7" height="7" rx="2" />
      <rect x="3" y="14" width="7" height="7" rx="2" />
      <rect x="14" y="14" width="7" height="7" rx="2" />
    </symbol>
    <symbol id="ic-calendar" viewBox="0 0 24 24">
      <rect x="3" y="5" width="18" height="16" rx="3" />
      <path d="M16 3v4M8 3v4M3 10h18" />
      <circle cx="12" cy="15" r="1.5" fill="currentColor" stroke="none" />
    </symbol>
    <symbol id="ic-spark" viewBox="0 0 24 24">
      <path d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3z" />
    </symbol>
    <symbol id="ic-chart" viewBox="0 0 24 24">
      <path d="M4 20h16M7 16v-5M12 16V7M17 16v-8" />
    </symbol>
    <symbol id="ic-refresh" viewBox="0 0 24 24">
      <path d="M20 12a8 8 0 1 1-2.34-5.66L20 8.5" />
      <path d="M20 4v4.5h-4.5" />
    </symbol>
    <symbol id="ic-arrow-ur" viewBox="0 0 24 24">
      <path d="M7 17L17 7M9 7h8v8" />
    </symbol>
    <symbol id="ic-arrow-r" viewBox="0 0 24 24">
      <path d="M5 12h14M13 6l6 6-6 6" />
    </symbol>
    <symbol id="ic-arrow-l" viewBox="0 0 24 24">
      <path d="M19 12H5M11 6l-6 6 6 6" />
    </symbol>
    <symbol id="ic-play" viewBox="0 0 24 24">
      <polygon points="8 6 19 12 8 18 8 6" />
    </symbol>
    <symbol id="ic-copy" viewBox="0 0 24 24">
      <rect x="9" y="9" width="11" height="11" rx="2.5" />
      <path d="M5 15H4.5A1.5 1.5 0 0 1 3 13.5v-9A1.5 1.5 0 0 1 4.5 3h9A1.5 1.5 0 0 1 15 4.5V5" />
    </symbol>
    <symbol id="ic-chevron" viewBox="0 0 24 24">
      <path d="M6 9l6 6 6-6" />
    </symbol>
    <symbol id="ic-trend" viewBox="0 0 24 24">
      <path d="M3 17l6-6 4 4 8-8M15 7h6v6" />
    </symbol>
    <symbol id="ic-clock" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="9" />
      <path d="M12 7v5l3.5 2" />
    </symbol>
    <symbol id="ic-low" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="9" />
      <path d="M8.5 12h7" />
    </symbol>
    <symbol id="ic-info" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="9" />
      <path d="M12 11v5" />
      <circle cx="12" cy="8" r="0.8" fill="currentColor" stroke="none" />
    </symbol>
    <symbol id="ic-sliders" viewBox="0 0 24 24">
      <path d="M4 7h16M4 17h16" />
      <circle cx="9" cy="7" r="2.2" fill="var(--surface-solid)" />
      <circle cx="15" cy="17" r="2.2" fill="var(--surface-solid)" />
    </symbol>
    <symbol id="ic-search" viewBox="0 0 24 24">
      <circle cx="11" cy="11" r="7" />
      <path d="M20 20l-3.5-3.5" />
    </symbol>
    <symbol id="ic-check" viewBox="0 0 24 24">
      <path d="M5 12.5l4.5 4.5L19 7.5" />
    </symbol>
    <symbol id="ic-layers" viewBox="0 0 24 24">
      <path d="M12 3l9 4.5-9 4.5-9-4.5L12 3z" />
      <path d="M3 12l9 4.5 9-4.5M3 16.5L12 21l9-4.5" />
    </symbol>
    <symbol id="ic-target" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="9" />
      <circle cx="12" cy="12" r="4.5" />
      <circle cx="12" cy="12" r="1.2" fill="currentColor" stroke="none" />
    </symbol>
    <symbol id="ic-shuffle" viewBox="0 0 24 24">
      <path d="M16 4h4v4M4 20L20 4M16 20h4v-4M14 14l6 6M4 4l5 5" />
    </symbol>
  </svg>

  <div class="app-shell">
    <!-- Refined Sticky Frosted Navbar -->
    <header class="topbar" id="mainTopbar">
      <div class="topbar-inner">
        <a href="#home" class="brand-pill" id="brandHomeLink">
          <span class="brand-mark" aria-hidden="true">
            <svg class="ic ic-sm"><use href="#ic-target" /></svg>
          </span>
          <span class="brand-name">LottoTH</span>
        </a>

        <!-- Desktop / Tablet Floating Capsule Nav -->
        <nav class="nav-capsule desktop-nav" aria-label="เมนูหลัก">
          <button type="button" class="nav-pill active" data-section="dashboardSection">
            <svg class="ic"><use href="#ic-home" /></svg>
            <span>หน้าหลัก</span>
          </button>
          <button type="button" class="nav-pill" data-section="upcomingSection">
            <svg class="ic"><use href="#ic-calendar" /></svg>
            <span>เจาะงวดนี้</span>
          </button>
          <button type="button" class="nav-pill" data-section="randomizerSection">
            <svg class="ic"><use href="#ic-spark" /></svg>
            <span>สุ่มเลข</span>
          </button>
          <button type="button" class="nav-pill" data-section="statsSection">
            <svg class="ic"><use href="#ic-chart" /></svg>
            <span>สถิติ &amp; ผลย้อนหลัง</span>
          </button>
        </nav>

        <div class="topbar-right">
          <button type="button" id="btnAutoSync" class="action-pill" title="อัปเดตผลสลากล่าสุดจากสำนักงานสลากกินแบ่งรัฐบาล">
            <svg class="ic sync-icon" id="syncIcon"><use href="#ic-refresh" /></svg>
            <span id="syncBtnText">อัปเดตผล</span>
          </button>
          <span class="live-pill" id="liveDotBadge" title="เชื่อมต่อข้อมูลจริงจากสำนักงานสลากกินแบ่งรัฐบาล">
            <span class="live-indicator"></span>
            <span class="live-text">GLO</span>
          </span>
        </div>
      </div>
    </header>

    <!-- Context-Aware Page Header -->
    <section class="page-intro">
      <div class="intro-text-col">
        <h1 class="hero-title" id="pageHeading">ภาพรวมสถิติสลากฯ</h1>
        <p class="hero-sub" id="pageSubheading">ผลรางวัลงวดล่าสุด และเลขออกบ่อยจากข้อมูลจริงย้อนหลัง 20 ปี</p>
      </div>

      <div class="hero-kpis" id="heroKpisBlock">
        <div class="hero-kpi-item">
          <strong class="hero-kpi-num mono" id="heroTotalDraws">-</strong>
          <span class="hero-kpi-label">งวดจริงทั้งหมด</span>
        </div>
        <div class="hero-kpi-divider"></div>
        <div class="hero-kpi-item">
          <strong class="hero-kpi-num mono" id="heroTopNum">-</strong>
          <span class="hero-kpi-label" id="heroTopNumLabel">ออกบ่อยสุด</span>
        </div>
        <div class="hero-kpi-divider"></div>
        <div class="hero-kpi-item">
          <strong class="hero-kpi-num mono" id="heroWindowDraws">-</strong>
          <span class="hero-kpi-label" id="heroWindowLabel">งวดที่นำมานับ</span>
        </div>
      </div>
    </section>

    <!-- Compact Shared Filter Bar (Auto-hidden on Randomizer / Archive) -->
    <section class="shared-filter-bar" id="sharedFilterBar" aria-label="ตัวกรองสถิติ">
      <div class="filter-chip-row">
        <div class="filter-group">
          <span class="filter-mini-label">เลข</span>
          <div class="pill-toggle" id="globalDigitsToggle">
            <button type="button" class="pill-opt active" data-value="2">2 ตัว</button>
            <button type="button" class="pill-opt" data-value="3">3 ตัว</button>
          </div>
        </div>

        <div class="filter-group">
          <span class="filter-mini-label">ย้อนหลัง</span>
          <div class="pill-toggle pill-toggle-gold" id="globalYearsToggle">
            <button type="button" class="pill-opt" data-value="5">5 ปี</button>
            <button type="button" class="pill-opt active" data-value="10">10 ปี</button>
            <button type="button" class="pill-opt" data-value="20">20 ปี</button>
          </div>
        </div>

        <div class="filter-group filter-group-grow">
          <span class="filter-mini-label">รางวัล</span>
          <select id="globalPrizeType" class="pill-select" aria-label="เลือกกลุ่มรางวัล"></select>
        </div>

        <div class="filter-group" id="globalMatchModeGroup">
          <span class="filter-mini-label">นับแบบ</span>
          <div class="pill-toggle" id="globalMatchModeToggle">
            <button type="button" class="pill-opt active" data-value="exact">ตรงตัว</button>
            <button type="button" class="pill-opt" data-value="permutation">โต๊ด/กลับ</button>
          </div>
        </div>
      </div>
      <div id="globalNoticeBar" class="inline-notice hidden"></div>
    </section>

    <!-- ==================== VIEW 1: หน้าหลัก ==================== -->
    <section id="dashboardSection" class="view-section active">
      <div class="upcoming-teaser" id="upcomingTeaserBar">
        <div class="teaser-left">
          <span class="teaser-badge" id="teaserCountdown">งวดที่จะถึง</span>
          <span class="teaser-text" id="teaserTitle">กำลังวิเคราะห์ตัวเลือกเด่นงวดที่จะถึง...</span>
        </div>
        <button type="button" class="pill-btn-dark-sm" data-goto="upcomingSection">
          <span>วิเคราะห์งวดนี้</span>
          <svg class="ic ic-xs"><use href="#ic-arrow-r" /></svg>
        </button>
      </div>

      <div class="bento-main-grid">
        <div class="bento-left-area">
          <div class="bento-top-row">
            <!-- Card 1: Latest Official Draw -->
            <article class="bento-card card-latest-hero">
              <div class="card-top-row">
                <span class="soft-tag">ผลรางวัลล่าสุด • GLO</span>
                <button type="button" class="circle-arrow-btn" data-goto-history="true" title="ดูผลย้อนหลังทุกงวด" aria-label="ดูผลย้อนหลัง">
                  <svg class="ic"><use href="#ic-arrow-ur" /></svg>
                </button>
              </div>
              <div class="latest-hero-body">
                <div class="latest-date-caption" id="dashLatestDate">-</div>
                <div class="latest-first-label">รางวัลที่ 1</div>
                <div class="latest-first-num mono" id="dashLatestFirst">------</div>
                <div class="latest-mini-grid">
                  <div class="latest-mini-box">
                    <span>2 ตัวล่าง</span>
                    <strong class="mono" id="dashLatestBottom2">--</strong>
                  </div>
                  <div class="latest-mini-box">
                    <span>หน้า 3 ตัว</span>
                    <strong class="mono" id="dashLatestFront3">---</strong>
                  </div>
                  <div class="latest-mini-box">
                    <span>ท้าย 3 ตัว</span>
                    <strong class="mono" id="dashLatestBottom3">---</strong>
                  </div>
                </div>
              </div>
              <div class="latest-hero-footer">
                <span class="verified-chip" id="dashSyncCaption">
                  <svg class="ic ic-xs"><use href="#ic-check" /></svg>
                  <span>ข้อมูลจริงอัตโนมัติ</span>
                </span>
                <span class="price-pill-dark mono" id="dashLatestTop2">2 บน: --</span>
              </div>
            </article>

            <!-- Card 2: Top Hot Capsule Bar Chart -->
            <article class="bento-card">
              <div class="card-top-row">
                <div>
                  <h2 class="bento-title">เลขออกบ่อยสุด</h2>
                  <div class="bento-big-stat">
                    <strong class="mono" id="dashTopHitsBig">-</strong>
                    <span id="dashHotSubtitle">ความถี่สูงสุด</span>
                  </div>
                </div>
                <button type="button" class="circle-arrow-btn" data-goto="statsSection" title="ดูตารางสถิติทั้งหมด" aria-label="ดูตารางสถิติ">
                  <svg class="ic"><use href="#ic-arrow-ur" /></svg>
                </button>
              </div>
              <div class="chart-box chart-box-progress">
                <canvas id="dashHotChart"></canvas>
              </div>
            </article>

            <!-- Card 3: Quick 1-Tap Lucky Ring -->
            <article class="bento-card card-quick-ring">
              <div class="card-top-row">
                <div>
                  <h2 class="bento-title">สุ่มด่วน 1 คลิก</h2>
                  <p class="muted-caption">สุ่มจากเลขสถิติดี 5–10–20 ปี</p>
                </div>
                <button type="button" class="circle-arrow-btn" data-goto="randomizerSection" title="เปิดหน้าสุ่มเลข" aria-label="เปิดหน้าสุ่มเลข">
                  <svg class="ic"><use href="#ic-arrow-ur" /></svg>
                </button>
              </div>

              <div class="ring-stage">
                <div class="ring-dial" id="quickRingDial">
                  <div class="ring-inner">
                    <span class="ring-number mono" id="quickRandNumber">--</span>
                    <span class="ring-caption" id="quickRandCaption">แตะปุ่มเพื่อสุ่ม</span>
                  </div>
                </div>
              </div>

              <div class="ring-controls">
                <div class="ring-btn-group">
                  <button type="button" class="circle-ctrl-btn ctrl-gold" id="btnQuickRoll" title="สุ่มเลขใหม่" aria-label="สุ่มเลขใหม่">
                    <svg class="ic"><use href="#ic-play" /></svg>
                  </button>
                  <button type="button" class="circle-ctrl-btn" id="btnQuickCopy" title="คัดลอกเลข" aria-label="คัดลอกเลข">
                    <svg class="ic"><use href="#ic-copy" /></svg>
                  </button>
                </div>
                <button type="button" class="pill-btn-dark-sm" data-goto="randomizerSection">
                  <svg class="ic ic-xs"><use href="#ic-sliders" /></svg>
                  <span>ตั้งสูตรเอง</span>
                </button>
              </div>
            </article>
          </div>

          <!-- Row 2: Quick Summary Accordion + Wide Comparison Chart -->
          <div class="bento-bottom-row">
            <article class="bento-card card-accordion">
              <details class="acc-item" open>
                <summary class="acc-summary">
                  <span class="label-ic"><svg class="ic"><use href="#ic-trend" /></svg> 5 อันดับออกบ่อยสุด</span>
                  <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
                </summary>
                <div class="acc-content" id="accHotList">กำลังโหลด...</div>
              </details>

              <details class="acc-item">
                <summary class="acc-summary">
                  <span class="label-ic"><svg class="ic"><use href="#ic-clock" /></svg> 5 อันดับหายไปนานสุด</span>
                  <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
                </summary>
                <div class="acc-content" id="accOverdueList">-</div>
              </details>

              <details class="acc-item">
                <summary class="acc-summary">
                  <span class="label-ic"><svg class="ic"><use href="#ic-low" /></svg> เลขออกน้อย / ไม่ออกเลย</span>
                  <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
                </summary>
                <div class="acc-content" id="accColdList">-</div>
              </details>

              <details class="acc-item">
                <summary class="acc-summary">
                  <span class="label-ic"><svg class="ic"><use href="#ic-info" /></svg> แหล่งข้อมูลและการซิงค์</span>
                  <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
                </summary>
                <div class="acc-content" id="accSyncInfo">-</div>
              </details>
            </article>

            <article class="bento-card card-wide-analytics">
              <div class="card-top-row">
                <div>
                  <h2 class="bento-title" id="wideChartTitle">เทียบความถี่ 5 ปี / 10 ปี / 20 ปี</h2>
                  <p class="muted-caption" id="wideChartSub">เลขที่ออกสม่ำเสมอครบทั้ง 3 ช่วงเวลา</p>
                </div>
                <div class="mini-pill-switch" id="wideChartSwitch">
                  <button type="button" class="mini-sw active" data-chart="compare">5–10–20 ปี</button>
                  <button type="button" class="mini-sw" data-chart="digit">เลขโดด 0–9</button>
                </div>
              </div>
              <div class="chart-box chart-box-wide">
                <canvas id="dashWideChart"></canvas>
              </div>
            </article>
          </div>
        </div>

        <!-- Right Column: Coverage + Signature Dark Leaderboard -->
        <aside class="bento-right-col">
          <article class="bento-card card-coverage">
            <div class="coverage-head">
              <h2 class="bento-title">ฐานข้อมูลย้อนหลัง</h2>
              <strong class="coverage-pct mono">20 ปี</strong>
            </div>
            <div class="coverage-bars">
              <div class="cov-seg cov-gold" style="flex: 25;"><span>5 ปี</span></div>
              <div class="cov-seg cov-dark" style="flex: 35;"><span>10 ปี</span></div>
              <div class="cov-seg cov-muted" style="flex: 40;"><span>20 ปี</span></div>
            </div>
            <p class="muted-caption" id="coverageDateRange">ดึงผลจริงจากสำนักงานสลากกินแบ่งรัฐบาล</p>
          </article>

          <article class="bento-card card-dark-board">
            <div class="dark-board-head">
              <div>
                <h3>เลขเด่นสม่ำเสมอ 20 ปี</h3>
                <p class="dark-sub">ติดอันดับบ่อยทั้งรอบ 5, 10 และ 20 ปี</p>
              </div>
              <strong class="dark-counter mono" id="darkBoardCount">6/6</strong>
            </div>
            <div class="dark-task-list" id="darkConsistentList">
              <div class="dark-empty">กำลังคำนวณสถิติจริง...</div>
            </div>
          </article>
        </aside>
      </div>
    </section>

    <!-- ==================== VIEW 2: เจาะงวดนี้ ==================== -->
    <section id="upcomingSection" class="view-section">
      <article class="bento-card upcoming-hero-card">
        <div class="upcoming-hero-left">
          <div class="upcoming-tags-row">
            <span class="price-pill-dark" id="upCountdownPill">-</span>
            <span class="soft-tag" id="upWeekdayPill">-</span>
            <span class="soft-tag" id="upSlotPill">-</span>
          </div>
          <h2 class="upcoming-hero-title" id="upTargetHeading">วิเคราะห์ก่อนออก งวดที่จะถึง</h2>
          <p class="muted-caption">เลือกงวดที่ต้องการดูสถิติย้อนหลังเฉพาะวันเดียวกัน เดือนเดียวกัน วันในสัปดาห์เดียวกัน และเลขตามหลังงวดก่อนหน้า</p>
          <div class="upcoming-date-picker-row">
            <div class="upcoming-quick-dates" id="upQuickDatePills"></div>
            <input type="date" id="upCustomDate" class="input input-compact" aria-label="เลือกวันที่งวด" />
          </div>
        </div>
        <div class="upcoming-hero-right">
          <button type="button" id="btnRandomFromUpcoming" class="btn-dark-lg">
            <svg class="ic"><use href="#ic-spark" /></svg>
            <span>สุ่มเลขจากสถิติงวดนี้</span>
          </button>
          <span class="muted-caption" id="upMetaCaption">อ้างอิงข้อมูลจริงย้อนหลัง</span>
        </div>
      </article>

      <div class="upcoming-bento-grid">
        <div class="upcoming-left-col">
          <div class="upcoming-dims-grid">
            <article class="bento-card dim-card">
              <div class="card-top-row">
                <div>
                  <h3 class="bento-title" id="dimSameDateTitle">งวดวันเดียวกันย้อนหลัง</h3>
                  <p class="muted-caption" id="dimSameDateSub">-</p>
                </div>
                <span class="soft-tag mono" id="dimSameDateCount">-</span>
              </div>
              <div class="dim-hot-digits" id="dimSameDateDigits"></div>
              <div class="dim-num-list" id="dimSameDateNums"></div>
            </article>

            <article class="bento-card dim-card">
              <div class="card-top-row">
                <div>
                  <h3 class="bento-title" id="dimSameMonthTitle">สถิติประจำเดือนนี้</h3>
                  <p class="muted-caption" id="dimSameMonthSub">-</p>
                </div>
                <span class="soft-tag mono" id="dimSameMonthCount">-</span>
              </div>
              <div class="dim-hot-digits" id="dimSameMonthDigits"></div>
              <div class="dim-num-list" id="dimSameMonthNums"></div>
            </article>

            <article class="bento-card dim-card">
              <div class="card-top-row">
                <div>
                  <h3 class="bento-title" id="dimWeekdayTitle">สถิติหวยออกวันเดียวกัน</h3>
                  <p class="muted-caption" id="dimWeekdaySub">-</p>
                </div>
                <span class="soft-tag mono" id="dimWeekdayCount">-</span>
              </div>
              <div class="dim-num-list" id="dimWeekdayNums"></div>
            </article>

            <article class="bento-card dim-card">
              <div class="card-top-row">
                <div>
                  <h3 class="bento-title" id="dimFollowupTitle">เลขตามหลังงวดล่าสุด</h3>
                  <p class="muted-caption" id="dimFollowupSub">-</p>
                </div>
                <span class="soft-tag mono" id="dimFollowupCount">-</span>
              </div>
              <div class="dim-num-list" id="dimFollowupNums"></div>
            </article>
          </div>

          <article class="bento-card">
            <div class="card-top-row">
              <div>
                <h3 class="bento-title" id="upSameDateTableTitle">ผลรางวัลย้อนหลังเฉพาะงวดนี้ทุกปี</h3>
                <p class="muted-caption">ข้อมูลจริงทุกปีที่ผ่านมาของงวดปฏิทินนี้</p>
              </div>
              <span class="soft-tag" id="upSameDateTableBadge">-</span>
            </div>

            <div class="table-wrap desktop-only-table">
              <table class="clean-table">
                <thead>
                  <tr>
                    <th>งวดวันที่</th>
                    <th>รางวัลที่ 1</th>
                    <th>2 บน</th>
                    <th>2 ล่าง</th>
                    <th>3 บน</th>
                    <th>หน้า 3 ตัว</th>
                    <th>ท้าย 3 ตัว</th>
                  </tr>
                </thead>
                <tbody id="upSameDateTableBody"></tbody>
              </table>
            </div>
            <div class="mobile-draw-cards" id="upSameDateMobileCards"></div>
          </article>
        </div>

        <aside class="upcoming-right-col">
          <article class="bento-card card-dark-board">
            <div class="dark-board-head">
              <div>
                <h3>ตัวเลือกเด่นงวดนี้</h3>
                <p class="dark-sub" id="upWatchlistSub">รวมสัญญาณจากทุกมิติก่อนออก</p>
              </div>
              <strong class="dark-counter mono" id="upWatchlistCount">Top 10</strong>
            </div>
            <div class="dark-task-list" id="upWatchlistBody">
              <div class="dark-empty">กำลังวิเคราะห์ตัวเลือกงวดที่จะถึง...</div>
            </div>
            <div class="dark-footnote">
              * ใช้ประกอบการวิเคราะห์จากสถิติจริงในอดีตเท่านั้น การออกรางวัลแต่ละงวดเป็นอิสระต่อกัน
            </div>
          </article>
        </aside>
      </div>
    </section>

    <!-- ==================== VIEW 3: สุ่มเลข ==================== -->
    <section id="randomizerSection" class="view-section">
      <div class="bento-card preset-bar-card">
        <div class="preset-bar-head">
          <h2 class="bento-title label-ic">
            <svg class="ic"><use href="#ic-spark" /></svg>
            <span>สุ่มด่วนด้วยสูตรยอดนิยม</span>
          </h2>
          <p class="muted-caption">แตะเลือกสูตรสำเร็จรูปเพื่อสุ่มทันที หรือปรับแต่งตัวกรองละเอียดด้านล่าง</p>
        </div>
        <div class="preset-chips" id="presetChips">
          <button type="button" class="preset-chip preset-chip-gold" data-preset="upcomingDraw">
            <svg class="ic ic-xs"><use href="#ic-calendar" /></svg> เจาะงวดที่จะถึง
          </button>
          <button type="button" class="preset-chip" data-preset="consistent20">
            <svg class="ic ic-xs"><use href="#ic-target" /></svg> เด่นสม่ำเสมอ 20 ปี
          </button>
          <button type="button" class="preset-chip" data-preset="hybridHotOverdue">
            <svg class="ic ic-xs"><use href="#ic-trend" /></svg> ออกบ่อย+หายไปนาน
          </button>
          <button type="button" class="preset-chip" data-preset="positionDigit">
            <svg class="ic ic-xs"><use href="#ic-layers" /></svg> เด่นตามหลัก+กลับเลข
          </button>
          <button type="button" class="preset-chip" data-preset="balancedPortfolio">
            <svg class="ic ic-xs"><use href="#ic-sliders" /></svg> คละสมดุลคู่–คี่
          </button>
          <button type="button" class="preset-chip" data-preset="pureFair">
            <svg class="ic ic-xs"><use href="#ic-shuffle" /></svg> สุ่มแท้ 100%
          </button>
        </div>
      </div>

      <div class="randomizer-grid">
        <div class="rand-output-col">
          <article class="bento-card">
            <div class="card-top-row">
              <div>
                <h2 class="bento-title">ชุดตัวเลขที่สุ่มได้</h2>
                <p class="muted-caption" id="randMetaSummary">แตะสูตรด่วนด้านบน หรือกด "สุ่มตัวเลข" เพื่อดูผล</p>
              </div>
              <div class="btn-group-inline">
                <button type="button" class="pill-btn-sm" id="btnCopyRandom" disabled>
                  <svg class="ic ic-xs"><use href="#ic-copy" /></svg>
                  <span>คัดลอก</span>
                </button>
                <button type="button" class="pill-btn-dark-sm" id="btnReroll">
                  <svg class="ic ic-xs"><use href="#ic-refresh" /></svg>
                  <span>สุ่มใหม่</span>
                </button>
              </div>
            </div>

            <div id="activeFilterChips" class="active-chips hidden"></div>
            <div id="randomErrorBox" class="inline-notice notice-err hidden"></div>

            <div id="randomBallsGrid" class="balls-grid">
              <div class="empty-placeholder">แตะปุ่มสูตรลัดด้านบน หรือกดปุ่ม "สุ่มตัวเลขตอนนี้" เพื่อเริ่มสุ่ม</div>
            </div>

            <div class="footnote-box">
              <strong>หมายเหตุ:</strong> การออกรางวัลแต่ละงวดเป็นอิสระต่อกัน สูตรสถิติและตัวกรองมีไว้เพื่อความสนุกและการวิเคราะห์ประกอบการตัดสินใจเท่านั้น
            </div>
          </article>

          <article id="rollHistoryCard" class="bento-card card-dark-board hidden">
            <div class="dark-board-head">
              <h3>ประวัติที่สุ่มล่าสุด</h3>
              <button type="button" id="btnClearRollHistory" class="dark-clear-btn">ล้างประวัติ</button>
            </div>
            <div id="rollHistoryList" class="roll-history-list"></div>
          </article>
        </div>

        <form id="randomizerForm" class="bento-card rand-form-card">
          <div class="card-top-row">
            <div>
              <h2 class="bento-title">ปรับสูตร &amp; ตัวกรองเอง</h2>
              <p class="muted-caption">กำหนดหลัก ช่วงปี เลขเด่น เลขดับ ได้ตามต้องการ</p>
            </div>
            <button type="button" id="btnResetFilters" class="pill-btn-sm">รีเซ็ต</button>
          </div>

          <div class="form-row-2">
            <div class="field">
              <label for="randDigits">จำนวนหลัก</label>
              <select id="randDigits" class="input">
                <option value="2">เลข 2 ตัว (00–99)</option>
                <option value="3">เลข 3 ตัว (000–999)</option>
              </select>
            </div>
            <div class="field">
              <label for="randPrizeType">อ้างอิงรางวัล</label>
              <select id="randPrizeType" class="input"></select>
            </div>
          </div>

          <div class="form-row-2">
            <div class="field">
              <label for="randYears">ฐานสถิติย้อนหลัง</label>
              <select id="randYears" class="input">
                <option value="5">ย้อนหลัง 5 ปี</option>
                <option value="10" selected>ย้อนหลัง 10 ปี</option>
                <option value="20">ย้อนหลัง 20 ปี</option>
              </select>
            </div>
            <div class="field">
              <label for="randCount">จำนวนชุดที่สุ่ม</label>
              <input id="randCount" class="input mono" type="number" min="1" max="30" value="6" />
            </div>
          </div>

          <details class="acc-filter" open>
            <summary class="acc-summary">
              <span class="label-ic"><svg class="ic"><use href="#ic-target" /></svg> สูตรสุ่ม: <strong id="selectedFormulaName">ออกบ่อยสุด</strong></span>
              <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
            </summary>
            <div class="acc-filter-body">
              <input type="hidden" id="randMode" value="hot_weighted" />
              <div class="formula-grid" id="formulaGrid">
                <button type="button" class="formula-card formula-card-span" data-mode="upcoming_draw_weighted" data-short="เจาะงวดที่จะถึง">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-calendar" /></svg> เจาะงวดที่จะถึง (15 วันก่อนออก)</span>
                  <span class="formula-desc">รวมสถิติงวดวันเดียวกัน + เดือนนี้ + วันในสัปดาห์ + เลขตามหลัง</span>
                </button>
                <button type="button" class="formula-card active" data-mode="hot_weighted" data-short="ออกบ่อยสุด">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-trend" /></svg> ออกบ่อยสุด</span>
                  <span class="formula-desc">เน้นเลขที่ออกถี่ที่สุด</span>
                </button>
                <button type="button" class="formula-card" data-mode="consistent_5_10_20" data-short="สม่ำเสมอ 20 ปี">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-target" /></svg> สม่ำเสมอ 20 ปี</span>
                  <span class="formula-desc">เด่นครบ 5, 10 และ 20 ปี</span>
                </button>
                <button type="button" class="formula-card" data-mode="hybrid_hot_overdue" data-short="บ่อย+หายไปนาน">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-spark" /></svg> บ่อย+หายไปนาน</span>
                  <span class="formula-desc">เคยออกบ่อยแต่เว้นช่วงแล้ว</span>
                </button>
                <button type="button" class="formula-card" data-mode="position_digit_weighted" data-short="เด่นตามหลัก">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-layers" /></svg> เด่นตามหลัก</span>
                  <span class="formula-desc">จับคู่เลขโดดฮิตแต่ละหลัก</span>
                </button>
                <button type="button" class="formula-card" data-mode="overdue_weighted" data-short="หายไปนานสุด">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-clock" /></svg> หายไปนานสุด</span>
                  <span class="formula-desc">เน้นเลขที่เว้นช่วงนานสุด</span>
                </button>
                <button type="button" class="formula-card" data-mode="cold_weighted" data-short="ออกน้อย/ไม่ออก">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-low" /></svg> ออกน้อย/ไม่ออก</span>
                  <span class="formula-desc">เน้นเลขที่ยังออกน้อย</span>
                </button>
                <button type="button" class="formula-card" data-mode="balanced_mix" data-short="คละสมดุล">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-sliders" /></svg> คละสมดุล</span>
                  <span class="formula-desc">ผสมฮิต + หายนาน + สุ่มแท้</span>
                </button>
                <button type="button" class="formula-card" data-mode="pure" data-short="สุ่มแท้ 100%">
                  <span class="formula-name label-ic"><svg class="ic ic-xs"><use href="#ic-shuffle" /></svg> สุ่มแท้ 100%</span>
                  <span class="formula-desc">โอกาสเท่ากันทุกหมายเลข</span>
                </button>
              </div>

              <div class="field" id="weightStrengthGroup">
                <label for="randStrength">น้ำหนักความเน้นสถิติ: <strong id="randStrengthVal">2.0x</strong></label>
                <input id="randStrength" class="range-slider" type="range" min="0.5" max="4.0" step="0.5" value="2.0" />
              </div>
            </div>
          </details>

          <details class="acc-filter">
            <summary class="acc-summary">
              <span class="label-ic"><svg class="ic"><use href="#ic-search" /></svg> เลขวิ่ง / เลขดับ / ล็อกหลัก</span>
              <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
            </summary>
            <div class="acc-filter-body">
              <div class="form-row-2">
                <div class="field">
                  <label for="randIncludeDigit">เลขวิ่ง / เลขเด่น</label>
                  <input id="randIncludeDigit" class="input mono" type="text" maxlength="5" placeholder="เช่น 7 หรือ 37" />
                </div>
                <div class="field">
                  <label for="randExcludeDigits">เลขดับ (ตัดทิ้งทุกหลัก)</label>
                  <input id="randExcludeDigits" class="input mono" type="text" maxlength="8" placeholder="เช่น 0, 4" />
                </div>
              </div>
              <div class="form-row-3">
                <div class="field">
                  <label for="randPrefix">ล็อกหน้า</label>
                  <input id="randPrefix" class="input mono" type="text" maxlength="1" placeholder="5" />
                </div>
                <div class="field">
                  <label for="randSuffix">ล็อกท้าย</label>
                  <input id="randSuffix" class="input mono" type="text" maxlength="1" placeholder="9" />
                </div>
                <div class="field">
                  <label for="randExcludeRecent">ตัดงวดล่าสุด</label>
                  <select id="randExcludeRecent" class="input">
                    <option value="0">ไม่ตัด</option>
                    <option value="1" selected>1 งวด</option>
                    <option value="3">3 งวด</option>
                    <option value="5">5 งวด</option>
                    <option value="10">10 งวด</option>
                  </select>
                </div>
              </div>
            </div>
          </details>

          <details class="acc-filter">
            <summary class="acc-summary">
              <span class="label-ic"><svg class="ic"><use href="#ic-sliders" /></svg> ตัวกรองละเอียด (ผลรวม / คู่–คี่ / เบิ้ล)</span>
              <svg class="ic acc-chevron"><use href="#ic-chevron" /></svg>
            </summary>
            <div class="acc-filter-body">
              <div class="form-row-2">
                <div class="field">
                  <label for="randParity">คู่ / คี่</label>
                  <select id="randParity" class="input">
                    <option value="any">ทั้งหมด</option>
                    <option value="mixed">ผสมคู่–คี่</option>
                    <option value="all_even">คู่ล้วน</option>
                    <option value="all_odd">คี่ล้วน</option>
                  </select>
                </div>
                <div class="field">
                  <label for="randHighLow">สูง (5–9) / ต่ำ (0–4)</label>
                  <select id="randHighLow" class="input">
                    <option value="any">ทั้งหมด</option>
                    <option value="mixed">ผสมสูง–ต่ำ</option>
                    <option value="all_high">สูงล้วน</option>
                    <option value="all_low">ต่ำล้วน</option>
                  </select>
                </div>
              </div>

              <div class="form-row-3">
                <div class="field">
                  <label for="randSumMin">ผลรวมต่ำสุด</label>
                  <input id="randSumMin" class="input mono" type="number" min="0" max="27" placeholder="0" />
                </div>
                <div class="field">
                  <label for="randSumMax">ผลรวมสูงสุด</label>
                  <input id="randSumMax" class="input mono" type="number" min="0" max="27" placeholder="18" />
                </div>
                <div class="field">
                  <label for="randMinHits">เคยออกอย่างน้อย</label>
                  <input id="randMinHits" class="input mono" type="number" min="0" max="50" placeholder="0 ครั้ง" />
                </div>
              </div>

              <div class="field">
                <label for="randExcludeNumbers">ตัดเลขที่ไม่เอา (คั่นด้วยคอมมา)</label>
                <input id="randExcludeNumbers" class="input mono" type="text" placeholder="เช่น 00, 13, 99" />
              </div>

              <div class="checkbox-grid">
                <label class="check-row"><input id="randExcludeDoubles" type="checkbox" /> <span>ตัดเลขเบิ้ล</span></label>
                <label class="check-row"><input id="randOnlyDoubles" type="checkbox" /> <span>เฉพาะเลขเบิ้ล</span></label>
                <label class="check-row"><input id="randExcludeSeq" type="checkbox" /> <span>ตัดเลขเรียง</span></label>
                <label class="check-row"><input id="randUniqueBatch" type="checkbox" checked /> <span>ไม่ซ้ำกันในชุด</span></label>
                <label class="check-row check-span-2"><input id="randIncludePermutations" type="checkbox" checked /> <span>แสดงเลขกลับ / โต๊ดอัตโนมัติ</span></label>
              </div>
            </div>
          </details>

          <button type="submit" class="btn-dark-lg" id="btnRunRandom">
            <svg class="ic"><use href="#ic-spark" /></svg>
            <span>สุ่มตัวเลขตอนนี้</span>
          </button>
        </form>
      </div>
    </section>

    <!-- ==================== VIEW 4: สถิติ & ผลย้อนหลัง ==================== -->
    <section id="statsSection" class="view-section">
      <div class="mode-switch-bar">
        <div class="mini-pill-switch large-switch scroll-switch" id="statsArchiveSwitch">
          <button type="button" class="mini-sw active" data-pane="paneRankings">
            <svg class="ic ic-xs"><use href="#ic-chart" /></svg> อันดับสถิติตัวเลข
          </button>
          <button type="button" class="mini-sw" data-pane="paneDrawDetail">
            <svg class="ic ic-xs"><use href="#ic-layers" /></svg> ผลแต่ละงวด (ครบทุกรางวัล)
          </button>
          <button type="button" class="mini-sw" data-pane="paneArchive">
            <svg class="ic ic-xs"><use href="#ic-calendar" /></svg> ค้นหาผลย้อนหลัง 20 ปี
          </button>
        </div>
      </div>

      <div id="paneRankings" class="sub-pane active">
        <div class="bento-card">
          <div class="card-top-row">
            <div class="mini-pill-switch scroll-switch" id="rankingSubTabs">
              <button type="button" class="mini-sw active" data-tab="hot">ออกบ่อยสุด</button>
              <button type="button" class="mini-sw" data-tab="overdue">หายไปนานสุด</button>
              <button type="button" class="mini-sw" data-tab="cold">ออกน้อย / ไม่ออก</button>
              <button type="button" class="mini-sw" data-tab="consistency">เทียบ 5/10/20 ปี</button>
            </div>
            <button type="button" id="btnSendToRandomizer" class="pill-btn-dark-sm">
              <span>ไปสุ่มด้วยตั้งค่านี้</span>
              <svg class="ic ic-xs"><use href="#ic-arrow-r" /></svg>
            </button>
          </div>

          <div class="stats-meta-row">
            <span class="soft-tag" id="statsMetaSummary">-</span>
            <span class="soft-tag" id="statsAvgTag">-</span>
            <span class="soft-tag" id="statsNeverTag">-</span>
          </div>

          <div class="table-wrap desktop-only-table">
            <table class="clean-table">
              <thead id="rankingTableHead"></thead>
              <tbody id="rankingTableBody"></tbody>
            </table>
          </div>
          <div class="mobile-rank-cards" id="rankingMobileCards"></div>
        </div>
      </div>

      <!-- Sub-pane B: External Full-Prize Per-Draw Results & Ticket Checker -->
      <div id="paneDrawDetail" class="sub-pane">
        <!-- Draw Selector & External Source Header -->
        <article class="bento-card draw-detail-header">
          <div class="card-top-row">
            <div>
              <h2 class="bento-title" id="extDrawTitle">ผลสลากกินแบ่งรัฐบาลครบทุกรางวัล</h2>
              <p class="muted-caption" id="extDrawSource">กำลังดึงข้อมูลจากแหล่งภายนอก...</p>
            </div>
            <div class="ext-links-row" id="extOfficialLinks"></div>
          </div>

          <div class="ext-controls-row">
            <div class="ext-nav-group">
              <button type="button" class="pill-btn-sm" id="btnExtPrevDraw" title="งวดก่อนหน้า">
                <svg class="ic ic-xs"><use href="#ic-arrow-l" /></svg>
                <span>งวดก่อน</span>
              </button>
              <select id="extDrawSelect" class="pill-select ext-date-select" aria-label="เลือกงวดรางวัล"></select>
              <button type="button" class="pill-btn-sm" id="btnExtNextDraw" title="งวดถัดไป">
                <span>งวดถัดไป</span>
                <svg class="ic ic-xs"><use href="#ic-arrow-r" /></svg>
              </button>
            </div>

            <form id="ticketCheckForm" class="ticket-check-form">
              <input id="ticketCheckInput" type="text" inputmode="numeric" maxlength="6" class="input input-compact mono" placeholder="กรอกเลขสลาก 6 หลัก..." />
              <button type="submit" class="pill-btn-dark-sm">
                <svg class="ic ic-xs"><use href="#ic-search" /></svg>
                <span>ตรวจรางวัล</span>
              </button>
            </form>
          </div>

          <div id="ticketCheckResult" class="ticket-result hidden"></div>
        </article>

        <!-- Full Prize Tiers Display -->
        <div id="extDrawBody" class="ext-prizes-stack">
          <div class="bento-card empty-placeholder">กำลังดึงผลรางวัลครบทุกรางวัลจากแหล่งภายนอก...</div>
        </div>
      </div>

      <div id="paneArchive" class="sub-pane">
        <div class="bento-card">
          <div class="card-top-row history-head">
            <div>
              <h2 class="bento-title">ตรวจผลสลากย้อนหลัง 20 ปี (ข้อมูลจริง)</h2>
              <p class="muted-caption">ค้นหาเลขที่ต้องการหรือเลือกดูตามปี พ.ศ.</p>
            </div>
            <div class="history-tools">
              <select id="historyYearFilter" class="input input-compact">
                <option value="">ทุกปี</option>
              </select>
              <input id="historySearch" class="input input-compact" type="search" placeholder="พิมพ์เลข หรือ วันที่..." />
              <button type="button" id="btnHistorySearch" class="pill-btn-dark-sm">
                <svg class="ic ic-xs"><use href="#ic-search" /></svg>
                <span>ค้นหา</span>
              </button>
            </div>
          </div>

          <div class="table-wrap desktop-only-table">
            <table class="clean-table">
              <thead>
                <tr>
                  <th>งวดวันที่</th>
                  <th>รางวัลที่ 1</th>
                  <th>2 บน</th>
                  <th>2 ล่าง</th>
                  <th>3 บน</th>
                  <th>หน้า 3 ตัว</th>
                  <th>ท้าย 3 ตัว</th>
                  <th>รายละเอียด</th>
                </tr>
              </thead>
              <tbody id="historyTableBody"></tbody>
            </table>
          </div>
          <div class="mobile-draw-cards" id="historyMobileCards"></div>

          <div class="pager-bar">
            <span id="historyPageInfo" class="muted-caption">-</span>
            <div class="btn-group-inline">
              <button type="button" id="btnPrevPage" class="pill-btn-sm">
                <svg class="ic ic-xs"><use href="#ic-arrow-l" /></svg>
                <span>ก่อนหน้า</span>
              </button>
              <button type="button" id="btnNextPage" class="pill-btn-sm">
                <span>ถัดไป</span>
                <svg class="ic ic-xs"><use href="#ic-arrow-r" /></svg>
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>

  <!-- Minimalist Mobile Floating Bottom Navigation Dock (< 768px) -->
  <nav class="mobile-bottom-nav" aria-label="เมนูมือถือ">
    <button type="button" class="mnav-btn active" data-section="dashboardSection">
      <svg class="ic ic-nav"><use href="#ic-home" /></svg>
      <span class="mnav-label">หน้าหลัก</span>
    </button>
    <button type="button" class="mnav-btn" data-section="upcomingSection">
      <svg class="ic ic-nav"><use href="#ic-calendar" /></svg>
      <span class="mnav-label">เจาะงวดนี้</span>
    </button>
    <button type="button" class="mnav-btn" data-section="randomizerSection">
      <svg class="ic ic-nav"><use href="#ic-spark" /></svg>
      <span class="mnav-label">สุ่มเลข</span>
    </button>
    <button type="button" class="mnav-btn" data-section="statsSection">
      <svg class="ic ic-nav"><use href="#ic-chart" /></svg>
      <span class="mnav-label">สถิติ/ผล</span>
    </button>
  </nav>
</body>
</html>
