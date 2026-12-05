<?php

namespace App\Actions\Newsletter;

use App\Services\LeadMagnet;
use Illuminate\Http\UploadedFile;

class SaveLeadMagnet
{
    public function __construct(private LeadMagnet $magnet) {}

    public function handle(string $title, ?UploadedFile $file): void
    {
        $this->magnet->save(trim($title), $file);
    }
}
