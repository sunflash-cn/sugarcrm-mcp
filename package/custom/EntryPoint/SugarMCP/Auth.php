<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 */

/**
 * SugarMCP_Auth —— 从请求中解析并校验 API Key。
 *
 * 校验逻辑：取明文 key → 与 $sugar_config['mcp_key'] 做常量时间比较。
 * 不再依赖任何数据库表（MCPKeys 模块已移除，key 完全由配置提供）。
 *
 * 权限等级由 $sugar_config['mcp_access_type'] 控制（默认 read_write）。
 */

if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

class SugarMCP_Auth
{
    /**
     * 从 Authorization: Bearer 或 X-API-Key 头解析 key。
     */
    public function resolveKey()
    {
        $key = null;

        $auth = isset($_SERVER['HTTP_AUTHORIZATION']) ? (string) $_SERVER['HTTP_AUTHORIZATION'] : '';
        if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) {
            $key = trim($m[1]);
        } elseif (!empty($_SERVER['HTTP_X_API_KEY'])) {
            $key = trim((string) $_SERVER['HTTP_X_API_KEY']);
        }

        return $key;
    }

    /**
     * 校验 key，返回携带身份信息的对象（含 access_type / name），失败返回 null。
     */
    public function validate($key)
    {
        if (empty($key)) {
            return null;
        }

        $cfg      = isset($GLOBALS['sugar_config']) ? $GLOBALS['sugar_config'] : array();
        $expected = isset($cfg['mcp_key']) ? (string) $cfg['mcp_key'] : '';
        if ($expected === '') {
            return null;
        }

        // 常量时间比较，防时序攻击
        $ok = function_exists('hash_equals')
            ? hash_equals($expected, (string) $key)
            : (strcmp($expected, (string) $key) === 0);
        if (!$ok) {
            return null;
        }

        $obj = new \stdClass();
        $obj->name        = isset($cfg['mcp_key_name']) ? $cfg['mcp_key_name'] : 'config';
        $obj->access_type = isset($cfg['mcp_access_type']) ? $cfg['mcp_access_type'] : 'read_write';
        return $obj;
    }
}
