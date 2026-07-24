# SugarMCP — MCP Server inside SugarCRM

SugarMCP embeds a Model Context Protocol (MCP) server directly inside your
SugarCRM instance. After installing the module, SugarCRM itself becomes the
MCP server — no separate process and no remote REST calls. AI clients (Claude
Desktop, Cursor, custom agents, etc.) can read and — when permitted — write
your CRM data through a clean, authenticated API.

## Compatibility

SugarCRM **7 – 25** (CE / Pro / Corp / Ent / Ult / Sell / Serve / Français).
Pure PHP, no PHP 8-only syntax, friendly to older versions.

## Install

1. **Admin → Module Loader → Upload** `sugarcrm-mcp.zip`, then click **Install**.
2. **Admin → Repair → Quick Repair and Rebuild** (required to register the
   module and the entry point).
3. The **MCP Keys** module appears in the top nav / All Modules.

## Create an API Key

Open **MCP Keys → Create**:

- **Name** — a label you'll recognise (e.g. "Claude Desktop").
- **Access** — `Read only` or `Read / Write` (write allows create/update/delete).
- **Status** — `Active`.
- After saving, the **DetailView shows the full API Key once** (looks like
  `smcp_xxxx…xxxx`) — copy it immediately. After that only a preview is shown
  (`smcp_Ab12…wxyz`) and the raw key is never stored.
- Revoke anytime by deactivating or deleting the key.

## MCP Endpoint

```
https://<your-sugarcrm>/index.php?entryPoint=sugarmcp
```

- Transport: MCP Streamable HTTP (JSON mode)
- Auth: `Authorization: Bearer <API_KEY>` or `X-API-Key: <API_KEY>`

## Client config (Claude Desktop / any MCP client)

```json
{
  "mcpServers": {
    "sugarcrm": {
      "url": "https://<your-sugarcrm>/index.php?entryPoint=sugarmcp",
      "headers": { "Authorization": "Bearer smcp_YOUR_KEY" }
    }
  }
}
```

> Some clients use `transport: "streamable-http"` with a `headers` field;
> follow your client's documentation.

## Tools provided

| Tool | Description | Access |
|---|---|---|
| `sugarcrm_whoami` | Key identity & server info | any |
| `sugarcrm_list_modules` | List available modules | any |
| `sugarcrm_describe_module` | Describe module fields | any |
| `sugarcrm_search` | Search records (keyword / filter / paging) | any |
| `sugarcrm_get_record` | Get a single record | any |
| `sugarcrm_get_relationships` | Get related records | any |
| `sugarcrm_create_record` | Create a record | read_write |
| `sugarcrm_update_record` | Update a record | read_write |
| `sugarcrm_delete_record` | Delete a record | read_write |

## Security

- API keys are stored only as HMAC-SHA256 hashes; the plaintext is shown once.
- Each key has an independent read-only / read-write and active / inactive state.
- The endpoint sends CORS `*` headers. For internal use, restrict origin at the
  web-server / reverse-proxy layer.
- The MCP data tools are blocked from touching the internal `MCPKeys` module,
  so key hashes can never leak through the API.

## Help & contact

Questions or production deployments: **jerryli999@qq.com**, or open an issue
on the repository.

## License

Released under the MIT License. See `LICENSE`.
