<?php

namespace App\Console\Commands;

use App\Services\QrGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BaconQrBulkGenerate extends Command
{
    protected $signature = 'qr:bacon-bulk
                            {count=1000 : Number of QR codes to generate}
                            {--path=public/qrcodes : Destination folder (relative to project root)}
                            {--prefix=qr_ : Filename prefix}';

    protected $description = 'Generate a large batch of QR codes using BaconQRCode (GD)';

    protected QrGenerator $qr;

    public function __construct(QrGenerator $qr)
    {
        parent::__construct();
        $this->qr = $qr;
    }

    public function handle()
    {
        $count = (int) $this->argument('count');
        $relPath = rtrim($this->option('path'), '/');
        $prefix = $this->option('prefix');

        $absPath = base_path($relPath);
        if (! is_dir($absPath)) {
            mkdir($absPath, 0755, true);
            $this->info("Created folder: $relPath");
        }

        $this->info("Generating $count QR codes → $relPath");
        $bar = $this->output->createProgressBar($count);
        $bar->start();

        for ($i = 1; $i <= $count; $i++) {
            $token = Str::random(12);
            $payload = url("/invitation/{$token}");
            $binary = $this->qr->make($payload);
            $ext = $this->qr->mime() === 'image/jpeg' ? 'jpg' : 'png';
            $filename = sprintf('%s%05d.%s', $prefix, $i, $ext);
            file_put_contents("{$absPath}/{$filename}", $binary);
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✅ Finished – $count QR codes saved to $relPath");
    }
}
