<?php

namespace App\Services;

use App\Models\BatchPack;
use App\Models\StockBatch;

class PackService
{
    /**
     * @param  list<array{label?:string,pack_qty?:float|string,count?:float|string}>  $packs
     */
    public function set(StockBatch $batch, array $packs): void
    {
        BatchPack::query()->where('stock_batch_id', $batch->id)->delete();
        foreach ($packs as $pack) {
            $size = round((float) ($pack['pack_qty'] ?? 0), 3);
            $count = round((float) ($pack['count'] ?? 0), 3);
            if ($size <= 0 || $count <= 0) {
                continue;
            }
            BatchPack::create([
                'stock_batch_id' => $batch->id,
                'pack_label' => $pack['label'] ?? ($size.' kg'),
                'pack_qty' => $size,
                'count' => $count,
            ]);
        }
    }

    public function consume(StockBatch $batch, float $qty): void
    {
        $left = round($qty, 3);
        $packs = BatchPack::query()
            ->where('stock_batch_id', $batch->id)
            ->orderByDesc('pack_qty')
            ->get();

        foreach ($packs as $pack) {
            if ($left <= 0.0001) {
                break;
            }
            $size = (float) $pack->pack_qty;
            if ($size <= 0) {
                continue;
            }
            $held = round((float) $pack->count * $size, 3);
            $take = min($held, $left);
            $pack->update(['count' => round(($held - $take) / $size, 3)]);
            $left = round($left - $take, 3);
        }
    }

    public function summary(StockBatch $batch): string
    {
        return $batch->packs
            ->map(fn (BatchPack $pack) => rtrim(rtrim(number_format((float) $pack->count, 3, '.', ''), '0'), '.').' × '.$pack->pack_label)
            ->implode(' + ');
    }
}
