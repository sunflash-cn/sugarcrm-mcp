# SugarMCP

**把 Model Context Protocol 带进你的 SugarCRM —— 免费且开源。**

SugarMCP 是一个可直接装入 SugarCRM 的插件，让你的 CRM 自身成为 MCP
（Model Context Protocol）服务器。用内置的 Module Loader 安装、创建一个 API Key，
任何兼容 MCP 的 AI 客户端（Claude Desktop、Cursor、自定义 Agent…）即可在鉴权后
安全地**读取**、并在你允许时**写入**你的 CRM 数据。无需额外服务器，无需维护远程集成。

> 基于 [MIT 协议](LICENSE) 免费开源。另有**付费专业服务**可选 —— 见 [付费专业服务](#付费专业服务)。

## 为什么选 SugarMCP

- **零基础设施** —— 运行在 SugarCRM 内部，使用原生 Bean/DB 层。
- **安全设计** —— API Key 仅存于 `$sugar_config`（安装时写入 `config_override.php`），绝不入库。
- **简单访问控制** —— 设置 `mcp_access_type` 为 `read`（只读）或 `read_write`（默认，读写）；用 `mcp_disabled = true` 关闭服务。
- **广泛兼容** —— SugarCRM 7 至 25（CE/Pro/Corp/Ent/Ult/Sell/Serve/Français）。
- **双语界面** —— 内置英文（en_us）与简体中文（zh-CN）语言包。

## 两个版本：免费版 vs Pro 版

本仓库提供**两个版本**，它们暴露**完全相同的 9 个 MCP 工具**和**同一套
JSON-RPC 协议**；区别只在**鉴权方式**与**数据访问范围**。

| 维度 | 免费版（`package/`） | Pro 版（`package-pro/`） |
| --- | --- | --- |
| 鉴权方式 | 单一共享 API Key（绕过 ACL） | **双重鉴权**：API Key **+** 绑定的 SugarCRM 用户 |
| 数据权限 | `disable_row_level_security = true` → Key 持有者**看全量数据** | 启用行级安全 → 数据按绑定用户的团队/角色权限取用 |
| 用户隔离 | 无 —— 所有 Key 共享同一权限视野 | 每枚 Key 绑定一个 `user_id`，团队/角色数据**彼此隔离** |
| 入口点 | `sugarmcp` | `sugarmcp_pro`（可与免费版并存） |
| 写权限 | `access_type` read / read_write | 同，且默认拒绝写操作 |
| 安全姿态 | 信任整把主 Key | 一把 Key 泄露≠全部；禁用某个用户即瞬时失权 |
| 适用场景 | 自建评估 / 单管理员托管 | 多用户、按职责分权、生产环境合规 |

**Pro 版**实现了与 webman 版 SugarCRM MCP 一致的**双重鉴权**：API Key 认证
*客户端*身份，Key 所绑定的 SugarCRM 用户决定请求*能碰哪些数据* —— **绝不跨越
该用户的数据权限**。同时继承了同样的安全加固（`order_by` 防 SQL 注入、关联
link 校验、`tools/list` 与 `tools/call` 均强制鉴权）。配置与部署见
[package-pro/README.md](package-pro/README.md)。

> 单人自托管评估用**免费版**；多人/多角色、每人只应看到自己 CRM 数据时选 **Pro 版**。

## 快速开始

1. **获取安装包** —— 从本仓库根目录下载 `sugarcrm-mcp.zip`（已随仓库提交），或用 `php build.php` 自行构建。
2. **Admin → Module Loader → Upload & Install** 上传并安装 zip。
3. **Admin → Repair → Quick Repair and Rebuild**（注册入口点）。
4. API Key 在安装时自动生成并写入 `config_override.php`（`$sugar_config['mcp_key']`）。
   可在实例根目录的 `SugarMCP_api_key.txt` 文件或 SugarCRM 日志
   （`[SugarMCP] 已自动生成 API Key:`）中获取。你也可以替换成自定义值。
5. 将 MCP 客户端指向端点：`https://<你的CRM>/index.php?entryPoint=sugarmcp`

配置完成后，AI 客户端即可通过该 Key **读取**（读写 Key 还可**写入**）你的 CRM 数据。

完整安装与使用步骤见 [docs/usage.zh-CN.md](docs/usage.zh-CN.md)。

## 提供的 MCP 工具

`whoami`、`list_modules`、`describe_module`、`search`、`report`、`get_record`、
`get_relationships`、`create_record`、`update_record`、`delete_record`。
写类工具需要读写（read/write）权限的 Key。

## 架构

取代旧版独立 webman 站点。SugarCRM 自身现在就是 MCP 服务器，直接操作本实例数据。

## 付费专业服务

SugarMCP 永久免费开源，方便你自托管与评估。**Pro 版**（`package-pro/`，双重鉴权、
按用户数据权限）已包含在本仓库中，可自行部署。当你准备投入生产环境时，可另行选购
**付费专业服务** —— 由插件的同一作者提供。

### 1. 部署与加固
- 在你的 SugarCRM 实例（7–25，任意版本）上完成 **Pro 版**端到端安装
- 版本兼容性调优与上线前健康检查
- 安全暴露：反向代理 / SSO 鉴权、CORS 来源限制、审计日志
- API Key 范围评审（按用户拆分、只读 vs 读写）与轮换建议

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
- Pro 版说明: [package-pro/README.md](package-pro/README.md)

## 仓库结构

```
sugarcrm-mcp/
├── build.php              # 免费版打包:   php build.php     → sugarcrm-mcp.zip
├── build-pro.php          # Pro 版打包:   php build-pro.php → sugarcrm-mcp-pro.zip
├── LICENSE                # MIT
├── README.md              # 英文介绍
├── README.zh-CN.md        # 本文件（中文介绍）
├── docs/
│   ├── usage.md           # English usage guide
│   └── usage.zh-CN.md     # 中文使用文档
├── package/               # Module Loader 源码 —— 免费版（单 Key，绕过 ACL）
│   ├── manifest.php
│   ├── README.md          # 安装 / 使用说明（随 zip 一起打包）
│   ├── LICENSE
│   └── custom/            # 入口点与 EntryPointRegistry 注册（无数据库模块）
└── package-pro/           # Module Loader 源码 —— Pro 版（双重鉴权，按用户数据）
    ├── manifest.php       # 模块键 SugarMCPPro / 入口点 sugarmcp_pro
    ├── README.md          # 双重鉴权（API Key + SugarCRM 用户）按用户数据权限说明
    ├── install.php        # 生成绑定管理员的默认 Key
    └── custom/
        ├── EntryPoint/SugarMCPPro/   # Auth / Tools / Server / index（行级安全随当前用户生效）
        └── Extension/.../sugarmcp_pro.php
```

## 许可证

MIT —— 见 [LICENSE](LICENSE)。
