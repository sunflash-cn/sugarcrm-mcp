<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * 将 MCPKeys 注册为 SugarCRM 模块（运行时加载）。
 * 安装后执行 Admin → Repair → Quick Repair and Rebuild 生效。
 */
$module = 'MCPKeys';

$beanList[$module]   = 'MCPKeys';
$beanFiles[$module]  = 'modules/MCPKeys/MCPKeys.php';

if (!isset($moduleList[$module])) {
    $moduleList[$module] = $module;
}

// 不受"模块可用性检查"影响，确保始终可见
$modules_exempt_from_availability_check[$module] = $module;

require_once('modules/MCPKeys/vardefs.php');
