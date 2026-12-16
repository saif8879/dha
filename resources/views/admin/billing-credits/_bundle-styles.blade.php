{{-- Shared look for the Monthly Bundle billing pages. --}}
<style>
    .bundle-card{border:1px solid var(--dn-border,#e2e8f0);border-radius:16px;background:var(--dn-surface,#fff);box-shadow:0 1px 2px rgb(15 23 42 / 4%)}
    .bundle-card .card-header{background:transparent;border-bottom:1px solid var(--dn-border,#e2e8f0);font-weight:700;padding:14px 18px}
    .bundle-hero{display:flex;gap:20px;align-items:center;padding:20px}
    .bundle-hero img{width:120px;height:auto;mix-blend-mode:multiply;flex:none}
    [data-bs-theme="dark"] .bundle-hero img,[data-bs-theme="dark"] .bundle-pack img{mix-blend-mode:normal;background:#fff;border-radius:12px;padding:6px}
    .bundle-name{font-size:1.6rem;font-weight:800;letter-spacing:-.02em;margin:0;color:var(--dn-text-main,#0f172a)}
    .bundle-hi{color:var(--dn-primary,#1e56f0);font-weight:700;margin-left:8px;font-size:1rem}
    .bundle-tagline{color:var(--dn-muted,#64748b);margin:2px 0 0}
    .bundle-meter{height:10px;border-radius:99px;background:var(--dn-primary-light,#e8eeff);overflow:hidden}
    .bundle-meter>span{display:block;height:100%;border-radius:99px;background:var(--dn-primary,#1e56f0)}
    .bundle-meter.is-warn>span{background:#f59e0b}.bundle-meter.is-over>span{background:#dc2626}
    .bundle-stat{padding:16px 18px}
    .bundle-stat .label{font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:var(--dn-muted,#64748b)}
    .bundle-stat .value{font-size:1.45rem;font-weight:800;color:var(--dn-text-main,#0f172a);margin-top:4px}
    .bundle-stat .hint{font-size:12.5px;color:var(--dn-muted,#64748b)}
    .bundle-pack{height:100%;display:flex;flex-direction:column;padding:46px 20px 20px;position:relative}
    .bundle-pack.is-featured,.bundle-card.is-featured{border:2px solid var(--dn-primary,#1e56f0)}
    .bundle-pack img{width:100%;max-width:190px;height:110px;object-fit:contain;mix-blend-mode:multiply;margin:0 auto 8px;display:block}
    .bundle-pack .price{font-size:1.9rem;font-weight:800;color:var(--dn-primary,#1e56f0);line-height:1.1}
    .bundle-pack ul{list-style:none;padding:0;margin:14px 0;font-size:14px}
    .bundle-pack li{display:flex;justify-content:space-between;gap:8px;padding:5px 0;border-bottom:1px dashed var(--dn-border,#e2e8f0)}
    .bundle-pack li span:last-child{font-weight:700;text-align:right}
    .bundle-badge{position:absolute;top:14px;right:14px;font-size:11px;font-weight:700;border-radius:99px;padding:4px 10px;background:var(--dn-primary,#1e56f0);color:#fff}
    .bundle-badge.is-current{background:#16a34a}
    .bundle-toggle .btn{min-width:90px}
    /* Outline button for the billing pages (the panel theme has only the filled navy button). */
    .btn-outline-navy{color:var(--dn-primary,#1e56f0);border:1px solid var(--dn-primary,#1e56f0);background:transparent}
    .btn-outline-navy:hover,.btn-outline-navy:focus-visible,.btn-check:checked+.btn-outline-navy{color:#fff;background:var(--dn-primary,#1e56f0);border-color:var(--dn-primary,#1e56f0)}
    .bundle-note{font-size:12.5px;color:var(--dn-muted,#64748b)}
    .bundle-addons input{max-width:90px}
</style>
