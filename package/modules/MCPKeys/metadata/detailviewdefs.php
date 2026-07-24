<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

$viewdefs['MCPKeys']['DetailView'] = array(
    'templateMeta' => array(
        'form'       => array('buttons' => array('EDIT', 'DELETE', 'DUPLICATE')),
        'maxColumns' => 2,
        'widths'     => array('label' => '10%', 'field' => '40%'),
        'useTabs'    => false,
    ),
    'panels' => array(
        'default' => array(
            array('name' => 'name'),
            array('name' => 'api_key_preview'),
            array('name' => 'key_reveal'),
            array('name' => 'access_type'),
            array('name' => 'status'),
            array('name' => 'last_used'),
            array('name' => 'description'),
        ),
    ),
);
