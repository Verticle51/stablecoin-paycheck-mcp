# Stdio MCP server. Zero runtime dependencies: dist/ is prebuilt and committed.
FROM node:22-alpine
WORKDIR /app
COPY package.json README.md LICENSE ./
COPY dist ./dist
ENV NODE_ENV=production
# Optional: -e PAYCHECK_API_KEY=sk_live_... (without it the free preview is used)
ENTRYPOINT ["node", "dist/cli.js"]
