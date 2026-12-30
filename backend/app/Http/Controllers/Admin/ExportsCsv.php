<?php

namespace App\Http\Controllers\Admin;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait ExportsCsv
{
    /** @param Closure $row returns one line as title => value */
    private function csv(string $name, Builder $query, Closure $row): StreamedResponse
    {
        $file = "chiya-date-{$name}-".now(config('chiya.timezone'))->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $row) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so that Excel reads Nepali text
            $first = true;
            foreach ($query->lazy(500) as $item) {
                $line = $row($item);
                if ($first) {
                    fputcsv($out, array_keys($line), escape: '');
                    $first = false;
                }
                fputcsv($out, array_map($this->cell(...), $line), escape: '');
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function cell(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->timezone(config('chiya.timezone'))->format('Y-m-d H:i');
        }
        $text = (string) $value;

        // A spreadsheet would run text that starts like a formula.
        return preg_match('/^[=+\-@\t\r]/', $text) && ! is_numeric($text) ? "'".$text : $text;
    }
}
