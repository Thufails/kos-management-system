<style>
  .bil {
    color: #26332A;
  }
  .bil header,
  .bil .toolbar,
  .bil .actions,
  .bil .kpis,
  .bil .pagenav {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
  }
  .bil header,
  .bil .pagenav {
    justify-content: space-between;
  }
  .bil h1 {
    font-size: clamp(1.55rem, 3vw, 2.2rem);
    margin: 0.2rem 0;
  }
  .bil h2 {
    font-size: 1.16rem;
  }
  .bil p {
    color: #68756B;
  }
  .bil .kpis {
    margin: 20px 0;
  }
  .bil .kpis > div,
  .bil .panel {
    background: white;
    border: 1px solid #DFE5DC;
    border-radius: 16px;
    padding: 18px;
  }
  .bil .kpis > div {
    flex: 1;
    min-width: 150px;
  }
  .bil .kpis small,
  .bil label {
    display: block;
    color: #536858;
    font-size: 0.875rem;
  }
  .bil .kpis strong {
    display: block;
    margin-top: 6px;
    font-size: 1.3rem;
  }
  .bil input,
  .bil select,
  .bil textarea {
    padding: 9px 10px;
    border: 1px solid #C8D1C6;
    border-radius: 8px;
    background: white;
    color: #26332A;
    font: inherit;
    max-width: 100%;
  }
  .bil label input,
  .bil label select,
  .bil label textarea {
    display: block;
    margin-top: 5px;
  }
  .bil .btn,
  .bil button {
    display: inline-block;
    width: auto;
    padding: 9px 14px;
    border: 1px solid #C8D1C6;
    border-radius: 8px;
    background: white;
    color: #46594B;
    font: inherit;
    cursor: pointer;
    text-decoration: none;
  }
  .bil .primary {
    background: #849B83;
    color: #26332A;
    border-color: #849B83;
  }
  .bil .toolbar {
    align-items: end;
    margin: 12px 0;
  }
  .bil .tablewrap {
    overflow: auto;
  }
  .bil table {
    border-collapse: collapse;
    width: 100%;
    font-size: 0.92rem;
    white-space: nowrap;
  }
  .bil th,
  .bil td {
    text-align: left;
    border-bottom: 1px solid #DFE5DC;
    padding: 12px 10px;
  }
  .bil th {
    font-size: 0.84rem;
    background: #F5F6F0;
    color: #536858;
  }
  .bil .pill {
    display: inline-block;
    background: #DFE8D9;
    color: #46594B;
    border-radius: 20px;
    padding: 3px 9px;
    font-size: 0.82rem;
  }
  .bil .warn {
    background: #EDF1E9;
    color: #46594B;
  }
  .bil .ok {
    background: #DFE8D9;
    color: #46594B;
  }
  .bil .empty {
    text-align: center;
    padding: 40px 14px;
    white-space: normal;
  }
  .bil .pagenav {
    margin-top: 16px;
  }
  .bil .panel {
    margin: 14px 0;
  }
  .bil summary {
    cursor: pointer;
    font-weight: 600;
  }
  .bil .error {
    color: #8A3D3D;
  }
  .bil .msg {
    padding: 10px 14px;
    background: #E8EDE3;
  }
  .bil .check {
    width: 18px;
    height: 18px;
    accent-color: #46594B;
  }
  .bil .money {
    font-variant-numeric: tabular-nums;
  }
  .bil .detailgrid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(250px, 100%), 1fr));
    gap: 12px;
  }
  .bil .detailgrid label {
    margin: 10px 0;
  }
  .bil a {
    color: #46594B;
  }
</style>
