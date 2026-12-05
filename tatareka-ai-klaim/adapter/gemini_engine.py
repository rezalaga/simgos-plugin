"""Engine integrasi Gemini REST API (v1beta) dengan function calling ke tools.py SIMGOS."""
import json
import time
import urllib.error
import urllib.request
from typing import Any, Dict, List, Optional, Tuple

import common  # noqa: E402
import config  # noqa: E402
from rules_engine import RuleReviewSession  # noqa: E402


def check_gemini_health(gs: Optional[dict] = None) -> Tuple[bool, str]:
    """Mengecek validitas API key & model Gemini tanpa membebani kuota generateContent."""
    gs = gs or config.get_gemini_settings()
    if not gs["api_key"]:
        return False, "GEMINI_API_KEY belum diisi"
    url = f"{gs['base_url']}/models/{gs['model']}?key={gs['api_key']}"
    req = urllib.request.Request(url, method="GET", headers={"Accept": "application/json"})
    try:
        with urllib.request.urlopen(req, timeout=15) as r:
            data = json.loads(r.read().decode("utf-8") or "{}")
            return True, str(data.get("name") or gs["model"])
    except urllib.error.HTTPError as e:
        detail = e.read().decode(errors="replace")[:250]
        return False, f"Gemini HTTP {e.code}: {detail}"
    except Exception as e:  # noqa: BLE001
        return False, f"Gemini connection error: {e}"


class GeminiReviewSession:
    """Sesi review multi-turn menggunakan Gemini API REST + tool calling ke review.py."""

    def __init__(self, context: Dict[str, Any], capabilities: Dict[str, Any]):
        self.ctx = context or {}
        self.caps = capabilities or {}
        self.gs = config.get_gemini_settings()
        self.system_prompt = common.load_skill_prompt()
        self.rule_fallback = RuleReviewSession(context, capabilities)
        self.contents: List[Dict[str, Any]] = [
            {"role": "user", "parts": [{"text": common.build_initial_user_prompt(self.ctx, self.caps)}]}
        ]
        self.turns = 0
        self.requests = 0
        self.pending_calls: List[Tuple[str, str]] = []
        self.final_outputs: Optional[Dict[str, Any]] = None
        self.cancelled = False

    def _call_gemini(self) -> dict:
        if not self.gs["api_key"]:
            raise RuntimeError("GEMINI_API_KEY belum diisi")
        url = f"{self.gs['base_url']}/models/{self.gs['model']}:generateContent?key={self.gs['api_key']}"
        payload = {
            "systemInstruction": {"parts": [{"text": self.system_prompt}]},
            "contents": self.contents,
            "tools": [{"functionDeclarations": common.gemini_tool_declarations(bool(self.caps.get("test_grouping")))}],
            "generationConfig": {"temperature": 0.1},
        }
        data = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        last_err = None
        for attempt in range(3):
            req = urllib.request.Request(
                url, data=data, method="POST",
                headers={"Content-Type": "application/json", "Accept": "application/json"},
            )
            try:
                with urllib.request.urlopen(req, timeout=self.gs["timeout_s"]) as r:
                    self.requests += 1
                    return json.loads(r.read().decode("utf-8") or "{}")
            except urllib.error.HTTPError as e:
                detail = e.read().decode(errors="replace")[:500]
                last_err = f"Gemini HTTP {e.code}: {detail}"
                if e.code in (429, 500, 502, 503, 504) and attempt < 2:
                    time.sleep(3 * (attempt + 1))
                    continue
                raise RuntimeError(last_err)
            except (urllib.error.URLError, TimeoutError, OSError) as e:
                last_err = f"Gemini connection error: {e}"
                if attempt < 2:
                    time.sleep(3 * (attempt + 1))
                    continue
                raise RuntimeError(last_err)
        raise RuntimeError(last_err or "Gemini gagal tanpa respons")

    def next_tool_calls(self) -> List[Dict[str, Any]]:
        if self.final_outputs is not None or self.cancelled:
            return []

        while self.turns < self.gs["max_turns"]:
            self.turns += 1
            resp = self._call_gemini()
            cands = resp.get("candidates") or []
            if not cands:
                raise RuntimeError(f"Gemini tidak mengembalikan candidate: {json.dumps(resp)[:300]}")
            content = cands[0].get("content") or {}
            parts = content.get("parts") or []
            self.contents.append({"role": content.get("role") or "model", "parts": parts})

            fc_parts = [p["functionCall"] for p in parts if isinstance(p, dict) and "functionCall" in p]
            if fc_parts:
                calls = []
                self.pending_calls = []
                for idx, fc in enumerate(fc_parts):
                    cid = f"gem_{self.turns}_{idx}"
                    name = str(fc.get("name") or "")
                    args = fc.get("args") or {}
                    self.pending_calls.append((cid, name))
                    calls.append({"id": cid, "name": name, "arguments": args})
                return calls

            text = "\n".join(str(p.get("text") or "") for p in parts if isinstance(p, dict) and "text" in p).strip()
            try:
                parsed = common.extract_json_object(text)
                self.final_outputs = common.normalize_outputs(parsed, self.rule_fallback)
                return []
            except Exception as exc:  # noqa: BLE001
                if self.turns >= self.gs["max_turns"]:
                    raise RuntimeError(f"Output JSON Gemini tidak valid setelah {self.turns} giliran: {exc}")
                self.contents.append({
                    "role": "user",
                    "parts": [{
                        "text": (
                            f"Format output belum valid ({exc}). Harap balas HANYA dengan satu objek JSON valid "
                            "berisi kunci 'report_md', 'dpjp_queries_md', dan 'result' (lengkap dengan 'view')."
                        )
                    }],
                })

        raise RuntimeError(f"Batas giliran Gemini ({self.gs['max_turns']}) tercapai sebelum output final")

    def ingest_tool_results(self, results: List[Dict[str, Any]]) -> None:
        by_id = {str(r.get("id") or ""): str(r.get("content") or "") for r in results}
        parts = []
        for cid, name in self.pending_calls:
            parts.append({"functionResponse": {"name": name, "response": {"result": by_id.get(cid, "")}}})
        self.pending_calls = []
        self.contents.append({"role": "user", "parts": parts})

    def finalize(self) -> Dict[str, Any]:
        if self.final_outputs is not None:
            return self.final_outputs
        raise RuntimeError("Sesi Gemini selesai tanpa output final")
