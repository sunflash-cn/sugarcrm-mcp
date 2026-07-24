# SugarMCP

**把 Model Context Protocol 带进你的 SugarCRM —— 免费且开源。**

SugarMCP 是一个可直接装入 SugarCRM 的插件，让你的 CRM 自身成为 MCP
（Model Context Protocol）服务器。用内置的 Module Loader 安装、创建一个 API Key，
任何兼容 MCP 的 AI 客户端（Claude Desktop、Cursor、自定义 Agent…）即可在鉴权后
安全地**读取**、并在你允许时**写入**你的 CRM 数据。无需额外服务器，无需维护远程集成。

> 基于 [MIT 协议](LICENSE) 免费开源。另有**付费专业服务**可选 —— 见 [付费专业服务](#付费专业服务)。

## 为什么选 SugarMCP

- **零基础设施** —— 运行在 SugarCRM 内部，使用原生 Bean/DB 层。
- **安全设计** —— 密钥以 HMAC-SHA256 哈希存储，仅展示一次，可按 Key 撤销。
- **细粒度权限** —— 每个 Key 可设为只读或读写、启用或停用。
- **广泛兼容** —— SugarCRM 7 至 25（CE/Pro/Corp/Ent/Ult/Sell/Serve/Français）。
- **双语界面** —— 内置英文（en_us）与简体中文（zh-CN）语言包。

## 快速开始

1. **获取安装包** —— 从本仓库根目录下载 `sugarcrm-mcp.zip`（已随仓库提交），或用 `php build.php` 自行构建。
2. **Admin → Module Loader → Upload & Install** 上传并安装 zip。
3. **Admin → Repair → Quick Repair and Rebuild**（注册模块与入口点）。
4. 在 **MCP Keys** 模块下创建 API Key（请复制密钥 —— 仅展示一次）。
5. 将 MCP 客户端指向端点：`https://<你的CRM>/index.php?entryPoint=sugarmcp`

配置完成后，AI 客户端即可通过该 Key **读取**（读写 Key 还可**写入**）你的 CRM 数据。

完整安装与使用步骤见 [docs/usage.zh-CN.md](docs/usage.zh-CN.md)。

## 提供的 MCP 工具

`whoami`、`list_modules`、`describe_module`、`search`、`get_record`、
`get_relationships`、`create_record`、`update_record`、`delete_record`。
写类工具需要读写（read/write）权限的 Key。

## 架构

取代旧版独立 webman 站点。SugarCRM 自身现在就是 MCP 服务器，直接操作本实例数据。

## 付费专业服务

SugarMCP 永久免费开源，方便你自托管与评估。当你准备投入生产环境时，可另行选购
**付费专业服务** —— 由插件的同一作者提供。

### 1. 部署与加固
- 在你的 SugarCRM 实例（7–25，任意版本）上完成端到端安装
- 版本兼容性调优与上线前健康检查
- 安全暴露：反向代理 / SSO 鉴权、CORS 来源限制、审计日志
- API Key 范围评审（只读 vs 读写）与轮换建议

### 2. 二次开发
- 针对你的自定义模块与业务逻辑定制新 MCP 工具
- 超越内置读写拆分的字段级 / 模块级访问策略
- 接入你现有工作流（审批、同步、通知）
- 与你的 AI 技术栈集成：Agent、RAG 流水线、自动化

### 3. 维护与支持
- 及时的安全补丁与 SugarCRM 升级兼容
- 健康监控、日志审查与故障响应
- 可选 SLA 的优先支持
- 定期审查 Key 使用情况与访问审计

### 联系方式
邮箱 **jerryli999@qq.com**，或在本仓库提交 Issue 获取报价。自托管永久免费 —— 你只需为上述服务付费。

## 文档

- English usage guide: [docs/usage.md](docs/usage.md)
- 中文使用文档: [docs/usage.zh-CN.md](docs/usage.zh-CN.md)

## 仓库结构

```
sugarcrm-mcp/
├── build.php              # 打包脚本：php build.php → sugarcrm-mcp.zip
├── LICENSE                # MIT
├── README.md              # 英文介绍
├── README.zh-CN.md        # 本文件（中文介绍）
├── docs/
│   ├── usage.md           # English usage guide
│   └── usage.zh-CN.md     # 中文使用文档
└── package/               # Module Loader 安装包源码
    ├── manifest.php
    ├── README.md          # 安装 / 使用说明（随 zip 一起打包）
    ├── LICENSE
    ├── modules/MCPKeys/   # MCPKeys 管理模块（Bean / vardefs / views / languages）
    └── custom/            # 入口点与注册（EntryPoint / Include / Menu / Language）
```

## 许可证

MIT —— 见 [LICENSE](LICENSE)。
