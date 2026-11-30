<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <meta name="theme-color" content="#F5F6F0" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2" />
  <title>
    @yield ('title','Dashboard')
    · Kos Griya Adem
  </title>
  <style>
    :root {
      --text: #26332a;
      --dim: #68756b;
      --line: #dfe5dc;
      --paper: #ffffff;
      --bg: #f5f6f0;
      --brand: #849b83;
      --accent: #d98952;
      --olive: #46594b;
      --active: #dfe8d9;
      --side: 248px;
    }
    * {
      box-sizing: border-box;
    }
    body {
      margin: 0;
      font:
        16px/1.5 "Segoe UI",
        system-ui,
        sans-serif;
      color: var(--text);
      background: var(--bg);
    }
    a {
      color: inherit;
    }
    button,
    select,
    input,
    textarea {
      font: inherit;
    }
    button,
    a,
    input,
    select,
    textarea,
    summary {
      outline-offset: 3px;
    }
    button:focus-visible,
    a:focus-visible,
    summary:focus-visible {
      outline: 3px solid var(--accent);
    }
    button,
    select,
    summary {
      cursor: pointer;
    }
    .sidebar {
      position: fixed;
      top: 0;
      bottom: 0;
      left: 0;
      width: var(--side);
      background: var(--olive);
      color: #f5f6f0;
      padding: 26px 17px 17px;
      display: flex;
      flex-direction: column;
      overflow: auto;
      z-index: 30;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 11px;
      text-decoration: none;
      font-size: 21px;
      font-weight: 750;
      letter-spacing: -0.6px;
      margin: 0 8px 30px;
    }
    .brand b {
      color: #f3b27d;
    }
    .brand-mark {
      width: 40px;
      height: 40px;
      background: var(--accent);
      border-radius: 12px;
      display: grid;
      place-items: center;
      color: var(--olive);
    }
    .brand small {
      display: block;
      text-transform: uppercase;
      letter-spacing: 1.35px;
      color: #d8e0d7;
      font-size: 10px;
      line-height: 1.2;
      font-weight: 650;
    }
    .sidebar nav {
      flex: 1;
    }
    .navgroup {
      font-size: 12px;
      text-transform: uppercase;
      color: #d8e0d7;
      letter-spacing: 1.7px;
      font-weight: 650;
      margin: 23px 12px 8px;
    }
    .navlink {
      display: flex;
      align-items: center;
      gap: 13px;
      padding: 10px 13px;
      margin: 2px 0;
      border-radius: 9px;
      color: #edf1eb;
      text-decoration: none;
      font-size: 15px;
      font-weight: 500;
    }
    .navlink:hover {
      background: #536858;
      color: white;
    }
    .navlink.active {
      background: var(--active);
      color: #344538;
      font-weight: 650;
    }
    .ui-icon {
      width: 20px;
      height: 20px;
      display: inline-block;
      flex-shrink: 0;
      fill: none;
      stroke: currentColor;
      stroke-width: 1.65;
      stroke-linecap: round;
      stroke-linejoin: round;
    }
    .sidefoot {
      border-top: 1px solid #718276;
      padding-top: 13px;
      margin-top: 25px;
    }
    .sidefoot form {
      margin: 0;
    }
    .sidefoot button {
      width: 100%;
      border: 0;
      background: transparent;
      text-align: left;
    }
    .bodywrap {
      margin-left: var(--side);
      min-height: 100vh;
    }
    .topbar {
      height: 73px;
      background: #fff;
      border-bottom: 1px solid var(--line);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      padding: 0 clamp(20px, 3vw, 50px);
    }
    .crumb,
    .person,
    .top-start {
      display: flex;
      gap: 10px;
      align-items: center;
    }
    .crumb {
      color: var(--dim);
      font-size: 14px;
    }
    .crumb strong {
      color: var(--text);
      font-weight: 650;
    }
    .person {
      text-decoration: none;
      font-size: 14px;
    }
    .person strong,
    .person small {
      display: block;
    }
    .person small {
      color: var(--dim);
      font-size: 12px;
    }
    .avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--active);
      color: var(--olive);
      display: grid;
      place-items: center;
      font-weight: bold;
    }
    .menu-toggle {
      display: none;
      background: white;
      border: 1px solid var(--line);
      border-radius: 8px;
      padding: 7px;
      color: var(--text);
    }
    .overlay {
      display: none;
    }
    .content {
      max-width: 1680px;
      margin: auto;
      padding: clamp(22px, 3vw, 46px);
    }
    h1,
    h2,
    h3,
    p {
      margin: 0;
    }
    h1 {
      font-size: clamp(30px, 3.3vw, 49px);
      line-height: 1.08;
      letter-spacing: -1.8px;
      font-weight: 660;
    }
    h2 {
      font-size: 21px;
      letter-spacing: -0.65px;
      line-height: 1.25;
    }
    h3 {
      font-size: 17px;
      letter-spacing: -0.35px;
    }
    .muted {
      color: var(--dim);
    }
    .card,
    .panel {
      background: white;
      border: 1px solid var(--line);
      border-radius: 16px;
      padding: 22px;
    }
    .btn,
    button:not(.menu-toggle):not(.navlink):not(.bare) {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      border: 1px solid var(--accent);
      background: var(--accent);
      color: #24352a;
      border-radius: 9px;
      padding: 9px 15px;
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
    }
    .btn.secondary,
    button.secondary:not(.bare) {
      border-color: var(--line);
      background: white;
      color: var(--text);
    }
    input:not([type="checkbox"]):not([type="radio"]),
    select,
    textarea {
      max-width: 100%;
      border: 1px solid #c8d1c6;
      border-radius: 8px;
      padding: 9px 11px;
      background: white;
      color: var(--text);
    }
    form label {
      font-weight: 550;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: 14px;
    }
    th,
    td {
      padding: 11px 12px;
      border-bottom: 1px solid var(--line);
      vertical-align: top;
    }
    th {
      font-weight: 650;
      color: #46594b;
      background: #eef1e9;
    }
    .table-wrap {
      overflow-x: auto;
    }
    .notice {
      background: #e5ede1;
      color: #354b39;
      border: 1px solid #cbd8c8;
      border-radius: 10px;
      padding: 12px 16px;
      margin-bottom: 18px;
    }
    .notice.error {
      background: #fff1e9;
      color: #873d28;
      border-color: #f4cfbe;
    }
    .notice ul {
      margin: 0;
      padding-left: 20px;
    }
    .badge {
      font-size: 13px;
      font-weight: 600;
      border-radius: 20px;
      padding: 3px 10px;
      background: var(--active);
      color: #46594b;
      display: inline-block;
    }
    @media (max-width: 950px) {
      :root {
        --side: 216px;
      }
      .sidebar {
        padding-left: 12px;
        padding-right: 12px;
      }
      .content {
        padding: 22px;
      }
      .navlink {
        font-size: 14px;
      }
    }
    @media (max-width: 760px) {
      .sidebar {
        width: 260px;
        transform: translateX(-100%);
        transition: transform 0.18s;
      }
      .bodywrap {
        margin-left: 0;
      }
      .menu-toggle {
        display: inline-flex;
      }
      .topbar {
        height: 62px;
        padding: 0 16px;
      }
      .content {
        padding: 21px 15px;
      }
      .crumb {
        font-size: 13px;
      }
      .person .identity {
        display: none;
      }
      body.menu-open .sidebar {
        transform: none;
      }
      body.menu-open .overlay {
        display: block;
        position: fixed;
        inset: 0;
        background: #18231c70;
        z-index: 29;
      }
    }
    @media print {
      .sidebar,
      .topbar,
      .overlay,
      .no-print {
        display: none !important;
      }
      .bodywrap {
        margin: 0;
      }
      .content {
        padding: 0;
      }
    }

    .entry {
      display: flex;
      flex-wrap: wrap;
      align-items: end;
      gap: 16px;
      background: white;
      padding: 22px;
      border: 1px solid var(--line);
      border-radius: 12px;
      margin: 16px 0;
    }
    .entry label {
      display: grid;
      gap: 6px;
      color: #46594b;
      font-size: 0.88rem;
      min-width: min(100%, 160px);
      flex: 1;
    }
    .entry input,
    .entry select {
      max-width: 100%;
      min-width: 0;
      border: 1px solid #c8d1c6;
      border-radius: 7px;
      padding: 9px;
      background: #fff;
      color: var(--text);
    }
    .entry button,
    .action {
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #c8d1c6;
      border-radius: 7px;
      background: #fff;
      padding: 8px 14px;
      text-decoration: none;
      font-weight: 600;
      color: var(--olive);
    }
    .entry button {
      background: var(--accent);
      color: #24352a;
      border-color: var(--accent);
    }
    .pages {
      display: flex;
      align-items: center;
      gap: 18px;
      justify-content: flex-end;
      margin: 16px 0;
      font-size: 0.9rem;
    }
    .content > h1 {
      margin-bottom: 18px;
    }
    .content > h2 {
      margin: 24px 0 10px;
    }
    .table-wrap {
      background: #fff;
      border-radius: 12px;
      border: 1px solid #ddd;
    }
    .content details {
      margin: 12px 0;
    }
    .content summary {
      cursor: pointer;
      font-weight: 600;
    }
  </style>
  @stack ('styles')
</head>
<body>
  @php
$navRows = [
  ['Operasional',[['/','Dashboard','dashboard'],['/kamar','Data Kamar','room'],['/penghuni','Data Penghuni','people'],['/pembayaran','Pembayaran','wallet'],['/tagihan','Tagihan & Tunggakan','receipt'],['/laporan','Laporan & Ekspor','chart']]],
  ['Administrasi',[['/aktivitas','Log Aktivitas','activity'],['/pengguna','Manajemen Pengguna','account'],['/pengaturan','Pengaturan','settings']]]
];
$account = auth()->user();
$isAdmin = in_array(strtolower(str_replace([' ','-'],'_', (string)($account?->role ?? ''))), ['super_admin','superadmin','admin'], true);
$canManageSettings = $isAdmin || $account?->role === 'Pengelola';
$paths = [
 'dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
 'room'=>'M4 21h16 M7 21V4l10-1v18 M13.5 12v1',
 'people'=>'M3 20v-2a5 5 0 0 1 10 0v2 M13 5a4 4 0 0 1 0 8 M16 15a5 5 0 0 1 5 5 M11 8a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0z',
 'wallet'=>'M3 7h16a2 2 0 0 1 2 2v10H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h13v3 M21 11h-6v4h6',
 'receipt'=>'M6 3h12v18l-3-2-3 2-3-2-3 2z M9 8h6 M9 12h5',
 'chart'=>'M3 20h18 M5 16v-5 M10 16V7 M15 16v-3 M20 16V4',
 'activity'=>'M3 12h4l3-7 4 14 3-7h4',
 'account'=>'M4 21v-2a6 6 0 0 1 12 0v2 M14 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0z M18 8h4 M20 6v4',
 'settings'=>'M3 7h6 M13 7h8 M3 17h10 M17 17h4 M13 7a2 2 0 1 1-4 0 2 2 0 0 1 4 0z M17 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0z',
 'logout'=>'M10 4H4v16h6 M9 12h12 M17 8l4 4-4 4',
 'brand'=>'M2 19V9l7-5v15 M9 10l6-5 7 5v9h-7v-5h-4v5H2',
];
@endphp
  <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="position:absolute;width:0;height:0;overflow:hidden">
    <defs>
      @foreach ($paths as $key=>$path)
        <symbol id="ico-{{ $key }}" viewBox="0 0 24 24"><path d="{{ $path }}" /></symbol>
      @endforeach
    </defs>
  </svg>
  <aside class="sidebar" id="nav">
    <a class="brand" href="/"
      ><span class="brand-mark"
        ><svg class="ui-icon" style="width:28px;height:28px"><use href="#ico-brand" /></svg></span
      ><span>Kos <b>Griya Adem</b><small>Pengelolaan Kos</small></span></a
    >
    <nav aria-label="Navigasi utama">
      @foreach ($navRows as [$group,$items]) @if ($group !== 'Administrasi' || $canManageSettings)
        <div class="navgroup">{{ $group }}</div>
        @foreach ($items as [$url,$title,$icon])
          @continue ($group === 'Administrasi' && !$isAdmin && $url !== '/pengaturan')
          @continue ($url === "/laporan" && $account?->role === "Viewer")
          <a
            class="navlink {{ (request()->is($url==='/'?'/':trim($url,'/').'*') || ($url==='/' && request()->is('dashboard'))) ? 'active':'' }}"
            href="{{ $url }}"
            ><svg class="ui-icon"><use href="#ico-{{ $icon }}" /></svg
            >{{ $title }}</a
          >
        @endforeach
      @endif @endforeach
    </nav>
    @if ($account)
      <div class="sidefoot">
        <form method="post" action="/logout">
          @csrf
          <button class="navlink" type="submit">
            <svg class="ui-icon"><use href="#ico-logout" /></svg>Keluar
          </button>
        </form>
      </div>
    @endif
  </aside>
  <div class="overlay" aria-hidden="true" onclick="toggleKosMenu(false)"></div>
  <div class="bodywrap">
    <header class="topbar">
      <div class="top-start">
        <button
          class="menu-toggle"
          aria-label="Buka menu"
          aria-expanded="false"
          aria-controls="nav"
          onclick="
            toggleKosMenu(!document.body.classList.contains('menu-open'))
          "
        >
          <svg class="ui-icon" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18" /></svg>
        </button>
        <div class="crumb">
          Ruang kerja <span>/</span>
          <strong>@yield ('title','Dashboard')</strong>
        </div>
      </div>
      @if ($account)
        <a href="/profil" class="person"
          ><span
            class="avatar"
            >{{ mb_strtoupper(mb_substr($account->name,0,1)) }}</span
          ><span class="identity"
            ><strong>{{ $account->name }}</strong
            ><small
              >{{ ucwords(str_replace('_',' ',$account->role)) }}</small
            ></span
          ></a
        >
      @endif
    </header>
    <main class="content">
      @if (session('success') || session('status'))
        <div class="notice" role="status">
          {{ session('success') ?: session('status') }}
        </div>
      @endif
      @if (session('error'))
        <div class="notice error" role="alert">{{ session('error') }}</div>
      @endif
      @if ($errors->any())
        <div class="notice error" role="alert">
          <ul>
            @foreach ($errors->all() as $message)
              <li>{{ $message }}</li>
            @endforeach
          </ul>
        </div>
      @endif
      @yield ('content')
    </main>
  </div>
  <script>
    function toggleKosMenu(open) {
      document.body.classList.toggle("menu-open", open);
      document
        .querySelector(".menu-toggle")
        .setAttribute("aria-expanded", String(open));
    }
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") toggleKosMenu(false);
    });
  </script>
  @stack ('scripts')
</body>
</html>
