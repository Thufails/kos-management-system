<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Services\BillingService;
class GenerateKosInvoices extends Command
{
    protected $signature = 'kos:tagihan';
    protected $description = 'Terbitkan tagihan yang telah memasuki periode penagihan.';
    public function handle(BillingService $service): int
    {
        $this->info($service->catchUp().' tagihan diterbitkan.');
        return self::SUCCESS;
    }
}
