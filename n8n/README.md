# n8n template: Verify USDT/USDC crypto payments (TRC20, Base, Solana) and route paid vs pending

Import `verify-stablecoin-payment.json`: in n8n, open **Workflows → Import from File**, or paste the JSON onto the canvas.

**Webhook Trigger → Verify Stablecoin Payment → IF Paid / Pending.** Setup notes are inside the workflow, on a sticky note.

Example call once the workflow is active:

```bash
curl -X POST "https://YOUR-N8N/webhook/verify-stablecoin-payment" \
  -H "Content-Type: application/json" \
  -d '{"chain":"tron","to":"TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE","amount":"29.99","reference":"order-1042"}'
```
