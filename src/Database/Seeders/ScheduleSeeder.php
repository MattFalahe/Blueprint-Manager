<?php

namespace BlueprintManager\Database\Seeders;

use Seat\Services\Seeding\AbstractScheduleSeeder;

/**
 * SeAT only adds the rows that are missing, so an operator's own times stay.
 */
class ScheduleSeeder extends AbstractScheduleSeeder
{
    public function getSchedules(): array
    {
        return [
            $this->entry('blueprint-manager:sync', '7,22,37,52 * * * *'),
            $this->entry('blueprint-manager:stock-summary', '23 17 * * *'),
            $this->entry('blueprint-manager:plugin-health', '33 5 * * *'),
        ];
    }

    public function getDeprecatedSchedules(): array
    {
        return [];
    }

    private function entry(string $command, string $expression): array
    {
        return [
            'command' => $command,
            'expression' => $expression,
            'allow_overlap' => false,
            'allow_maintenance' => false,
            'ping_before' => null,
            'ping_after' => null,
        ];
    }
}
