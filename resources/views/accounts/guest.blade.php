<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2" />
  <title>
    @yield ('title')
    · Kos Griya Adem
  </title>
  <style>
    * {
      box-sizing: border-box;
    }
    body {
      margin: 0;
      color: #26332a;
      background: #f5f6f0;
      font:
        16px/1.5 system-ui,
        sans-serif;
    }
    .shell {
      min-height: 100vh;
      display: grid;
      grid-template-columns: minmax(270px, 38%) 1fr;
    }
    .identity {
      position: relative;
      overflow: hidden;
      background: #46594b;
      color: #fff;
      padding: clamp(25px, 5vw, 82px);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .brand {
      font-size: 29px;
      font-weight: 700;
      letter-spacing: -1.9px;
    }
    .brand b {
      color: #f3b27d;
    }
    .identity h1 {
      margin: 0;
      align-self: center;
      text-align: center;
      color: #fff;
      font-size: clamp(25px, 3vw, 36px);
      line-height: 1.15;
    }
    .identity small {
      font-size: 15px;
      color: #e7ece4;
      letter-spacing: 0;
    }
    .art {
      width: 100%;
      max-width: 430px;
      align-self: center;
    }
    .main {
      align-self: center;
      width: min(480px, 100%);
      padding: 32px;
      justify-self: center;
    }
    .main h1 {
      font-size: clamp(28px, 4vw, 40px);
      margin: 0 0 18px;
      line-height: 1.1;
    }
    .entry {
      display: grid !important;
      padding: 0 !important;
      background: transparent !important;
      border: none !important;
    }
    .entry button {
      margin-top: 8px;
      background: #d98952;
      border-color: #d98952;
      color: #26332a;
    }
    .links {
      display: flex;
      flex-wrap: wrap;
      gap: 15px;
    }
    .links a {
      color: #46594b;
    }
    .notice {
      padding: 12px;
      background: #e8ede3;
      border-radius: 6px;
    }
    .main a {
      color: #46594b;
    }

    .entry {
      display: flex;
      flex-wrap: wrap;
      align-items: end;
      gap: 16px;
      background: white;
      padding: 22px;
      border: 1px solid #dfdfd8;
      border-radius: 12px;
      margin: 16px 0;
    }
    .entry label {
      display: grid;
      gap: 6px;
      color: #4c5048;
      font-size: 0.88rem;
      min-width: min(100%, 160px);
      flex: 1;
    }
    .entry input,
    .entry select {
      max-width: 100%;
      min-width: 0;
      border: 1px solid #c8ccc1;
      border-radius: 7px;
      padding: 9px;
      background: #fff;
      color: #272d25;
    }
    .entry button,
    .action {
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #cbd1c4;
      border-radius: 7px;
      background: #fff;
      padding: 8px 14px;
      text-decoration: none;
      font-weight: 600;
      color: #365036;
    }
    .entry button {
      background: #d98952;
      color: #26332a;
      border-color: #d98952;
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
    @media (max-width: 680px) {
      .shell {
        display: block;
      }
      .identity {
        padding: 15px 25px;
      }
      .art,
      .identity > small {
        display: none;
      }
      .main {
        margin: 8vh auto;
      }
      .identity .brand {
        font-size: 25px;
      }
    }
  </style>
</head>
<body>
  <div class="shell">
    <aside class="identity">
      <div class="brand">Kos <b>Griya Adem</b></div>
      <h1>Masuk ke ruang kelola</h1>
      <svg aria-hidden="true" class="art" viewBox="0 0 320 280" fill="none" stroke="#DFE8D9" stroke-width="2">
        <path d="M18 220L160 138l143 82-142 82z" transform="translate(0,-30)" fill="#849b83" />
        <path d="M38 164l112-65 112 64v49l-111 64-113-65z" fill="#46594b" />
        <path d="M38 164l112-65 112 64-111 64z" fill="#e7e4c8" />
        <path d="M51 154V98l98-57 98 56v57l-96 55z" fill="#607664" />
        <path d="M51 98l98-57 98 56-96 56z" fill="#dfe8d9" />
        <path d="M52 98l98-69 98 68-97-42z" fill="#849B83" stroke="#DFE8D9" />
        <path d="M151 153v54m-80-96v25l16 9v-26z m34 20v24l16 9v-25z m56 0v23l15-9v-23z m32-19v23l16-9v-24z M65 181v20l14 8v-20z m38 22v20l14 8v-20z m72 13v24l18-11v-24z m41-23v24l17-10v-24z" fill="#344538" />
      </svg>
    </aside>
    <main class="main">
      @if (session('status') || session('success'))
        <p class="notice" role="status">{{ session('status') ?? session('success') }}</p>
      @endif
      @if ($errors->any())
        <p class="notice" role="alert">{{ $errors->first() }}</p>
      @endif
      @yield ('content')
    </main>
  </div>
</body>
</html>
