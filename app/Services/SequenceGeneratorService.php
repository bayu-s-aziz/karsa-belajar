<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class SequenceGeneratorService
{
    public function nextCode(string $prefix, string $periodKey, int $pad = 4): string
    {
        $sequenceKey = "{$prefix}-{$periodKey}";

        $nextNumber = DB::transaction(function () use ($sequenceKey): int {
            $sequence = DocumentSequence::query()
                ->where('sequence_key', $sequenceKey)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = DocumentSequence::query()->create([
                    'sequence_key' => $sequenceKey,
                    'last_number' => 0,
                ]);
            }

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        });

        return sprintf('%s-%s-%s', $prefix, $periodKey, str_pad((string) $nextNumber, $pad, '0', STR_PAD_LEFT));
    }
}
