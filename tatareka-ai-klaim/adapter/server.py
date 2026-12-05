#!/usr/bin/env python3
"""Server HTTP lokal (loopback) yang mengimplementasikan protokol review service untuk connector SIMGOS."""
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
import json
import os
import sys
import threading
import time
import urllib.parse
import uuid

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import config  # noqa: E402
from gemini_engine import GeminiReviewSession, check_gemini_health  # noqa: E402
from openai_engine import OpenAIReviewSession, check_openai_health  # noqa: E402
from rules_engine import RuleReviewSession  # noqa: E402


TOKEN = config.load_or_create_token()


class ReviewJob:
    def __init__(self, rid: str, tier: str, context: dict, capabilities: dict):
        self.rid = rid
        self.tier = tier
        self.created = time.time()
        self.cond = threading.Condition()
        self.seq = 0
        self.state = "running"
        self.calls = []
        self.outputs = None
        self.error = None
        self.cancelled = False
        self.pending_results = None
        self.mode = config.get_mode()
        if self.mode == "openai" and config.get_openai_settings()["api_key"]:
            self.session = OpenAIReviewSession(context, capabilities)
            self.model_label = config.get_openai_settings()["model"]
        elif self.mode in ("gemini", "hybrid") and config.get_gemini_settings()["api_key"]:
            self.session = GeminiReviewSession(context, capabilities)
            self.model_label = config.get_gemini_settings()["model"]
        else:
            self.session = RuleReviewSession(context, capabilities)
            self.model_label = "rule-based-no-llm"
        self.thread = threading.Thread(target=self._run, daemon=True)
        self.thread.start()

    def _run(self) -> None:
        t0 = time.time()
        try:
            while True:
                with self.cond:
                    if self.cancelled:
                        self.state = "cancelled"
                        self.cond.notify_all()
                        return
                calls = self.session.next_tool_calls()
                if not calls:
                    break
                with self.cond:
                    self.seq += 1
                    self.calls = calls
                    self.pending_results = None
                    self.state = "tool_calls"
                    self.cond.notify_all()
                    while not self.cancelled and self.pending_results is None:
                        self.cond.wait(timeout=1.0)
                    if self.cancelled:
                        self.state = "cancelled"
                        self.cond.notify_all()
                        return
                    res = self.pending_results
                    self.pending_results = None
                    self.state = "running"
                self.session.ingest_tool_results(res)

            outputs = self.session.finalize()
            with self.cond:
                self.seq += 1
                self.outputs = outputs
                self.state = "done"
                self.elapsed_s = round(time.time() - t0, 2)
                self.cond.notify_all()
        except Exception as exc:  # noqa: BLE001
            with self.cond:
                self.seq += 1
                self.error = f"{self.mode} error: {exc}"
                self.state = "failed"
                self.cond.notify_all()

    def wait_next(self, after: int, wait_s: int) -> dict:
        deadline = time.time() + max(1, min(wait_s, config.LONG_POLL_MAX_S))
        with self.cond:
            while True:
                if self.state in ("done", "failed", "cancelled"):
                    break
                if self.state == "tool_calls" and self.seq > after:
                    break
                rem = deadline - time.time()
                if rem <= 0:
                    return {"state": self.state, "seq": self.seq}
                self.cond.wait(timeout=rem)

            if self.state == "tool_calls":
                return {"state": "tool_calls", "seq": self.seq, "calls": self.calls}
            if self.state == "done":
                reqs = getattr(self.session, "requests", 0)
                return {
                    "state": "done",
                    "seq": self.seq,
                    "outputs": self.outputs,
                    "usage": {"tier": self.tier, "model": self.model_label, "requests": reqs},
                }
            if self.state == "cancelled":
                return {"state": "cancelled", "seq": self.seq}
            return {"state": "failed", "seq": self.seq, "error": self.error or "unknown error"}

    def submit_results(self, seq: int, results: list) -> bool:
        with self.cond:
            if self.state != "tool_calls" or seq != self.seq:
                return False
            self.pending_results = results
            self.cond.notify_all()
            return True

    def cancel(self) -> None:
        with self.cond:
            self.cancelled = True
            if hasattr(self.session, "cancelled"):
                self.session.cancelled = True
            self.cond.notify_all()


JOBS = {}
JOBS_LOCK = threading.Lock()


def _gc_jobs() -> None:
    now = time.time()
    with JOBS_LOCK:
        stale = [k for k, j in JOBS.items() if now - j.created > config.MAX_REVIEW_AGE_S]
        for k in stale:
            del JOBS[k]


class Handler(BaseHTTPRequestHandler):
    protocol_version = "HTTP/1.1"

    def log_message(self, fmt: str, *args) -> None:
        sys.stderr.write(f"[adapter] {self.address_string()} - {fmt % args}\n")

    def _send(self, code: int, payload: dict) -> None:
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        self.send_response(code)
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.send_header("Content-Length", str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def _read_json(self) -> dict:
        length = int(self.headers.get("Content-Length") or "0")
        raw = self.rfile.read(length) if length > 0 else b"{}"
        return json.loads(raw.decode("utf-8") or "{}")

    def _authorized(self) -> bool:
        auth = self.headers.get("Authorization") or ""
        return auth == f"Bearer {TOKEN}"

    def do_GET(self) -> None:
        parsed = urllib.parse.urlparse(self.path)
        mode = config.get_mode()
        oset = config.get_openai_settings()
        gs = config.get_gemini_settings()
        if parsed.path == "/health":
            model_name = (
                oset["model"] if mode == "openai"
                else gs["model"] if mode in ("gemini", "hybrid")
                else "rule-based-no-llm"
            )
            return self._send(200, {
                "ok": True,
                "mode": mode,
                "model": model_name,
                "endpoint": oset["base_url"] if mode == "openai" else (gs["base_url"] if mode == "gemini" else "local"),
            })
        if not self._authorized():
            return self._send(401, {"error": "API key lokal tidak cocok"})
        if parsed.path == "/v1/limits":
            if mode == "openai":
                ok, info = check_openai_health(oset)
                if not ok:
                    return self._send(502, {"error": info})
                return self._send(200, {"ok": True, "mode": mode, "model": info, "max_parallel": 4})
            if mode == "gemini":
                ok, info = check_gemini_health(gs)
                if not ok:
                    return self._send(502, {"error": info})
                return self._send(200, {"ok": True, "mode": mode, "model": info, "max_parallel": 4})
            return self._send(200, {"ok": True, "mode": mode, "max_parallel": 4})

        parts = parsed.path.strip("/").split("/")
        if len(parts) == 4 and parts[0] == "v1" and parts[1] == "reviews" and parts[3] == "next":
            rid = parts[2]
            qs = urllib.parse.parse_qs(parsed.query)
            after = int(qs.get("after", ["0"])[0])
            wait_s = int(qs.get("wait", ["25"])[0])
            with JOBS_LOCK:
                job = JOBS.get(rid)
            if not job:
                return self._send(404, {"error": "review tidak ditemukan"})
            return self._send(200, job.wait_next(after, wait_s))

        return self._send(404, {"error": "endpoint tidak ditemukan"})

    def do_POST(self) -> None:
        if not self._authorized():
            return self._send(401, {"error": "API key lokal tidak cocok"})
        parsed = urllib.parse.urlparse(self.path)
        parts = parsed.path.strip("/").split("/")

        if parsed.path == "/v1/reviews":
            _gc_jobs()
            body = self._read_json()
            rid = "loc_" + uuid.uuid4().hex[:16]
            job = ReviewJob(
                rid=rid,
                tier=str(body.get("tier") or "default"),
                context=body.get("context") or {},
                capabilities=body.get("capabilities") or {},
            )
            with JOBS_LOCK:
                JOBS[rid] = job
            return self._send(200, {"id": rid})

        if len(parts) == 4 and parts[0] == "v1" and parts[1] == "reviews":
            rid, action = parts[2], parts[3]
            with JOBS_LOCK:
                job = JOBS.get(rid)
            if not job:
                return self._send(404, {"error": "review tidak ditemukan"})
            if action == "tool_results":
                body = self._read_json()
                ok = job.submit_results(int(body.get("seq") or 0), body.get("results") or [])
                return self._send(200 if ok else 409, {"ok": ok})
            if action == "cancel":
                job.cancel()
                return self._send(200, {"ok": True})

        return self._send(404, {"error": "endpoint tidak ditemukan"})


def main() -> None:
    srv = ThreadingHTTPServer((config.HOST, config.PORT), Handler)
    sys.stderr.write(
        f"company-ai-adapter listening on http://{config.HOST}:{config.PORT} (mode={config.get_mode()})\n"
    )
    srv.serve_forever()


if __name__ == "__main__":
    main()
