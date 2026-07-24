<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * MCPKeys 字段定义（vardefs）。
 */
$dictionary['MCPKeys'] = array(
    'table' => 'mcpkeys',
    'fields' => array(
        'name' => array(
            'name'     => 'name',
            'vname'    => 'LBL_NAME',
            'type'     => 'name',
            'required' => true,
            'len'      => 255,
        ),
        'description' => array(
            'name'  => 'description',
            'vname' => 'LBL_DESCRIPTION',
            'type'  => 'text',
        ),
        'api_key_preview' => array(
            'name'  => 'api_key_preview',
            'vname' => 'LBL_API_KEY_PREVIEW',
            'type'  => 'varchar',
            'len'   => 64,
        ),
        'api_key_hash' => array(
            'name'  => 'api_key_hash',
            'vname' => 'LBL_API_KEY_HASH',
            'type'  => 'varchar',
            'len'   => 128,
        ),
        'access_type' => array(
            'name'     => 'access_type',
            'vname'    => 'LBL_ACCESS_TYPE',
            'type'     => 'enum',
            'options'  => 'mcp_access_type',
            'default'  => 'read',
            'required' => true,
        ),
        'status' => array(
            'name'     => 'status',
            'vname'    => 'LBL_STATUS',
            'type'     => 'enum',
            'options'  => 'mcp_status',
            'default'  => 'active',
            'required' => true,
        ),
        'last_used' => array(
            'name'  => 'last_used',
            'vname' => 'LBL_LAST_USED',
            'type'  => 'datetime',
        ),
        'key_reveal' => array(
            'name'    => 'key_reveal',
            'vname'   => 'LBL_KEY_REVEAL',
            'type'    => 'varchar',
            'len'     => 64,
            'source'  => 'non-db',
            'comment' => '创建后仅在 DetailView 一次性展示明文 Key',
        ),
    ),
    'indices' => array(
        array('name' => 'mcpkeys_pk',     'type' => 'primary', 'fields' => array('id')),
        array('name' => 'mcpkeys_hash',   'type' => 'index',   'fields' => array('api_key_hash')),
        array('name' => 'mcpkeys_status', 'type' => 'index',   'fields' => array('status')),
    ),
);
