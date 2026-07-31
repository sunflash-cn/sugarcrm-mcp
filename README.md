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
- **Secure by design** — API keys live in `$sugar_config` (written to `config_override.php` on install), never stored in the database.
- **Simple access control** — set `mcp_access_type` to `read` for read-only or `read_write` (default) for full access; disable the service with `mcp_disabled = true`.
- **Broad compatibility** — SugarCRM 7 through 25 (CE/Pro/Corp/Ent/Ult/Sell/Serve/Français).
- **Bilingual UI** — ships with English and Simplified Chinese language packs.

## Two Editions: Free vs Pro

This repository ships **two editions** that expose the *same 9 MCP tools* and the
*same JSON-RPC protocol*. They differ only in **authentication** and
**data-access scope**.

| Dimension | Free (`package/`) | Pro (`package-pro/`) |
| --- | --- | --- |
| Authentication | Single shared API key (bypasses ACL) | **Dual auth**: API key **+** a bound SugarCRM user |
| Data access | `disable_row_level_security = true` → key holder sees **all** data | Row-level security enforced → data scoped to the bound user's teams/roles |
| User isolation | None — every key shares one permission view | Each key bound to a `user_id`; teams/roles are **isolated per user** |
| Entry point | `sugarmcp` | `sugarmcp_pro` (can coexist with Free) |
| Write control | `access_type` read / read_write | same, with writes denied by default |
| Security posture | Trusts one master key | One key compromised ≠ others; disable a user ⇒ instant revoke |
| Best for | Self-eval / single-admin hosting | Multi-user, role-based access, production compliance |

The **Pro** edition implements the same dual-authentication model used by the
webman-based SugarCRM MCP: the API key authenticates the *client*, and the key's
bound SugarCRM user determines *what data* the request can touch — **never
crossing that user's permissions**. It also carries the same security hardening
(`order_by` SQL-injection guard, validated relationship links, auth on both
`tools/list` and `tools/call`). Setup & config:
[package-pro/README.md](package-pro/README.md).

> Pick **Free** to self-host and evaluate with a single admin key. Pick **Pro**
> when multiple people/roles must each see only their own CRM data.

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

`whoami`, `list_modules`, `describe_module`, `search`, `report`, `get_record`,
`get_relationships`, `create_record`, `update_record`, `delete_record`.
Write tools require a read/write key.

## Architecture

Replaces the older standalone webman site. SugarCRM itself is now the MCP
server, operating directly on its own instance data.

## Professional Services

SugarMCP is free and open source so you can self-host and evaluate it without
friction. The **Pro edition** (`package-pro/`) — dual-auth, per-user data
scoping — is included in this repository for you to deploy yourself. When you're
ready to run it in production, **paid services** are available separately —
delivered by the same author who built the plugin.

### 1. Deployment & Hardening
- End-to-end installation of the **Pro** edition on your SugarCRM instance (7 – 25, any flavor)
- Version-specific compatibility tuning and a pre-go-live health check
- Secure exposure: reverse-proxy / SSO auth, CORS origin restriction, audit logging
- API-key scoping review (per-user keys, read-only vs read/write) and rotation guidance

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
- Pro edition guide: [package-pro/README.md](package-pro/README.md)

## Repository layout

```
sugarcrm-mcp/
├── build.php              # Free edition builder:   php build.php      → sugarcrm-mcp.zip
├── build-pro.php          # Pro edition builder:    php build-pro.php  → sugarcrm-mcp-pro.zip
├── LICENSE                # MIT
├── README.md              # this file (English)
├── README.zh-CN.md        # 中文介绍
├── docs/
│   ├── usage.md           # English usage guide
│   └── usage.zh-CN.md     # 中文使用文档
├── package/               # Module Loader source — Free edition (single key, ACL bypassed)
│   ├── manifest.php
│   ├── README.md          # install / usage guide (bundled in the zip)
│   ├── LICENSE
│   └── custom/            # entry point + EntryPointRegistry registration (no DB module)
└── package-pro/           # Module Loader source — Pro edition (dual auth, per-user data)
    ├── manifest.php       # module key SugarMCPPro / entry point sugarmcp_pro
    ├── README.md          # dual-auth (API key + SugarCRM user) + per-user data guide
    ├── install.php        # generates a default key bound to an admin user
    └── custom/
        ├── EntryPoint/SugarMCPPro/   # Auth / Tools / Server / index (row-level security on)
        └── Extension/.../sugarmcp_pro.php
```

## License

MIT — see [LICENSE](LICENSE).
