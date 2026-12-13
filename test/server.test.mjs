// End-to-end: the official MCP SDK client talks to our zero-dependency server over stdio,
// which calls a local mock of the Paycheck API.
import { test, before, after } from "node:test";
import assert from "node:assert/strict";
import http from "node:http";
import { Client } from "@modelcontextprotocol/sdk/client/index.js";
import { StdioClientTransport } from "@modelcontextprotocol/sdk/client/stdio.js";
import { Paycheck } from "../dist/index.js";

const seen = [];
let base;
const mock = http.createServer((req, res) => {
  let body = "";
  req.on("data", (c) => (body += c));
  req.on("end", () => {
    seen.push({ method: req.method, url: req.url, auth: req.headers.authorization, body });
    const send = (code, obj) => { res.writeHead(code, { "content-type": "application/json" }); res.end(JSON.stringify(obj)); };
    const u = new URL(req.url, "http://x");
    if (u.pathname === "/preview") {
      const b = JSON.parse(body);
      if (b.input.to === "LIMIT") return send(429, { error: "preview_limit_reached", message: "Free previews used up for today." });
      return send(200, { paid: true, status: "paid", via: "preview", echo: b, preview: { remaining_today: 4, limit_per_day: 5 } });
    }
    if (u.pathname === "/v1/payment/verify") {
      if (req.headers.authorization !== "Bearer sk_live_test") return send(401, { error: "invalid_api_key" });
      return send(200, { paid: false, status: "pending", via: "key", query: Object.fromEntries(u.searchParams) });
    }
    if (u.pathname === "/v1/address/check") return send(200, { valid: true, valid_for_network: false, warnings: ["WRONG NETWORK"] });
    if (u.pathname === "/v1/chains") return send(200, { chains: ["tron", "base"] });
    send(404, { detail: "nope" });
  });
});

before(async () => {
  await new Promise((r) => mock.listen(0, "127.0.0.1", r));
  base = `http://127.0.0.1:${mock.address().port}`;
});
after(() => mock.close());

async function connect(env) {
  const transport = new StdioClientTransport({
    command: process.execPath,
    args: ["dist/cli.js"],
    env: { PATH: process.env.PATH, PAYCHECK_BASE_URL: base, ...env },
    stderr: "pipe",
  });
  const client = new Client({ name: "test", version: "0.0.0" });
  await client.connect(transport);
  return client;
}

test("lists tools with read-only annotations", async () => {
  const c = await connect({});
  const { tools } = await c.listTools();
  assert.deepEqual(tools.map((t) => t.name), ["verify_stablecoin_payment", "check_crypto_address", "list_supported_chains"]);
  assert.equal(tools[0].annotations.readOnlyHint, true);
  assert.deepEqual(tools[0].inputSchema.required, ["chain", "to", "amount"]);
  await c.close();
});

test("no key -> automatic /preview fallback", async () => {
  const c = await connect({});
  const r = await c.callTool({ name: "verify_stablecoin_payment", arguments: { chain: "trc20", to: "TQn9", amount: "29.99", reference: "order-1" } });
  assert.equal(r.isError, false);
  assert.equal(r.structuredContent.via, "preview");
  assert.deepEqual(r.structuredContent.echo, { endpoint: "verify", input: { chain: "trc20", to: "TQn9", amount: "29.99", reference: "order-1" } });
  await c.close();
});

test("with PAYCHECK_API_KEY -> paid endpoint with Bearer header", async () => {
  const c = await connect({ PAYCHECK_API_KEY: "sk_live_test" });
  const r = await c.callTool({ name: "verify_stablecoin_payment", arguments: { chain: "base", to: "0xabc", amount: "5", aggregate: true } });
  assert.equal(r.structuredContent.via, "key");
  assert.deepEqual(r.structuredContent.query, { chain: "base", to: "0xabc", amount: "5", aggregate: "true" });
  await c.close();
});

test("preview limit surfaces a helpful tool error, not a crash", async () => {
  const c = await connect({});
  const r = await c.callTool({ name: "verify_stablecoin_payment", arguments: { chain: "tron", to: "LIMIT", amount: "1" } });
  assert.equal(r.isError, true);
  assert.match(r.content[0].text, /PAYCHECK_API_KEY/);
  const ok = await c.callTool({ name: "list_supported_chains", arguments: {} });
  assert.deepEqual(ok.structuredContent.chains, ["tron", "base"]);
  await c.close();
});

test("SDK: checkAddress via key, bad key raises PaycheckError", async () => {
  const pc = new Paycheck({ apiKey: "sk_live_test", baseUrl: base });
  const a = await pc.checkAddress({ address: "0xd8dA", network: "TRC20" });
  assert.equal(a.valid_for_network, false);
  const bad = new Paycheck({ apiKey: "sk_live_wrong", baseUrl: base });
  await assert.rejects(() => bad.verifyPayment({ chain: "tron", to: "T", amount: 1 }), (e) => e.name === "PaycheckError" && e.status === 401);
  const last = seen.at(-1);
  assert.equal(last.auth, "Bearer sk_live_wrong");
});
