<?php
/**
 * SugarMCP 半安装脏状态清理脚本
 * ------------------------------------------------------------------
 * 适用场景：之前安装中途失败，导致实例残留脏文件 + upgrade_history 记录，
 * 使 Module Loader 对同名包显示 "Uninstallable: No"，且没有 Uninstall 按钮、
 * 服务也无法打开。本脚本自动化清理以恢复干净状态。
 *
 * SugarCRM 官方 KB《Manually Removing Module Loader Packages》确认：
 * 同名包反复上传/安装失败后，文件跟踪 + upgrade_history 会错乱，必须
 * 手动清理才能恢复。本脚本自动化这一过程。
 *
 * 用法（在 SugarCRM 实例根目录，或指定 --sugar-root）：
 *   php cleanup_sugarmcp.php                          # 交互确认后清理
 *   php cleanup_sugarmcp.php --yes                    # 跳过确认直接清理
 *   php cleanup_sugarmcp.php --dry-run                # 只预览不执行
 *   php cleanup_sugarmcp.php --drop-table             # 同时 DROP mcpkeys 表
 *   php cleanup_sugarmcp.php --sugar-root=D:\www\sugarcrm
 *   php cleanup_sugarmcp.php --mysql-bin=D:\path\mysql.exe   # 指定 mysql 客户端
 *
 * 安全策略：文件/目录“移到备份目录”而非直接删除，方便回退。
 * 数据库清理优先用 mysql 命令行客户端（避免在部分 Windows + PHP 8 环境下
 * PHP 直连 MySQL 触发 C 级崩溃）；找不到 mysql 时回退 SugarCRM 自身引导。
 */

$opts = getopt('', array('sugar-root:', 'dry-run', 'drop-table', 'yes', 'mysql-bin:'));
$dryRun    = isset($opts['dry-run']);
$dropTable = isset($opts['drop-table']);
$autoYes   = isset($opts['yes']);
$mysqlBin  = isset($opts['mysql-bin']) ? $opts['mysql-bin'] : '';
$sugarRoot = isset($opts['sugar-root']) ? rtrim($opts['sugar-root'], '/\\') : __DIR__;

function sugarmcp_normalize($p)
{
    return rtrim(str_replace('\\', '/', $p), '/');
}

// ---------- 校验 SugarCRM 根目录 ----------
$rootMarker = sugarmcp_normalize($sugarRoot) . '/include/entryPoint.php';
if (!file_exists($rootMarker)) {
    fwrite(STDERR, "错误：未在 [{$sugarRoot}] 找到 include/entryPoint.php，请确认这是 SugarCRM 实例根目录。\n");
    fwrite(STDERR, "可用 --sugar-root=/path/to/sugarcrm 指定实例根目录。\n");
    exit(1);
}
echo "SugarCRM 实例根目录：{$sugarRoot}\n";

$backupDir = $sugarRoot . '/SugarMCP_cleanup_backup_' . date('Ymd_His');

// ---------- 定义要清理的路径 ----------
$paths = array(
    'custom/EntryPoint/SugarMCP',
    'custom/Extension/application/Ext/EntryPointRegistry/sugarmcp.php',
    'custom/application/Ext/EntryPointRegistry/sugarmcp.php',
    // Pro 版（SugarMCPPro / sugarmcp_pro）
    'custom/EntryPoint/SugarMCPPro',
    'custom/Extension/application/Ext/EntryPointRegistry/sugarmcp_pro.php',
    'custom/application/Ext/EntryPointRegistry/sugarmcp_pro.php',
);
$globPatterns = array(
    'custom/application/Ext/Language/*SugarMCP*',
    'custom/application/Ext/Language/*sugarmcp*',
    'custom/application/Ext/Menu/*sugarmcp*',
    'custom/application/Ext/EntryPointRegistry/*sugarmcp_pro*',
);
$uploadDirs = array('upgrades/module', 'upload/upgrades/module');

$targets = array();
foreach ($paths as $rel) {
    $abs = $sugarRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (file_exists($abs)) {
        $targets[] = $abs;
    }
}
foreach ($globPatterns as $pat) {
    $matches = glob($sugarRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $pat), GLOB_BRACE);
    if ($matches) {
        foreach ($matches as $m) {
            $targets[] = $m;
        }
    }
}
foreach ($uploadDirs as $ud) {
    $dir = $sugarRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ud);
    if (is_dir($dir)) {
        $files = glob($dir . DIRECTORY_SEPARATOR . '*SugarMCP*');
        $files = array_merge($files, glob($dir . DIRECTORY_SEPARATOR . '*SugarMCPPro*'));
        if ($files) {
            foreach ($files as $f) {
                $targets[] = $f;
            }
        }
    }
}
$targets = array_unique($targets);

// ---------- 打印计划 ----------
echo "\n将清理以下 " . count($targets) . " 项（移动到备份目录）：\n";
foreach ($targets as $t) {
    echo "  - " . sugarmcp_normalize($t) . "\n";
}
echo "备份目录：{$backupDir}\n";

if ($dryRun) {
    echo "\n[dry-run] 仅预览，未执行任何改动。\n";
    exit(0);
}
if (!$autoYes) {
    echo "\n确认执行清理？(y/N): ";
    $ans = trim(fgets(STDIN));
    if (strtolower($ans) !== 'y' && strtolower($ans) !== 'yes') {
        echo "已取消。\n";
        exit(0);
    }
}

// ---------- 执行文件 / 目录移动（备份式） ----------
function sugarmcp_move($src, $base, $backupDir)
{
    $baseN = sugarmcp_normalize($base);
    $srcN  = sugarmcp_normalize($src);
    $rel   = ltrim(substr($srcN, strlen($baseN)), '/');
    $dest  = $backupDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);

    if (is_dir($src)) {
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0777, true);
        }
        if (is_dir($dest)) {
            return false;
        }
        return rename($src, $dest);
    } else {
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0777, true);
        }
        return rename($src, $dest);
    }
}

$moved = 0;
foreach ($targets as $t) {
    if (sugarmcp_move($t, $sugarRoot, $backupDir)) {
        $moved++;
        echo "  [OK] 已移走 " . sugarmcp_normalize($t) . "\n";
    } else {
        echo "  [SKIP] 跳过 " . sugarmcp_normalize($t) . "\n";
    }
}
echo "文件清理完成：{$moved} 项已备份。\n";

// ---------- 数据库清理 ----------
echo "\n清理数据库 upgrade_history ...\n";

// 读取连接信息
$dbconfig = array();
$configFile = $sugarRoot . '/config.php';
if (file_exists($configFile)) {
    include $configFile;
}
$host = isset($dbconfig['db_host_name']) ? $dbconfig['db_host_name'] : '127.0.0.1';
$port = (isset($dbconfig['db_port']) && $dbconfig['db_port'] && (int) $dbconfig['db_port'] > 0)
    ? (int) $dbconfig['db_port'] : 3306;
$user = isset($dbconfig['db_user_name']) ? $dbconfig['db_user_name'] : '';
$pass = isset($dbconfig['db_password']) ? $dbconfig['db_password'] : '';
$name = isset($dbconfig['db_name']) ? $dbconfig['db_name'] : '';

// 定位 mysql 客户端
function sugarmcp_find_mysql($prefer)
{
    if ($prefer && is_file($prefer)) {
        return $prefer;
    }
    $cands = array('mysql');
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $base = 'D:/phpstudy_pro/Extensions';
        if (is_dir($base)) {
            foreach (glob($base . '/MySQL*/bin/mysql.exe') as $p) {
                $cands[] = $p;
            }
        }
    }
    foreach (array_unique($cands) as $c) {
        $out = @shell_exec(escapeshellarg($c) . ' --version 2>&1');
        if ($out !== null && (stripos($out, 'mysql') !== false || stripos($out, 'Ver') !== false)) {
            return $c;
        }
    }
    return '';
}

$foundMysql = sugarmcp_find_mysql($mysqlBin);
$dbDone = false;

if ($foundMysql) {
    echo "  使用 mysql 客户端：{$foundMysql}\n";
    $sql  = "DELETE FROM upgrade_history WHERE name='SugarMCP' OR name='SugarMCPPro' OR filename LIKE '%SugarMCP%';\n";
    if ($dropTable) {
        $sql .= "DROP TABLE IF EXISTS mcpkeys;\n";
    }
    $sqlFile = $sugarRoot . '/SugarMCP_cleanup_' . date('YmdHis') . '.sql';
    file_put_contents($sqlFile, $sql);

    $cmd = escapeshellarg($foundMysql)
        . ' -h ' . escapeshellarg($host)
        . ' -P ' . (int) $port
        . ' -u ' . escapeshellarg($user)
        . ' -p' . escapeshellarg($pass)   // mysql 接受 -p"pass"
        . ' ' . escapeshellarg($name)
        . ' < ' . escapeshellarg($sqlFile) . ' 2>&1';

    $out = @shell_exec($cmd);
    @unlink($sqlFile);
    echo "  执行结果：\n" . (is_string($out) ? '    ' . str_replace("\n", "\n    ", trim($out)) . "\n" : "    （无输出）\n");
    $dbDone = true;
} else {
    echo "  [WARN] 未找到 mysql 命令行客户端，改由 SugarCRM 自身引导执行（部分环境此方式可能不可用）。\n";
    $canDb = false;
    try {
        define('sugarEntry', true);
        $_REQUEST['silent'] = true;
        require_once $sugarRoot . '/include/entryPoint.php';
        $canDb = !empty($GLOBALS['db']);
    } catch (\Throwable $e) {
        echo "  [WARN] 引导 SugarCRM 失败：{$e->getMessage()}\n";
    }
    if ($canDb) {
        $db = $GLOBALS['db'];
        $db->query("DELETE FROM upgrade_history WHERE name='SugarMCP' OR name='SugarMCPPro' OR filename LIKE '%SugarMCP%'");
        echo "  [OK] 已删除 upgrade_history 中 SugarMCP 相关记录。\n";
        if ($dropTable) {
            $db->query("DROP TABLE IF EXISTS mcpkeys");
            echo "  [OK] 已 DROP TABLE mcpkeys。\n";
        }
        $dbDone = true;
    }
}
if (!$dbDone) {
    echo "  [WARN] 未能自动清理数据库，请手动执行：\n";
    echo "         DELETE FROM upgrade_history WHERE name='SugarMCP' OR filename LIKE '%SugarMCP%';\n";
}

// ---------- 触发 Quick Repair & Rebuild（尽力而为） ----------
echo "\n尝试触发 Quick Repair & Rebuild ...\n";
$repaired = false;
try {
    if (!defined('sugarEntry')) {
        define('sugarEntry', true);
    }
    $_REQUEST['silent'] = true;
    require_once $sugarRoot . '/include/entryPoint.php';
    if (class_exists('RepairAndClear')) {
        require_once $sugarRoot . '/modules/Administration/QuickRepairAndClear.php';
        $rac = new RepairAndClear();
        // 仅重建扩展 + 清缓存，绝不用 clearAll（会对已有主键的 acl_actions 重复
        // ADD PRIMARY KEY 报 MySQL 1068: Multiple primary key defined）
        $rac->repairAndClearAll(array('rebuildExtensions', 'clearAdditionalCaches'), array(), true, false);
        echo "  [OK] Quick Repair & Rebuild 完成。\n";
        $repaired = true;
    }
} catch (\Throwable $e) {
    // 忽略
}
if (!$repaired) {
    echo "  [WARN] 自动 Repair 未能执行，请到后台手动执行 Quick Repair and Rebuild。\n";
}

// ---------- 完成提示 ----------
echo "\n========== 清理完成 ==========\n";
echo "下一步：\n";
echo "  1. 回到项目目录重新打包：php build.php（免费版）或 php build-pro.php（Pro 版）\n";
echo "  2. 在 SugarCRM Admin -> Module Loader 重新 Upload\n";
echo "  3. 此时应显示 Uninstallable: Yes，Install 后即出现 Disable/Enable/Uninstall\n";
echo "  4. 模块安装后服务即可用（mcp_key 由 post_install 自动写入 config_override.php）\n";
echo "若重新上传后仍显示 Uninstallable: No，请检查上传暂存区是否还有残留：\n";
echo "  upgrades/module/ 与 upload/upgrades/module/ 下的 *SugarMCP* 文件\n";
echo "备份位于：{$backupDir}\n";
exit(0);
