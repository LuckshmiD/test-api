<?php

namespace App\Jobs;

use App\Models\Order;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ImportOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $filePath;

    /**
     * Create a new job instance.
     */
    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $file = fopen($this->filePath, 'r');
        if (!$file) {
            throw new Exception("Could not open file: {$this->filePath}");
        }

        // Assuming CSV header: customer_id, total, status
        $header = fgetcsv($file); // Skip header row

        $batch = [];
        $batchSize = 1000;
        $importedCount = 0;

        while (($row = fgetcsv($file)) !== false) {
            $data = array_combine($header, $row);

            $batch[] = [
                'customer_id' => (int) $data['customer_id'],
                'total' => (float) $data['total'],
                'status' => Order::STATUS_PENDING,
            ];

            if (count($batch) >= $batchSize) {
                $this->processBatch($batch);
                $importedCount += count($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            $this->processBatch($batch);
            $importedCount += count($batch);
        }

        fclose($file);
        echo "Finished importing {$importedCount} orders. Processing jobs dispatched.\n";
    }

    private function processBatch(array $batch): void
    {
        // Insert orders into the database
        DB::table('orders')->insert($batch);

        // Retrieve the newly created orders to get their IDs
        $newOrders = DB::table('orders')
            ->orderByDesc('id')
            ->limit(count($batch))
            ->get();

        // Dispatch the workflow job for each new order
        foreach ($newOrders->reverse() as $order) {
            ProcessOrderWorkflowJob::dispatch($order->id);
        }
    }
}
