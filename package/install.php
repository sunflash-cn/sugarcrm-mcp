<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 */

/**
 * 安装后脚本（Module Loader 的 post_install）。
 *
 * 必须“绝不对调用方抛异常”，否则 Module Loader 会在 post_install 阶段
 * abort，导致 upgrade_history 不写入（后台看不到 Uninstall 按钮）且模块处于脏状态。
 *
 * 职责：
 *   1) 确保 $sugar_config['mcp_key'] 已配置（缺失时在 config_override.php 生成随机值，装完即用）；
 *   2) 清空 Sugar 缓存并编译 custom/Extension 下的 EntryPointRegistry。
 *
 * 每一步都先判存在再执行，任何异常被吞掉，不影响安装流程继续完成。
 */
if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

try {
    // 1) 确保 mcp_key 已配置（缺失时生成随机值并写入 config_override.php，使装完即可用）
    $cfg = isset($GLOBALS['sugar_config']) ? $GLOBALS['sugar_config'] : array();
    if (empty($cfg['mcp_key'])) {
        $root = getcwd();
        if ($root === false || !is_dir($root)) {
            $root = realpath(dirname(__FILE__) . '/../../../../');
        }
        $overrideFile = $root . '/config_override.php';
        $existing = is_file($overrideFile) ? file_get_contents($overrideFile) : '';
        if (strpos($existing, 'mcp_key') === false) {
            $newKey = 'smcp_' . bin2hex(random_bytes(24));
            $snippet = "\n// SugarMCP: 自动生成的 MCP API Key（可改为自定义值）\n"
                . "\$sugar_config['mcp_key'] = '" . $newKey . "';\n";
            @file_put_contents($overrideFile, $snippet, FILE_APPEND);
            // 记录生成的 key，方便调用方获取（SugarCRM 日志 + 明文文件）
            if (!empty($GLOBALS['log']) && is_object($GLOBALS['log'])) {
                $GLOBALS['log']->info('[SugarMCP] 已自动生成 API Key: ' . $newKey);
            }
            @file_put_contents($root . '/SugarMCP_api_key.txt', $newKey . PHP_EOL);
            @chmod($root . '/SugarMCP_api_key.txt', 0600);
        }
    }

    // 2) 清空缓存
    if (class_exists('SugarCache')) {
        try { \SugarCache::clear(); } catch (\Throwable $e) {}
    }
    if (class_exists('MetaDataManager') && method_exists('MetaDataManager', 'clearCache')) {
        try { \MetaDataManager::clearCache(); } catch (\Throwable $e) {}
    }

    // 3) 编译 custom/Extension 下的 EntryPointRegistry。
    //    必须用 rebuildExtensions + clearAdditionalCaches（与 ModuleInstaller 安装末尾一致），
    //    绝不能用 'clearAll'——'clearAll' 会触发全量索引重建，对已有主键的 acl_actions
    //    再次 ADD PRIMARY KEY 会报 MySQL 1068: Multiple primary key defined。
    if (class_exists('RepairAndClear')) {
        try {
            $repair = new RepairAndClear();
            $repair->repairAndClearAll(
                array('rebuildExtensions', 'clearAdditionalCaches'),
                array(),
                true,
                false
            );
        } catch (\Throwable $e) {}
    }
} catch (\Throwable $e) {
    // 绝不允许 post_install 抛错中断安装流程
    if (!empty($GLOBALS['log']) && is_object($GLOBALS['log'])) {
        $GLOBALS['log']->fatal('SugarMCP post_install 警告（已忽略）: ' . $e->getMessage());
    }
}
