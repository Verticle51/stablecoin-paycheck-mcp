/**
 * Minimal, dependency-free MCP server (stdio transport, newline-delimited JSON-RPC 2.0).
 * Tools: verify_stablecoin_payment, check_crypto_address, list_supported_chains.
 */
import { createInterface } from "node:readline";
import { Paycheck, VERSION, DEFAULT_BASE_URL } from "./client.js";
const SUPPORTED_PROTOCOLS = ["2025-11-25", "2025-06-18", "2025-03-26", "2024-11-05"];
export const TOOLS = [
    {
        name: "verify_stablecoin_payment",
        title: "Verify USDT/USDC payment",
        description: "Check whether a USDT or USDC payment arrived at an address on Tron (TRC20), Ethereum (ERC20), Base, BSC (BEP20), " +
            "Polygon, Arbitrum or Solana. Returns status (paid, overpaid, partial, confirming, pending, failed, already_claimed), " +
            "tx hash, sender, confirmations and an explorer link. Pass `reference` (order id) so one transfer can only pay one order. " +
            "Read-only: never moves funds.",
        inputSchema: {
            type: "object",
            properties: {
                chain: {
                    type: "string",
                    description: "tron | ethereum | base | bsc | polygon | arbitrum | solana (aliases: trc20, erc20, bep20, sol)",
                },
                to: { type: "string", description: "Receiving address (merchant wallet)" },
                amount: { type: "string", description: "Expected amount in token units, e.g. \"29.99\"" },
                token: { type: "string", enum: ["USDT", "USDC"], description: "Default: USDT on tron/ethereum/bsc, USDC elsewhere" },
                tolerance: { type: "string", description: "Accept amount ± tolerance (default 0)" },
                since: { type: "string", description: "Only count transfers after this time (unix seconds or ISO-8601). Default: last 60 minutes" },
                tx_hash: { type: "string", description: "Check this specific transaction instead of scanning" },
                reference: { type: "string", description: "Your order id; enables the replay guard" },
                min_confirmations: { type: "integer", minimum: 0, maximum: 200, description: "Override required confirmations" },
                aggregate: { type: "boolean", description: "Sum several transfers (split payments)" },
            },
            required: ["chain", "to", "amount"],
            additionalProperties: false,
        },
        run: (pc, a) => pc.verifyPayment(a),
    },
    {
        name: "check_crypto_address",
        title: "Validate crypto address",
        description: "Validate a crypto address before sending: checksum (EIP-55, base58check, bech32/bech32m, TON CRC16), detected networks, " +
            "WRONG NETWORK warning (e.g. a 0x address for TRC20), memo/destination-tag requirement, and OFAC sanctioned-wallet match. " +
            "Supports EVM chains, Tron, Bitcoin, Litecoin, Dogecoin, Solana, XRP and TON.",
        inputSchema: {
            type: "object",
            properties: {
                address: { type: "string", description: "The address to validate" },
                network: { type: "string", description: "Intended network: ERC20, TRC20, BEP20, SOL, BTC, XRP, TON..." },
                memo: { type: "string", description: "Memo / destination tag, if any" },
            },
            required: ["address"],
            additionalProperties: false,
        },
        run: (pc, a) => pc.checkAddress(a),
    },
    {
        name: "list_supported_chains",
        title: "List supported chains",
        description: "List the chains, tokens and contract addresses that verify_stablecoin_payment supports. Free.",
        inputSchema: { type: "object", properties: {}, additionalProperties: false },
        run: (pc) => pc.chains(),
    },
];
const INSTRUCTIONS = "Use verify_stablecoin_payment to confirm a customer's USDT/USDC payment before fulfilling an order " +
    "(poll every 10-30 s while status is pending or confirming). Use check_crypto_address before sending funds. " +
    `Without PAYCHECK_API_KEY the server uses the free preview (a few calls per day); keys: ${DEFAULT_BASE_URL}/#pricing`;
export async function handle(msg, pc) {
    const id = msg.id;
    const method = msg.method;
    const isRequest = id !== undefined && id !== null;
    const ok = (result) => ({ jsonrpc: "2.0", id, result });
    const fail = (code, message) => ({ jsonrpc: "2.0", id: id ?? null, error: { code, message } });
    if (!method)
        return isRequest ? fail(-32600, "Invalid request") : null;
    if (!isRequest)
        return null; // notifications (initialized, cancelled, ...) need no reply
    switch (method) {
        case "initialize": {
            const asked = msg.params?.protocolVersion;
            return ok({
                protocolVersion: asked && SUPPORTED_PROTOCOLS.includes(asked) ? asked : SUPPORTED_PROTOCOLS[0],
                capabilities: { tools: { listChanged: false } },
                serverInfo: { name: "stablecoin-paycheck", title: "Stablecoin Payment Check", version: VERSION },
                instructions: INSTRUCTIONS,
            });
        }
        case "ping":
            return ok({});
        case "tools/list":
            return ok({
                tools: TOOLS.map(({ name, title, description, inputSchema }) => ({
                    name,
                    title,
                    description,
                    inputSchema,
                    annotations: { title, readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: true },
                })),
            });
        case "tools/call": {
            const p = (msg.params ?? {});
            const tool = TOOLS.find((t) => t.name === p.name);
            if (!tool)
                return fail(-32602, `Unknown tool: ${String(p.name)}`);
            try {
                const result = await tool.run(pc, (p.arguments ?? {}));
                return ok({
                    content: [{ type: "text", text: JSON.stringify(result, null, 2) }],
                    structuredContent: result,
                    isError: false,
                });
            }
            catch (err) {
                const e = err;
                const body = { error: e.message ?? String(err), status: e.status ?? null, details: e.body ?? null };
                return ok({ content: [{ type: "text", text: JSON.stringify(body, null, 2) }], isError: true });
            }
        }
        case "resources/list":
            return ok({ resources: [] });
        case "prompts/list":
            return ok({ prompts: [] });
        default:
            return fail(-32601, `Method not found: ${method}`);
    }
}
/** Run the stdio server until stdin closes. */
export function serve(pc = new Paycheck()) {
    const write = (obj) => process.stdout.write(JSON.stringify(obj) + "\n");
    const rl = createInterface({ input: process.stdin, crlfDelay: Infinity });
    rl.on("line", async (line) => {
        if (!line.trim())
            return;
        let msg;
        try {
            msg = JSON.parse(line);
        }
        catch {
            return write({ jsonrpc: "2.0", id: null, error: { code: -32700, message: "Parse error" } });
        }
        const batch = Array.isArray(msg) ? msg : [msg];
        const replies = (await Promise.all(batch.map((m) => handle(m, pc)))).filter(Boolean);
        if (replies.length)
            write(Array.isArray(msg) ? replies : replies[0]);
    });
    rl.on("close", () => process.exit(0));
    process.stderr.write(`stablecoin-paycheck MCP ${VERSION} ready (${pc.usesApiKey ? "API key" : "free preview mode"}, ${pc.baseUrl})\n`);
}
