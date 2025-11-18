<?php

namespace App\Console\Commands;

use App\Jobs\ImportOrderJob;
use App\Services\KpiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class OrdersImportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:import {file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports a large CSV of orders and queues the processing workflow.';

    protected $kpiService;

    public function __construct(KpiService $kpiService)
    {
        parent::__construct();
        $this->kpiService = $kpiService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');

        if (!File::exists($filePath)) {
            $this->error("File not found at: {$filePath}");
            return 1;
        }

        $this->info("Starting queued import for: {$filePath}");

        // Dispatch a single job to handle the heavy file reading and batching
        ImportOrderJob::dispatch($filePath)->onQueue('imports');

        $this->info("Import job dispatched to the 'imports' queue.");
        return 0;
    }
}
