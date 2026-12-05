"""Mesin validasi koding deterministik (tanpa LLM) untuk iDRG & INA-CBG.

Menggunakan data lokal dari review.py (dossier, claim_state, coding_lists, claim_form)
serta memanggil tool lokal (code_check, icd_search, test_grouping) melalui protokol
tool_calls tanpa mengubah draf klaim asli.
"""
import json
import re
from typing import Any, Dict, List, Optional, Tuple


CARE_LABELS = {
    "1": "Rawat Inap",
    "2": "Rawat Jalan",
    "3": "Rawat Jalan / IGD",
}


def _parse_json(raw: str) -> Dict[str, Any]:
    try:
        data = json.loads(raw or "{}")
        return data if isinstance(data, dict) else {}
    except ValueError:
        return {}


def _parse_coding_lists(tsv_text: str) -> Dict[str, Dict[str, List[str]]]:
    """Mengurai hasil query medicalrecord.diagnosa / prosedur dari review.py."""
    out = {
        "idrg": {"dx": [], "px": []},
        "inacbg": {"dx": [], "px": []},
    }
    pdx_idrg = None
    pdx_cbg = None
    for line in (tsv_text or "").splitlines()[1:]:
        parts = line.split("\t")
        if len(parts) < 3:
            continue
        kind, ig, kode = parts[0].strip(), parts[1].strip(), parts[2].strip().upper()
        utama = parts[3].strip() if len(parts) > 3 else ""
        if not kode or kode == "NULL":
            continue
        grp = "idrg" if ig == "1" else "inacbg"
        if kind == "dx":
            if kode not in out[grp]["dx"]:
                out[grp]["dx"].append(kode)
            if utama == "1":
                if grp == "idrg" and not pdx_idrg:
                    pdx_idrg = kode
                elif grp == "inacbg" and not pdx_cbg:
                    pdx_cbg = kode
        elif kind == "px":
            if kode not in out[grp]["px"]:
                out[grp]["px"].append(kode)
    if pdx_idrg and pdx_idrg in out["idrg"]["dx"]:
        out["idrg"]["dx"] = [pdx_idrg] + [c for c in out["idrg"]["dx"] if c != pdx_idrg]
    if pdx_cbg and pdx_cbg in out["inacbg"]["dx"]:
        out["inacbg"]["dx"] = [pdx_cbg] + [c for c in out["inacbg"]["dx"] if c != pdx_cbg]
    return out


def _split_codes(code_str: Optional[str]) -> List[str]:
    return [c.strip().upper() for c in str(code_str or "").split("#") if c.strip()]


def _parse_dossier_sections(dossier: str) -> Dict[str, str]:
    """Memecah dossier.md berdasarkan header '## '."""
    sections: Dict[str, List[str]] = {}
    current = "_preamble"
    sections[current] = []
    for line in (dossier or "").splitlines():
        if line.startswith("## "):
            current = line[3:].strip()
            sections.setdefault(current, [])
        else:
            sections.setdefault(current, []).append(line)
    return {k: "\n".join(v).strip() for k, v in sections.items()}


def _section_has_content(body: str, empty_markers: Tuple[str, ...]) -> bool:
    txt = (body or "").strip()
    if not txt:
        return False
    low = txt.lower()
    if len(txt) < 15:
        return False
    for m in empty_markers:
        if low == m or low.startswith(m + "\n") or (len(txt) < 120 and m in low):
            return False
    return True


def _parse_code_check_table(text: str) -> Dict[str, Dict[str, str]]:
    """Mengurai output tabel code_check.py codes."""
    info: Dict[str, Dict[str, str]] = {}
    for line in (text or "").splitlines():
        m = re.match(r"^([A-Z0-9.+]{2,10})\s+(yes|NO)\s+(yes|NO)\s+\S+\s+.+?\s{2,}(.+)$", line.strip())
        if not m:
            # Fallback pola lebih longgar bila spasi kolom deskripsi bervariasi
            parts = line.split()
            if len(parts) >= 4 and parts[1] in ("yes", "NO") and parts[2] in ("yes", "NO") and parts[0] != "code":
                desc = " ".join(parts[7:]) if len(parts) > 7 else ""
                info[parts[0].upper()] = {"inacbg": parts[1], "idrg": parts[2], "desc": desc}
            continue
        info[m.group(1).upper()] = {
            "inacbg": m.group(2),
            "idrg": m.group(3),
            "desc": m.group(4).strip(),
        }
    return info


def _parse_icd_search_pdx(text: str) -> Dict[str, Dict[str, str]]:
    """Mengurai output icd_search untuk kolom valid & pdx-ok."""
    out: Dict[str, Dict[str, str]] = {}
    for line in (text or "").splitlines():
        parts = line.split()
        if len(parts) >= 5 and parts[1] in ("inacbg", "idrg") and parts[2] in ("yes", "no"):
            code = parts[0].upper()
            out[f"{code}:{parts[1]}"] = {
                "valid": parts[2],
                "pdx_ok": parts[3] if parts[3] in ("yes", "no", "-") else "-",
                "desc": " ".join(parts[4:]),
            }
    return out


def _parse_test_grouping(text: str) -> Dict[str, Any]:
    """Mengurai ringkasan teks dari tools.t_test_grouping (_summarize)."""
    res: Dict[str, Any] = {
        "raw": text or "",
        "idrg": {"group": "", "desc": "", "tarif": 0, "usable": True, "error": ""},
        "inacbg": {"group": "", "desc": "", "tarif": 0, "usable": True, "error": ""},
        "failed": False,
    }
    for line in (text or "").splitlines():
        s = line.strip()
        if s.startswith("[main] test failed") or s.startswith("ERROR:") or s.startswith("ABORT:") or s.startswith("STOP:"):
            res["failed"] = True
            res["inacbg"]["usable"] = False
            res["inacbg"]["error"] = s
        elif s.startswith("iDRG:"):
            if "E-Klaim error" in s:
                res["idrg"]["usable"] = False
                res["idrg"]["error"] = s
            else:
                m = re.search(r"iDRG:\s*(\S+)\s+(.*?)\s*\|\s*MDC\s+(\S+).*?Rp\s+([\d.]+)", s)
                if m:
                    res["idrg"]["group"] = m.group(1)
                    res["idrg"]["desc"] = m.group(2).strip()
                    res["idrg"]["tarif"] = int(m.group(4).replace(".", "") or "0")
                if "NOT USABLE" in s:
                    res["idrg"]["usable"] = False
        elif s.startswith("INA-CBG ["):
            if "error " in s:
                res["inacbg"]["usable"] = False
                res["inacbg"]["error"] = s
            else:
                m = re.search(r":\s*([A-Z0-9-]+)\s+(.*?)\s+Rp\s+([\d.]+)", s)
                if m:
                    res["inacbg"]["group"] = m.group(1)
                    res["inacbg"]["desc"] = m.group(2).strip()
                    res["inacbg"]["tarif"] = int(m.group(3).replace(".", "") or "0")
                if "NOT USABLE" in s:
                    res["inacbg"]["usable"] = False
    return res


class RuleReviewSession:
    """Menjalankan evaluasi aturan deterministik dalam 1–2 putaran tool_calls."""

    def __init__(self, context: Dict[str, Any], capabilities: Dict[str, Any]):
        self.ctx = context or {}
        self.caps = capabilities or {}
        self.state = _parse_json(self.ctx.get("claim_state", ""))
        self.simgos_lists = _parse_coding_lists(self.ctx.get("coding_lists", ""))
        self.sections = _parse_dossier_sections(self.ctx.get("dossier", ""))
        self.claim_form = self.ctx.get("claim_form") or {}
        self.jenis_rawat = str(self.ctx.get("jenis_rawat") or "")
        self.igd = str(self.ctx.get("igd") or "")
        self.can_test_grouping = bool(self.caps.get("test_grouping"))

        # Kode sumber untuk dicek: utamakan E-Klaim bila sudah ada, fallback ke SIMGOS coding_lists
        ek_idrg = self.state.get("idrg") or {}
        ek_cbg = self.state.get("inacbg") or {}

        self.idrg_dx = _split_codes(ek_idrg.get("dx")) or self.simgos_lists["idrg"]["dx"] or self.simgos_lists["inacbg"]["dx"]
        self.idrg_px = _split_codes(ek_idrg.get("px")) or self.simgos_lists["idrg"]["px"] or self.simgos_lists["inacbg"]["px"]
        self.cbg_dx = _split_codes(ek_cbg.get("dx")) or self.simgos_lists["inacbg"]["dx"] or self.idrg_dx
        self.cbg_px = _split_codes(ek_cbg.get("px")) or self.simgos_lists["inacbg"]["px"] or self.idrg_px

        self.all_codes = list(dict.fromkeys(self.idrg_dx + self.idrg_px + self.cbg_dx + self.cbg_px))[:40]
        self.pdx_cbg = self.cbg_dx[0] if self.cbg_dx else ""
        self.pdx_idrg = self.idrg_dx[0] if self.idrg_dx else ""

        self.phase = 0
        self.code_info: Dict[str, Dict[str, str]] = _parse_code_check_table(self.ctx.get("code_checks", ""))
        self.pdx_info: Dict[str, Dict[str, str]] = {}
        self.sandbox_res: Optional[Dict[str, Any]] = None

    def next_tool_calls(self) -> List[Dict[str, Any]]:
        """Menentukan tool_calls yang dibutuhkan untuk putaran berikutnya."""
        if self.phase == 0:
            self.phase = 1
            calls = []
            if self.all_codes:
                calls.append({
                    "id": "call_code_check",
                    "name": "code_check",
                    "arguments": {"command": "codes", "codes": self.all_codes, "pdx": self.pdx_cbg or self.pdx_idrg},
                })
            for idx, pdx in enumerate(dict.fromkeys([c for c in (self.pdx_cbg, self.pdx_idrg) if c])):
                calls.append({
                    "id": f"call_icd_pdx_{idx}",
                    "name": "icd_search",
                    "arguments": {"system": "icd10", "version": "both", "code_prefix": pdx, "limit": 10},
                })
            if calls:
                return calls

        if self.phase == 1:
            self.phase = 2
            # Uji grouping di sandbox hanya jika kapabilitas aktif dan ada dx minimal 1 kode valid
            if self.can_test_grouping and self.idrg_dx and self.cbg_dx:
                return [{
                    "id": "call_test_grouping",
                    "name": "test_grouping",
                    "arguments": {
                        "idrg": {"dx": "#".join(self.idrg_dx), "px": "#".join(self.idrg_px) or "#"},
                        "inacbg": [{"label": "rule-check", "dx": "#".join(self.cbg_dx), "px": "#".join(self.cbg_px) or "#"}],
                    },
                }]

        return []

    def ingest_tool_results(self, results: List[Dict[str, Any]]) -> None:
        for item in results:
            cid = str(item.get("id") or "")
            content = str(item.get("content") or "")
            if cid == "call_code_check":
                self.code_info.update(_parse_code_check_table(content))
            elif cid.startswith("call_icd_pdx_"):
                self.pdx_info.update(_parse_icd_search_pdx(content))
            elif cid == "call_test_grouping":
                self.sandbox_res = _parse_test_grouping(content)

    def finalize(self) -> Dict[str, Any]:
        """Menyusun report_md, dpjp_queries_md, dan result.json kompatibel UI SIMGOS."""
        risks: List[str] = []
        actions: List[Dict[str, Any]] = []
        queries: List[Dict[str, Any]] = []

        ek_idrg = self.state.get("idrg") or {}
        ek_cbg = self.state.get("inacbg") or {}
        klaim_status = str(self.state.get("klaim_status") or "belum ada di E-Klaim")
        grouped = bool(ek_cbg.get("cbg") or ek_idrg.get("drg"))

        # 1. Validasi keberadaan diagnosis
        if not self.cbg_dx and not self.idrg_dx:
            risks.append("Belum ada kode diagnosis (ICD-10) di E-Klaim maupun daftar koding SIMGOS.")
            actions.append({
                "title": "Lengkapi kode diagnosis utama",
                "need": "Input diagnosis utama dan sekunder di Coding & Grouping sebelum grouping.",
                "who": "Koder",
                "options": [],
            })

        # 2. Validasi kode terhadap master.mrconso
        bad_cbg = [c for c in self.cbg_dx + self.cbg_px if self.code_info.get(c, {}).get("inacbg") == "NO"]
        bad_idrg = [c for c in self.idrg_dx + self.idrg_px if self.code_info.get(c, {}).get("idrg") == "NO"]
        if bad_cbg:
            risks.append(f"Kode tidak valid / tidak ditemukan pada katalog INA-CBG 2010: {', '.join(bad_cbg)}.")
        if bad_idrg:
            risks.append(f"Kode tidak valid / tidak ditemukan pada katalog iDRG IM: {', '.join(bad_idrg)}.")

        # 3. Validasi Diagnosis Utama (ACCPDX & aturan kode Z / R)
        if self.pdx_cbg:
            pinfo = self.pdx_info.get(f"{self.pdx_cbg}:inacbg")
            if pinfo and pinfo.get("pdx_ok") == "no":
                risks.append(f"Diagnosis utama INA-CBG {self.pdx_cbg} bertanda tidak layak sebagai diagnosis utama (ACCPDX=no).")
                queries.append({
                    "question": f"Apakah kondisi yang dikodekan sebagai diagnosis utama ({pinfo.get('desc') or self.pdx_cbg}) benar menjadi penyebab utama perawatan, atau ada diagnosis definitif lain?",
                    "raises": False,
                    "allows": "penentuan ulang diagnosis utama sesuai PMK 26/2021",
                })
            elif self.pdx_cbg.startswith("R") and len(self.cbg_dx) > 1:
                risks.append(f"Diagnosis utama menggunakan kode gejala ({self.pdx_cbg}) sementara terdapat diagnosis sekunder; pastikan tidak ada diagnosis definitif yang lebih tepat sebagai diagnosis utama (PMK 26/2021).")
            elif self.pdx_cbg.startswith("Z"):
                risks.append(f"Diagnosis utama diawali kode Z ({self.pdx_cbg}); pastikan sesuai ketentuan kunjungan kontrol/pelayanan khusus.")

        # 4. Sinkronisasi SIMGOS vs E-Klaim
        sim_cbg_dx = self.simgos_lists["inacbg"]["dx"]
        sim_cbg_px = self.simgos_lists["inacbg"]["px"]
        ek_cbg_dx = _split_codes(ek_cbg.get("dx"))
        ek_cbg_px = _split_codes(ek_cbg.get("px"))
        if ek_cbg_dx and sim_cbg_dx and (set(ek_cbg_dx) != set(sim_cbg_dx) or set(ek_cbg_px) != set(sim_cbg_px)):
            risks.append("Daftar kode di SIMGOS (medicalrecord) berbeda dengan kode yang tersimpan di E-Klaim; lakukan sinkronisasi/grouping ulang.")

        # 5. Audit kelengkapan dokumen RME di dossier.md (deterministik)
        resume_txt = self.sections.get("Resume medis", "")
        if not _section_has_content(resume_txt, ("none", "-", "(none)")):
            risks.append("Resume medis terstruktur di SIMGOS belum ditemukan/masih kosong (periksa apakah tersedia di dokumen upload).")
            actions.append({
                "title": "Lengkapi Resume Medis",
                "need": "Pastikan Resume Medis terisi dan ditandatangani DPJP sebagai dasar koding.",
                "who": "DPJP",
                "options": [],
            })

        op_txt = self.sections.get("Operation reports", "")
        tindakan_txt = self.sections.get("Procedures / services recorded (tindakan medis, excluding pharmacy)", "")
        has_surgical_px = any(re.match(r"^(0[0-9]|[1-8][0-5])", c) for c in self.cbg_px + self.idrg_px)
        if has_surgical_px and not _section_has_content(op_txt, ("none", "-", "(none)")):
            risks.append("Terdapat kode prosedur bedah/invasif, namun laporan operasi terstruktur di SIMGOS tidak ditemukan (verifikator BPJS mewajibkan laporan operasi).")
            actions.append({
                "title": "Lampirkan Laporan Operasi",
                "need": "Pastikan laporan operasi/anestesi lengkap dan bertanda tangan DPJP.",
                "who": "DPJP / Ruangan",
                "options": [],
            })

        cppt_txt = self.sections.get("CPPT (progress notes, chronological)", "")
        if self.jenis_rawat == "1" and not _section_has_content(cppt_txt, ("none", "-", "(none)")):
            risks.append("CPPT rawat inap tidak ditemukan pada dossier SIMGOS; pastikan catatan perkembangan harian terlampir.")

        if self.jenis_rawat == "1" and not _section_has_content(self.sections.get("Discharge (pasien_pulang)", ""), ("none",)):
            risks.append("Data pasien pulang belum tercatat; pastikan status pulang sudah diisi sebelum finalisasi klaim.")

        if not _section_has_content(tindakan_txt, ("none",)) and (self.cbg_px or self.idrg_px):
            risks.append("Terdapat kode prosedur di klaim, namun daftar tindakan medis di SIMGOS kosong.")

        # 6. Hasil Uji Grouping Sandbox
        sb_cbg_tarif = int(float(ek_cbg.get("tarif") or 0))
        sb_cbg_group = str(ek_cbg.get("cbg") or "")
        sb_idrg_tarif = int(float(ek_idrg.get("tarif") or 0))
        sb_idrg_group = str(ek_idrg.get("drg") or "")

        if self.sandbox_res:
            if self.sandbox_res["failed"] or not self.sandbox_res["inacbg"]["usable"]:
                err = self.sandbox_res["inacbg"]["error"] or "hasil grouping tidak usable / kode X-..."
                risks.append(f"Uji grouping sandbox INA-CBG gagal/tidak layak bayar: {err}.")
            else:
                sb_cbg_group = self.sandbox_res["inacbg"]["group"] or sb_cbg_group
                sb_cbg_tarif = self.sandbox_res["inacbg"]["tarif"] or sb_cbg_tarif
            if not self.sandbox_res["idrg"]["usable"]:
                err = self.sandbox_res["idrg"]["error"] or "iDRG tidak usable / MDC 36"
                risks.append(f"Uji grouping sandbox iDRG bermasalah: {err}.")
            else:
                sb_idrg_group = self.sandbox_res["idrg"]["group"] or sb_idrg_group
                sb_idrg_tarif = self.sandbox_res["idrg"]["tarif"] or sb_idrg_tarif

        # 7. Susun tabel coding untuk UI AiCoding.js
        def _build_list(codes: List[str], kind: str) -> List[Dict[str, str]]:
            items = []
            for idx, c in enumerate(codes):
                items.append({
                    "code": c,
                    "desc": self.code_info.get(c, {}).get("desc", ""),
                    "role": "utama" if (kind == "dx" and idx == 0) else "sekunder",
                    "change": "tetap",
                })
            return items

        idrg_dx_items = _build_list(self.idrg_dx, "dx")
        idrg_px_items = _build_list(self.idrg_px, "px")
        cbg_dx_items = _build_list(self.cbg_dx, "dx")
        cbg_px_items = _build_list(self.cbg_px, "px")
        if idrg_dx_items == cbg_dx_items and idrg_px_items == cbg_px_items:
            coding_blocks = [{"grouper": "both", "dx": cbg_dx_items, "px": cbg_px_items}]
        else:
            coding_blocks = [
                {"grouper": "idrg", "dx": idrg_dx_items, "px": idrg_px_items},
                {"grouper": "inacbg", "dx": cbg_dx_items, "px": cbg_px_items},
            ]

        care_txt = CARE_LABELS.get(self.jenis_rawat, "Klaim BPJS")
        if self.jenis_rawat == "2" and self.igd == "1":
            care_txt = "IGD / Rawat Jalan"
        kelas = str(self.state.get("kelas_rawat") or "")
        if self.jenis_rawat == "1" and kelas in ("1", "2", "3"):
            care_txt += f" Kelas {kelas}"

        before_cbg_tarif = int(float(ek_cbg.get("tarif") or 0))
        before_cbg_group = str(ek_cbg.get("cbg") or "")
        before_idrg_tarif = int(float(ek_idrg.get("tarif") or 0))
        before_idrg_group = str(ek_idrg.get("drg") or "")

        basis_parts = [
            "Mode Validasi Aturan (Tanpa LLM): memeriksa validitas kode pada master.mrconso (ICD-10/ICD-9-CM 2010 & IM), "
            "kelengkapan dokumen RME pada dossier SIMGOS, serta uji grouping di klaim sandbox E-Klaim."
        ]
        if self.sandbox_res and not self.sandbox_res["failed"]:
            basis_parts.append(
                f"Hasil sandbox E-Klaim: INA-CBG {sb_cbg_group or '-'} (Rp {sb_cbg_tarif:,}) | "
                f"iDRG {sb_idrg_group or '-'} (Rp {sb_idrg_tarif:,}).".replace(",", ".")
            )
        if not risks:
            basis_parts.append("Tidak ditemukan pelanggaran aturan teknis kode maupun kekosongan dokumen utama.")

        result_obj = {
            "mode": "full",
            "record_problems": bool(bad_cbg or bad_idrg or (self.sandbox_res and self.sandbox_res["failed"])),
            "current": {
                "idrg": {"dx": "#".join(self.idrg_dx), "px": "#".join(self.idrg_px) or "#", "drg": before_idrg_group, "tarif": before_idrg_tarif},
                "inacbg": {"dx": "#".join(self.cbg_dx), "px": "#".join(self.cbg_px) or "#", "cbg": before_cbg_group, "tarif": before_cbg_tarif},
            },
            # Mode tanpa LLM tidak mengubah kode klinis secara otomatis ("Terapkan" tetap nonaktif)
            "recommended": None,
            "view": {
                "v": 1,
                "status": klaim_status,
                "care": care_txt,
                "grouped": grouped or bool(self.sandbox_res and not self.sandbox_res["failed"]),
                "changed": False,
                "pays": "inacbg",
                "numbers": "Validasi Teknis & Sandbox (Tanpa LLM)",
                "basis": " ".join(basis_parts),
                "correction": "",
                "coding": coding_blocks,
                "tariff": {
                    "inacbg": {
                        "before": before_cbg_tarif,
                        "before_group": before_cbg_group,
                        "tarif": sb_cbg_tarif or before_cbg_tarif,
                        "group": sb_cbg_group or before_cbg_group,
                    },
                    "idrg": {
                        "before": before_idrg_tarif,
                        "before_group": before_idrg_group,
                        "tarif": sb_idrg_tarif or before_idrg_tarif,
                        "group": sb_idrg_group or before_idrg_group,
                    },
                },
                "actions": actions,
                "combined": None,
                "risks": risks,
                "queries": queries,
            },
        }

        report_lines = [
            "# Laporan Pra-Audit Teknis (Mode Tanpa LLM)",
            "",
            f"- **Jenis Layanan:** {care_txt}",
            f"- **Status Klaim E-Klaim:** {klaim_status}",
            f"- **Diagnosis INA-CBG:** `{result_obj['current']['inacbg']['dx'] or '-'}` | **Prosedur:** `{result_obj['current']['inacbg']['px']}`",
            f"- **Diagnosis iDRG:** `{result_obj['current']['idrg']['dx'] or '-'}` | **Prosedur:** `{result_obj['current']['idrg']['px']}`",
            "",
            "## Hasil Uji Grouping Sandbox E-Klaim",
            f"- **INA-CBG:** `{sb_cbg_group or '-'}` (Rp {sb_cbg_tarif:,})".replace(",", "."),
            f"- **iDRG:** `{sb_idrg_group or '-'}` (Rp {sb_idrg_tarif:,})".replace(",", "."),
            "",
            "## Temuan Validasi Aturan & Kelengkapan Berkas",
        ]
        if risks:
            report_lines.extend(f"- {r}" for r in risks)
        else:
            report_lines.append("- Tidak ada temuan teknis atau kelengkapan berkas utama.")

        report_lines.extend([
            "",
            "> **Catatan:** Analisis dijalankan dalam **Mode Tanpa LLM (Rule-Based Validator)**. "
            "Pemeriksaan narasi bebas CPPT/resume medis untuk menggali diagnosis/tindakan yang terlewat membutuhkan integrasi LLM (mis. Gemini API).",
        ])

        dpjp_lines = [q["question"] for q in queries]
        return {
            "report_md": "\n".join(report_lines),
            "dpjp_queries_md": "\n".join(f"{i + 1}. {q}" for i, q in enumerate(dpjp_lines)) if dpjp_lines else "",
            "result": result_obj,
        }
