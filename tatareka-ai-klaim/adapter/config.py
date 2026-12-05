"""Konfigurasi adapter lokal (mendukung mode openai, gemini, dan rule_only)."""
import os
import secrets

HOST = os.environ.get("COMPANY_AI_HOST", "127.0.0.1")
PORT = int(os.environ.get("COMPANY_AI_PORT", "8787"))
TOKEN_FILE = os.environ.get("COMPANY_AI_TOKEN_FILE", "/etc/company-ai-coding/adapter.token")
ENV_FILE = os.environ.get("COMPANY_AI_ENV_FILE", "/etc/company-ai-coding/adapter.env")
_DEFAULT_SKILL_DIR = "/opt/company-ai-coding/skill" if os.path.isdir("/opt/company-ai-coding/skill") else "/root/company-ai-coding/skill"
SKILL_DIR = os.environ.get("COMPANY_AI_SKILL_DIR", _DEFAULT_SKILL_DIR)
LONG_POLL_MAX_S = 30
MAX_REVIEW_AGE_S = 3600


def load_env_file(path: str = ENV_FILE) -> None:
    """Memuat variabel KEY=VALUE dari file env lokal (jika ada) ke os.environ."""
    if not os.path.isfile(path):
        return
    with open(path, "r", encoding="utf-8") as f:
        for raw in f:
            line = raw.strip()
            if not line or line.startswith("#") or "=" not in line:
                continue
            k, v = line.split("=", 1)
            k = k.strip()
            v = v.strip().strip('"').strip("'")
            if k and k not in os.environ:
                os.environ[k] = v


load_env_file()


def get_mode() -> str:
    """auto = prioritaskan openai jika OPENAI_API_KEY terisi, lalu gemini jika GEMINI_API_KEY terisi, else rule_only."""
    mode = (os.environ.get("COMPANY_AI_MODE") or "auto").strip().lower()
    if mode in ("rule_only", "gemini", "openai", "hybrid"):
        return mode
    if (os.environ.get("OPENAI_API_KEY") or "").strip():
        return "openai"
    if (os.environ.get("GEMINI_API_KEY") or "").strip():
        return "gemini"
    return "rule_only"


def get_openai_settings() -> dict:
    return {
        "api_key": (os.environ.get("OPENAI_API_KEY") or "").strip(),
        "base_url": (os.environ.get("OPENAI_BASE_URL") or "https://api.openai.com/v1").rstrip("/"),
        "model": (os.environ.get("OPENAI_MODEL") or "claude-sonnet-5-5").strip(),
        "timeout_s": int(os.environ.get("OPENAI_TIMEOUT_S") or "120"),
        "max_turns": int(os.environ.get("OPENAI_MAX_TURNS") or "12"),
    }


def get_gemini_settings() -> dict:
    return {
        "api_key": (os.environ.get("GEMINI_API_KEY") or "").strip(),
        "model": (os.environ.get("GEMINI_MODEL") or "gemini-4-hydrogen").strip(),
        "base_url": (os.environ.get("GEMINI_BASE_URL") or "https://generativelanguage.googleapis.com/v1beta").rstrip("/"),
        "timeout_s": int(os.environ.get("GEMINI_TIMEOUT_S") or "120"),
        "max_turns": int(os.environ.get("GEMINI_MAX_TURNS") or "12"),
    }


def load_or_create_token() -> str:
    """Membaca token autentikasi lokal antara connector.ini dan adapter, atau membuatnya jika belum ada."""
    env_tok = os.environ.get("COMPANY_AI_TOKEN", "").strip()
    if env_tok:
        return env_tok
    if os.path.exists(TOKEN_FILE):
        with open(TOKEN_FILE, "r", encoding="utf-8") as f:
            tok = f.read().strip()
        if tok:
            return tok
    os.makedirs(os.path.dirname(TOKEN_FILE), exist_ok=True)
    tok = "local-rule-" + secrets.token_hex(20)
    fd = os.open(TOKEN_FILE, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    with os.fdopen(fd, "w", encoding="utf-8") as f:
        f.write(tok + "\n")
    return tok
