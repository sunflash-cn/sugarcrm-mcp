# SugarMCP —— 使用文档（中文）

本指南介绍如何在你的 SugarCRM 实例中安装 SugarMCP，并接入兼容 MCP 的 AI 客户端。
项目概览见 [../README.zh-CN.md](../README.zh-CN.md)。

## 兼容版本

SugarCRM **7 – 25**（CE / Pro / Corp / Ent / Ult / Sell / Serve / Français）。
纯 PHP 编写，无 PHP 8 专属语法，对旧版本友好。

## 安装

1. **Admin → Module Loader → Upload** 上传 `sugarcrm-mcp.zip`，然后点击 **Install**。
2. **Admin → Repair → Quick Repair and Rebuild**（必须执行，用于注册入口点）。

> 你可以从仓库根目录获取 `sugarcrm-mcp.zip`，或在项目根目录用 `php build.php` 自行构建。

## 获取 API Key

安装时 SugarMCP 会自动生成一个 API Key，并写入 `config_override.php` 的
`$sugar_config['mcp_key']`。获取方式：

- 实例根目录文件 `SugarMCP_api_key.txt`（安装时创建，权限 600），或
- SugarCRM 日志中的一行：`[SugarMCP] 已自动生成 API Key: <key>`。

你也可以直接编辑 `config_override.php` 把它替换成自定义的强密钥。
如需限制为只读，设置 `$sugar_config['mcp_access_type'] = 'read';`
（默认 `read_write`）。如需彻底关闭服务，设置 `$sugar_config['mcp_disabled'] = true;`。

## MCP 端点

```
https://<你的CRM>/index.php?entryPoint=sugarmcp
```

- 传输方式：MCP Streamable HTTP（JSON 模式）
- 鉴权：`Authorization: Bearer <API_KEY>` 或 `X-API-Key: <API_KEY>`

## 客户端配置（Claude Desktop / 任意 MCP 客户端）

```json
{
  "mcpServers": {
    "sugarcrm": {
      "url": "https://<你的CRM>/index.php?entryPoint=sugarmcp",
      "headers": { "Authorization": "Bearer smcp_YOUR_KEY" }
    }
  }
}
```

> 部分客户端使用 `transport: "streamable-http"` 并带 `headers` 字段；
> 请以你所使用客户端的文档为准。

## 提供的工具

| 工具 | 说明 | 所需权限 |
|---|---|---|
| `sugarcrm_whoami` | Key 身份与服务器信息 | 任意 |
| `sugarcrm_list_modules` | 列出可用模块 | 任意 |
| `sugarcrm_describe_module` | 描述模块字段 | 任意 |
| `sugarcrm_search` | 搜索记录（关键字 / 筛选 / 分页） | 任意 |
| `sugarcrm_get_record` | 获取单条记录 | 任意 |
| `sugarcrm_get_relationships` | 获取关联记录 | 任意 |
| `sugarcrm_create_record` | 创建记录 | read_write |
| `sugarcrm_update_record` | 更新记录 | read_write |
| `sugarcrm_delete_record` | 删除记录 | read_write |

## 安全说明

- API Key 仅存于 `config_override.php`（不入库），因此绝不会通过 MCP 数据工具泄露。
- 权限级别由 `mcp_access_type`（`read` 或 `read_write`）控制。
- 端点默认返回 CORS `*` 头。内网使用时，请在 Web 服务器 / 反向代理层限制来源。
- 可随时用 `mcp_disabled = true` 关闭服务。

## 帮助与联系

如有疑问或需要生产环境部署，请联系 **jerryli999@qq.com**，或在本仓库提交 Issue。
