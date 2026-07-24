# SugarMCP —— 使用文档（中文）

本指南介绍如何在你的 SugarCRM 实例中安装 SugarMCP，并接入兼容 MCP 的 AI 客户端。
项目概览见 [../README.zh-CN.md](../README.zh-CN.md)。

## 兼容版本

SugarCRM **7 – 25**（CE / Pro / Corp / Ent / Ult / Sell / Serve / Français）。
纯 PHP 编写，无 PHP 8 专属语法，对旧版本友好。

## 安装

1. **Admin → Module Loader → Upload** 上传 `sugarcrm-mcp.zip`，然后点击 **Install**。
2. **Admin → Repair → Quick Repair and Rebuild**（必须执行，用于注册模块与入口点）。
3. **MCP Keys** 模块会出现在顶部导航 / All Modules 中。

> 你可以从仓库根目录获取 `sugarcrm-mcp.zip`，或在项目根目录用 `php build.php` 自行构建。

## 创建 API Key

打开 **MCP Keys → Create**：

- **Name** —— 便于识别的名称（例如 "Claude Desktop"）。
- **Access** —— `Read only`（只读）或 `Read / Write`（读写，允许创建/更新/删除）。
- **Status** —— `Active`（启用）。
- 保存后，**DetailView 会一次性展示完整 API Key**（形如 `smcp_xxxx…xxxx`）—— 请立即复制。
  之后仅显示预览（`smcp_Ab12…wxyz`），明文密钥永不存储。
- 可随时停用或删除该 Key 来撤销权限。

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

- API Key 仅以 HMAC-SHA256 哈希存储，明文仅展示一次。
- 每个 Key 拥有独立的只读 / 读写、启用 / 停用状态。
- 端点默认返回 CORS `*` 头。内网使用时，请在 Web 服务器 / 反向代理层限制来源。
- MCP 数据工具被禁止操作内部 `MCPKeys` 模块，因此 Key 哈希绝不会通过 API 泄露。

## 帮助与联系

如有疑问或需要生产环境部署，请联系 **jerryli999@qq.com**，或在本仓库提交 Issue。
