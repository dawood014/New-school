<?php

namespace App\Console\Commands;

use App\Models\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreateDatabaseBackup extends Command
{
    protected $signature = 'erp:backup {--user=}';

    protected $description = 'Create a private database backup';

    public function handle(): int
    {
        $filename = 'backup-'.now()->format('Ymd-His').'.sql';
        $path = 'backups/'.$filename;
        Storage::disk('local')->makeDirectory('backups');

        $connection = config('database.default');
        $driver = config('database.connections.'.$connection.'.driver');

        if ($driver === 'sqlite') {
            $database = config('database.connections.'.$connection.'.database');
            $contents = $database === ':memory:' ? "-- sqlite memory backup\n" : (string) file_get_contents($database);
            Storage::disk('local')->put($path, $contents);
        } else {
            $sql = "-- School ERP backup ".now()->toDateTimeString()."\n";
            foreach (DB::select('SHOW TABLES') as $table) {
                $name = array_values((array) $table)[0];
                $sql .= "\n-- {$name}\n";
                foreach (DB::table($name)->get() as $row) {
                    $values = collect((array) $row)->map(function ($value) {
                        return is_null($value) ? 'NULL' : DB::getPdo()->quote((string) $value);
                    })->implode(', ');
                    $sql .= "INSERT INTO `{$name}` VALUES ({$values});\n";
                }
            }
            Storage::disk('local')->put($path, $sql);
        }

        DatabaseBackup::query()->create([
            'filename' => $filename,
            'disk_path' => $path,
            'size_bytes' => Storage::disk('local')->size($path),
            'status' => 'completed',
            'created_by' => $this->option('user') ?: null,
        ]);

        $this->info('Backup stored privately as '.$filename);

        return self::SUCCESS;
    }
}
