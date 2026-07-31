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
   entry point).

## Obtain the API Key

During install, SugarMCP generates an API key and writes it to
`config_override.php` as `$sugar_config['mcp_key']`. To retrieve it:

- Instance-root file `SugarMCP_api_key.txt` (created at install, mode 600), or
- SugarCRM log line: `[SugarMCP] 已自动生成 API Key: <key>`.

You may replace the value with your own strong secret by editing
`config_override.php`. To restrict the key to read-only, set
`$sugar_config['mcp_access_type'] = 'read';` (default is `read_write`).
To disable the service entirely, set `$sugar_config['mcp_disabled'] = true;`.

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

> **Heads-up — `Authorization` behind a proxy:** some reverse proxies (e.g.
> Nginx / PHP-FPM) drop the `Authorization` header before it reaches PHP, so
> `Bearer` auth returns `401 Unauthorized`. If that happens, switch the header
> to `X-API-Key: <API_KEY>` (equally supported), or configure the proxy to
> forward it: `proxy_set_header Authorization $http_authorization;`.

## Tools provided

| Tool | Description | Access |
|---|---|---|
| `sugarcrm_whoami` | Key identity & server info | any |
| `sugarcrm_list_modules` | List available modules | any |
| `sugarcrm_describe_module` | Describe module fields | any |
| `sugarcrm_search` | Search records (keyword / filter / paging) | any |
| `sugarcrm_report` | Aggregate report (group_by + sum) | any |
| `sugarcrm_get_record` | Get a single record | any |
| `sugarcrm_get_relationships` | Get related records | any |
| `sugarcrm_create_record` | Create a record | read_write |
| `sugarcrm_update_record` | Update a record | read_write |
| `sugarcrm_delete_record` | Delete a record | read_write |

## Security

- The API key is stored only in `config_override.php` (not in the database), so
  it never leaks through the MCP data tools.
- Access level is controlled by `mcp_access_type` (`read` or `read_write`).
- The endpoint sends CORS `*` headers. For internal use, restrict origin at the
  web-server / reverse-proxy layer.
- Disable the service at any time with `mcp_disabled = true`.

## Help & contact

Questions or production deployments: **jerryli999@qq.com**, or open an issue
on the repository.

## License

Released under the MIT License. See `LICENSE`.
