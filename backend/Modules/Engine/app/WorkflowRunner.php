<?php

namespace Modules\Engine;

use Throwable;

class WorkflowRunner
{
    public function __construct(private array $reactions) {}

    public function run(array $workflow, int $userId, array $triggerData): array
    {
        $values = ['trigger' => $triggerData];
        $result = ['status' => 'succeeded', 'branch' => null, 'done' => [], 'error' => null];

        $nodes = $workflow['reactions'] ?? [];

        if (isset($workflow['condition'])) {
            $condition = $workflow['condition'];

            $value = strtolower($this->fill($condition['value'], $values));
            $list = array_map('trim', explode(',', strtolower($condition['in'])));

            $result['branch'] = in_array($value, $list) ? 'then' : 'else';
            $nodes = $condition[$result['branch']];
        }

        foreach ($nodes as $node) {
            try {
                $params = [];
                foreach ($node['params'] as $name => $text) {
                    $params[$name] = $this->fill($text, $values);
                }

                $values[$node['id']] = $this->reactions[$node['type']]->run($userId, $params);
            } catch (Throwable $e) {
                $result['status'] = 'failed';
                $result['error'] = $node['id'].': '.$e->getMessage();

                return $result;
            }

            $result['done'][] = $node['id'];
        }

        return $result;
    }

    private function fill(string $text, array $values): string
    {
        return preg_replace_callback('/\{\{\s*(\w+)\.(\w+)\s*\}\}/', function ($m) use ($values) {
            if (! isset($values[$m[1]][$m[2]])) {
                throw new \RuntimeException("missing value {$m[1]}.{$m[2]}");
            }

            return (string) $values[$m[1]][$m[2]];
        }, $text);
    }
}
