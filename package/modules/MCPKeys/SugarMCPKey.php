<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * SugarMCPKey —— API Key 的生成 / 哈希 / 预览辅助类。
 *
 * 设计为不依赖任何 Sugar 运行时（仅用 PHP 标准函数），可被 Bean 与入口点共用。
 * 哈希使用 site secret（config 里的 unique_key）做 HMAC-SHA256，避免明文存储，
 * 同时兼容 PHP 5.3+（覆盖 SugarCRM 7 早期版本，不依赖 password_hash）。
 */
if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

class SugarMCPKey
{
    /**
     * 生成一个新的 API Key：前缀 smcp_ + 32 字节随机 base64url。
     */
    public static function generate($len = 32)
    {
        $bytes = '';
        if (function_exists('random_bytes')) {
            try {
                $bytes = random_bytes($len);
            } catch (\Exception $e) {
                $bytes = '';
            }
        }
        if ($bytes === '' && function_exists('openssl_random_pseudo_bytes')) {
            $bytes = openssl_random_pseudo_bytes($len);
        }
        if ($bytes === '') {
            for ($i = 0; $i < $len; $i++) {
                $bytes .= chr(mt_rand(0, 255));
            }
        }
        $b64 = strtr(substr(base64_encode($bytes), 0, 43), '+/', '-_');
        return 'smcp_' . $b64;
    }

    /**
     * 站点密钥：优先用 Sugar 的 unique_key，回退到固定值。
     */
    public static function secret()
    {
        global $sugar_config;
        if (!empty($sugar_config['unique_key'])) {
            return (string) $sugar_config['unique_key'];
        }
        return 'sugarmcp-default-secret';
    }

    /**
     * 对明文 key 计算 HMAC-SHA256，用于存储与校验。
     */
    public static function hash($raw)
    {
        return hash_hmac('sha256', (string) $raw, self::secret());
    }

    /**
     * 生成仅用于界面展示的前/后若干位预览。
     */
    public static function preview($raw)
    {
        $raw = (string) $raw;
        if (strlen($raw) <= 12) {
            return $raw;
        }
        return substr($raw, 0, 8) . '…' . substr($raw, -4);
    }

    /**
     * 常量时间比较，防时序攻击。
     */
    public static function verify($raw, $storedHash)
    {
        return function_exists('hash_equals')
            ? hash_equals((string) $storedHash, self::hash($raw))
            : (strcmp((string) $storedHash, self::hash($raw)) === 0);
    }
}
