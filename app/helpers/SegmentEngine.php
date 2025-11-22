// FILE: /app/helpers/SegmentEngine.php
<?php

class SegmentEngine {
    private $tenantId;
    private $allowedFields = ['email', 'first_name', 'last_name', 'phone', 'status'];
    private $allowedOperators = ['=', '!=', 'contains', 'not_contains', 'starts_with', 'ends_with', 'is_empty', 'is_not_empty'];

    public function __construct($tenantId) {
        $this->tenantId = $tenantId;
    }

    public function getContactsBySegment($segmentId) {
        $db = Database::getInstance()->getConnection();

        $sql = "SELECT filter_json FROM segments WHERE id = :id AND tenant_id = :tenant_id LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => $segmentId, 'tenant_id' => $this->tenantId]);
        $segment = $stmt->fetch();

        if (!$segment) {
            return [];
        }

        $filters = json_decode($segment['filter_json'], true);
        return $this->executeFilter($filters);
    }

    public function executeFilter($filters) {
        if (empty($filters['conditions'])) {
            return [];
        }

        $db = Database::getInstance()->getConnection();
        $sql = "SELECT * FROM contacts WHERE tenant_id = :tenant_id";
        $params = ['tenant_id' => $this->tenantId];
        $conditionIndex = 0;

        foreach ($filters['conditions'] as $condition) {
            $field = $condition['field'] ?? '';
            $operator = $condition['operator'] ?? '';
            $value = $condition['value'] ?? '';

            if (strpos($field, 'metadata_json.') === 0) {
                $metaKey = substr($field, 14);
                $whereClause = $this->buildMetadataCondition($metaKey, $operator, $value, $conditionIndex);
            } else {
                if (!in_array($field, $this->allowedFields)) {
                    continue;
                }
                $whereClause = $this->buildCondition($field, $operator, $value, $conditionIndex, $params);
            }

            if ($whereClause) {
                $sql .= " AND " . $whereClause;
            }

            $conditionIndex++;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function buildCondition($field, $operator, $value, $index, &$params) {
        if (!in_array($operator, $this->allowedOperators)) {
            return null;
        }

        $paramName = "param_$index";

        switch ($operator) {
            case '=':
                $params[$paramName] = $value;
                return "$field = :$paramName";

            case '!=':
                $params[$paramName] = $value;
                return "$field != :$paramName";

            case 'contains':
                $params[$paramName] = "%$value%";
                return "$field LIKE :$paramName";

            case 'not_contains':
                $params[$paramName] = "%$value%";
                return "$field NOT LIKE :$paramName";

            case 'starts_with':
                $params[$paramName] = "$value%";
                return "$field LIKE :$paramName";

            case 'ends_with':
                $params[$paramName] = "%$value";
                return "$field LIKE :$paramName";

            case 'is_empty':
                return "($field IS NULL OR $field = '')";

            case 'is_not_empty':
                return "($field IS NOT NULL AND $field != '')";

            default:
                return null;
        }
    }

    private function buildMetadataCondition($metaKey, $operator, $value, $index) {
        $metaKey = addslashes($metaKey);

        switch ($operator) {
            case '=':
                return "JSON_EXTRACT(metadata_json, '$.$metaKey') = '" . addslashes($value) . "'";

            case '!=':
                return "JSON_EXTRACT(metadata_json, '$.$metaKey') != '" . addslashes($value) . "'";

            case 'contains':
                return "JSON_EXTRACT(metadata_json, '$.$metaKey') LIKE '%" . addslashes($value) . "%'";

            case 'is_empty':
                return "(JSON_EXTRACT(metadata_json, '$.$metaKey') IS NULL OR JSON_EXTRACT(metadata_json, '$.$metaKey') = '')";

            case 'is_not_empty':
                return "(JSON_EXTRACT(metadata_json, '$.$metaKey') IS NOT NULL AND JSON_EXTRACT(metadata_json, '$.$metaKey') != '')";

            default:
                return null;
        }
    }

    public function countContactsBySegment($segmentId) {
        $contacts = $this->getContactsBySegment($segmentId);
        return count($contacts);
    }
}
