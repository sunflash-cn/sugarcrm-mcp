# SugarMCP

**Bring the Model Context Protocol to your SugarCRM — free and open source.**

SugarMCP is a drop-in SugarCRM plugin that turns your CRM into an MCP
(Model Context Protocol) server. Install it with the built-in Module Loader,
create an API key, and any MCP-compatible AI client (Claude Desktop, Cursor,
custom agents…) can securely read and — if you allow it — write your CRM data.
No extra servers, no remote integrations to maintain.

> Free & open-source under the [MIT License](LICENSE). Optional professional
> services are available separately — see [Professional Services](#professional-services).

## Why SugarMCP

- **Zero infrastructure** — runs inside SugarCRM, uses the native Bean/DB layer.
- **Secure by design** — a single API key lives in `$sugar_config['mcp_key']` (written to `config_override.php` on install), never stored in the database.
- **Simple access control** — set `mcp_access_type` to `read` for read-only or `read_write` (default) for full access; disable the service with `mcp_disabled = true`.
- **Broad compatibility** — SugarCRM 7 through 25 (CE/Pro/Corp/Ent/Ult/Sell/Serve/Français).
- **Bilingual UI** — ships with English and Simplified Chinese language packs.

## Quick start

1. **Get the package** — download `sugarcrm-mcp.zip` from this repository (it is committed at the repo root), or build it yourself with `php build.php`.
2. **Admin → Module Loader → Upload & Install** the zip.
3. **Admin → Repair → Quick Repair and Rebuild** (registers the entry point).
4. The API key is generated automatically during install and written to
   `config_override.php` as `$sugar_config['mcp_key']`. Retrieve it from the
   instance-root file `SugarMCP_api_key.txt` or the SugarCRM log
   (`[SugarMCP] 已自动生成 API Key:`). You may replace it with your own value.
5. Point your MCP client at the endpoint: `https://<your-crm>/index.php?entryPoint=sugarmcp`

Your AI client can now **read** (and, with a read/write key, **write**) your CRM
data through the MCP tools.

Full step-by-step install & usage guide: see [docs/usage.md](docs/usage.md).

## Provided MCP tools

`whoami`, `list_modules`, `describe_module`, `search`, `get_record`,
`get_relationships`, `create_record`, `update_record`, `delete_record`.
Write tools require a read/write key.

## Architecture

Replaces the older standalone webman site. SugarCRM itself is now the MCP
server, operating directly on its own instance data.

## Professional Services

SugarMCP is free and open source so you can self-host and evaluate it without
friction. When you're ready to run it in production, **paid services** are
available separately — delivered by the same author who built the plugin.

### 1. Deployment & Hardening
- End-to-end installation on your SugarCRM instance (7 – 25, any flavor)
- Version-specific compatibility tuning and a pre-go-live health check
- Secure exposure: reverse-proxy / SSO auth, CORS origin restriction, audit logging
- API-key scoping review (read-only vs read/write) and rotation guidance

### 2. Custom Development
- New MCP tools tailored to your custom modules and business logic
- Field-level / module-level access policies beyond the built-in read/write split
- Hooks into your existing workflows (approval, sync, notifications)
- Integration with your AI stack: agents, RAG pipelines, automations

### 3. Maintenance & Support
- Timely security patches and SugarCRM upgrade compatibility
- Health monitoring, log reviews, and incident response
- Priority support with optional SLA
- Periodic review of key usage and access audit

### How to engage
Contact **jerryli999@qq.com**, or open an issue on this repository for a scoped
quote. Self-hosting stays free — you only pay for the services above.

## Documentation

- English usage guide: [docs/usage.md](docs/usage.md)
- 中文使用文档: [docs/usage.zh-CN.md](docs/usage.zh-CN.md)

## Repository layout

```
sugarcrm-mcp/
├── build.php              # package builder: php build.php → sugarcrm-mcp.zip
├── LICENSE                # MIT
├── README.md              # this file (English)
├── README.zh-CN.md        # 中文介绍
├── docs/
│   ├── usage.md           # English usage guide
│   └── usage.zh-CN.md     # 中文使用文档
└── package/               # Module Loader package source
    ├── manifest.php
    ├── README.md          # install / usage guide (bundled in the zip)
    ├── LICENSE
    └── custom/            # entry point + EntryPointRegistry registration (no DB module)
```

## License

MIT — see [LICENSE](LICENSE).
