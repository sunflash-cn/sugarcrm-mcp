<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * MCPKeys —— 管理 MCP API Key 的自定义模块 Bean。
 *
 * 关键行为：
 *   - 首次保存时自动生成 API Key，仅存储 HMAC 哈希与预览，明文不落库；
 *   - 明文通过 $_SESSION 一次性传递给 DetailView 的 key_reveal 字段展示（展示后即清除）。
 */
if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

require_once('data/SugarBean.php');
require_once('modules/MCPKeys/SugarMCPKey.php');

class MCPKeys extends SugarBean
{
    public $module_dir  = 'MCPKeys';
    public $object_name = 'MCPKeys';
    public $table_name  = 'mcpkeys';
    public $new_schema  = true;
    public $importable  = false;

    /** @var string 非数据库字段，用于一次性展示明文 Key */
    public $key_reveal;

    /** @var string 保存前临时保存明文，供 after_save 写入 session */
    public $_pendingRaw;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * 覆写 save：首次保存生成 key，并写入 session 供 DetailView 一次性展示。
     */
    public function save($check_notify = false)
    {
        if (empty($this->api_key_hash)) {
            $raw = SugarMCPKey::generate();
            $this->api_key_hash    = SugarMCPKey::hash($raw);
            $this->api_key_preview = SugarMCPKey::preview($raw);
            $this->_pendingRaw     = $raw;
        }

        $ret = parent::save($check_notify);

        if (!empty($this->_pendingRaw) && session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['sugarmcp_reveal_' . $this->id] = $this->_pendingRaw;
            unset($this->_pendingRaw);
        }

        return $ret;
    }

    /**
     * 加载记录后，从 session 读取一次性明文 Key 并立即清除。
     */
    public function afterRetrieve()
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $k = 'sugarmcp_reveal_' . $this->id;
            if (isset($_SESSION[$k])) {
                $this->key_reveal = $_SESSION[$k];
                unset($_SESSION[$k]);
            }
        }
        parent::afterRetrieve();
    }
}
