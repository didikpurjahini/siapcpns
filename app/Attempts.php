<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Attempts
{
    public static function close(object $row): void
    {
        $result = Exam::grade(json_decode($row->state, true));
        DB::table('attempts')->where('id', $row->id)->whereNull('finished')->update([
            'finished'=>min(time(), $row->deadline),
            'total'=>$result['total'], 'scores'=>json_encode($result['scores']),
        ]);
    }

    public static function expire(): void
    {
        DB::table('attempts')->whereNull('finished')->where('deadline','<=',time())
            ->select('id')->chunkById(50, function ($rows) {
                foreach ($rows as $item) {
                    DB::transaction(function () use ($item) {
                        $row = DB::table('attempts')->where('id',$item->id)->whereNull('finished')->lockForUpdate()->first();
                        if ($row) {
                            self::close($row);
                        }
                    });
                }
            });
    }
}
