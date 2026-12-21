<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\FileUpload;

class BillAttachmentsUpload
{
    public static function make(string $name = 'attachments'): FileUpload
    {
        return AttachmentsUpload::make($name, 'bills/attachments')
            ->helperText('Upload bill photos or PDFs. Tap the pencil on a photo to crop it. Existing files stay unless you edit and save. On your phone, tap browse → Take Photo (or gallery). Multiple files OK.');
    }
}
