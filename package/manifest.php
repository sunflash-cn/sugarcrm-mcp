<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * SugarMCP —— SugarCRM 内置 MCP 服务安装包清单。
 *
 * 通过 SugarCRM 后台 Admin → Module Loader 上传并安装。
 * 安装后：
 *   1) 新增 MCPKeys 模块，用于管理 MCP API Key；
 *   2) 注册入口点 /index.php?entryPoint=sugarmcp ，对外提供 MCP（Streamable HTTP）服务。
 *
 * 兼容 SugarCRM 7 – 25（专业版/企业版/旗舰版等）。
 */

if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

$manifest = array(
    'name'               => 'SugarMCP',
    'description'        => 'Install MCP (Model Context Protocol) Server in SugarCRM , provide data API for AI Agent Client.',
    'version'            => '1.0.0',
    'published_date'     => '2026-07-24',
    'type'               => 'module',
    'author'             => 'sunflash',
    'email'              => 'sunflash@example.com',
    'readme'             => 'README.md',
    'key'                => 'SugarMCP',
    'remove_tables'      => 'prompt',
    'acceptable_sugar_versions' => array(
        'regex_matches' => array(
            '^7\\..*',
            '^8\\..*',
            '^9\\..*',
            '^1[0-9]\\..*',
            '^2[0-5]\\..*',
        ),
    ),
    'acceptable_sugar_flavors' => array('CE', 'PRO', 'CORP', 'ENT', 'ULT', 'SQ', 'FR'),
);

$installdefs = array(
    'id' => 'SugarMCP_1_0_0',
    'copy' => array(
        array('from' => '<basepath>/modules/MCPKeys', 'to' => 'modules/MCPKeys'),
        array('from' => '<basepath>/custom/EntryPoint/SugarMCP', 'to' => 'custom/EntryPoint/SugarMCP'),
        array(
            'from' => '<basepath>/custom/Extension/application/Ext/EntryPointRegistry/sugarmcp.php',
            'to'   => 'custom/Extension/application/Ext/EntryPointRegistry/sugarmcp.php',
        ),
        array(
            'from' => '<basepath>/custom/Extension/application/Ext/Include/MCPKeys.php',
            'to'   => 'custom/Extension/application/Ext/Include/MCPKeys.php',
        ),
        array(
            'from' => '<basepath>/custom/Extension/application/Ext/Language/en_us.SugarMCP.lang.php',
            'to'   => 'custom/Extension/application/Ext/Language/en_us.SugarMCP.lang.php',
        ),
        array(
            'from' => '<basepath>/custom/Extension/application/Ext/Language/zh-CN.SugarMCP.lang.php',
            'to'   => 'custom/Extension/application/Ext/Language/zh-CN.SugarMCP.lang.php',
        ),
        array(
            'from' => '<basepath>/custom/Extension/application/Ext/Menu/sugarmcp.php',
            'to'   => 'custom/Extension/application/Ext/Menu/sugarmcp.php',
        ),
    ),
    'dependencies' => array(),
);
