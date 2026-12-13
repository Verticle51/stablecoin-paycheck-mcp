"""Stablecoin Payment Check: zero-dependency Python client.

Verify USDT/USDC payments (Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum, Solana) and validate
crypto addresses via https://paycheck-api-2rrb.onrender.com.

With an API key (``PAYCHECK_API_KEY`` or ``api_key=``) calls go to the paid endpoints. Without one,
calls automatically use the free, rate-limited ``POST /preview`` endpoint.

    >>> from stablecoin_paycheck import Paycheck
    >>> pc = Paycheck()                                   # no key -> free preview
    >>> r = pc.verify_payment(chain="tron", to="TQn9...", amount="29.99", reference="order-1042")
    >>> r["paid"], r["status"]
"""

from __future__ import annotations

import asyncio
import json
import os
import urllib.error
import urllib.parse
import urllib.request
from typing import Any, Dict, Optional, Union

__all__ = ["Paycheck", "AsyncPaycheck", "PaycheckError", "verify_payment", "check_address", "DEFAULT_BASE_URL"]
__version__ = "1.0.0"

DEFAULT_BASE_URL = "https://paycheck-api-2rrb.onrender.com"
Number = Union[str, int, float]


class PaycheckError(Exception):
    """Raised for HTTP errors. ``status`` is the HTTP code (0 = network error), ``body`` the parsed response."""

    def __init__(self, message: str, status: int, body: Any = None) -> None:
        super().__init__(message)
        self.status = status
        self.body = body


def _clean(d: Dict[str, Any]) -> Dict[str, Any]:
    return {k: v for k, v in d.items() if v is not None and v != ""}


def _q(v: Any) -> str:
    return ("true" if v else "false") if isinstance(v, bool) else str(v)


def _describe(status: int, body: Any) -> str:
    detail = ""
    if isinstance(body, dict):
        detail = body.get("message") or body.get("detail") or body.get("error") or ""
    elif isinstance(body, str):
        detail = body[:200]
    detail = detail if isinstance(detail, str) else json.dumps(detail)
    if status == 429:
        return f"Free preview limit reached for today. Get a key at {DEFAULT_BASE_URL}/#pricing and set PAYCHECK_API_KEY. {detail}".strip()
    if status == 402:
        return f"Payment required: set PAYCHECK_API_KEY (prepaid key from {DEFAULT_BASE_URL}/#pricing). {detail}".strip()
    if status == 401:
        return f"Invalid API key. {detail}".strip()
    return f"HTTP {status}: {detail}"


class Paycheck:
    """Synchronous client. Thread-safe; no shared state besides configuration."""

    def __init__(self, api_key: Optional[str] = None, base_url: Optional[str] = None,
                 preview_fallback: bool = True, timeout: float = 20.0) -> None:
        self.api_key = api_key if api_key is not None else (os.environ.get("PAYCHECK_API_KEY", "").strip() or None)
        self.base_url = (base_url or os.environ.get("PAYCHECK_BASE_URL", "").strip() or DEFAULT_BASE_URL).rstrip("/")
        self.preview_fallback = preview_fallback
        self.timeout = timeout

    @property
    def uses_api_key(self) -> bool:
        return bool(self.api_key)

    # ---- public API ---------------------------------------------------------------------------
    def verify_payment(self, chain: str, to: str, amount: Number, *, token: Optional[str] = None,
                       tolerance: Optional[Number] = None, since: Optional[Number] = None,
                       tx_hash: Optional[str] = None, reference: Optional[str] = None,
                       min_confirmations: Optional[int] = None, aggregate: Optional[bool] = None) -> Dict[str, Any]:
        """Did ``amount`` USDT/USDC reach ``to`` on ``chain``?

        chain: tron | ethereum | base | bsc | polygon | arbitrum | solana (aliases: trc20, erc20, bep20, sol).
        Returns a dict with ``paid`` (bool) and ``status`` (paid, overpaid, partial, confirming, pending,
        failed, already_claimed), plus ``tx_hash``, ``from``, ``confirmations``, ``explorer_url``.
        Pass ``reference`` (your order id) so one transfer can only pay one order.
        """
        params = _clean(dict(chain=chain, to=to, amount=amount, token=token, tolerance=tolerance, since=since,
                             tx_hash=tx_hash, reference=reference, min_confirmations=min_confirmations,
                             aggregate=aggregate))
        return self._call("/v1/payment/verify", "verify", params)

    def check_address(self, address: str, network: Optional[str] = None, memo: Optional[str] = None) -> Dict[str, Any]:
        """Validate a crypto address: checksum, networks, wrong-network & memo warnings, OFAC flag."""
        return self._call("/v1/address/check", "address", _clean(dict(address=address, network=network, memo=memo)))

    def preview(self, endpoint: str, input: Dict[str, Any]) -> Dict[str, Any]:
        """Free, rate-limited real call. ``endpoint`` is "verify" or "address"."""
        return self._request("POST", "/preview", body={"endpoint": endpoint, "input": _clean(input)})

    def chains(self) -> Dict[str, Any]:
        """Supported chains, tokens and contracts (free)."""
        return self._request("GET", "/v1/chains")

    # ---- internals ----------------------------------------------------------------------------
    def _call(self, path: str, preview_name: str, params: Dict[str, Any]) -> Dict[str, Any]:
        if not self.api_key and self.preview_fallback:
            return self.preview(preview_name, params)
        return self._request("GET", path, query=params)

    def _request(self, method: str, path: str, query: Optional[Dict[str, Any]] = None,
                 body: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        url = self.base_url + path
        if query:
            url += "?" + urllib.parse.urlencode({k: _q(v) for k, v in query.items()})
        headers = {"Accept": "application/json", "User-Agent": f"stablecoin-paycheck-py/{__version__}"}
        data = None
        if body is not None:
            data = json.dumps(body, default=str).encode()
            headers["Content-Type"] = "application/json"
        if self.api_key:
            headers["Authorization"] = f"Bearer {self.api_key}"
        req = urllib.request.Request(url, data=data, headers=headers, method=method)
        try:
            with urllib.request.urlopen(req, timeout=self.timeout) as resp:
                raw = resp.read().decode("utf-8", "replace")
                return json.loads(raw) if raw else {}
        except urllib.error.HTTPError as e:
            raw = e.read().decode("utf-8", "replace")
            try:
                parsed: Any = json.loads(raw)
            except ValueError:
                parsed = raw
            raise PaycheckError(_describe(e.code, parsed), e.code, parsed) from None
        except (urllib.error.URLError, TimeoutError, OSError) as e:
            raise PaycheckError(f"Request to {path} failed: {e}", 0, None) from None


class AsyncPaycheck:
    """Asyncio wrapper (runs the zero-dependency sync client in a worker thread)."""

    def __init__(self, *args: Any, **kwargs: Any) -> None:
        self._sync = Paycheck(*args, **kwargs)

    @property
    def uses_api_key(self) -> bool:
        return self._sync.uses_api_key

    async def verify_payment(self, *args: Any, **kwargs: Any) -> Dict[str, Any]:
        return await asyncio.to_thread(self._sync.verify_payment, *args, **kwargs)

    async def check_address(self, *args: Any, **kwargs: Any) -> Dict[str, Any]:
        return await asyncio.to_thread(self._sync.check_address, *args, **kwargs)

    async def preview(self, endpoint: str, input: Dict[str, Any]) -> Dict[str, Any]:
        return await asyncio.to_thread(self._sync.preview, endpoint, input)

    async def chains(self) -> Dict[str, Any]:
        return await asyncio.to_thread(self._sync.chains)


def verify_payment(chain: str, to: str, amount: Number, **kwargs: Any) -> Dict[str, Any]:
    """One-shot helper using env configuration (PAYCHECK_API_KEY / free preview)."""
    return Paycheck().verify_payment(chain, to, amount, **kwargs)


def check_address(address: str, network: Optional[str] = None, memo: Optional[str] = None) -> Dict[str, Any]:
    """One-shot helper using env configuration (PAYCHECK_API_KEY / free preview)."""
    return Paycheck().check_address(address, network, memo)
