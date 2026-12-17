<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportPincodes extends Command
{
    protected $signature = 'pincodes:import {file? : Path of the CSV file (default: storage/app/pincode.csv)}';

    protected $description = 'Import the All India Pincode Directory CSV into the pincodes table';

    public function handle(): int
    {
        $path = $this->argument('file') ?: storage_path('app/pincode.csv');

        if (!is_file($path)) {
            $this->error('CSV file not found: ' . $path);
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');

        // Map the header names (case-insensitive) to column positions
        $header = array_map(fn ($h) => strtolower(trim($h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($handle));
        $col = array_flip($header);

        foreach (['officename', 'pincode', 'statename'] as $required) {
            if (!isset($col[$required])) {
                $this->error('Column missing in the CSV: ' . $required);
                return self::FAILURE;
            }
        }

        DB::table('pincodes')->truncate();

        $batch = [];
        $seen = [];
        $total = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $pincode = trim($row[$col['pincode']] ?? '');
            if (!preg_match('/^[0-9]{6}$/', $pincode)) {
                continue;
            }

            // "Achalapur B.O" -> "Achalapur"
            $office = trim($row[$col['officename']]);
            $office = trim(preg_replace('/\s+(B\.?\s?O\.?|S\.?\s?O\.?|H\.?\s?O\.?|G\.?\s?P\.?\s?O\.?)\s*$/i', '', $office));

            $key = $pincode . '|' . strtolower($office);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $batch[] = [
                'pincode'     => $pincode,
                'office_name' => Str::limit($office, 150, ''),
                'district'    => isset($col['district']) ? Str::title(strtolower(trim($row[$col['district']] ?? ''))) : null,
                'state'       => Str::title(strtolower(trim($row[$col['statename']]))),
            ];

            if (count($batch) >= 1000) {
                DB::table('pincodes')->insert($batch);
                $total += count($batch);
                $batch = [];
            }
        }

        if ($batch) {
            DB::table('pincodes')->insert($batch);
            $total += count($batch);
        }

        fclose($handle);
        $this->info('Imported ' . $total . ' rows.');

        return self::SUCCESS;
    }
}