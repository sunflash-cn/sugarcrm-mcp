<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * 注册自定义入口点 sugarmcp。
 * 访问地址：/index.php?entryPoint=sugarmcp
 * auth=false：由本服务自行用 API Key 鉴权，无需 Sugar 登录会话。
 */
$entry_point_registry['sugarmcp'] = array(
    'file' => 'custom/EntryPoint/SugarMCP/index.php',
    'auth' => false,
);
