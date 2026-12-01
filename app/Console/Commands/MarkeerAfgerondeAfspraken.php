<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('afspraken:markeer-afgerond')]
#[Description('Mark appointments as completed after their end time has passed')]
class MarkeerAfgerondeAfspraken extends Command
{
    public function handle(): int
    {
        DB::table('afspraken')
            ->whereNotIn('status', ['geannuleerd', 'afgerond'])
            ->whereNotNull('eind_tijd')
            ->where('eind_tijd', '<', now())
            ->update(['status' => 'afgerond']);

        return self::SUCCESS;
    }
}
