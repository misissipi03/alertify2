<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ExportDatabase extends Command
{
    protected $signature = 'db:export';
    protected $description = 'Export the full SQLite database, password hashes included, to private storage';

    public function handle()
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->error('db:export only supports SQLite. Use your database\'s own dump tool instead.');

            return self::FAILURE;
        }

        $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
        
        $output = "";
        
        foreach ($tables as $table) {
            $tableName = $table->name;
            
            // Get table structure
            $columns = Schema::getColumnListing($tableName);
            $output .= "-- Table: {$tableName}\n";
            $output .= "CREATE TABLE IF NOT EXISTS {$tableName} (\n";
            
            $columnDefinitions = [];
            foreach ($columns as $column) {
                $type = DB::select("PRAGMA table_info({$tableName})");
                foreach ($type as $columnInfo) {
                    if ($columnInfo->name === $column) {
                        $def = "{$column} {$columnInfo->type}";
                        if ($columnInfo->pk) {
                            $def .= " PRIMARY KEY";
                        }
                        if ($columnInfo->notnull) {
                            $def .= " NOT NULL";
                        }
                        $columnDefinitions[] = $def;
                        break;
                    }
                }
            }
            
            $output .= implode(",\n", $columnDefinitions);
            $output .= "\n);\n\n";
            
            // Get table data
            $rows = DB::table($tableName)->get();
            foreach ($rows as $row) {
                $rowData = (array) $row;
                $columns = array_keys($rowData);
                $values = array_map(function($value) {
                    if (is_null($value)) return "NULL";
                    if (is_string($value)) return DB::getPdo()->quote($value);
                    return $value;
                }, array_values($rowData));
                
                $output .= "INSERT INTO {$tableName} (" . implode(", ", $columns) . ") VALUES (" . implode(", ", $values) . ");\n";
            }
            
            $output .= "\n";
        }
        
        $filename = 'database_export_' . date('Y-m-d_H-i-s') . '.sql';
        Storage::disk('local')->put("exports/{$filename}", $output);

        $this->info('Database exported to '.Storage::disk('local')->path("exports/{$filename}"));
        $this->warn('This file contains password hashes and sessions. Do not commit or share it.');

        return self::SUCCESS;
    }
}