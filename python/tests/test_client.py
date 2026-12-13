import asyncio
import json
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

import pytest

from stablecoin_paycheck import AsyncPaycheck, Paycheck, PaycheckError

SEEN = []


class Handler(BaseHTTPRequestHandler):
    def log_message(self, *a):
        pass

    def _send(self, code, obj):
        raw = json.dumps(obj).encode()
        self.send_response(code)
        self.send_header("content-type", "application/json")
        self.send_header("content-length", str(len(raw)))
        self.end_headers()
        self.wfile.write(raw)

    def do_POST(self):
        body = json.loads(self.rfile.read(int(self.headers["content-length"])))
        SEEN.append(("POST", self.path, self.headers.get("authorization"), body))
        if body["input"].get("to") == "LIMIT":
            return self._send(429, {"error": "preview_limit_reached", "message": "used up"})
        self._send(200, {"paid": True, "status": "paid", "via": "preview", "echo": body})

    def do_GET(self):
        u = urlparse(self.path)
        q = {k: v[0] for k, v in parse_qs(u.query).items()}
        SEEN.append(("GET", u.path, self.headers.get("authorization"), q))
        if u.path == "/v1/chains":
            return self._send(200, {"chains": ["tron"]})
        if self.headers.get("authorization") != "Bearer sk_live_ok":
            return self._send(401, {"error": "invalid_api_key"})
        self._send(200, {"paid": False, "status": "pending", "via": "key", "query": q})


@pytest.fixture(scope="module")
def base():
    srv = ThreadingHTTPServer(("127.0.0.1", 0), Handler)
    threading.Thread(target=srv.serve_forever, daemon=True).start()
    yield f"http://127.0.0.1:{srv.server_address[1]}"
    srv.shutdown()


def test_no_key_uses_preview(base, monkeypatch):
    monkeypatch.delenv("PAYCHECK_API_KEY", raising=False)
    r = Paycheck(base_url=base).verify_payment("trc20", "TQn9", "29.99", reference="order-1")
    assert r["via"] == "preview"
    assert r["echo"] == {"endpoint": "verify", "input": {"chain": "trc20", "to": "TQn9", "amount": "29.99", "reference": "order-1"}}


def test_key_from_env_hits_paid_endpoint(base, monkeypatch):
    monkeypatch.setenv("PAYCHECK_API_KEY", "sk_live_ok")
    r = Paycheck(base_url=base).verify_payment("base", "0xabc", 5, aggregate=True)
    assert r["via"] == "key" and r["query"] == {"chain": "base", "to": "0xabc", "amount": "5", "aggregate": "true"}
    assert SEEN[-1][2] == "Bearer sk_live_ok"


def test_errors(base, monkeypatch):
    monkeypatch.delenv("PAYCHECK_API_KEY", raising=False)
    with pytest.raises(PaycheckError) as e:
        Paycheck(base_url=base).verify_payment("tron", "LIMIT", 1)
    assert e.value.status == 429 and "PAYCHECK_API_KEY" in str(e.value)
    with pytest.raises(PaycheckError) as e:
        Paycheck(api_key="sk_live_bad", base_url=base).check_address("T")
    assert e.value.status == 401
    with pytest.raises(PaycheckError) as e:
        Paycheck(api_key="x", base_url="http://127.0.0.1:1", timeout=2).chains()
    assert e.value.status == 0


def test_async(base, monkeypatch):
    monkeypatch.delenv("PAYCHECK_API_KEY", raising=False)
    pc = AsyncPaycheck(base_url=base)

    async def go():
        return await asyncio.gather(pc.check_address("0xd8dA", network="TRC20"), pc.chains())

    a, c = asyncio.run(go())
    assert a["echo"] == {"endpoint": "address", "input": {"address": "0xd8dA", "network": "TRC20"}}
    assert c == {"chains": ["tron"]}
