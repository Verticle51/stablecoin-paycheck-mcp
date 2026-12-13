# Publish checklist (copy-paste, in order)

Everything runs in **Terminal** on your Mac.

## 0. One-time check
```bash
node -v      # needs v18 or newer. If "command not found": install the LTS from https://nodejs.org, then reopen Terminal
python3 -V   # needs 3.9 or newer
```

## 1. Get the code
```bash
cd ~/Downloads
git clone https://github.com/Verticle51/stablecoin-paycheck-mcp.git
cd stablecoin-paycheck-mcp
```

## 2. npm: stablecoin-paycheck-mcp
```bash
npm install          # dev tools only (the published package has zero dependencies)
npm test             # should end with: # pass 5  # fail 0
npm login            # opens the browser; create a free npmjs.com account if needed
npm publish --access public
```
If npm asks for a one-time password, enter the code from your authenticator or email.
Check: https://www.npmjs.com/package/stablecoin-paycheck-mcp

## 3. Official MCP Registry
```bash
brew install mcp-publisher
mcp-publisher login github      # approve in the browser as Verticle51
mcp-publisher publish           # reads server.json
```
Check: `curl -s "https://registry.modelcontextprotocol.io/v0/servers?search=stablecoin-paycheck"`

## 4. PyPI: stablecoin-paycheck
1. Create an account at https://pypi.org/account/register/ and turn on 2FA (required).
2. Go to https://pypi.org/manage/account/token/ → **Add API token** → scope "Entire account" → copy the `pypi-...` token.
```bash
cd python
python3 -m pip install --upgrade build twine
python3 -m build
python3 -m twine check dist/*
python3 -m twine upload dist/*
# username: __token__
# password: paste the pypi-... token (it stays invisible while you paste; press Enter)
cd ..
```
Check: https://pypi.org/project/stablecoin-paycheck/

## 5. Directories (in the browser; copy is in docs/LISTINGS.md)
1. **Glama:** glama.ai/mcp/servers → Add Server → paste the repo URL. Copy the badge it gives you into README.md, then:
   ```bash
   git add README.md && git commit -m "Add Glama badge" && git push
   ```
2. **Smithery:** smithery.ai → sign in with GitHub → Publish/Add server → pick this repo.
3. **mcp.so:** mcp.so → Submit (free option only).
4. **awesome-mcp-servers:** open github.com/punkpeye/awesome-mcp-servers/edit/main/README.md, add the line under "Finance & Fintech" in alphabetical order, then "Propose changes" → "Create pull request" (title and body are in LISTINGS.md).
5. **x402 community directory:** fork github.com/x402eco/website, add the JSON file and the logo (LISTINGS.md §6), and open the PR.
6. **public-apis:** github.com/public-apis/public-apis/edit/master/README.md → Cryptocurrency table → add the row → PR.

## 6. n8n template
1. In n8n: **Workflows → Import from File →** `n8n/verify-stablecoin-payment.json`.
2. Set up the Header Auth credential (sticky note), activate the workflow, and send one test POST.
3. Submit it through the n8n Creator Hub (n8n.io → Creators → submit a template), with the title and description from LISTINGS.md §10.

## 7. Launch posts (optional, when you're ready)
- **Show HN:** news.ycombinator.com/submit (text in LISTINGS.md §8). Best on a weekday around 6–8 AM Arizona time.
- **Product Hunt:** producthunt.com/posts/new (LISTINGS.md §9).

## Releasing a new version later
1. Bump `"version"` in `package.json`, `VERSION` in `src/client.ts` (then `npm run build`), and both places in `server.json`.
2. Bump `version` in `python/pyproject.toml` and `__version__` in `python/stablecoin_paycheck/__init__.py`.
3. Run:
```bash
npm publish && mcp-publisher publish
cd python && rm -rf dist && python3 -m build && python3 -m twine upload dist/*
```
