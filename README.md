# SugarMCP

**Bring the Model Context Protocol to your SugarCRM — free and open source.**

SugarMCP is a drop-in SugarCRM plugin that turns your CRM into an MCP
(Model Context Protocol) server. Install it with the built-in Module Loader,
create an API key, and any MCP-compatible AI client (Claude Desktop, Cursor,
custom agents…) can securely read and — if you allow it — write your CRM data.
No extra servers, no remote integrations to maintain.

> Free & open-source under the [MIT License](LICENSE). Professional services are
> offered separately — see [Professional Services](#professional-services).

## Why SugarMCP

- **Zero infrastructure** — runs inside SugarCRM, uses the native Bean/DB layer.
- **Secure by design** — keys are HMAC-SHA256 hashed, shown only once, and can
  be revoked per key.
- **Granular access** — each key is read-only or read/write, active or inactive.
- **Broad compatibility** — SugarCRM 7 through 25 (CE/Pro/Corp/Ent/Ult/Sell/
  Serve/Français).
- **Bilingual UI** — ships with English and Simplified Chinese language packs.

## Quick start

1. **Get the package** — download `sugarcrm-mcp.zip` from this repository (it is
   committed at the repo root), or build it yourself with `php build.php`.
2. **Admin → Module Loader → Upload & Install** the zip.
3. **Admin → Repair → Quick Repair and Rebuild** (registers the module + entry point).
4. Create an API Key under the **MCP Keys** module (copy the key — it is shown only once).
5. Point your MCP client at the endpoint:
   `https://<your-crm>/index.php?entryPoint=sugarmcp`

Your AI client can now **read** (and, with a read/write key, **write**) your CRM
data through the MCP tools. Full install & usage guide:
see [`package/README.md`](package/README.md).

## Provided MCP tools

`whoami`, `list_modules`, `describe_module`, `search`, `get_record`,
`get_relationships`, `create_record`, `update_record`, `delete_record`.
Write tools require a read/write key.

## Architecture

Replaces the older standalone webman site. SugarCRM itself is now the MCP
server, operating directly on its own instance data.

## Professional Services（付费专业服务）

SugarMCP is free and open source so you can self-host and evaluate it without
friction. When you're ready to run it in production, **paid services** are
available separately — delivered by the same author who built the plugin.

### 1. Deployment & Hardening（部署与加固）
- End-to-end installation on your SugarCRM instance (7 – 25, any flavor)
- Version-specific compatibility tuning and a pre-go-live health check
- Secure exposure: reverse-proxy / SSO auth, CORS origin restriction, audit logging
- API-key scoping review (read-only vs read/write) and rotation guidance

### 2. Custom Development（二次开发）
- New MCP tools tailored to your custom modules and business logic
- Field-level / module-level access policies beyond the built-in read/write split
- Hooks into your existing workflows (approval, sync, notifications)
- Integration with your AI stack: agents, RAG pipelines, automations

### 3. Maintenance & Support（维护与支持）
- Timely security patches and SugarCRM upgrade compatibility
- Health monitoring, log reviews, and incident response
- Priority support with optional SLA
- Periodic review of key usage and access audit

### How to engage
Open an issue on this repository, or reach out via the contact in the
repository for a scoped quote. Self-hosting stays free — you only pay for the
services above.

> 中文：本插件永久免费开源；如需**生产级部署、定制二次开发或长期维护支持**，
> 可经仓库 Issue 联系作者获取报价。引流靠开源，服务收费用。

## Repository layout

```
sugarcrm-mcp/
├── build.php              # package builder: php build.php → sugarcrm-mcp.zip
├── LICENSE                # MIT
├── README.md              # this file (GitHub / project)
└── package/               # Module Loader package source
    ├── manifest.php
    ├── README.md          # install / usage guide (bundled in the zip)
    ├── LICENSE
    ├── modules/MCPKeys/   # MCPKeys management module (Bean / vardefs / views / languages)
    └── custom/            # entry point + registrations (EntryPoint / Include / Menu / Language)
```

## License

MIT — see [LICENSE](LICENSE).

---

<中文简介>

SugarMCP 是一个可直接装入 SugarCRM 的开源插件，让 CRM 自身成为 MCP 服务器，
AI 客户端经 API Key 鉴权后即可读写本实例数据。

本仓库代码采用 **MIT 协议免费开源**，用于引流与社区共建；配套的**付费专业服务**
（安装调优、定制工具、安全加固、AI 集成等）另行提供，欢迎通过仓库 Issue 联系。

语言包：内置 **英文（en_us）** 与 **简体中文（zh-CN）** 两套。
