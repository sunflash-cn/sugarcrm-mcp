<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * SugarMCP_Server —— 极简 MCP（Model Context Protocol）Streamable HTTP 服务端。
 *
 * 支持 JSON-RPC 2.0 的方法：
 *   initialize / ping / tools/list / tools/call
 * 以及通知（无 id 的请求）静默返回 202。
 *
 * 仅以 JSON 模式响应（不启用 SSE），对绝大多数 MCP 客户端（Claude Desktop、
 * 各类 MCP SDK）均已足够且最稳定。
 */

if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

class SugarMCP_Server
{
    public $sessionId;

    /** @var SugarMCP_Tools */
    private $tools;

    /** @var SugarMCP_Auth */
    private $auth;

    private $supportedProtocols = array('2025-06-18', '2025-03-26', '2024-11-05');

    public function __construct($tools, $auth)
    {
        $this->tools = $tools;
        $this->auth  = $auth;
        $this->sessionId = $this->makeSessionId();
    }

    /**
     * 入口：区分单条请求 / 批量请求 / 通知。
     */
    public function handle($data, $apiKey)
    {
        if (isset($data['jsonrpc']) || isset($data['method'])) {
            $r = $this->process($data, $apiKey);
            // process 返回 null 表示通知（无 id），应视为通知而非单条响应
            if ($r === null) {
                return array('_notification' => true);
            }
            return array('_single' => $r);
        }

        if (is_array($data) && array_keys($data) === range(0, count($data) - 1)) {
            $batch = array();
            foreach ($data as $item) {
                $r = $this->process($item, $apiKey);
                if ($r !== null) {
                    $batch[] = $r; // 通知（无返回）从批处理响应中剔除
                }
            }
            if (empty($batch)) {
                return array('_notification' => true);
            }
            return array('_batch' => $batch);
        }

        return array('_notification' => true);
    }

    private function process($msg, $apiKey)
    {
        if (!is_array($msg)) {
            return null;
        }

        $id     = array_key_exists('id', $msg) ? $msg['id'] : null;
        $method = isset($msg['method']) ? (string) $msg['method'] : '';
        $params = isset($msg['params']) && is_array($msg['params']) ? $msg['params'] : array();

        // 通知（无 id）：不返回结果
        if ($id === null && $method !== '') {
            return null;
        }

        switch ($method) {
            case 'initialize':
                return $this->result($id, $this->initialize($params));

            case 'ping':
                return $this->result($id, array('pong' => true));

            case 'tools/list':
                // 鉴权：与 tools/call 一致，避免匿名枚举工具/模块结构
                if (!$this->auth->validate($apiKey)) {
                    return $this->error($id, -32001, 'Unauthorized: invalid or missing API Key');
                }
                return $this->result($id, $this->toolsList());

            case 'tools/call':
                return $this->toolCall($id, $params, $apiKey);

            default:
                return $this->error($id, -32601, 'Method not found: ' . $method);
        }
    }

    private function toolCall($id, $params, $apiKey)
    {
        $name = isset($params['name']) ? (string) $params['name'] : '';
        $args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : array();

        $keyBean = $this->auth->validate($apiKey);
        if (!$keyBean) {
            return $this->error($id, -32001, 'Unauthorized: invalid or missing API Key');
        }

        try {
            $out = $this->tools->dispatch($name, $args, $keyBean);
            return $this->result($id, array(
                'content' => array(
                    array('type' => 'text', 'text' => json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)),
                ),
                'isError' => false,
            ));
        } catch (\Throwable $e) {
            return $this->result($id, array(
                'content' => array(
                    array('type' => 'text', 'text' => 'Error: ' . $e->getMessage()),
                ),
                'isError' => true,
            ));
        }
    }

    private function initialize($params)
    {
        $clientVer = isset($params['protocolVersion']) ? (string) $params['protocolVersion'] : '';
        $proto = in_array($clientVer, $this->supportedProtocols, true) ? $clientVer : '2024-11-05';

        return array(
            'protocolVersion' => $proto,
            'capabilities'    => array('tools' => new \stdClass()),
            'serverInfo'      => array('name' => 'SugarMCP', 'version' => '1.0.0'),
            'instructions'    => 'SugarCRM 内置 MCP 服务。使用 Bearer Token 或 X-API-Key 头携带 SugarCRM 配置的 mcp_key。',
        );
    }

    private function toolsList()
    {
        $out = array();
        foreach ($this->tools->tools as $name => $t) {
            $out[] = array(
                'name'        => $name,
                'description' => $t['description'],
                'inputSchema' => $t['inputSchema'],
            );
        }
        return array('tools' => $out);
    }

    private function makeSessionId()
    {
        if (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes(16));
        }
        return bin2hex(substr(md5(uniqid('', true)), 0, 32));
    }

    private function result($id, $result)
    {
        return array('jsonrpc' => '2.0', 'id' => $id, 'result' => $result);
    }

    private function error($id, $code, $message)
    {
        return array('jsonrpc' => '2.0', 'id' => $id, 'error' => array('code' => $code, 'message' => $message));
    }
}
