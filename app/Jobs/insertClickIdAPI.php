<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Repositories\ClickIdRepository;

class insertClickIdAPI implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $arr;

    /**
     * Create a new job instance.
     */
    public function __construct(array $arr)
    {
        $this->arr = $arr;
    }

    /**
     * Execute the job.
     */
    public function handle(ClickIdRepository $clickIdRepository): void
    {
        $clickIdRepository->createClickIdAPI($this->arr);
        $clickIdRepository->createClickIdAPITemp($this->arr);
    }
}
