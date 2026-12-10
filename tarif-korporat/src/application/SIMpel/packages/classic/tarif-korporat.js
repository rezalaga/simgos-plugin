(function() {
    if (typeof Ext !== "undefined" && Ext.util && Ext.util.CSS) {
        var oldStyle = Ext.get("tarif-korporat-style");
        if (oldStyle) {
            try { oldStyle.destroy(); } catch (e) {}
        }
        Ext.util.CSS.createStyleSheet([
            ".tk-badge { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 11px; font-weight: 600; }",
            ".tk-badge--ok { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }",
            ".tk-badge--warn { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }",
            ".tk-badge--danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }",
            ".tk-badge--info { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }"
        ].join("\n"), "tarif-korporat-style");
    }
})();

Ext.define("tarif.korporat.Helper", {
    singleton: true,
    apiBase: function() {
        return (window.webservice && webservice.location) ? webservice.location : "/webservice/";
    },
    request: function(opts) {
        var me = this;
        Ext.Ajax.request({
            url: me.apiBase() + opts.path,
            method: opts.method || "GET",
            params: opts.params || null,
            jsonData: opts.jsonData || null,
            headers: { "Accept": "application/json" },
            success: function(resp) {
                var json = {};
                try { json = Ext.decode(resp.responseText || "{}"); } catch (e) {}
                if (opts.success) opts.success(json);
            },
            failure: function(resp) {
                var msg = "Terjadi kesalahan pada server";
                try {
                    var j = Ext.decode(resp.responseText || "{}");
                    if (j.detail || j.message) msg = j.detail || j.message;
                } catch (e) {}
                Ext.Msg.alert("Peringatan", msg);
                if (opts.failure) opts.failure(msg);
            }
        });
    },
    formatRp: function(v) {
        return "Rp " + Ext.util.Format.number(Number(v || 0), "0,000");
    },
    exportCsv: function(filename, columns, rows) {
        var lines = [];
        lines.push(columns.map(function(c) { return '"' + String(c.text).replace(/"/g, '""') + '"'; }).join(","));
        Ext.Array.each(rows, function(r) {
            var vals = columns.map(function(c) {
                var val = r[c.dataIndex] !== undefined && r[c.dataIndex] !== null ? r[c.dataIndex] : "";
                return '"' + String(val).replace(/"/g, '""') + '"';
            });
            lines.push(vals.join(","));
        });
        var blob = new Blob(["\ufeff" + lines.join("\n")], { type: "text/csv;charset=utf-8;" });
        var link = document.createElement("a");
        link.href = URL.createObjectURL(blob);
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
});

Ext.define("tarif.korporat.Workspace", {
    extend: "com.Form",
    xtype: "tarif-korporat-workspace",
    layout: "fit",
    initComponent: function() {
        var me = this;
        me.items = [{
            xtype: "tabpanel",
            itemId: "mainTabs",
            activeTab: (me.config && me.config.activeTab) ? me.config.activeTab : 0,
            items: [
                me.buildMasterTab(),
                me.buildTindakanTab(),
                me.buildInvoiceTab(),
                me.buildLaporanTab()
            ]
        }];
        me.callParent(arguments);
        me.on("afterrender", function() {
            me.reloadAllMaster();
            me.reloadInvoices();
            me.reloadKandidat();
        });
    },

    buildMasterTab: function() {
        var me = this;
        me.grupStore = Ext.create("Ext.data.Store", { fields: ["ID", "KODE", "NAMA", "PEMBULATAN", "BIAYA_ADMIN_PERSEN", "BIAYA_MATERAI_MIN_TOTAL", "BIAYA_MATERAI_NOMINAL", "JML_PKS", "JML_TINDAKAN", "STATUS"] });
        me.pksStore = Ext.create("Ext.data.Store", { fields: ["ID", "GRUP_TARIF_ID", "GRUP_NAMA", "PENJAMIN", "PENJAMIN_NAMA", "NOMOR_PKS", "TANGGAL_MULAI", "TANGGAL_SELESAI", "SISA_HARI", "JATUH_TEMPO_HARI"] });
        me.aturanStore = Ext.create("Ext.data.Store", { fields: ["ID", "GRUP_NAMA", "KATEGORI", "TIPE_NILAI", "NILAI", "BEBAN_KOMPONEN", "KETERANGAN"] });
        me.penjaminStore = Ext.create("Ext.data.Store", { fields: ["ID", "DESKRIPSI"] });

        return {
            title: "Master Grup Tarif & PKS",
            layout: { type: "vbox", align: "stretch" },
            items: [{
                xtype: "grid",
                flex: 1,
                title: "Daftar Grup Tarif Perusahaan",
                store: me.grupStore,
                tbar: [
                    { text: "Tambah Grup Tarif", iconCls: "x-fa fa-plus", handler: function() { me.openGrupForm(); } },
                    { text: "Refresh", iconCls: "x-fa fa-sync", handler: function() { me.reloadAllMaster(); } }
                ],
                columns: [
                    { text: "Kode", dataIndex: "KODE", width: 110 },
                    { text: "Nama Grup Tarif", dataIndex: "NAMA", flex: 1 },
                    { text: "Pembulatan", dataIndex: "PEMBULATAN", width: 100 },
                    { text: "Admin (%)", dataIndex: "BIAYA_ADMIN_PERSEN", width: 90, align: "right" },
                    { text: "PKS Aktif", dataIndex: "JML_PKS", width: 90, align: "center" },
                    { text: "Tindakan", dataIndex: "JML_TINDAKAN", width: 90, align: "center" }
                ]
            }, {
                xtype: "tabpanel",
                flex: 1,
                items: [{
                    title: "Mapping Penjamin & Kontrak PKS",
                    xtype: "grid",
                    store: me.pksStore,
                    tbar: [{ text: "Tambah Kontrak PKS", iconCls: "x-fa fa-file-contract", handler: function() { me.openPksForm(); } }],
                    columns: [
                        { text: "Grup Tarif", dataIndex: "GRUP_NAMA", flex: 1 },
                        { text: "Penjamin / Perusahaan", dataIndex: "PENJAMIN_NAMA", flex: 1 },
                        { text: "No. PKS", dataIndex: "NOMOR_PKS", width: 160 },
                        { text: "Mulai", dataIndex: "TANGGAL_MULAI", width: 100 },
                        { text: "Selesai", dataIndex: "TANGGAL_SELESAI", width: 100 },
                        { text: "Sisa Hari", dataIndex: "SISA_HARI", width: 90, renderer: function(v) {
                            var cls = v < 0 ? "tk-badge--danger" : (v <= 30 ? "tk-badge--warn" : "tk-badge--ok");
                            return '<span class="tk-badge ' + cls + '">' + v + ' hr</span>';
                        }},
                        { text: "Tempo (Hr)", dataIndex: "JATUH_TEMPO_HARI", width: 90, align: "center" }
                    ]
                }, {
                    title: "Aturan Diskon, Margin & Plafon Kategori",
                    xtype: "grid",
                    store: me.aturanStore,
                    tbar: [{ text: "Tambah Aturan Kategori", iconCls: "x-fa fa-percentage", handler: function() { me.openAturanForm(); } }],
                    columns: [
                        { text: "Grup Tarif", dataIndex: "GRUP_NAMA", flex: 1 },
                        { text: "Kategori", dataIndex: "KATEGORI", width: 120 },
                        { text: "Tipe", dataIndex: "TIPE_NILAI", width: 150 },
                        { text: "Nilai", dataIndex: "NILAI", width: 100, align: "right" },
                        { text: "Beban Komponen", dataIndex: "BEBAN_KOMPONEN", width: 130 },
                        { text: "Keterangan", dataIndex: "KETERANGAN", flex: 1 }
                    ]
                }]
            }]
        };
    },

    buildTindakanTab: function() {
        var me = this;
        me.tindakanMapStore = Ext.create("Ext.data.Store", { fields: ["ID", "GRUP_NAMA", "TINDAKAN_NAMA", "KELAS", "TIPE_TARIF", "TARIF_UMUM", "TARIF_TETAP", "PERSENTASE", "DIKECUALIKAN", "BEBAN_KOMPONEN", "APPROVAL_STATUS"] });
        return {
            title: "Master Tindakan & Approval",
            xtype: "grid",
            store: me.tindakanMapStore,
            tbar: [
                { text: "Mapping Tindakan Khusus", iconCls: "x-fa fa-plus", handler: function() { me.openTindakanForm(); } },
                { text: "Approve Terpilih", iconCls: "x-fa fa-check", handler: function() { me.approveTindakan(this.up("grid"), "approve"); } },
                { text: "Reject Terpilih", iconCls: "x-fa fa-times", handler: function() { me.approveTindakan(this.up("grid"), "reject"); } },
                "->",
                { text: "Refresh", iconCls: "x-fa fa-sync", handler: function() { me.reloadTindakan(); } }
            ],
            columns: [
                { text: "Grup Tarif", dataIndex: "GRUP_NAMA", width: 180 },
                { text: "Tindakan", dataIndex: "TINDAKAN_NAMA", flex: 1 },
                { text: "Tipe", dataIndex: "TIPE_TARIF", width: 130 },
                { text: "Tarif RS", dataIndex: "TARIF_UMUM", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                { text: "Tarif Khusus", dataIndex: "TARIF_TETAP", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                { text: "Persen (%)", dataIndex: "PERSENTASE", width: 90, align: "right" },
                { text: "Beban", dataIndex: "BEBAN_KOMPONEN", width: 110 },
                { text: "Approval", dataIndex: "APPROVAL_STATUS", width: 110, renderer: function(v) {
                    var cls = v === "APPROVED" ? "tk-badge--ok" : (v === "PENDING" ? "tk-badge--warn" : "tk-badge--danger");
                    return '<span class="tk-badge ' + cls + '">' + v + '</span>';
                }}
            ]
        };
    },

    buildInvoiceTab: function() {
        var me = this;
        me.kandidatStore = Ext.create("Ext.data.Store", { fields: ["TAGIHAN", "NOPEN", "NORM", "NAMA_PASIEN", "PENJAMIN", "PENJAMIN_NAMA", "GRUP_TARIF_ID", "GRUP_NAMA", "TARIF_RS", "STATUS_VERIFIKASI", "NOMOR_GL", "PLAFON_MAKSIMAL", "PERSENTASE_TANGGUNGAN"] });
        me.invoiceStore = Ext.create("Ext.data.Store", { fields: ["ID", "NOMOR_INVOICE", "PENJAMIN_NAMA", "GRUP_NAMA", "TANGGAL_INVOICE", "TANGGAL_JATUH_TEMPO", "TOTAL_TARIF_RS", "TOTAL_DISKON", "TOTAL_MARGIN", "TOTAL_EKSES_PASIEN", "TOTAL_TAGIHAN_PERUSAHAAN", "TOTAL_TERBAYAR", "SISA_PIUTANG", "STATUS"] });

        return {
            title: "Invoice, Berkas GL & Pelunasan",
            layout: { type: "vbox", align: "stretch" },
            items: [{
                xtype: "grid",
                itemId: "gridKandidat",
                title: "Tagihan Pasien Perusahaan Belum Di-Invoice (Non-BPJS & Non-Umum)",
                flex: 1,
                selModel: { selType: "checkboxmodel", mode: "MULTI" },
                store: me.kandidatStore,
                tbar: [
                    { text: "Verifikasi Berkas / GL", iconCls: "x-fa fa-clipboard-check", handler: function() { me.openBerkasGlForm(this.up("grid")); } },
                    { text: "Generate Batch Invoice", iconCls: "x-fa fa-file-invoice-dollar", handler: function() { me.generateBatchInvoice(this.up("grid")); } },
                    "->",
                    { text: "Refresh", iconCls: "x-fa fa-sync", handler: function() { me.reloadKandidat(); } }
                ],
                columns: [
                    { text: "No. Tagihan", dataIndex: "TAGIHAN", width: 110 },
                    { text: "Nopen", dataIndex: "NOPEN", width: 110 },
                    { text: "Pasien", dataIndex: "NAMA_PASIEN", flex: 1 },
                    { text: "Penjamin", dataIndex: "PENJAMIN_NAMA", width: 160 },
                    { text: "Grup Tarif", dataIndex: "GRUP_NAMA", width: 150 },
                    { text: "Tarif RS", dataIndex: "TARIF_RS", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "No. GL", dataIndex: "NOMOR_GL", width: 120 },
                    { text: "Berkas", dataIndex: "STATUS_VERIFIKASI", width: 120, renderer: function(v) {
                        var cls = v === "LENGKAP" ? "tk-badge--ok" : "tk-badge--warn";
                        return '<span class="tk-badge ' + cls + '">' + v + '</span>';
                    }}
                ]
            }, {
                xtype: "grid",
                itemId: "gridInvoice",
                title: "Daftar Invoice & Piutang Perusahaan",
                flex: 1,
                store: me.invoiceStore,
                tbar: [
                    { text: "Terbitkan", iconCls: "x-fa fa-paper-plane", handler: function() { me.changeInvoiceStatus(this.up("grid"), "terbit"); } },
                    { text: "Catat Pelunasan", iconCls: "x-fa fa-money-bill-wave", handler: function() { me.openPelunasanForm(this.up("grid")); } },
                    { text: "Nota Kredit", iconCls: "x-fa fa-minus-circle", handler: function() { me.openNotaKreditForm(this.up("grid")); } },
                    { text: "Dispute", iconCls: "x-fa fa-exclamation-triangle", handler: function() { me.changeInvoiceStatus(this.up("grid"), "dispute"); } },
                    { text: "Cetak Invoice", iconCls: "x-fa fa-print", handler: function() { me.printInvoice(this.up("grid")); } },
                    "->",
                    { text: "Refresh", iconCls: "x-fa fa-sync", handler: function() { me.reloadInvoices(); } }
                ],
                columns: [
                    { text: "No. Invoice", dataIndex: "NOMOR_INVOICE", width: 170 },
                    { text: "Penjamin", dataIndex: "PENJAMIN_NAMA", flex: 1 },
                    { text: "Tgl Invoice", dataIndex: "TANGGAL_INVOICE", width: 100 },
                    { text: "Jatuh Tempo", dataIndex: "TANGGAL_JATUH_TEMPO", width: 100 },
                    { text: "Tagihan Perusahaan", dataIndex: "TOTAL_TAGIHAN_PERUSAHAAN", width: 140, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Ekses Pasien", dataIndex: "TOTAL_EKSES_PASIEN", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Sisa Piutang", dataIndex: "SISA_PIUTANG", width: 130, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Status", dataIndex: "STATUS", width: 100, renderer: function(v) {
                        var cls = v === "LUNAS" ? "tk-badge--ok" : (v === "TERBIT" || v === "SEBAGIAN" ? "tk-badge--info" : (v === "DISPUTE" || v === "BATAL" ? "tk-badge--danger" : "tk-badge--warn"));
                        return '<span class="tk-badge ' + cls + '">' + v + '</span>';
                    }}
                ]
            }]
        };
    },

    buildLaporanTab: function() {
        var me = this;
        me.agingStore = Ext.create("Ext.data.Store", { fields: ["PENJAMIN_NAMA", "BELUM_JATUH_TEMPO", "AGING_1_30", "AGING_31_60", "AGING_61_90", "AGING_GT_90", "TOTAL_PIUTANG"] });
        me.selisihStore = Ext.create("Ext.data.Store", { fields: ["NOMOR_INVOICE", "TANGGAL_INVOICE", "PENJAMIN_NAMA", "GRUP_NAMA", "TOTAL_TARIF_RS", "TOTAL_DISKON", "TOTAL_MARGIN", "TOTAL_EKSES_PASIEN", "TOTAL_TAGIHAN_PERUSAHAAN", "SELISIH_NETTO"] });

        return {
            title: "Laporan & Export",
            xtype: "tabpanel",
            items: [{
                title: "Aging Piutang Perusahaan",
                xtype: "grid",
                store: me.agingStore,
                tbar: [
                    { text: "Muat Data", iconCls: "x-fa fa-sync", handler: function() { me.reloadLaporan(); } },
                    { text: "Export CSV", iconCls: "x-fa fa-file-csv", handler: function() {
                        var cols = [
                            { text: "Penjamin", dataIndex: "PENJAMIN_NAMA" },
                            { text: "Belum Jatuh Tempo", dataIndex: "BELUM_JATUH_TEMPO" },
                            { text: "1-30 Hari", dataIndex: "AGING_1_30" },
                            { text: "31-60 Hari", dataIndex: "AGING_31_60" },
                            { text: "61-90 Hari", dataIndex: "AGING_61_90" },
                            { text: "> 90 Hari", dataIndex: "AGING_GT_90" },
                            { text: "Total Piutang", dataIndex: "TOTAL_PIUTANG" }
                        ];
                        tarif.korporat.Helper.exportCsv("aging_piutang_korporat.csv", cols, me.agingStore.getRange().map(function(r) { return r.data; }));
                    }}
                ],
                columns: [
                    { text: "Penjamin / Perusahaan", dataIndex: "PENJAMIN_NAMA", flex: 1 },
                    { text: "Belum Jatuh Tempo", dataIndex: "BELUM_JATUH_TEMPO", width: 140, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "1-30 Hr", dataIndex: "AGING_1_30", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "31-60 Hr", dataIndex: "AGING_31_60", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "61-90 Hr", dataIndex: "AGING_61_90", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "> 90 Hr", dataIndex: "AGING_GT_90", width: 120, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Total Piutang", dataIndex: "TOTAL_PIUTANG", width: 140, align: "right", renderer: tarif.korporat.Helper.formatRp }
                ]
            }, {
                title: "Analisa Selisih Tarif RS vs Korporat",
                xtype: "grid",
                store: me.selisihStore,
                tbar: [
                    { text: "Muat Data", iconCls: "x-fa fa-sync", handler: function() { me.reloadLaporan(); } },
                    { text: "Export CSV", iconCls: "x-fa fa-file-csv", handler: function() {
                        var cols = [
                            { text: "No Invoice", dataIndex: "NOMOR_INVOICE" },
                            { text: "Tanggal", dataIndex: "TANGGAL_INVOICE" },
                            { text: "Penjamin", dataIndex: "PENJAMIN_NAMA" },
                            { text: "Tarif RS", dataIndex: "TOTAL_TARIF_RS" },
                            { text: "Diskon", dataIndex: "TOTAL_DISKON" },
                            { text: "Margin", dataIndex: "TOTAL_MARGIN" },
                            { text: "Tagihan Perusahaan", dataIndex: "TOTAL_TAGIHAN_PERUSAHAAN" },
                            { text: "Selisih Netto", dataIndex: "SELISIH_NETTO" }
                        ];
                        tarif.korporat.Helper.exportCsv("analisa_selisih_tarif.csv", cols, me.selisihStore.getRange().map(function(r) { return r.data; }));
                    }}
                ],
                columns: [
                    { text: "No. Invoice", dataIndex: "NOMOR_INVOICE", width: 170 },
                    { text: "Penjamin", dataIndex: "PENJAMIN_NAMA", flex: 1 },
                    { text: "Tarif RS", dataIndex: "TOTAL_TARIF_RS", width: 125, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Diskon", dataIndex: "TOTAL_DISKON", width: 115, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Margin", dataIndex: "TOTAL_MARGIN", width: 115, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Tagihan Perusahaan", dataIndex: "TOTAL_TAGIHAN_PERUSAHAAN", width: 140, align: "right", renderer: tarif.korporat.Helper.formatRp },
                    { text: "Selisih Netto", dataIndex: "SELISIH_NETTO", width: 130, align: "right", renderer: tarif.korporat.Helper.formatRp }
                ]
            }]
        };
    },

    reloadAllMaster: function() {
        var me = this;
        tarif.korporat.Helper.request({ path: "tarif-korporat/grup-tarif?TYPE=grup", success: function(j) { me.grupStore.loadData(j.data || []); } });
        tarif.korporat.Helper.request({ path: "tarif-korporat/grup-tarif?TYPE=pks", success: function(j) { me.pksStore.loadData(j.data || []); } });
        tarif.korporat.Helper.request({ path: "tarif-korporat/grup-tarif?TYPE=aturan", success: function(j) { me.aturanStore.loadData(j.data || []); } });
        tarif.korporat.Helper.request({ path: "tarif-korporat/grup-tarif?TYPE=penjamin", success: function(j) { me.penjaminStore.loadData(j.data || []); } });
        me.reloadTindakan();
    },

    reloadTindakan: function() {
        var me = this;
        tarif.korporat.Helper.request({ path: "tarif-korporat/tindakan", success: function(j) { me.tindakanMapStore.loadData(j.data || []); } });
    },

    reloadKandidat: function() {
        var me = this;
        tarif.korporat.Helper.request({ path: "tarif-korporat/invoice?TYPE=kandidat", success: function(j) { me.kandidatStore.loadData(j.data || []); } });
    },

    reloadInvoices: function() {
        var me = this;
        tarif.korporat.Helper.request({ path: "tarif-korporat/invoice?TYPE=invoice", success: function(j) { me.invoiceStore.loadData(j.data || []); } });
    },

    reloadLaporan: function() {
        var me = this;
        tarif.korporat.Helper.request({ path: "tarif-korporat/invoice?TYPE=laporan_aging", success: function(j) { me.agingStore.loadData(j.data || []); } });
        tarif.korporat.Helper.request({ path: "tarif-korporat/invoice?TYPE=laporan_selisih", success: function(j) { me.selisihStore.loadData(j.data || []); } });
    },

    openGrupForm: function() {
        var me = this;
        var win = Ext.create("Ext.window.Window", {
            title: "Tambah Grup Tarif Perusahaan",
            width: 440,
            modal: true,
            layout: "fit",
            items: [{
                xtype: "form",
                bodyPadding: 15,
                defaults: { anchor: "100%", labelWidth: 140 },
                items: [
                    { xtype: "textfield", name: "KODE", fieldLabel: "Kode Grup", allowBlank: false },
                    { xtype: "textfield", name: "NAMA", fieldLabel: "Nama Grup", allowBlank: false },
                    { xtype: "combobox", name: "PEMBULATAN", fieldLabel: "Pembulatan", store: ["NONE", "ITEM", "TOTAL"], value: "NONE", editable: false },
                    { xtype: "numberfield", name: "BIAYA_ADMIN_PERSEN", fieldLabel: "Biaya Admin (%)", value: 0, minValue: 0 },
                    { xtype: "numberfield", name: "BIAYA_MATERAI_MIN_TOTAL", fieldLabel: "Min. Total Materai", value: 5000000 },
                    { xtype: "numberfield", name: "BIAYA_MATERAI_NOMINAL", fieldLabel: "Nominal Materai", value: 10000 }
                ],
                buttons: [{
                    text: "Simpan",
                    handler: function() {
                        var form = this.up("form").getForm();
                        if (!form.isValid()) return;
                        var vals = form.getValues();
                        vals.TYPE = "grup";
                        tarif.korporat.Helper.request({
                            path: "tarif-korporat/grup-tarif",
                            method: "POST",
                            jsonData: vals,
                            success: function() { win.close(); me.reloadAllMaster(); }
                        });
                    }
                }]
            }]
        });
        win.show();
    },

    openPksForm: function() {
        var me = this;
        var win = Ext.create("Ext.window.Window", {
            title: "Tambah Kontrak PKS Penjamin",
            width: 480,
            modal: true,
            layout: "fit",
            items: [{
                xtype: "form",
                bodyPadding: 15,
                defaults: { anchor: "100%", labelWidth: 140 },
                items: [
                    { xtype: "combobox", name: "GRUP_TARIF_ID", fieldLabel: "Grup Tarif", store: me.grupStore, displayField: "NAMA", valueField: "ID", queryMode: "local", editable: false, allowBlank: false },
                    { xtype: "combobox", name: "PENJAMIN", fieldLabel: "Penjamin Perusahaan", store: me.penjaminStore, displayField: "DESKRIPSI", valueField: "ID", queryMode: "local", allowBlank: false },
                    { xtype: "textfield", name: "NOMOR_PKS", fieldLabel: "Nomor PKS", allowBlank: false },
                    { xtype: "datefield", name: "TANGGAL_MULAI", fieldLabel: "Tanggal Mulai", format: "Y-m-d", submitFormat: "Y-m-d", allowBlank: false },
                    { xtype: "datefield", name: "TANGGAL_SELESAI", fieldLabel: "Tanggal Selesai", format: "Y-m-d", submitFormat: "Y-m-d", allowBlank: false },
                    { xtype: "numberfield", name: "JATUH_TEMPO_HARI", fieldLabel: "Jatuh Tempo (Hari)", value: 30 },
                    { xtype: "textfield", name: "NPWP", fieldLabel: "NPWP Perusahaan" }
                ],
                buttons: [{
                    text: "Simpan PKS",
                    handler: function() {
                        var form = this.up("form").getForm();
                        if (!form.isValid()) return;
                        var vals = form.getValues();
                        vals.TYPE = "pks";
                        tarif.korporat.Helper.request({
                            path: "tarif-korporat/grup-tarif",
                            method: "POST",
                            jsonData: vals,
                            success: function() { win.close(); me.reloadAllMaster(); }
                        });
                    }
                }]
            }]
        });
        win.show();
    },

    openAturanForm: function() {
        var me = this;
        var win = Ext.create("Ext.window.Window", {
            title: "Tambah Aturan Kategori",
            width: 450,
            modal: true,
            layout: "fit",
            items: [{
                xtype: "form",
                bodyPadding: 15,
                defaults: { anchor: "100%", labelWidth: 140 },
                items: [
                    { xtype: "combobox", name: "GRUP_TARIF_ID", fieldLabel: "Grup Tarif", store: me.grupStore, displayField: "NAMA", valueField: "ID", queryMode: "local", editable: false, allowBlank: false },
                    { xtype: "combobox", name: "KATEGORI", fieldLabel: "Kategori", store: ["TINDAKAN", "FARMASI", "LAB", "RAD", "KAMAR"], value: "TINDAKAN", editable: false },
                    { xtype: "combobox", name: "TIPE_NILAI", fieldLabel: "Tipe Nilai", store: ["DISKON_PERSEN", "MARGIN_PERSEN"], value: "DISKON_PERSEN", editable: false },
                    { xtype: "numberfield", name: "NILAI", fieldLabel: "Nilai (%)", value: 0 },
                    { xtype: "combobox", name: "BEBAN_KOMPONEN", fieldLabel: "Beban Komponen", store: ["PROPORSIONAL", "SARANA", "PELAYANAN"], value: "PROPORSIONAL", editable: false },
                    { xtype: "textfield", name: "KETERANGAN", fieldLabel: "Keterangan" }
                ],
                buttons: [{
                    text: "Simpan Aturan",
                    handler: function() {
                        var form = this.up("form").getForm();
                        if (!form.isValid()) return;
                        var vals = form.getValues();
                        vals.TYPE = "aturan";
                        tarif.korporat.Helper.request({
                            path: "tarif-korporat/grup-tarif",
                            method: "POST",
                            jsonData: vals,
                            success: function() { win.close(); me.reloadAllMaster(); }
                        });
                    }
                }]
            }]
        });
        win.show();
    },

    openTindakanForm: function() {
        var me = this;
        var searchStore = Ext.create("Ext.data.Store", { fields: ["ID", "NAMA", "TARIF_DASAR"] });
        var win = Ext.create("Ext.window.Window", {
            title: "Mapping Tindakan Khusus Grup Tarif",
            width: 500,
            modal: true,
            layout: "fit",
            items: [{
                xtype: "form",
                bodyPadding: 15,
                defaults: { anchor: "100%", labelWidth: 140 },
                items: [
                    { xtype: "combobox", name: "GRUP_TARIF_ID", fieldLabel: "Grup Tarif", store: me.grupStore, displayField: "NAMA", valueField: "ID", queryMode: "local", editable: false, allowBlank: false },
                    {
                        xtype: "combobox",
                        name: "TINDAKAN",
                        fieldLabel: "Cari Tindakan",
                        store: searchStore,
                        displayField: "NAMA",
                        valueField: "ID",
                        queryMode: "local",
                        allowBlank: false,
                        listeners: {
                            keyup: {
                                buffer: 350,
                                fn: function(cb) {
                                    var q = cb.getRawValue();
                                    if (q.length < 2) return;
                                    tarif.korporat.Helper.request({
                                        path: "tarif-korporat/tindakan?TYPE=master_tindakan&QUERY=" + encodeURIComponent(q),
                                        success: function(j) { searchStore.loadData(j.data || []); }
                                    });
                                }
                            }
                        }
                    },
                    { xtype: "combobox", name: "TIPE_TARIF", fieldLabel: "Tipe Tarif", store: ["NOMINAL_TETAP", "DISKON_PERSEN", "MARKUP_PERSEN"], value: "NOMINAL_TETAP", editable: false },
                    { xtype: "numberfield", name: "TARIF_TETAP", fieldLabel: "Tarif Tetap (Rp)", value: 0 },
                    { xtype: "numberfield", name: "PERSENTASE", fieldLabel: "Persentase (%)", value: 0 },
                    { xtype: "combobox", name: "BEBAN_KOMPONEN", fieldLabel: "Beban Komponen", store: ["PROPORSIONAL", "SARANA", "PELAYANAN"], value: "PROPORSIONAL", editable: false }
                ],
                buttons: [{
                    text: "Simpan Mapping",
                    handler: function() {
                        var form = this.up("form").getForm();
                        if (!form.isValid()) return;
                        tarif.korporat.Helper.request({
                            path: "tarif-korporat/tindakan",
                            method: "POST",
                            jsonData: form.getValues(),
                            success: function() { win.close(); me.reloadTindakan(); }
                        });
                    }
                }]
            }]
        });
        win.show();
    },

    approveTindakan: function(grid, action) {
        var me = this, rec = grid.getSelection()[0];
        if (!rec) return Ext.Msg.alert("Info", "Pilih baris tindakan terlebih dahulu");
        tarif.korporat.Helper.request({
            path: "tarif-korporat/tindakan",
            method: "POST",
            jsonData: { ID: rec.get("ID"), ACTION: action },
            success: function() { me.reloadTindakan(); }
        });
    },

    openBerkasGlForm: function(grid) {
        var me = this, rec = grid.getSelection()[0];
        if (!rec) return Ext.Msg.alert("Info", "Pilih tagihan pasien terlebih dahulu");
        var win = Ext.create("Ext.window.Window", {
            title: "Checklist Berkas & Guarantee Letter - " + rec.get("NAMA_PASIEN"),
            width: 460,
            modal: true,
            layout: "fit",
            items: [{
                xtype: "form",
                bodyPadding: 15,
                defaults: { anchor: "100%", labelWidth: 150 },
                items: [
                    { xtype: "textfield", name: "NOMOR_GL", fieldLabel: "Nomor GL", value: rec.get("NOMOR_GL") },
                    { xtype: "numberfield", name: "PLAFON_MAKSIMAL", fieldLabel: "Plafon Maksimal (0=Tanpa Batas)", value: rec.get("PLAFON_MAKSIMAL") || 0 },
                    { xtype: "numberfield", name: "PERSENTASE_TANGGUNGAN", fieldLabel: "% Tanggungan Perusahaan", value: rec.get("PERSENTASE_TANGGUNGAN") || 100, maxValue: 100 },
                    { xtype: "checkbox", name: "CHK_GL", boxLabel: "Surat Jaminan / GL Tersedia", inputValue: 1, checked: true },
                    { xtype: "checkbox", name: "CHK_KARTU_PESERTA", boxLabel: "Copy Kartu Peserta / Karyawan", inputValue: 1, checked: true },
                    { xtype: "checkbox", name: "CHK_RESUME_MEDIS", boxLabel: "Resume Medis Lengkap", inputValue: 1, checked: true },
                    { xtype: "checkbox", name: "CHK_HASIL_PENUNJANG", boxLabel: "Hasil Penunjang (Lab/Rad)", inputValue: 1 },
                    { xtype: "checkbox", name: "CHK_BILLING_TTD", boxLabel: "Rincian Billing Ditandatangani", inputValue: 1, checked: true }
                ],
                buttons: [{
                    text: "Simpan Verifikasi",
                    handler: function() {
                        var vals = this.up("form").getForm().getValues();
                        vals.ACTION = "berkas_gl";
                        vals.NOPEN = rec.get("NOPEN");
                        tarif.korporat.Helper.request({
                            path: "tarif-korporat/invoice",
                            method: "POST",
                            jsonData: vals,
                            success: function() { win.close(); me.reloadKandidat(); }
                        });
                    }
                }]
            }]
        });
        win.show();
    },

    generateBatchInvoice: function(grid) {
        var me = this, recs = grid.getSelection();
        if (!recs || recs.length === 0) return Ext.Msg.alert("Info", "Centang minimal satu tagihan pasien");
        var first = recs[0];
        if (!first.get("GRUP_TARIF_ID")) return Ext.Msg.alert("Peringatan", "Penjamin ini belum dimapping ke Grup Tarif & PKS aktif");
        var list = recs.map(function(r) { return r.get("TAGIHAN"); });
        tarif.korporat.Helper.request({
            path: "tarif-korporat/invoice",
            method: "POST",
            jsonData: {
                ACTION: "generate",
                GRUP_TARIF_ID: first.get("GRUP_TARIF_ID"),
                PENJAMIN: first.get("PENJAMIN"),
                TAGIHAN_LIST: list
            },
            success: function(j) {
                Ext.Msg.alert("Berhasil", "Invoice " + (j.data ? j.data.NOMOR_INVOICE : "") + " berhasil dibuat");
                me.reloadKandidat();
                me.reloadInvoices();
            }
        });
    },

    changeInvoiceStatus: function(grid, action) {
        var me = this, rec = grid.getSelection()[0];
        if (!rec) return Ext.Msg.alert("Info", "Pilih invoice terlebih dahulu");
        tarif.korporat.Helper.request({
            path: "tarif-korporat/invoice",
            method: "POST",
            jsonData: { ACTION: action, INVOICE_ID: rec.get("ID"), CATATAN: "Update status ke " + action },
            success: function() { me.reloadInvoices(); }
        });
    },

    openPelunasanForm: function(grid) {
        var me = this, rec = grid.getSelection()[0];
        if (!rec) return Ext.Msg.alert("Info", "Pilih invoice terlebih dahulu");
        var win = Ext.create("Ext.window.Window", {
            title: "Catat Pelunasan - " + rec.get("NOMOR_INVOICE"),
            width: 420,
            modal: true,
            layout: "fit",
            items: [{
                xtype: "form",
                bodyPadding: 15,
                defaults: { anchor: "100%", labelWidth: 130 },
                items: [
                    { xtype: "datefield", name: "TANGGAL_BAYAR", fieldLabel: "Tanggal Bayar", format: "Y-m-d", submitFormat: "Y-m-d", value: new Date() },
                    { xtype: "numberfield", name: "NOMINAL", fieldLabel: "Nominal Bayar", value: rec.get("SISA_PIUTANG") || 0, allowBlank: false },
                    { xtype: "combobox", name: "METODE_BAYAR", fieldLabel: "Metode", store: ["TRANSFER", "GIRO", "TUNAI", "VA"], value: "TRANSFER" },
                    { xtype: "textfield", name: "NO_REFERENSI", fieldLabel: "No. Referensi / Bukti" }
                ],
                buttons: [{
                    text: "Simpan Pembayaran",
                    handler: function() {
                        var vals = this.up("form").getForm().getValues();
                        vals.ACTION = "pelunasan";
                        vals.INVOICE_ID = rec.get("ID");
                        tarif.korporat.Helper.request({
                            path: "tarif-korporat/invoice",
                            method: "POST",
                            jsonData: vals,
                            success: function() { win.close(); me.reloadInvoices(); }
                        });
                    }
                }]
            }]
        });
        win.show();
    },

    openNotaKreditForm: function(grid) {
        var me = this, rec = grid.getSelection()[0];
        if (!rec) return Ext.Msg.alert("Info", "Pilih invoice terlebih dahulu");
        var win = Ext.create("Ext.window.Window", {
            title: "Terbitkan Nota Kredit - " + rec.get("NOMOR_INVOICE"),
            width: 420,
            modal: true,
            layout: "fit",
            items: [{
                xtype: "form",
                bodyPadding: 15,
                defaults: { anchor: "100%", labelWidth: 130 },
                items: [
                    { xtype: "numberfield", name: "NOMINAL_KOREKSI", fieldLabel: "Nominal Koreksi (Rp)", allowBlank: false },
                    { xtype: "textarea", name: "ALASAN", fieldLabel: "Alasan Koreksi", allowBlank: false }
                ],
                buttons: [{
                    text: "Terbitkan Nota Kredit",
                    handler: function() {
                        var form = this.up("form").getForm();
                        if (!form.isValid()) return;
                        var vals = form.getValues();
                        vals.ACTION = "nota_kredit";
                        vals.INVOICE_ID = rec.get("ID");
                        tarif.korporat.Helper.request({
                            path: "tarif-korporat/invoice",
                            method: "POST",
                            jsonData: vals,
                            success: function() { win.close(); me.reloadInvoices(); }
                        });
                    }
                }]
            }]
        });
        win.show();
    },

    printInvoice: function(grid) {
        var rec = grid.getSelection()[0];
        if (!rec) return Ext.Msg.alert("Info", "Pilih invoice terlebih dahulu");
        tarif.korporat.Helper.request({
            path: "tarif-korporat/invoice?TYPE=detail&INVOICE_ID=" + rec.get("ID"),
            success: function(j) {
                var rows = (j.data || []).map(function(d, idx) {
                    return "<tr><td>" + (idx + 1) + "</td><td>" + d.TAGIHAN + "</td><td>" + d.NORM + " - " + d.NAMA_PASIEN + "</td><td align='right'>" + tarif.korporat.Helper.formatRp(d.TARIF_RS) + "</td><td align='right'>" + tarif.korporat.Helper.formatRp(d.DISKON) + "</td><td align='right'>" + tarif.korporat.Helper.formatRp(d.EKSES_PASIEN) + "</td><td align='right'>" + tarif.korporat.Helper.formatRp(d.TAGIHAN_PERUSAHAAN) + "</td></tr>";
                }).join("");
                var w = window.open("", "_blank");
                w.document.write("<html><head><title>Invoice " + rec.get("NOMOR_INVOICE") + "</title><style>body{font-family:Arial,sans-serif;font-size:12px}table{width:100%;border-collapse:collapse;margin-top:12px}th,td{border:1px solid #ccc;padding:6px}</style></head><body>" +
                    "<h2>INVOICE TAGIHAN PERUSAHAAN</h2>" +
                    "<p><b>No. Invoice:</b> " + rec.get("NOMOR_INVOICE") + "<br><b>Penjamin:</b> " + rec.get("PENJAMIN_NAMA") + "<br><b>Tanggal:</b> " + rec.get("TANGGAL_INVOICE") + " | <b>Jatuh Tempo:</b> " + rec.get("TANGGAL_JATUH_TEMPO") + "</p>" +
                    "<table><thead><tr><th>No</th><th>Tagihan</th><th>Pasien</th><th>Tarif RS</th><th>Diskon</th><th>Ekses Pasien</th><th>Tagihan Perusahaan</th></tr></thead><tbody>" + rows + "</tbody></table>" +
                    "<h3 align='right'>Total Tagihan Perusahaan: " + tarif.korporat.Helper.formatRp(rec.get("TOTAL_TAGIHAN_PERUSAHAAN")) + "</h3>" +
                    "<script>window.print();</script></body></html>");
                w.document.close();
            }
        });
    }
});
