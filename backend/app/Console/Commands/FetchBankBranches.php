<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Bank;
use App\Services\BranchService;
use Illuminate\Console\Command;

class FetchBankBranches extends Command
{
    protected $signature   = 'branches:fetch {--bank= : Sync a specific bank by slug}';
    protected $description = 'Fetch bank branch locations from finance.ua';

    public function __construct(private readonly BranchService $branchService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $slug = $this->option('bank');

        if ($slug) {
            $bank = Bank::where('slug', $slug)->firstOrFail();
            $this->info("Fetching branches for {$bank->name}…");
            $this->branchService->syncBank($bank);
        } else {
            $this->info('Fetching branches for all active banks…');
            $this->branchService->syncAll();
        }

        $this->info('Branch sync complete.');
        return self::SUCCESS;
    }
}
