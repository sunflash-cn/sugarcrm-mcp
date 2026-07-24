<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

$viewdefs['MCPKeys']['EditView'] = array(
    'templateMeta' => array(
        'form'      => array('buttons' => array('SAVE', 'CANCEL')),
        'maxColumns' => 2,
        'widths'    => array('label' => '10%', 'field' => '40%'),
        'useTabs'   => false,
    ),
    'panels' => array(
        'default' => array(
            array('name' => 'name'),
            array('name' => 'description'),
            array('name' => 'access_type'),
            array('name' => 'status'),
        ),
    ),
);
