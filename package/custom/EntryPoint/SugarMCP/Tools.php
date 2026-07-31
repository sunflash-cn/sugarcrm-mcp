<?php
/**
 * SugarMCP - MCP server embedded in SugarCRM.
 * Copyright (c) 2026 SunFlash. Released under the MIT License.
 * Repository: https://github.com/sunflash-cn/sugarcrm-mcp
 */

/**
 * SugarMCP_Tools —— MCP 工具注册与本地 SugarCRM 操作实现。
 *
 * 所有工具直接操作「本实例」的 SugarCRM 数据（BeanFactory / SugarBean），
 * 不经过远程 REST。写操作受 API Key 的 access_type（read / read_write）门控。
 */

if (!defined('sugarEntry')) {
    define('sugarEntry', true);
}

class SugarMCP_Tools
{
    /** @var array 工具注册表 */
    public $tools = array();

    /** 需要写权限的工具 */
    private $writeTools = array(
        'sugarcrm_create_record',
        'sugarcrm_update_record',
        'sugarcrm_delete_record',
    );

    public function __construct()
    {
        $this->tools = array(
            'sugarcrm_whoami' => array(
                'description' => '返回当前 API Key 的身份与服务器信息（无需额外参数）',
                'inputSchema' => array('type' => 'object', 'properties' => new \stdClass()),
                'handler'     => array($this, 'whoami'),
            ),
            'sugarcrm_list_modules' => array(
                'description' => '列出当前 SugarCRM 实例中所有可用的业务模块',
                'inputSchema' => array('type' => 'object', 'properties' => new \stdClass()),
                'handler'     => array($this, 'listModules'),
            ),
            'sugarcrm_describe_module' => array(
                'description' => '描述某模块的字段（名称/类型/是否必填）',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module' => array('type' => 'string', 'description' => '模块名，如 Accounts'),
                    ),
                    'required' => array('module'),
                ),
                'handler'     => array($this, 'describeModule'),
            ),
            'sugarcrm_search' => array(
                'description' => '在模块中搜索记录。可用关键词 q 或高级过滤 filter（JSON），支持分页/字段选择/排序',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module'  => array('type' => 'string', 'description' => '模块名，如 Accounts'),
                        'q'       => array('type' => 'string', 'description' => '关键词（按 name 等字段模糊匹配）'),
                        'filter'  => array('type' => 'string', 'description' => '高级过滤 JSON，如 {"status":"Active","amount":{"operator":">","value":100}}'),
                        'fields'  => array('type' => 'string', 'description' => '返回字段，逗号分隔，如 "id,name"；留空返回全部'),
                        'max_num' => array('type' => 'integer', 'description' => '最大条数，默认 20，最大 200'),
                        'offset'  => array('type' => 'integer', 'description' => '分页偏移，默认 0'),
                        'order_by' => array('type' => 'string', 'description' => '排序，如 "date_entered:DESC"'),
                    ),
                    'required' => array('module'),
                ),
                'handler'     => array($this, 'search'),
            ),
            'sugarcrm_report' => array(
                'description' => '聚合报表：按 group_by 分组，可选对 sum 字段求和并统计每组与总条数。用于仪表盘 KPI（如按 sales_stage 汇总 amount）',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module'   => array('type' => 'string', 'description' => '模块名，如 Opportunities'),
                        'group_by' => array('type' => 'string', 'description' => '分组字段，逗号分隔，如 "sales_stage" 或 "sales_stage,lead_source"'),
                        'sum'      => array('type' => 'string', 'description' => '需要求和的字段，逗号分隔，如 "amount"；留空只统计条数'),
                        'filter'   => array('type' => 'string', 'description' => '高级过滤 JSON，与 search 一致'),
                        'q'        => array('type' => 'string', 'description' => '关键词模糊匹配，与 search 一致'),
                    ),
                    'required' => array('module', 'group_by'),
                ),
                'handler'     => array($this, 'report'),
            ),
            'sugarcrm_get_record' => array(
                'description' => '获取单条记录',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module' => array('type' => 'string', 'description' => '模块名'),
                        'id'     => array('type' => 'string', 'description' => '记录 ID'),
                        'fields' => array('type' => 'string', 'description' => '返回字段，逗号分隔；留空返回全部'),
                    ),
                    'required' => array('module', 'id'),
                ),
                'handler'     => array($this, 'getRecord'),
            ),
            'sugarcrm_get_relationships' => array(
                'description' => '获取记录的关联数据（如 account 的 contacts）',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module' => array('type' => 'string', 'description' => '模块名'),
                        'id'     => array('type' => 'string', 'description' => '记录 ID'),
                        'link'   => array('type' => 'string', 'description' => '关联名称，如 contacts'),
                        'max_num' => array('type' => 'integer', 'description' => '最大条数，默认 20'),
                    ),
                    'required' => array('module', 'id', 'link'),
                ),
                'handler'     => array($this, 'getRelationships'),
            ),
            'sugarcrm_create_record' => array(
                'description' => '在模块中创建记录（写操作，需要 read_write 权限）',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module' => array('type' => 'string', 'description' => '模块名，如 Accounts'),
                        'data'   => array('type' => 'object', 'description' => '字段 => 值'),
                    ),
                    'required' => array('module', 'data'),
                ),
                'handler'     => array($this, 'createRecord'),
            ),
            'sugarcrm_update_record' => array(
                'description' => '更新模块中的记录（写操作，需要 read_write 权限）',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module' => array('type' => 'string', 'description' => '模块名'),
                        'id'     => array('type' => 'string', 'description' => '记录 ID'),
                        'data'   => array('type' => 'object', 'description' => '要更新的字段 => 值'),
                    ),
                    'required' => array('module', 'id', 'data'),
                ),
                'handler'     => array($this, 'updateRecord'),
            ),
            'sugarcrm_delete_record' => array(
                'description' => '删除模块中的记录（写操作，需要 read_write 权限）',
                'inputSchema' => array(
                    'type'       => 'object',
                    'properties' => array(
                        'module' => array('type' => 'string', 'description' => '模块名'),
                        'id'     => array('type' => 'string', 'description' => '记录 ID'),
                    ),
                    'required' => array('module', 'id'),
                ),
                'handler'     => array($this, 'deleteRecord'),
            ),
        );
    }

    /**
     * 分发工具调用；写操作在此处做 access_type 门控。
     */
    public function dispatch($name, $args, $keyBean)
    {
        if (!isset($this->tools[$name])) {
            throw new \Exception('Unknown tool: ' . $name);
        }
        if (in_array($name, $this->writeTools, true)
            && (empty($keyBean->access_type) || $keyBean->access_type !== 'read_write')) {
            throw new \Exception('该 API Key 没有写权限（access_type=read），无法执行写操作');
        }
        return call_user_func($this->tools[$name]['handler'], $args, $keyBean);
    }

    // ------------------------- 工具实现 -------------------------

    public function whoami($args, $keyBean)
    {
        return array(
            'key_name'     => $keyBean->name,
            'access_type'  => $keyBean->access_type,
            'server'       => 'SugarMCP',
            'version'      => '1.0.0',
            'sugar_version' => isset($GLOBALS['sugar_version']) ? $GLOBALS['sugar_version'] : 'unknown',
        );
    }

    public function listModules($args)
    {
        $modules = array();

        if (class_exists('MetaDataManager')) {
            try {
                $mm = \MetaDataManager::getManager();
                $all = $mm->getModules();
                foreach ((array) $all as $m) {
                    if ($this->isBeanModule($m)) {
                        $modules[] = $m;
                    }
                }
            } catch (\Throwable $e) {
                $modules = array();
            }
        }

        if (empty($modules) && !empty($GLOBALS['moduleList'])) {
            foreach ($GLOBALS['moduleList'] as $m) {
                if ($this->isBeanModule($m)) {
                    $modules[] = $m;
                }
            }
        }

        sort($modules);
        return array('count' => count($modules), 'modules' => $modules);
    }

    public function describeModule($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $bean = BeanFactory::getBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }

        $defs   = $bean->getFieldDefinitions();
        $fields = array();
        foreach ($defs as $name => $d) {
            if (isset($d['source']) && $d['source'] === 'non-db' && empty($d['type'])) {
                continue;
            }
            $label = isset($d['vname']) ? $this->translate($d['vname'], $module) : $name;
            $fields[$name] = array(
                'type'     => isset($d['type']) ? $d['type'] : 'unknown',
                'label'    => $label ?: $name,
                'required' => !empty($d['required']),
            );
        }

        return array('module' => $module, 'field_count' => count($fields), 'fields' => $fields);
    }

    public function search($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $max    = isset($args['max_num']) ? (int) $args['max_num'] : 20;
        $max    = min(max($max, 1), 200);
        $offset = isset($args['offset']) ? (int) $args['offset'] : 0;
        $fields = isset($args['fields']) ? (string) $args['fields'] : '';
        $orderBy = isset($args['order_by']) ? (string) $args['order_by'] : '';

        $bean = BeanFactory::newBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }
        $bean->disable_row_level_security = true;

        $where = $this->buildWhere($bean, $args);

        if ($where === '' && $orderBy === '') {
            // 无过滤条件：默认返回最近条目（避免全表扫描无谓返回）
            $orderBy = 'date_entered DESC';
        }

        // 校验并规范化 order_by，防止 SQL 注入（仅允许已知字段 + ASC/DESC）
        $orderBy = $this->normalizeOrderBy($orderBy, $bean);

        $list = $bean->get_list($orderBy, $where, $offset, $max, -1, 0);
        $records = array();
        if (!empty($list['list'])) {
            foreach ($list['list'] as $b) {
                $records[] = $this->beanToArray($b, $fields);
            }
        }

        $total = $this->countRecords($bean, $where);

        return array(
            'module'  => $module,
            'count'   => count($records),
            'total'   => $total,
            'records' => $records,
        );
    }

    public function report($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $groupBy = $this->req($args, 'group_by');
        $bean = BeanFactory::newBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }
        $bean->disable_row_level_security = true;

        $sumFields = isset($args['sum']) ? (string) $args['sum'] : '';
        $table = $bean->table_name;

        $groupCols = array();
        foreach (explode(',', $groupBy) as $g) {
            $g = trim($g);
            if ($g === '' || !$this->isDbColumn($bean, $g)) {
                throw new \Exception('无效的 group_by 字段（不存在或非数据库列）：' . $g);
            }
            $groupCols[] = $g;
        }

        $sumCols = array();
        if ($sumFields !== '') {
            foreach (explode(',', $sumFields) as $s) {
                $s = trim($s);
                if ($s === '' || !$this->isDbColumn($bean, $s)) {
                    throw new \Exception('无效的 sum 字段（不存在或非数据库列）：' . $s);
                }
                $sumCols[] = $s;
            }
        }

        $where = $this->buildWhere($bean, $args);

        $selectList = implode(', ', $groupCols);
        $sql = 'SELECT ' . $selectList . ', COUNT(*) AS grp_count';
        foreach ($sumCols as $sc) {
            $sql .= ', SUM(' . $sc . ') AS sum_' . $sc;
        }
        $sql .= ' FROM ' . $table;
        $sql .= ' WHERE ' . ($where !== '' ? $where . ' AND ' : '') . 'deleted = 0';
        $sql .= ' GROUP BY ' . $selectList;
        $sql .= ' ORDER BY grp_count DESC';

        $res = $GLOBALS['db']->query($sql);
        $groups = array();
        while ($row = $GLOBALS['db']->fetchByAssoc($res)) {
            $grp = array();
            foreach ($groupCols as $gc) {
                $grp[$gc] = $row[$gc];
            }
            $entry = array('group' => $grp, 'count' => (int) $row['grp_count']);
            if (!empty($sumCols)) {
                $sums = array();
                foreach ($sumCols as $sc) {
                    $v = $row['sum_' . $sc];
                    $sums[$sc] = is_numeric($v) ? (float) $v : $v;
                }
                $entry['sum'] = $sums;
            }
            $groups[] = $entry;
        }

        $totalCount = $this->countRecords($bean, $where);

        return array(
            'module'      => $module,
            'group_by'    => $groupCols,
            'sum_fields'  => $sumCols,
            'total_count' => $totalCount,
            'group_count' => count($groups),
            'groups'      => $groups,
        );
    }

    private function buildWhere($bean, $args)
    {
        $db = $GLOBALS['db'];
        $where = '';
        $q = isset($args['q']) ? (string) $args['q'] : '';
        $filter = isset($args['filter']) ? (string) $args['filter'] : '';

        if ($q !== '') {
            $qEsc = $db->quote($q);
            $likeFields = array('name', 'first_name', 'last_name', 'email', 'description', 'title');
            $ors = array();
            foreach ($likeFields as $f) {
                if (isset($bean->field_defs[$f])) {
                    $ors[] = "$f LIKE '%" . $qEsc . "%'";
                }
            }
            if (!empty($ors)) {
                $where = '(' . implode(' OR ', $ors) . ')';
            }
        }

        if ($filter !== '') {
            $decoded = json_decode($filter, true);
            if (!is_array($decoded)) {
                throw new \Exception('filter 必须是合法 JSON 对象');
            }
            $conds = array();
            foreach ($decoded as $f => $v) {
                if (!isset($bean->field_defs[$f])) {
                    continue;
                }
                if (is_array($v)) {
                    $op  = isset($v['operator']) ? $v['operator'] : '=';
                    $val = isset($v['value']) ? $v['value'] : null;
                    $conds[] = $this->buildCond($f, $op, $val, $db);
                } else {
                    $conds[] = $this->buildCond($f, '=', $v, $db);
                }
            }
            $fstr  = implode(' AND ', array_filter($conds));
            $where = $where !== '' ? $where . ' AND ' . $fstr : $fstr;
        }

        return $where;
    }

    private function countRecords($bean, $where)
    {
        $table = $bean->table_name;
        $sql = 'SELECT COUNT(*) AS c FROM ' . $table;
        $sql .= ' WHERE ' . ($where !== '' ? $where . ' AND ' : '') . 'deleted = 0';
        $res = $GLOBALS['db']->query($sql);
        $row = $GLOBALS['db']->fetchByAssoc($res);
        return isset($row['c']) ? (int) $row['c'] : 0;
    }

    private function isDbColumn($bean, $f)
    {
        if (!isset($bean->field_defs[$f])) {
            return false;
        }
        $d = $bean->field_defs[$f];
        if (isset($d['source']) && $d['source'] === 'non-db') {
            return false;
        }
        if (isset($d['type']) && in_array($d['type'], array('link', 'relate', 'image', 'file'), true)) {
            return false;
        }
        return true;
    }

    public function getRecord($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $id     = $this->req($args, 'id');
        $fields = isset($args['fields']) ? (string) $args['fields'] : '';

        $bean = BeanFactory::getBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }
        $bean->disable_row_level_security = true;
        $bean->retrieve($id);
        if (empty($bean->id)) {
            throw new \Exception('Record not found: ' . $module . '/' . $id);
        }

        return $this->beanToArray($bean, $fields);
    }

    public function getRelationships($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $id     = $this->req($args, 'id');
        $link   = $this->req($args, 'link');
        $max    = isset($args['max_num']) ? (int) $args['max_num'] : 20;

        $bean = BeanFactory::getBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }
        $bean->disable_row_level_security = true;
        $bean->retrieve($id);
        if (empty($bean->id)) {
            throw new \Exception('Record not found: ' . $module . '/' . $id);
        }

        // 校验 link 名称，避免把任意字符串传入 get_linked_beans
        if (!isset($bean->field_defs[$link]) || empty($bean->field_defs[$link]['type']) || $bean->field_defs[$link]['type'] !== 'link') {
            throw new \Exception('Invalid link name: ' . $link);
        }

        $linked = $bean->get_linked_beans($link, '', array(), 0, $max);
        $out = array();
        if (is_array($linked)) {
            foreach ($linked as $l) {
                $out[] = $l->toArray();
            }
        }

        return array('module' => $module, 'id' => $id, 'link' => $link, 'count' => count($out), 'records' => $out);
    }

    public function createRecord($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $data   = isset($args['data']) && is_array($args['data']) ? $args['data'] : array();

        $bean = BeanFactory::newBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }
        $bean->disable_row_level_security = true;

        foreach ($data as $k => $v) {
            if (isset($bean->field_defs[$k])) {
                $bean->$k = $v;
            }
        }
        $bean->save();

        if (empty($bean->id)) {
            throw new \Exception('创建失败：未生成记录 ID');
        }
        return array('id' => $bean->id, 'module' => $module, 'created' => true);
    }

    public function updateRecord($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $id     = $this->req($args, 'id');
        $data   = isset($args['data']) && is_array($args['data']) ? $args['data'] : array();

        $bean = BeanFactory::getBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }
        $bean->disable_row_level_security = true;
        $bean->retrieve($id);
        if (empty($bean->id)) {
            throw new \Exception('Record not found: ' . $module . '/' . $id);
        }

        foreach ($data as $k => $v) {
            if (isset($bean->field_defs[$k])) {
                $bean->$k = $v;
            }
        }
        $bean->save();

        return array('id' => $bean->id, 'module' => $module, 'updated' => true);
    }

    public function deleteRecord($args)
    {
        $module = $this->req($args, 'module');
        $this->guardModule($module);
        $id     = $this->req($args, 'id');

        $bean = BeanFactory::getBean($module);
        if (!$bean) {
            throw new \Exception('Unknown module: ' . $module);
        }
        $bean->disable_row_level_security = true;
        $bean->retrieve($id);
        if (empty($bean->id)) {
            throw new \Exception('Record not found: ' . $module . '/' . $id);
        }
        $bean->mark_deleted($id);

        return array('id' => $id, 'module' => $module, 'deleted' => true);
    }

    // ------------------------- 辅助方法 -------------------------

    private function req($args, $key)
    {
        if (!isset($args[$key]) || $args[$key] === '') {
            throw new \Exception("缺少必填参数：$key");
        }
        return $args[$key];
    }

    /**
     * 禁止对内部模块（MCPKeys）执行数据操作，避免 API Key 哈希通过 MCP 泄露。
     */
    private function guardModule($module)
    {
        if (!is_string($module) || $module === '' || strtolower($module) === 'mcpkeys') {
            throw new \Exception('不允许对该模块执行操作：' . $module);
        }
    }

    private function isBeanModule($m)
    {
        if (!is_string($m) || $m === '' || $m === 'MCPKeys' || $m === 'Home' || $m === 'Administration') {
            return false;
        }
        $bean = BeanFactory::getBean($m);
        return $bean !== null && $bean !== false;
    }

    private function buildCond($f, $op, $val, $db)
    {
        $col = $f;
        switch ($op) {
            case '!=': case 'ne':
                return "$col != '" . $db->quote($val) . "'";
            case '>': case 'gt':
                return "$col > '" . $db->quote($val) . "'";
            case '<': case 'lt':
                return "$col < '" . $db->quote($val) . "'";
            case '>=': case 'gte':
                return "$col >= '" . $db->quote($val) . "'";
            case '<=': case 'lte':
                return "$col <= '" . $db->quote($val) . "'";
            case 'contains': case 'like':
                return "$col LIKE '%" . $db->quote($val) . "%'";
            case 'in':
                $arr = is_array($val) ? $val : explode(',', (string) $val);
                $qs  = array_map(function ($x) use ($db) { return "'" . $db->quote($x) . "'"; }, $arr);
                return "$col IN (" . implode(',', $qs) . ")";
            case 'between':
                $a = is_array($val) ? $val : array($val, $val);
                return "$col BETWEEN '" . $db->quote($a[0]) . "' AND '" . $db->quote($a[1]) . "'";
            default:
                return "$col = '" . $db->quote($val) . "'";
        }
    }

    /**
     * 将用户输入的 order_by 规范化为安全的 SQL 片段。
     * 仅接受 bean 上存在的字段名 + ASC/DESC，其余一律丢弃，杜绝 SQL 注入。
     * 兼容 "field:DIRECTION" 与 "field DIRECTION" 两种写法。
     */
    private function normalizeOrderBy($orderBy, $bean)
    {
        if (!is_string($orderBy) || $orderBy === '') {
            return '';
        }
        $segs = preg_split('/,/', $orderBy, -1, PREG_SPLIT_NO_EMPTY);
        $parts = array();
        foreach ($segs as $seg) {
            $seg = trim($seg);
            if (strpos($seg, ':') !== false) {
                list($field, $dir) = array_pad(explode(':', $seg, 2), 2, 'ASC');
            } else {
                $words = preg_split('/\s+/', $seg, 2);
                $field = $words[0];
                $dir = isset($words[1]) ? $words[1] : 'ASC';
            }
            $field = trim($field);
            $dir = strtoupper(trim($dir));
            if (!isset($bean->field_defs[$field])) {
                continue; // 未知字段直接丢弃
            }
            if ($dir !== 'ASC' && $dir !== 'DESC') {
                $dir = 'ASC';
            }
            $parts[] = $field . ' ' . $dir;
        }
        return implode(', ', $parts);
    }

    private function beanToArray($bean, $fields)
    {
        if ($fields === '' || $fields === '*') {
            return $bean->toArray();
        }
        $fs = explode(',', $fields);
        $out = array();
        foreach ($fs as $f) {
            $f = trim($f);
            if ($f === '') {
                continue;
            }
            $out[$f] = isset($bean->$f) ? $bean->$f : null;
        }
        if (!isset($out['id'])) {
            $out['id'] = $bean->id;
        }
        return $out;
    }

    private function translate($vname, $module)
    {
        if (!function_exists('translate')) {
            return $vname;
        }
        $label = translate($vname, $module);
        return $label === $vname ? $label : $label;
    }
}
