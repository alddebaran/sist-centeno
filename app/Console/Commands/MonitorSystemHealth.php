<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

#[Signature('monitor:health')]
#[Description('Vigila la disponibilidad y tiempos de respuesta de Automotriz Centeno')]
class MonitorSystemHealth extends Command
{
    protected $signature = 'monitor:health';
    protected $description = 'Vigila la disponibilidad y tiempos de respuesta de Automotriz Centeno';

    public function handle(): int
    {
        $startTime = microtime(true);
        $url = config('app.url') . '/up';

        $status = 'NORMAL';
        $duration = 0;
        $error = null;

        try {
            // 1. Probar conectividad HTTP al endpoint nativo /up
            $response = Http::timeout(5)->get($url);
            $duration = round(microtime(true) - $startTime, 3);

            // 2. Probar conectividad con la Base de Datos
            DB::connection()->getPdo();

            if (! $response->successful()) {
                $status = 'CRÍTICO';
                $error = "HTTP Status: {$response->status()}";
            } elseif ($duration > 3.0) {
                $status = 'CRÍTICO';
                $error = "Tiempo de respuesta excesivo: {$duration}s (> 3s)";
            } elseif ($duration >= 1.0) {
                $status = 'ADVERTENCIA';
                $error = "Latencia moderada: {$duration}s (1s - 3s)";
            } else {
                $status = 'NORMAL';
            }

        } catch (\Throwable $e) {
            $duration = round(microtime(true) - $startTime, 3);
            $status = 'CRÍTICO';
            $error = $e->getMessage();
        }

        // Mostrar en consola con colores
        $this->line("--------------------------------------------------");
        $this->line("MONITOREO AUTOMOTRIZ CENTENO - " . now()->format('Y-m-d H:i:s'));
        $this->line("Tiempo de respuesta: {$duration}s");

        if ($status === 'NORMAL') {
            $this->info("ESTADO: [NORMAL] - Servicio operando con normalidad (< 1s)");
        } elseif ($status === 'ADVERTENCIA') {
            $this->warn("ESTADO: [ADVERTENCIA] - Latencia elevada detectada: {$error}");
            Log::warning("[MONITOREO] Advertencia de latencia: {$duration}s en {$url}");
        } else {
            $this->error("ESTADO: [CRÍTICO] - Fallo de servicio detectado: {$error}");
            Log::critical("[MONITOREO] ALERTA CRÍTICA: Servicio caído o inaccesible: {$error}");
            // Aquí puedes disparar una notificación por correo a TI si lo requieres
        }

        $this->line("--------------------------------------------------");
        return Command::SUCCESS;
    }
}
