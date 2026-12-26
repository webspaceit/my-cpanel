<?php
class Task {
    private $store;
    public function __construct() {
        $this->store = new FeatureStore();
    }

    public function all() {
        $list = $this->store->get('tasks', []);
        if (!is_array($list)) $list = [];
        // newest first
        return array_values(array_reverse($list));
    }

    public function find($id) {
        foreach ($this->store->get('tasks', []) as $t) {
            if (isset($t['id']) && (string)$t['id'] === (string)$id) return $t;
        }
        return null;
    }

    public function add($action, $opts = []) {
        $list = $this->store->get('tasks', []);
        if (!is_array($list)) $list = [];
        $id = (string)(microtime(true) * 1000000);
        $task = array_merge([
            'id'          => $id,
            'action'      => (string)$action,
            'status'      => 'Completed',
            'progress'    => 100,
            'message'     => '',
            'log'         => '',
            'started_at'  => panel_time(),
            'completed_at' => panel_time(),
        ], $opts);
        if (!isset($task['id'])) $task['id'] = $id;
        $list[] = $task;
        // keep last 500
        if (count($list) > 500) $list = array_slice($list, -500);
        $this->store->put('tasks', $list);
        return $task['id'];
    }

    public function update($id, $patch) {
        $list = $this->store->get('tasks', []);
        if (!is_array($list)) return false;
        $found = false;
        foreach ($list as $i => $t) {
            if (isset($t['id']) && (string)$t['id'] === (string)$id) {
                $list[$i] = array_merge($t, $patch);
                $found = true;
                break;
            }
        }
        if ($found) $this->store->put('tasks', $list);
        return $found;
    }

    public function clear() {
        $this->store->put('tasks', []);
        return true;
    }

    public function delete($id) {
        $list = $this->store->get('tasks', []);
        if (!is_array($list)) return false;
        $out = [];
        foreach ($list as $t) {
            if (isset($t['id']) && (string)$t['id'] === (string)$id) continue;
            $out[] = $t;
        }
        $this->store->put('tasks', $out);
        return true;
    }
}
