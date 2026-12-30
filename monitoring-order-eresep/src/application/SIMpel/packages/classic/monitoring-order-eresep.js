(function() {
    if (typeof Ext !== "undefined" && Ext.util && Ext.util.CSS) {
        var oldStyle = Ext.get("monitoring-order-eresep-style");
        if (oldStyle) {
            try { oldStyle.destroy(); } catch (e) {}
        }
        Ext.util.CSS.createStyleSheet([
            ".moe-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; line-height: 16px; }",
            ".moe-badge--belum-diterima { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }",
            ".moe-badge--belum-final { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }",
            ".moe-badge--belum-diserahkan { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }",
            ".moe-badge--cito { background: #dc2626; color: #ffffff; font-size: 10px; padding: 1px 6px; border-radius: 8px; margin-left: 4px; }",
            ".moe-badge--pulang { background: #7c3aed; color: #ffffff; font-size: 10px; padding: 1px 6px; border-radius: 8px; margin-left: 4px; }",
            ".moe-summary-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }",
            ".moe-summary-chip--red { background: #fef2f2; color: #991b1b; border-color: #fecaca; }",
            ".moe-summary-chip--amber { background: #fffbeb; color: #92400e; border-color: #fde68a; }",
            ".moe-summary-chip--blue { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }",
            ".moe-hero { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); color: #fff; border-bottom: 1px solid rgba(255,255,255,0.12); }",
            ".moe-hero__left { display: flex; align-items: center; gap: 10px; }",
            ".moe-hero__icon { width: 32px; height: 32px; border-radius: 8px; background: rgba(255,255,255,0.12); display: inline-flex; align-items: center; justify-content: center; }",
            ".moe-hero__title { font-size: 15px; font-weight: 600; line-height: 1.3; }",
            ".moe-hero__sub { font-size: 12px; color: rgba(255,255,255,0.75); }",
            ".moe-svg-i { width: 15px; height: 15px; vertical-align: -2px; display: inline-block; }",
            ".moe-svg-btn { width: 15px; height: 15px; display: inline-block; flex-shrink: 0; }",
            ".moe-btn-inner { display: inline-flex; align-items: center; gap: 6px; line-height: 1; }",
            ".moe-workspace { --sg-bg: #f8fafc; --sg-surface: #ffffff; --sg-border: #e2e8f0; --sg-primary: #1d4ed8; --sg-text: #0f172a; --sg-muted: #64748b; background: var(--sg-bg) !important; font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif; }",
            ".moe-workspace .x-panel-header-default { background: var(--sg-surface) !important; border-bottom: 1px solid var(--sg-border) !important; padding: 10px 14px !important; }",
            ".moe-workspace .x-toolbar-default { background: var(--sg-surface) !important; border-bottom: 1px solid var(--sg-border) !important; padding: 8px 12px !important; }",
            ".moe-workspace .x-btn-default-toolbar-small, .moe-workspace .x-btn-default-small { height: 36px !important; background: #ffffff !important; border: 1px solid #cbd5e1 !important; border-radius: 9999px !important; padding: 0 16px !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; box-shadow: 0 1px 2px rgba(15,23,42,0.03) !important; transition: all 0.15s ease !important; }",
            ".moe-workspace .x-btn-default-toolbar-small:hover, .moe-workspace .x-btn-default-small:hover { background: #f8fafc !important; border-color: #94a3b8 !important; }",
            ".moe-workspace .x-btn-default-toolbar-small .x-btn-wrap, .moe-workspace .x-btn-default-toolbar-small .x-btn-button, .moe-workspace .x-btn-default-small .x-btn-wrap, .moe-workspace .x-btn-default-small .x-btn-button { display: inline-flex !important; align-items: center !important; justify-content: center !important; height: auto !important; width: auto !important; }",
            ".moe-workspace .x-btn-default-toolbar-small .x-btn-inner, .moe-workspace .x-btn-default-toolbar-small .x-btn-inner-default-toolbar-small, .moe-workspace .x-btn-default-small .x-btn-inner, .moe-workspace .x-btn-default-small .x-btn-inner-default-small { max-width: 100% !important; padding: 0 !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; color: #0f172a !important; font-weight: 600 !important; font-size: 12.5px !important; line-height: 1 !important; }",
            ".moe-workspace .x-btn-default-toolbar-small.moe-btn-primary .moe-svg-btn, .moe-workspace .x-btn-default-small.moe-btn-primary .moe-svg-btn { color: #0284c7 !important; }",
            ".moe-workspace .x-btn-default-toolbar-small.moe-btn-success .moe-svg-btn, .moe-workspace .x-btn-default-small.moe-btn-success .moe-svg-btn { color: #16a34a !important; }",
            ".moe-workspace .x-btn-default-toolbar-small.moe-btn-danger .moe-svg-btn, .moe-workspace .x-btn-default-small.moe-btn-danger .moe-svg-btn { color: #dc2626 !important; }",
            ".moe-workspace .x-btn-default-toolbar-small .moe-svg-btn, .moe-workspace .x-btn-default-small .moe-svg-btn { color: #475569; }",
            ".moe-workspace .x-form-trigger-wrap-default { border-radius: 10px !important; border: 1px solid #cbd5e1 !important; background: #ffffff !important; height: 36px !important; overflow: hidden !important; transition: border-color 0.15s ease, box-shadow 0.15s ease !important; }",
            ".moe-workspace .x-form-trigger-wrap-focus { border-color: #0284c7 !important; box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12) !important; }",
            ".moe-workspace .x-form-text-wrap-default { border: none !important; background: transparent !important; height: 34px !important; border-radius: 0 !important; box-shadow: none !important; }",
            ".moe-workspace .x-form-text-default { height: 34px !important; padding: 6px 10px !important; font-size: 12.5px !important; color: #0f172a !important; background: transparent !important; }",
            ".moe-workspace .x-form-trigger-default { height: 34px !important; line-height: 34px !important; background: transparent !important; border: none !important; color: #475569 !important; width: 28px !important; }",
            ".moe-workspace .x-form-item-label-default { color: #334155 !important; font-weight: 500 !important; font-size: 12.5px !important; }",
            ".moe-workspace .x-column-header { background: #f8fafc !important; border-bottom: 1px solid var(--sg-border) !important; color: #475569 !important; font-weight: 600 !important; font-size: 12px !important; }",
            ".moe-workspace .x-grid-item { background: var(--sg-surface) !important; }",
            ".moe-workspace .x-grid-item-alt { background: #fcfcfd !important; }",
            ".moe-workspace .x-grid-item-over { background: #f1f5f9 !important; }",
            ".moe-workspace .x-grid-item-selected { background: #eff6ff !important; }",
            ".moe-workspace .x-grid-cell-inner { padding: 8px 10px !important; font-size: 12.5px !important; color: var(--sg-text) !important; }"
        ].join("\n"), "monitoring-order-eresep-style");
    }
})();

Ext.define("monitoring.ordereresep.Sgkit", {
    singleton: true,
    svgMap: {
        "file": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3v4a1 1 0 0 0 1 1h4"/><path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2"/></g>',
        "checkc": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M9 12l2 2l4 -4"/></g>',
        "refresh": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4.05 11a8 8 0 1 1 .5 4m-.5 5v-5h5"/></g>',
        "warn": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0"/><path d="M12 16h.01"/></g>',
        "clock": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 15"/></g>',
        "search": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 10m-7 0a7 7 0 1 0 14 0a7 7 0 1 0 -14 0"/><path d="M21 21l-6 -6"/></g>',
        "undo": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14l-4 -4l4 -4"/><path d="M5 10h11a4 4 0 1 1 0 8h-1"/></g>',
        "download": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2 -2v-2"/><path d="M7 11l5 5l5 -5"/><path d="M12 4l0 12"/></g>',
        "x": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6l-12 12"/><path d="M6 6l12 12"/></g>',
        "ban": '<g fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 12m-9 0a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M5.7 5.7l12.6 12.6"/></g>'
    },
    btnHtml: function(ikonNama, teks) {
        return '<span class="moe-btn-inner">' + this.ikon(ikonNama, "moe-svg-btn") + '<span>' + Ext.String.htmlEncode(teks) + '</span></span>';
    },
    hasSgkit: function() {
        return !!(window.sg && sg.kit && sg.kit.HeroBar && sg.kit.ChipStatus && sg.kit.Aksi);
    },
    ikon: function(nama, cls) {
        if (window.sg && sg.kit && sg.kit.IkonKatalog && sg.kit.IkonKatalog.svg) {
            var s = sg.kit.IkonKatalog.svg(nama, cls || "sgk-i");
            if (s) return s;
        }
        var p = this.svgMap[nama] || this.svgMap["file"];
        return p ? '<svg class="' + (cls || "moe-svg-i") + '" viewBox="0 0 24 24" aria-hidden="true">' + p + "</svg>" : "";
    },
    badge: function(teks, level, ikonNama) {
        var iconHtml = ikonNama ? (this.ikon(ikonNama) + " ") : "";
        if (this.hasSgkit()) {
            var sgkMap = { ok: "final", warn: "belum", danger: "off", info: "info" };
            return '<span class="sgk-chipst sgk-chipst--' + (sgkMap[level] || "info") + '">' + iconHtml + Ext.String.htmlEncode(teks) + "</span>";
        }
        var fbMap = { ok: "moe-badge--belum-diserahkan", warn: "moe-badge--belum-final", danger: "moe-badge--belum-diterima", info: "moe-badge--belum-diserahkan" };
        return '<span class="moe-badge ' + (fbMap[level] || "moe-badge--belum-diserahkan") + '">' + iconHtml + Ext.String.htmlEncode(teks) + "</span>";
    }
});

Ext.define("monitoring.ordereresep.Model", {
    extend: "data.model.Model",
    serviceName: "monitoring/order-eresep",
    idProperty: "NOMOR",
    fields: [
        { name: "NOMOR", type: "string" },
        { name: "KUNJUNGAN_ASAL", type: "string" },
        { name: "NOPEN", type: "string" },
        { name: "NORM", type: "int" },
        { name: "NAMA_PASIEN", type: "string" },
        { name: "WAKTU_ORDER", type: "date", dateFormat: "Y-m-d H:i:s" },
        { name: "DOKTER_DPJP", type: "int" },
        { name: "DPJP_NAMA", type: "string" },
        { name: "PEMBERI_RESEP", type: "string" },
        { name: "RUANGAN_ASAL_ID", type: "string" },
        { name: "ASAL_ORDER", type: "string" },
        { name: "RUANGAN_TUJUAN_ID", type: "string" },
        { name: "TUJUAN_NAMA", type: "string" },
        { name: "PENJAMIN_NAMA", type: "string" },
        { name: "CITO", type: "int" },
        { name: "RESEP_PASIEN_PULANG", type: "int" },
        { name: "KETERANGAN", type: "string" },
        { name: "ALERGI_OBAT", type: "string" },
        { name: "ORDER_STATUS", type: "int" },
        { name: "KUNJUNGAN_FARMASI", type: "string" },
        { name: "KUNJUNGAN_FARMASI_STATUS", type: "int" },
        { name: "AGING_MENIT", type: "int" },
        { name: "STATUS_MONITORING", type: "string" }
    ]
});

Ext.define("monitoring.ordereresep.Store", {
    extend: "data.store.Store",
    model: "monitoring.ordereresep.Model",
    alias: "store.monitoring-ordereresep-store"
});

Ext.define("monitoring.ordereresep.WorkspaceController", {
    extend: "Ext.app.ViewController",
    alias: "controller.monitoring-ordereresep-workspace",

    init: function() {
        this.autoRefreshTask = null;
    },

    getFilterParams: function() {
        var refs = this.getReferences(),
            tglAwal = refs.tglAwal.getValue(),
            tglAkhir = refs.tglAkhir.getValue(),
            params = {
                STATUS_MONITORING: refs.statusMonitoring.getValue() || "all",
                limit: 25
            };

        if (tglAwal) {
            params.TANGGAL_AWAL = Ext.Date.format(tglAwal, "Y-m-d");
        }
        if (tglAkhir) {
            params.TANGGAL_AKHIR = Ext.Date.format(tglAkhir, "Y-m-d");
        }
        if (refs.ruanganAsal.getValue()) {
            params.RUANGAN_ASAL = refs.ruanganAsal.getValue();
        }
        if (refs.ruanganTujuan.getValue()) {
            params.RUANGAN_TUJUAN = refs.ruanganTujuan.getValue();
        }
        var q = Ext.String.trim(refs.searchField.getValue() || "");
        if (q !== "") {
            params.QUERY = q;
        }
        return params;
    },

    onFilterChange: function() {
        var grid = this.getReferences().grid,
            paging = grid.down("pagingtoolbar");
        grid.setParams(this.getFilterParams(), true);
        if (paging) {
            paging.moveFirst();
        } else {
            grid.load();
        }
    },

    onSearchSpecialKey: function(field, e) {
        if (e.getKey() === e.ENTER) {
            this.onFilterChange();
        }
    },

    onResetFilter: function() {
        var refs = this.getReferences(),
            now = new Date(),
            weekAgo = Ext.Date.add(now, Ext.Date.DAY, -7);
        refs.tglAwal.setValue(weekAgo);
        refs.tglAkhir.setValue(now);
        refs.statusMonitoring.setValue("all");
        refs.ruanganAsal.setValue(null);
        refs.ruanganTujuan.setValue(null);
        refs.searchField.setValue("");
        this.onFilterChange();
    },

    onManualRefresh: function() {
        var grid = this.getReferences().grid;
        if (!this.getViewModel().get("loading")) {
            grid.reload();
        }
    },

    onAutoRefreshChange: function(combo, rec) {
        this.stopAutoRefresh();
        var sec = rec ? parseInt(rec.get("ID"), 10) : 0;
        if (sec > 0) {
            this.startAutoRefresh(sec);
        }
    },

    startAutoRefresh: function(seconds) {
        var me = this;
        me.stopAutoRefresh();
        me.autoRefreshTask = Ext.TaskManager.start({
            run: function() {
                var view = me.getView(),
                    grid = me.getReferences().grid;
                if (view && !view.destroyed && grid && !me.getViewModel().get("loading")) {
                    grid.reload();
                }
            },
            interval: Math.max(15, seconds) * 1000
        });
    },

    stopAutoRefresh: function() {
        if (this.autoRefreshTask) {
            Ext.TaskManager.stop(this.autoRefreshTask);
            this.autoRefreshTask = null;
        }
    },

    onActivate: function() {
        var combo = this.getReferences().autoRefresh,
            val = combo ? parseInt(combo.getValue(), 10) : 0;
        if (val > 0) {
            this.startAutoRefresh(val);
        }
    },

    onDeactivate: function() {
        this.stopAutoRefresh();
    },

    getSelectedOrderNumbers: function() {
        var grid = this.getReferences().grid,
            sel = grid.getSelection() || [],
            items = [];
        Ext.Array.each(sel, function(rec) {
            items.push(rec.get("NOMOR"));
        });
        return items;
    },

    onFinalSelected: function() {
        var items = this.getSelectedOrderNumbers();
        if (items.length === 0) {
            Ext.Msg.alert("Informasi", "Pilih minimal satu order e-resep terlebih dahulu.");
            return;
        }
        this.confirmAndExecute("final", "selected", items, "");
    },

    onFinalAll: function() {
        var total = this.getReferences().grid.getStore().getTotalCount() || 0;
        if (total === 0) {
            Ext.Msg.alert("Informasi", "Tidak ada data order e-resep pada filter aktif.");
            return;
        }
        this.confirmAndExecute("final", "all", [], "");
    },

    onBatalSelected: function() {
        var items = this.getSelectedOrderNumbers();
        if (items.length === 0) {
            Ext.Msg.alert("Informasi", "Pilih minimal satu order e-resep terlebih dahulu.");
            return;
        }
        this.promptCancelReason("selected", items);
    },

    onBatalAll: function() {
        var total = this.getReferences().grid.getStore().getTotalCount() || 0;
        if (total === 0) {
            Ext.Msg.alert("Informasi", "Tidak ada data order e-resep pada filter aktif.");
            return;
        }
        this.promptCancelReason("all", []);
    },

    promptCancelReason: function(mode, items) {
        var me = this,
            targetText = mode === "selected"
                ? items.length + " order terpilih"
                : "SELURUH order sesuai filter aktif";

        Ext.Msg.prompt(
            "Konfirmasi Pembatalan Order E-Resep",
            "Anda akan membatalkan <b>" + targetText + "</b>.<br>Masukkan alasan pembatalan:",
            function(btn, text) {
                if (btn !== "ok") {
                    return;
                }
                var alasan = Ext.String.trim(text || "");
                if (!alasan) {
                    Ext.Msg.alert("Peringatan", "Alasan pembatalan wajib diisi.");
                    return;
                }
                me.executeBatch("batal", mode, items, alasan);
            },
            me,
            true
        );
    },

    confirmAndExecute: function(action, mode, items, alasan) {
        var me = this,
            total = me.getReferences().grid.getStore().getTotalCount() || 0,
            msg = mode === "selected"
                ? "Finalisasi <b>" + items.length + " order e-resep terpilih</b>?<br><small>Order berstatus Belum Diterima & Belum Final akan diproses menjadi Final.</small>"
                : "Finalisasi <b>SELURUH (" + total + ") order e-resep</b> sesuai filter aktif?<br><small>Order berstatus Belum Diterima & Belum Final akan diproses menjadi Final; order Belum Diserahkan akan dilewati.</small>";

        Ext.Msg.confirm("Konfirmasi Finalisasi Order E-Resep", msg, function(btn) {
            if (btn === "yes") {
                me.executeBatch(action, mode, items, alasan);
            }
        });
    },

    executeBatch: function(action, mode, items, alasan) {
        var me = this,
            view = me.getView(),
            grid = me.getReferences().grid,
            payload = {
                ACTION: action,
                MODE: mode,
                ITEMS: items,
                FILTERS: me.getFilterParams(),
                ALASAN: alasan
            };

        view.setLoading("Memproses " + (action === "final" ? "finalisasi" : "pembatalan") + " order e-resep...");
        Ext.Ajax.request({
            url: webservice.location + "monitoring/order-eresep",
            method: "POST",
            jsonData: payload,
            success: function(resp) {
                view.setLoading(false);
                var res = {};
                try {
                    res = Ext.JSON.decode(resp.responseText);
                } catch (e) {}

                var html = [
                    "<b>Ringkasan Proses (" + (action === "final" ? "Finalisasi" : "Pembatalan") + "):</b><br><br>",
                    "Total Target: <b>" + (res.total_target || 0) + "</b><br>",
                    "Berhasil: <b style='color:#15803d'>" + (res.berhasil || 0) + "</b><br>",
                    "Dilewati: <b style='color:#b45309'>" + (res.dilewati || 0) + "</b><br>",
                    "Gagal: <b style='color:#b91c1c'>" + (res.gagal || 0) + "</b>"
                ].join("");

                Ext.Msg.alert("Selesai", html);
                grid.reload();
            },
            failure: function(resp) {
                view.setLoading(false);
                var msg = "Terjadi kesalahan saat memproses permintaan.";
                try {
                    var err = Ext.JSON.decode(resp.responseText);
                    if (err && (err.detail || err.message)) {
                        msg = err.detail || err.message;
                    }
                } catch (e) {}
                Ext.Msg.alert("Gagal", msg);
            }
        });
    },

    onExportCsv: function() {
        var grid = this.getReferences().grid,
            store = grid.getStore(),
            records = store.getRange();

        if (!records || records.length === 0) {
            Ext.Msg.alert("Informasi", "Tidak ada data pada halaman saat ini untuk diexport.");
            return;
        }

        var headers = [
            "No Order", "No Pendaftaran", "No RM", "Nama Pasien",
            "Waktu Order", "DPJP Order", "Pemberi Resep",
            "Asal Order", "Tujuan Depo", "Penjamin", "Status", "Aging (Menit)"
        ];
        var lines = [headers.join(",")];
        var esc = function(v) {
            return '"' + String(v === null || v === undefined ? "" : v).replace(/"/g, '""') + '"';
        };

        Ext.Array.each(records, function(r) {
            var waktu = r.get("WAKTU_ORDER") ? Ext.Date.format(r.get("WAKTU_ORDER"), "Y-m-d H:i:s") : "";
            lines.push([
                esc(r.get("NOMOR")),
                esc(r.get("NOPEN")),
                esc(r.get("NORM")),
                esc(r.get("NAMA_PASIEN")),
                esc(waktu),
                esc(r.get("DPJP_NAMA")),
                esc(r.get("PEMBERI_RESEP")),
                esc(r.get("ASAL_ORDER")),
                esc(r.get("TUJUAN_NAMA")),
                esc(r.get("PENJAMIN_NAMA")),
                esc(r.get("STATUS_MONITORING")),
                esc(r.get("AGING_MENIT"))
            ].join(","));
        });

        var blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8;" }),
            url = URL.createObjectURL(blob),
            a = document.createElement("a");
        a.href = url;
        a.download = "monitoring-order-eresep-" + Ext.Date.format(new Date(), "Ymd-His") + ".csv";
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
});

Ext.define("monitoring.ordereresep.Grid", {
    extend: "com.Grid",
    xtype: "monitoring-ordereresep-grid",
    selModel: {
        selType: "checkboxmodel",
        mode: "MULTI",
        checkOnly: false
    },
    viewModel: {
        data: {
            listConfig: {
                paging: true
            }
        },
        stores: {
            store: {
                type: "monitoring-ordereresep-store",
                pageSize: 25
            }
        }
    },
    columns: [
        {
            text: "Status",
            dataIndex: "STATUS_MONITORING",
            width: 165,
            align: "center",
            renderer: function(v) {
                var map = {
                    BELUM_DITERIMA: ["Belum Diterima", "danger", "warn"],
                    BELUM_FINAL: ["Belum Final", "warn", "clock"],
                    BELUM_DISERAHKAN: ["Belum Diserahkan", "info", "checkc"]
                };
                var item = map[v];
                if (!item) {
                    return monitoring.ordereresep.Sgkit.badge(v || "-", "info", "file");
                }
                return monitoring.ordereresep.Sgkit.badge(item[0], item[1], item[2]);
            }
        },
        {
            text: "Waktu Order",
            dataIndex: "WAKTU_ORDER",
            width: 145,
            renderer: function(v) {
                return v ? Ext.Date.format(v, "d-m-Y H:i:s") : "-";
            }
        },
        {
            text: "Lama Tunggu",
            dataIndex: "AGING_MENIT",
            width: 110,
            align: "right",
            renderer: function(v) {
                var m = parseInt(v, 10);
                if (isNaN(m) || m < 0) return "-";
                var d = Math.floor(m / 1440),
                    h = Math.floor((m % 1440) / 60),
                    min = m % 60,
                    parts = [];
                if (d > 0) parts.push(d + "h");
                if (h > 0) parts.push(h + "j");
                parts.push(min + "m");
                return parts.join(" ");
            }
        },
        {
            text: "DPJP Order",
            dataIndex: "DPJP_NAMA",
            width: 210,
            renderer: function(v, meta, rec) {
                var nama = Ext.String.htmlEncode(v || "-"),
                    pemberi = rec.get("PEMBERI_RESEP");
                if (pemberi && pemberi !== v) {
                    return nama + '<br><small style="color:#64748b">Pemberi: ' + Ext.String.htmlEncode(pemberi) + "</small>";
                }
                return nama;
            }
        },
        {
            text: "Asal Order",
            dataIndex: "ASAL_ORDER",
            width: 185,
            renderer: function(v) {
                return Ext.String.htmlEncode(v || "-");
            }
        },
        {
            text: "Depo Tujuan",
            dataIndex: "TUJUAN_NAMA",
            width: 175,
            renderer: function(v) {
                return Ext.String.htmlEncode(v || "-");
            }
        },
        {
            text: "No. Order / NOPEN",
            dataIndex: "NOMOR",
            width: 220,
            renderer: function(v, meta, rec) {
                var html = "<b>" + Ext.String.htmlEncode(v || "-") + "</b>";
                html += '<br><small style="color:#64748b">NOPEN: ' + Ext.String.htmlEncode(rec.get("NOPEN") || "-") + "</small>";
                if (rec.get("CITO") == 1) {
                    html += '<span class="moe-badge--cito">CITO</span>';
                }
                if (rec.get("RESEP_PASIEN_PULANG") == 1) {
                    html += '<span class="moe-badge--pulang">PULANG</span>';
                }
                return html;
            }
        },
        {
            text: "Pasien",
            dataIndex: "NAMA_PASIEN",
            width: 210,
            renderer: function(v, meta, rec) {
                return "<b>" + Ext.String.htmlEncode(v || "-") + '</b><br><small style="color:#64748b">RM: ' + Ext.String.htmlEncode(rec.get("NORM") || "-") + "</small>";
            }
        },
        {
            text: "Penjamin",
            dataIndex: "PENJAMIN_NAMA",
            width: 140,
            renderer: function(v) {
                return Ext.String.htmlEncode(v || "-");
            }
        },
        {
            text: "Keterangan / Alergi",
            dataIndex: "KETERANGAN",
            flex: 1,
            minWidth: 180,
            renderer: function(v, meta, rec) {
                var parts = [];
                if (rec.get("ALERGI_OBAT")) {
                    parts.push('<span style="color:#b91c1c">Alergi: ' + Ext.String.htmlEncode(rec.get("ALERGI_OBAT")) + "</span>");
                }
                if (v) {
                    parts.push(Ext.String.htmlEncode(v));
                }
                return parts.length ? parts.join("<br>") : "-";
            }
        }
    ],
    doAfterLoad: function(me, records, successful, operation) {
        var ws = me.up("monitoring-ordereresep-workspace");
        if (!ws) return;
        var vm = ws.getViewModel();
        vm.set("loading", false);
        if (successful && operation && operation.getResponse) {
            var resp = operation.getResponse();
            if (resp && resp.responseJson && resp.responseJson.summary) {
                var s = resp.responseJson.summary;
                vm.set("cntBelumDiterima", s.BELUM_DITERIMA || 0);
                vm.set("cntBelumFinal", s.BELUM_FINAL || 0);
                vm.set("cntBelumDiserahkan", s.BELUM_DISERAHKAN || 0);
            }
            vm.set("lastUpdate", Ext.Date.format(new Date(), "d-m-Y H:i:s"));
        }
    },
    onBeforeLoad: function(me) {
        var ws = me.up("monitoring-ordereresep-workspace");
        if (ws) {
            ws.getViewModel().set("loading", true);
        }
    }
});

Ext.define("monitoring.ordereresep.Workspace", {
    extend: "com.Form",
    xtype: "monitoring-ordereresep-workspace",
    controller: "monitoring-ordereresep-workspace",
    cls: "moe-workspace",
    layout: { type: "vbox", align: "stretch" },
    bodyPadding: 0,
    viewModel: {
        data: {
            loading: false,
            cntBelumDiterima: 0,
            cntBelumFinal: 0,
            cntBelumDiserahkan: 0,
            lastUpdate: "-"
        }
    },
    listeners: {
        activate: "onActivate",
        deactivate: "onDeactivate"
    },
    initComponent: function() {
        var me = this;
        var headerItem = monitoring.ordereresep.Sgkit.hasSgkit() ? {
            xtype: "sgherobar",
            judul: "Monitoring Order E-Resep",
            sub: "Pantau order belum diterima, belum final, dan belum diserahkan (telaah akhir) serta aksi final/batal massal",
            ikon: "file",
            items: [
                { xtype: "sgchipstatus", teks: "Zero Core Plugin", jenis: "info", ikon: "checkc" },
                { xtype: "sgaksi", teks: "Muat Ulang", varian: "glass", ikon: "refresh", handler: function() {
                    me.getController().onManualRefresh();
                }}
            ]
        } : {
            xtype: "component",
            html: '<div class="moe-hero">' +
                  '  <div class="moe-hero__left">' +
                  '    <div class="moe-hero__icon">' + monitoring.ordereresep.Sgkit.ikon("file") + '</div>' +
                  '    <div>' +
                  '      <div class="moe-hero__title">Monitoring Order E-Resep</div>' +
                  '      <div class="moe-hero__sub">Pantau order belum diterima, belum final, dan belum diserahkan (telaah akhir)</div>' +
                  '    </div>' +
                  '  </div>' +
                  '</div>'
        };

        me.items = [
            headerItem,
            {
                xtype: "panel",
                bodyPadding: 8,
                margin: "6 6 6 6",
                layout: {
                    type: "vbox",
                    align: "stretch"
                },
                items: [
                {
                    xtype: "container",
                    layout: {
                        type: "hbox",
                        align: "middle"
                    },
                    margin: "0 0 8 0",
                    defaults: {
                        margin: "0 8 0 0"
                    },
                    items: [
                        {
                            xtype: "component",
                            bind: {
                                html: '<span class="moe-summary-chip moe-summary-chip--red">Belum Diterima: <b>{cntBelumDiterima}</b></span>'
                            }
                        },
                        {
                            xtype: "component",
                            bind: {
                                html: '<span class="moe-summary-chip moe-summary-chip--amber">Belum Final: <b>{cntBelumFinal}</b></span>'
                            }
                        },
                        {
                            xtype: "component",
                            bind: {
                                html: '<span class="moe-summary-chip moe-summary-chip--blue">Belum Diserahkan: <b>{cntBelumDiserahkan}</b></span>'
                            }
                        },
                        { xtype: "tbfill" },
                        {
                            xtype: "component",
                            bind: {
                                html: '<span style="color:#64748b;font-size:11px">Update terakhir: {lastUpdate}</span>'
                            }
                        }
                    ]
                },
                {
                    xtype: "container",
                    layout: {
                        type: "hbox",
                        align: "bottom"
                    },
                    defaults: {
                        margin: "0 6 0 0",
                        labelAlign: "top"
                    },
                    items: [
                        {
                            xtype: "datefield",
                            reference: "tglAwal",
                            fieldLabel: "Tgl Order Awal",
                            format: "d-m-Y",
                            width: 130,
                            value: Ext.Date.add(new Date(), Ext.Date.DAY, -7)
                        },
                        {
                            xtype: "datefield",
                            reference: "tglAkhir",
                            fieldLabel: "Tgl Order Akhir",
                            format: "d-m-Y",
                            width: 130,
                            value: new Date()
                        },
                        {
                            xtype: "combo",
                            reference: "statusMonitoring",
                            fieldLabel: "Status Order",
                            width: 165,
                            editable: false,
                            displayField: "DESKRIPSI",
                            valueField: "ID",
                            value: "all",
                            store: {
                                fields: ["ID", "DESKRIPSI"],
                                data: [
                                    { ID: "all", DESKRIPSI: "Semua (3 Status)" },
                                    { ID: "belum_diterima", DESKRIPSI: "Belum Diterima" },
                                    { ID: "belum_final", DESKRIPSI: "Belum Final" },
                                    { ID: "belum_diserahkan", DESKRIPSI: "Belum Diserahkan" }
                                ]
                            },
                            listeners: {
                                change: "onFilterChange"
                            }
                        },
                        {
                            xtype: "ruangan-combo",
                            reference: "ruanganAsal",
                            fieldLabel: "Asal Order",
                            width: 185,
                            params: { JENIS: 5, STATUS: 1 },
                            firstLoad: true,
                            emptyText: "Semua Ruangan"
                        },
                        {
                            xtype: "ruangan-combo",
                            reference: "ruanganTujuan",
                            fieldLabel: "Depo Farmasi",
                            width: 185,
                            params: { JENIS: 5, JENIS_KUNJUNGAN: 11, STATUS: 1 },
                            firstLoad: true,
                            emptyText: "Semua Depo"
                        },
                        {
                            xtype: "textfield",
                            reference: "searchField",
                            fieldLabel: "Cari (RM / Nama / No. Order / DPJP)",
                            flex: 1,
                            minWidth: 180,
                            emptyText: "Ketik kata kunci lalu tekan Enter...",
                            listeners: {
                                specialkey: "onSearchSpecialKey"
                            }
                        },
                        {
                            xtype: "button",
                            cls: "moe-btn-primary",
                            text: monitoring.ordereresep.Sgkit.btnHtml("search", "Tampilkan"),
                            handler: "onFilterChange"
                        },
                        {
                            xtype: "button",
                            text: monitoring.ordereresep.Sgkit.btnHtml("undo", "Reset"),
                            handler: "onResetFilter"
                        },
                        {
                            xtype: "combo",
                            reference: "autoRefresh",
                            fieldLabel: "Auto Refresh",
                            width: 115,
                            editable: false,
                            displayField: "DESKRIPSI",
                            valueField: "ID",
                            value: 0,
                            store: {
                                fields: ["ID", "DESKRIPSI"],
                                data: [
                                    { ID: 0, DESKRIPSI: "Tidak" },
                                    { ID: 30, DESKRIPSI: "30 Detik" },
                                    { ID: 60, DESKRIPSI: "60 Detik" }
                                ]
                            },
                            listeners: {
                                select: "onAutoRefreshChange"
                            }
                        }
                    ]
                }
            ]
        },
        {
            flex: 1,
            margin: "0 6 6 6",
            xtype: "monitoring-ordereresep-grid",
            reference: "grid",
            tbar: [
                {
                    xtype: "button",
                    text: monitoring.ordereresep.Sgkit.btnHtml("refresh", "Refresh"),
                    handler: "onManualRefresh"
                },
                "-",
                {
                    xtype: "button",
                    reference: "btnFinalSelected",
                    cls: "moe-btn-success",
                    text: monitoring.ordereresep.Sgkit.btnHtml("checkc", "Final Terpilih"),
                    handler: "onFinalSelected"
                },
                {
                    xtype: "button",
                    reference: "btnFinalAll",
                    cls: "moe-btn-success",
                    text: monitoring.ordereresep.Sgkit.btnHtml("checkc", "Final Semua"),
                    handler: "onFinalAll"
                },
                "-",
                {
                    xtype: "button",
                    reference: "btnBatalSelected",
                    cls: "moe-btn-danger",
                    text: monitoring.ordereresep.Sgkit.btnHtml("x", "Batal Terpilih"),
                    handler: "onBatalSelected"
                },
                {
                    xtype: "button",
                    reference: "btnBatalAll",
                    cls: "moe-btn-danger",
                    text: monitoring.ordereresep.Sgkit.btnHtml("ban", "Batal Semua"),
                    handler: "onBatalAll"
                },
                "->",
                {
                    xtype: "button",
                    reference: "btnExportCsv",
                    text: monitoring.ordereresep.Sgkit.btnHtml("download", "Export CSV"),
                    handler: "onExportCsv"
                }
            ]
        }
    ];
    me.callParent(arguments);
    },
    load: function() {
        var me = this,
            refs = me.getReferences(),
            ctrl = me.getController();

        // Terapkan hak akses tombol berdasarkan GPAM (90000101, 90000102, 90000103)
        if (me.app && typeof me.app.xpriv === "function") {
            var allowFinal = me.app.xpriv("90000101");
            var allowBatal = me.app.xpriv("90000102");
            var allowExport = me.app.xpriv("90000103");

            refs.btnFinalSelected.setHidden(!allowFinal);
            refs.btnFinalAll.setHidden(!allowFinal);
            refs.btnBatalSelected.setHidden(!allowBatal);
            refs.btnBatalAll.setHidden(!allowBatal);
            refs.btnExportCsv.setHidden(!allowExport);
        }

        ctrl.onFilterChange();
    },
    destroy: function() {
        var ctrl = this.getController();
        if (ctrl && ctrl.stopAutoRefresh) {
            ctrl.stopAutoRefresh();
        }
        this.callParent();
    }
});
