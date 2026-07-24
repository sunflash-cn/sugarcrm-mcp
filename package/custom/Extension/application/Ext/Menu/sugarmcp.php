<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * 在顶部导航中添加 "MCP Keys" 入口。
 */
global $module_menu;
if (!isset($module_menu)) {
    $module_menu = array();
}

$module_menu[] = array(
    'index.php?module=MCPKeys&action=index&return_module=MCPKeys&return_action=DetailView',
    'MCP Keys',
    'MCP Keys',
    'MCPKeys',
);
