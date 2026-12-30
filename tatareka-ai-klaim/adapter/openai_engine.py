"""Engine integrasi OpenAI-compatible Chat Completions (mis. api.mwapi.dev / gateway perusahaan)."""
import json
import os
import time
import urllib.error
import urllib.request
from typing import Any, Dict, List, Optional, Tuple

import common  # noqa: E402
import config  # noqa: E402
from rules_engine import RuleReviewSession  # noqa: E402


HEADERS_UA = "company-ai-adapter/1.0"


def check_openai_health(oset: Optional[dict] = None) -> Tuple[bool, str]:
    """Mengecek koneksi dan API key ke endpoint OpenAI-compatible (/models, tanpa biaya token)."""
    oset = oset or config.get_openai_settings()
    if not oset["api_key"]:
        return False, "OPENAI_API_KEY belum diisi"
    url = f"{oset['base_url']}/models"
    req = urllib.request.Request(
        url, method="GET",
        headers={
            "Authorization": f"Bearer {oset['api_key']}",
            "Accept": "application/json",
            "User-Agent": HEADERS_UA,
        },
    )
    try:
        with urllib.request.urlopen(req, timeout=15) as r:
            data = json.loads(r.read().decode("utf-8") or "{}")
            ids = {m.get("id") for m in data.get("data", []) if isinstance(m, dict)}
            if ids and oset["model"] not in ids:
                return False, f"Model '{oset['model']}' tidak terdaftar di {oset['base_url']}/models"
            return True, oset["model"]
    except urllib.error.HTTPError as e:
        detail = e.read().decode(errors="replace")[:250]
        return False, f"OpenAI-compat HTTP {e.code}: {detail}"
    except Exception as e:  # noqa: BLE001
        return False, f"OpenAI-compat connection error: {e}"


class OpenAIReviewSession:
    """Sesi review multi-turn menggunakan /chat/completions + tool calling ke review.py."""

    def __init__(self, context: Dict[str, Any], capabilities: Dict[str, Any]):
        self.ctx = context or {}
        self.caps = capabilities or {}
        self.oset = config.get_openai_settings()
        self.system_prompt = common.load_skill_prompt()
        self.rule_fallback = RuleReviewSession(context, capabilities)
        self.messages: List[Dict[str, Any]] = [
            {"role": "system", "content": self.system_prompt},
            {"role": "user", "content": common.build_initial_user_prompt(self.ctx, self.caps)},
        ]
        self.turns = 0
        self.requests = 0
        self.final_outputs: Optional[Dict[str, Any]] = None
        self.cancelled = False

    def _call_chat(self) -> dict:
        if not self.oset["api_key"]:
            raise RuntimeError("OPENAI_API_KEY belum diisi")
        url = f"{self.oset['base_url']}/chat/completions"
        payload: Dict[str, Any] = {
            "model": self.oset["model"],
            "messages": self.messages,
            "tools": common.openai_tools(bool(self.caps.get("test_grouping"))),
            "tool_choice": "auto",
            "max_tokens": 8192,
        }
        raw_temp = (os.environ.get("OPENAI_TEMPERATURE") or "").strip()
        if raw_temp:
            payload["temperature"] = float(raw_temp)
        last_err = None
        for attempt in range(3):
            data = json.dumps(payload, ensure_ascii=False).encode("utf-8")
            req = urllib.request.Request(
                url, data=data, method="POST",
                headers={
                    "Authorization": f"Bearer {self.oset['api_key']}",
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "User-Agent": HEADERS_UA,
                },
            )
            try:
                with urllib.request.urlopen(req, timeout=self.oset["timeout_s"]) as r:
                    self.requests += 1
                    return json.loads(r.read().decode("utf-8") or "{}")
            except urllib.error.HTTPError as e:
                detail = e.read().decode(errors="replace")[:500]
                last_err = f"OpenAI-compat HTTP {e.code}: {detail}"
                if e.code == 400 and "temperature" in payload and "temperature" in detail.lower() and attempt < 2:
                    payload.pop("temperature", None)
                    continue
                if e.code in (429, 500, 502, 503, 504) and attempt < 2:
                    time.sleep(3 * (attempt + 1))
                    continue
                raise RuntimeError(last_err)
            except (urllib.error.URLError, TimeoutError, OSError) as e:
                last_err = f"OpenAI-compat connection error: {e}"
                if attempt < 2:
                    time.sleep(3 * (attempt + 1))
                    continue
                raise RuntimeError(last_err)
        raise RuntimeError(last_err or "Endpoint tidak mengembalikan respons")

    def next_tool_calls(self) -> List[Dict[str, Any]]:
        if self.final_outputs is not None or self.cancelled:
            return []

        while self.turns < self.oset["max_turns"]:
            self.turns += 1
            resp = self._call_chat()
            choices = resp.get("choices") or []
            if not choices:
                raise RuntimeError(f"Endpoint tidak mengembalikan choices: {json.dumps(resp)[:300]}")
            msg = choices[0].get("message") or {}
            # Simpan hanya field standar OpenAI (buang reasoning_content agar gateway Claude tidak menolak turn berikutnya)
            clean_msg: Dict[str, Any] = {"role": msg.get("role") or "assistant"}
            if msg.get("content") is not None:
                clean_msg["content"] = msg["content"]
            elif msg.get("tool_calls"):
                clean_msg["content"] = ""
            if msg.get("tool_calls"):
                clean_msg["tool_calls"] = msg["tool_calls"]
            self.messages.append(clean_msg)

            tcalls = msg.get("tool_calls") or []
            if tcalls:
                calls = []
                for idx, tc in enumerate(tcalls):
                    fn = tc.get("function") or {}
                    raw_args = fn.get("arguments")
                    if isinstance(raw_args, str):
                        try:
                            args = json.loads(raw_args or "{}")
                        except ValueError:
                            args = {}
                    elif isinstance(raw_args, dict):
                        args = raw_args
                    else:
                        args = {}
                    calls.append({
                        "id": str(tc.get("id") or f"call_{self.turns}_{idx}"),
                        "name": str(fn.get("name") or ""),
                        "arguments": args,
                    })
                return calls

            content = msg.get("content") or ""
            if isinstance(content, list):
                text = "\n".join(str(p.get("text") or "") for p in content if isinstance(p, dict)).strip()
            else:
                text = str(content).strip()

            if "cannot continue this conversation" in text.lower():
                raise RuntimeError(f"Gateway menolak melanjutkan percakapan: {text[:240]}")

            try:
                parsed = common.extract_json_object(text)
                self.final_outputs = common.normalize_outputs(parsed, self.rule_fallback)
                return []
            except Exception as exc:  # noqa: BLE001
                if self.turns >= self.oset["max_turns"]:
                    raise RuntimeError(f"Output JSON model tidak valid setelah {self.turns} giliran: {exc}")
                self.messages.append({
                    "role": "user",
                    "content": (
                        f"Format output belum valid ({exc}). Harap balas HANYA dengan satu objek JSON valid "
                        "berisi kunci 'report_md', 'dpjp_queries_md', dan 'result' (lengkap dengan 'view')."
                    ),
                })

        raise RuntimeError(f"Batas giliran model ({self.oset['max_turns']}) tercapai sebelum output final")

    def ingest_tool_results(self, results: List[Dict[str, Any]]) -> None:
        for r in results:
            self.messages.append({
                "role": "tool",
                "tool_call_id": str(r.get("id") or ""),
                "content": str(r.get("content") or ""),
            })

    def finalize(self) -> Dict[str, Any]:
        if self.final_outputs is not None:
            return self.final_outputs
        raise RuntimeError("Sesi OpenAI-compatible selesai tanpa output final")
