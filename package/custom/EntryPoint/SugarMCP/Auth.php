<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * SugarMCP_Auth —— 从请求中解析并校验 API Key。
 *
 * 校验逻辑：取明文 key → 用相同 site secret 计算 HMAC → 与 mcpkeys 表中
 * api_key_hash 比对（常量时间），并确认 status=active。命中后刷新 last_used。
 */

if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

require_once('modules/MCPKeys/SugarMCPKey.php');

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
     * 校验 key，返回对应的 MCPKeys bean（含 access_type / name），失败返回 null。
     */
    public function validate($key)
    {
        if (empty($key)) {
            return null;
        }

        $hash = SugarMCPKey::hash($key);
        $db   = $GLOBALS['db'];

        if (!$db) {
            return null;
        }

        $hashQ = $db->quote($hash);
        $res   = $db->query("SELECT id, status, access_type FROM mcpkeys WHERE api_key_hash = '$hashQ' AND deleted = 0 LIMIT 1");
        $row   = $db->fetchByAssoc($res);
        if (!$row || empty($row['id'])) {
            return null;
        }
        if (($row['status'] ?? 'active') !== 'active') {
            return null;
        }

        $bean = BeanFactory::getBean('MCPKeys');
        if (!$bean) {
            return null;
        }
        $bean->disable_row_level_security = true;
        $bean->retrieve($row['id']);
        if (empty($bean->id)) {
            return null;
        }

        // 刷新最近使用时间
        if (!empty($GLOBALS['timedate'])) {
            $bean->last_used = $GLOBALS['timedate']->nowDb();
            $bean->save();
        }

        return $bean;
    }
}
