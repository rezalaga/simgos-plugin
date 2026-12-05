"""Helper bersama untuk pemuatan SKILL.md, normalisasi output SIMGOS, dan definisi tool."""
import json
import os
import re
from typing import Any, Dict, List

import config  # noqa: E402
from rules_engine import RuleReviewSession  # noqa: E402


TOOL_SPECS = [
    {
        "name": "claim_state",
        "description": "Membaca status klaim terkini di E-Klaim (kode iDRG, INA-CBG, status draft/final, tarif).",
        "parameters": {"type": "object", "properties": {}},
    },
    {
        "name": "code_check",
        "description": (
            "Memeriksa validitas kode ICD-10 / ICD-9-CM pada katalog INA-CBG (2010) & iDRG (IM), "
            "daftar subkode ICD-9-CM IM, atau tarif INA-CBG PMK 3/2023."
        ),
        "parameters": {
            "type": "object",
            "properties": {
                "command": {"type": "string", "enum": ["codes", "subcodes", "tariff"]},
                "codes": {"type": "array", "items": {"type": "string"}, "description": "Daftar kode untuk command=codes"},
                "pdx": {"type": "string", "description": "Kode diagnosis utama untuk command=codes"},
                "prefix": {"type": "string", "description": "Prefix kode prosedur untuk command=subcodes, mis. 86.74"},
                "cbg": {"type": "string", "description": "Kode/prefix CBG untuk command=tariff, mis. A-4-10"},
                "kelas": {"type": "string", "enum": ["1", "2", "3"]},
            },
            "required": ["command"],
        },
    },
    {
        "name": "icd_search",
        "description": "Mencari kode ICD-10 atau ICD-9-CM di master.mrconso berdasarkan prefix atau kata kunci bahasa Inggris.",
        "parameters": {
            "type": "object",
            "properties": {
                "system": {"type": "string", "enum": ["icd10", "icd9cm"]},
                "version": {"type": "string", "enum": ["both", "idrg", "inacbg"]},
                "code_prefix": {"type": "string"},
                "words": {"type": "array", "items": {"type": "string"}},
                "limit": {"type": "integer"},
            },
            "required": ["system"],
        },
    },
    {
        "name": "earlier_claims",
        "description": "Mencari preseden klaim RS sebelumnya dengan jenis perawatan sama berdasarkan dx, px, drg, atau cbg.",
        "parameters": {
            "type": "object",
            "properties": {
                "dx": {"type": "array", "items": {"type": "string"}},
                "px": {"type": "array", "items": {"type": "string"}},
                "pdx_only": {"type": "boolean"},
                "grouper": {"type": "string", "enum": ["any", "inacbg", "idrg"]},
                "drg": {"type": "string"},
                "cbg": {"type": "string"},
                "limit": {"type": "integer"},
            },
        },
    },
    {
        "name": "test_grouping",
        "description": (
            "Menguji grouping nyata pada klaim sandbox E-Klaim (tidak mengubah draf asli). "
            "Wajib dipanggil sebelum merekomendasikan perubahan kode."
        ),
        "parameters": {
            "type": "object",
            "properties": {
                "idrg": {
                    "type": "object",
                    "properties": {
                        "dx": {"type": "string", "description": "Kode ICD-10-IM dipisah # (utama pertama)"},
                        "px": {"type": "string", "description": "Kode ICD-9-CM-IM dipisah #, atau # jika kosong"},
                    },
                    "required": ["dx", "px"],
                },
                "inacbg": {
                    "type": "array",
                    "items": {
                        "type": "object",
                        "properties": {
                            "label": {"type": "string"},
                            "dx": {"type": "string"},
                            "px": {"type": "string"},
                        },
                        "required": ["label", "dx", "px"],
                    },
                },
                "idrg_alternatives": {
                    "type": "array",
                    "items": {
                        "type": "object",
                        "properties": {
                            "label": {"type": "string"},
                            "dx": {"type": "string"},
                            "px": {"type": "string"},
                        },
                        "required": ["label", "dx", "px"],
                    },
                },
            },
            "required": ["idrg", "inacbg"],
        },
    },
]


def gemini_tool_declarations(include_test_grouping: bool) -> List[Dict[str, Any]]:
    """Mengubah TOOL_SPECS ke format uppercase type milik Gemini v1beta."""
    def _upper(node: Any) -> Any:
        if isinstance(node, dict):
            out = {}
            for k, v in node.items():
                out[k] = v.upper() if k == "type" and isinstance(v, str) else _upper(v)
            return out
        if isinstance(node, list):
            return [_upper(x) for x in node]
        return node

    specs = TOOL_SPECS if include_test_grouping else [t for t in TOOL_SPECS if t["name"] != "test_grouping"]
    return [_upper(t) for t in specs]


def openai_tools(include_test_grouping: bool) -> List[Dict[str, Any]]:
    """Mengubah TOOL_SPECS ke format tools Chat Completions OpenAI."""
    specs = TOOL_SPECS if include_test_grouping else [t for t in TOOL_SPECS if t["name"] != "test_grouping"]
    return [{"type": "function", "function": t} for t in specs]


def load_skill_prompt() -> str:
    """Memuat SKILL.md dan dokumen referensi tambahan di skill/references/."""
    parts: List[str] = []
    skill_md = os.path.join(config.SKILL_DIR, "SKILL.md")
    if os.path.isfile(skill_md):
        with open(skill_md, "r", encoding="utf-8") as f:
            parts.append(f.read().strip())
    ref_dir = os.path.join(config.SKILL_DIR, "references")
    if os.path.isdir(ref_dir):
        for name in sorted(os.listdir(ref_dir)):
            if name.endswith(".md") and name.lower() != "readme.md":
                p = os.path.join(ref_dir, name)
                with open(p, "r", encoding="utf-8") as f:
                    txt = f.read().strip()
                if txt:
                    parts.append(f"# Referensi Tambahan: {name}\n\n{txt}")
    parts.append(
        "# Instruksi Format Output Final\n"
        "Untuk setiap item dx/px di view.coding, nilai 'change' HANYA boleh 'tetap', 'baru', atau 'hapus' "
        "(jika kode lama diganti kode baru, tampilkan kode lama dengan change='hapus' dan kode baru dengan change='baru').\n"
        "Saat semua verifikasi tool selesai dan Anda siap memberi jawaban akhir, balas HANYA dengan satu objek JSON valid "
        "(tanpa teks di luar JSON) dengan kunci persis:\n"
        '{\n'
        '  "report_md": "<markdown laporan audit>",\n'
        '  "dpjp_queries_md": "<daftar pertanyaan untuk DPJP tanpa kode/tarif, atau string kosong>",\n'
        '  "result": { ... objek result.json sesuai SKILL.md ... }\n'
        '}\n'
    )
    return "\n\n---\n\n".join(parts)


def build_initial_user_prompt(ctx: Dict[str, Any], caps: Dict[str, Any]) -> str:
    """Menyusun prompt konteks klaim awal dari data ter-pseudonimisasi review.py."""
    blocks = [
        f"Jenis rawat: {ctx.get('jenis_rawat') or '-'} | IGD: {ctx.get('igd') or '-'}",
        f"Capabilities: {json.dumps(caps, ensure_ascii=False)}",
        f"## Claim State (E-Klaim)\n```json\n{ctx.get('claim_state') or '{}'}\n```",
        f"## Coding Lists (SIMGOS)\n```\n{ctx.get('coding_lists') or '-'}\n```",
    ]
    if ctx.get("claim_form"):
        blocks.append(f"## Claim Form\n```json\n{json.dumps(ctx['claim_form'], ensure_ascii=False)}\n```")
    if ctx.get("code_checks"):
        blocks.append(f"## Preloaded Code Checks\n```\n{ctx['code_checks']}\n```")
    if ctx.get("coding_notes"):
        blocks.append(f"## Catatan Koding RS\n{ctx['coding_notes']}")
    blocks.append(f"## Dossier RME (Ter-pseudonimisasi)\n{ctx.get('dossier') or '(kosong)'}")
    return "\n\n".join(blocks)


def extract_json_object(text: str) -> dict:
    """Mengambil objek JSON dari respons teks model (termasuk bila terbungkus ```json)."""
    s = (text or "").strip()
    m = re.search(r"```(?:json)?\s*(\{.*\})\s*```", s, re.DOTALL)
    if m:
        s = m.group(1).strip()
    elif "{" in s and "}" in s:
        s = s[s.find("{"):s.rfind("}") + 1]
    obj = json.loads(s)
    if not isinstance(obj, dict):
        raise ValueError("Respons JSON model bukan object")
    return obj


def normalize_view(v: Dict[str, Any]) -> Dict[str, Any]:
    """Menjamin flag v=1, menggabungkan coding identik ke 'both', dan mencegah duplikasi 'Bisa naik'."""
    v["v"] = 1
    coding = v.get("coding")
    if isinstance(coding, list) and len(coding) == 2:
        by_g = {c.get("grouper"): c for c in coding if isinstance(c, dict)}
        idrg_c, cbg_c = by_g.get("idrg"), by_g.get("inacbg")
        if idrg_c and cbg_c and idrg_c.get("dx") == cbg_c.get("dx") and idrg_c.get("px") == cbg_c.get("px"):
            v["coding"] = [{"grouper": "both", "dx": cbg_c.get("dx") or [], "px": cbg_c.get("px") or []}]

    # Jangan tampilkan di "Bisa naik" jika tarif target <= tarif Setelah Terapkan
    tariff = v.get("tariff") or {}
    if v.get("changed") and isinstance(v.get("actions"), list):
        for act in v["actions"]:
            if not isinstance(act, dict):
                continue
            for opt in act.get("options") or []:
                if not isinstance(opt, dict) or not isinstance(opt.get("moves"), list):
                    continue
                kept = []
                for mv in opt["moves"]:
                    if not isinstance(mv, dict):
                        continue
                    g = mv.get("grouper")
                    cur_after = (tariff.get(g) or {}).get("tarif") or 0
                    if cur_after and (mv.get("tarif") or 0) <= cur_after:
                        continue
                    kept.append(mv)
                opt["moves"] = kept
            if isinstance(act.get("moves"), list):
                kept = []
                for mv in act["moves"]:
                    if not isinstance(mv, dict):
                        continue
                    g = mv.get("grouper")
                    cur_after = (tariff.get(g) or {}).get("tarif") or 0
                    if cur_after and (mv.get("tarif") or 0) <= cur_after:
                        continue
                    kept.append(mv)
                act["moves"] = kept
    return v


def normalize_outputs(raw_obj: dict, rule_fallback: RuleReviewSession) -> Dict[str, Any]:
    """Memastikan struktur result.json, report_md, dan dpjp_queries_md aman bagi SIMGOS UI."""
    base = rule_fallback.finalize()
    res = raw_obj.get("result")
    if not isinstance(res, dict):
        raise ValueError("Field 'result' tidak valid")
    if "view" not in res or not isinstance(res["view"], dict):
        raise ValueError("Field 'result.view' tidak valid")

    res.setdefault("mode", "full")
    res.setdefault("record_problems", False)
    res.setdefault("current", base["result"]["current"])
    res.setdefault("recommended", None)
    v = res["view"]
    base_v = base["result"]["view"]
    for k in ("status", "care", "grouped", "changed", "pays", "numbers", "basis", "coding", "tariff"):
        if k not in v:
            v[k] = base_v[k]
    v.setdefault("correction", "")
    v.setdefault("actions", [])
    v.setdefault("combined", None)
    v.setdefault("risks", [])
    v.setdefault("queries", [])
    normalize_view(v)

    report_md = str(raw_obj.get("report_md") or "").strip() or base["report_md"]
    queries_md = str(raw_obj.get("dpjp_queries_md") or "").strip()
    return {"report_md": report_md, "dpjp_queries_md": queries_md, "result": res}
