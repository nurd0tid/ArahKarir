<?php

namespace App\Console\Commands;

use App\Services\Operations\ProductionConfigurationValidator;
use Illuminate\Console\Command;

final class ProductionPreflightCommand extends Command
{
    protected $signature = 'ops:preflight';

    protected $description = 'Validate production configuration without printing secret values';

    public function handle(ProductionConfigurationValidator $validator): int
    {
        $failures = $validator->failures();
        if ($failures !== []) {
            $this->components->error('Production preflight failed.');
            foreach ($failures as $failure) {
                $this->line(' - '.$failure);
            }

            return self::FAILURE;
        }

        $this->components->info('Production preflight passed.');

        return self::SUCCESS;
    }
}
