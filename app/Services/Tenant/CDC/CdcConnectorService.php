<?php

namespace App\Services\Tenant\CDC;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CdcConnectorService
{
    protected string $debeziumHost;
    protected int $debeziumPort;

    /**
     * Tables we want to track changes on
     */
    protected array $trackedTables = [
        'questions',
        'static_questions',
        'choices',
        'exam_items',
        'course_ideas',
        'online_passed_exams',
        'random_questions_groups',
        'online_exam_student_answers',
        'users'
    ];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->debeziumHost = env('DEBEZIUM_HOST', 'debezium');
        $this->debeziumPort = (int) env('DEBEZIUM_PORT', 8083);
    }

    /**
     * Create a connector for a tenant database
     *
     * @param int $tenantId
     * @param string $databaseName
     * @return bool
     */
    public function createConnector(int $tenantId, string $databaseName): bool
    {
        try {
            $connectorName = "tenant-{$tenantId}";

            $tableIncludeList = implode(',', array_map(function($table) {
                return "public.{$table}";
            }, $this->trackedTables));

            $config = [
                "name" => $connectorName,
                "config" => [
                    "connector.class" => "io.debezium.connector.postgresql.PostgresConnector",
                    "database.hostname" => env('DB_HOST', 'postgres'),
                    "database.port" => env('DB_PORT', '5432'),
                    "database.user" => env('DB_USERNAME', 'postgres'),
                    "database.password" => env('DB_PASSWORD', 'postgres'),
                    "database.dbname" => $databaseName,
                    "database.server.name" => "tenant{$tenantId}",
                    "topic.prefix" => "tenant{$tenantId}",
                    "table.include.list" => $tableIncludeList,
                    "transforms" => "unwrap,addTenantId",
                    "transforms.unwrap.type" => "io.debezium.transforms.ExtractNewRecordState",
                    "transforms.unwrap.drop.tombstones" => "false",
                    "transforms.addTenantId.type" => "org.apache.kafka.connect.transforms.InsertField\$Value",
                    "transforms.addTenantId.static.field" => "tenant_id",
                    "transforms.addTenantId.static.value" => (string) $tenantId
                ]
            ];

            $response = Http::post("http://{$this->debeziumHost}:{$this->debeziumPort}/connectors", $config);

            if ($response->successful()) {
                Log::info("Created Debezium connector for tenant {$tenantId}");
                return true;
            } else {
                Log::error("Failed to create Debezium connector for tenant {$tenantId}: " . $response->body());
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Error creating Debezium connector for tenant {$tenantId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a connector for a tenant database
     *
     * @param int $tenantId
     * @return bool
     */
    public function deleteConnector(int $tenantId): bool
    {
        try {
            $connectorName = "tenant-{$tenantId}";

            $response = Http::delete("http://{$this->debeziumHost}:{$this->debeziumPort}/connectors/{$connectorName}");

            if ($response->successful()) {
                Log::info("Deleted Debezium connector for tenant {$tenantId}");
                return true;
            } else {
                Log::error("Failed to delete Debezium connector for tenant {$tenantId}: " . $response->body());
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Error deleting Debezium connector for tenant {$tenantId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get connector status
     *
     * @param int $tenantId
     * @return array
     */
    public function getConnectorStatus(int $tenantId): array
    {
        try {
            $connectorName = "tenant-{$tenantId}";

            $response = Http::get("http://{$this->debeziumHost}:{$this->debeziumPort}/connectors/{$connectorName}/status");

            if ($response->successful()) {
                return $response->json();
            }

            return ['error' => 'Failed to get connector status'];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * List all connectors
     *
     * @return array
     */
    public function listConnectors(): array
    {
        try {
            $response = Http::get("http://{$this->debeziumHost}:{$this->debeziumPort}/connectors");

            if ($response->successful()) {
                return $response->json();
            }

            return [];
        } catch (\Exception $e) {
            Log::error("Error listing Debezium connectors: " . $e->getMessage());
            return [];
        }
    }
}
