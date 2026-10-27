<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppMsgraph\Commands;

use Hwkdo\IntranetAppBase\Services\BackgroundActivityOutput;
use Hwkdo\IntranetAppMsgraph\Services\OnenoteLightRagReconciler;
use Hwkdo\IntranetAppMsgraph\Support\OnenoteLightRagTarget;
use Illuminate\Console\Command;

class SyncOnenoteLightRagContentCommand extends Command
{
    protected $signature = 'onenote:sync-lightrag-content {--instance= : Nur diese LightRAG-Instanz abgleichen, z. B. playbooks}';

    protected $description = 'Gleich indexierte OneNote-Seiten mit LightRAG ab';

    public function handle(OnenoteLightRagReconciler $reconciler): int
    {
        $instance = $this->option('instance');
        $instance = is_string($instance) ? trim($instance) : '';
        if ($instance !== '' && ! OnenoteLightRagTarget::known($instance)) {
            $this->error('Unbekannte LightRAG-Instanz: '.$instance);

            return self::FAILURE;
        }

        $report = $reconciler->run($instance !== '' ? $instance : null);
        $summary = $report->summary();
        $outputClass = BackgroundActivityOutput::class;

        if (class_exists($outputClass)) {
            app($outputClass)->remember($summary);
        }

        if ($report->successful()) {
            $this->info($summary);
        } else {
            $this->error($summary);
        }

        return $report->successful() ? self::SUCCESS : self::FAILURE;
    }
}
