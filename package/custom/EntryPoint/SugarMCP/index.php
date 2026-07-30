<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * SugarMCP 入口点处理脚本。
 *
 * 由 SugarCRM 入口点机制（entryPoint=sugarmcp）包含执行；
 * Sugar 已完成完整引导（$db / BeanFactory / $current_user 等可用）。
 *
 * 实现 MCP Streamable HTTP 传输（JSON 响应模式），鉴权使用 Bearer / X-API-Key。
 */

if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

require_once dirname(__FILE__) . '/Auth.php';
require_once dirname(__FILE__) . '/Server.php';
require_once dirname(__FILE__) . '/Tools.php';

if (!function_exists('sugarmcp_is_enabled')) {
    /**
     * 判断 SugarMCP 服务是否启用。
     *
     * 启用条件：未被 mcp_disabled 显式关闭，且已配置 mcp_key。
     */
    function sugarmcp_is_enabled()
    {
        $cfg = isset($GLOBALS['sugar_config']) ? $GLOBALS['sugar_config'] : array();

        // 1) 显式禁用开关
        if (!empty($cfg['mcp_disabled'])) {
            return false;
        }

        // 2) 未配置 mcp_key 视为未启用
        if (empty($cfg['mcp_key'])) {
            return false;
        }

        return true;
    }
}

// ---- CORS（方便浏览器/本地 MCP 客户端直连） ----
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Mcp-Session-Id, X-API-Key, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// 模块被 SugarCRM 禁用时停止对外提供服务（支持 Module Loader 的 Disable/Enable）
if (!sugarmcp_is_enabled()) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(503);
    echo json_encode(array(
        'jsonrpc' => '2.0',
        'error'   => array('code' => -32000, 'message' => 'SugarMCP 服务未启用或配置缺失（请检查 $sugar_config[\'mcp_key\']，或设置 mcp_disabled=true 关闭）。'),
        'id'      => null,
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$auth   = new SugarMCP_Auth();
$apiKey = $auth->resolveKey();
$server = new SugarMCP_Server(new SugarMCP_Tools(), $auth);

try {
    $raw = (string) file_get_contents('php://input');
    $data = $raw === '' ? null : json_decode($raw, true);

    if ($data === null) {
        // 空 body 或非 JSON：视为通知，无响应体
        http_response_code(202);
        exit;
    }

    $result = $server->handle($data, $apiKey);

    if (isset($result['_notification']) && $result['_notification'] === true) {
        http_response_code(202);
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');
    if (!empty($server->sessionId)) {
        header('Mcp-Session-Id: ' . $server->sessionId);
    }

    $payload = isset($result['_single']) ? $result['_single'] : $result['_batch'];
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(400);
    echo json_encode(array(
        'jsonrpc' => '2.0',
        'error'   => array('code' => -32700, 'message' => 'Parse error: ' . $e->getMessage()),
        'id'      => null,
    ), JSON_UNESCAPED_UNICODE);
}
exit;
