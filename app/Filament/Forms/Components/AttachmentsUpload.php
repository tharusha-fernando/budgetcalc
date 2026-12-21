<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\FileUpload;

class AttachmentsUpload
{
    public static function make(string $name = 'attachments', string $directory = 'attachments'): FileUpload
    {
        return FileUpload::make($name)
            ->label('Attachments')
            ->helperText('Add photos or PDFs. Tap the pencil on a photo to crop or rotate it. Existing files stay as they are unless you edit and save them. On your phone, tap browse → Take Photo (or choose from gallery).')
            ->multiple()
            ->reorderable()
            ->appendFiles()
            ->panelLayout('grid')
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->acceptedFileTypes([
                'image/*',
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/gif',
                'image/heic',
                'image/heif',
                'application/pdf',
            ])
            // Keep PDFs: do not call image(), which would restrict this field to images only.
            // Do not auto-crop or auto-resize — that would rewrite files the user did not edit.
            ->imageEditor()
            ->imageEditorAspectRatioOptions([
                null,
                '4:3',
                '1:1',
                '16:9',
            ])
            // Do not set HTML capture= — on iOS that blocks multiple picks.
            // accept=image/* makes the phone offer Take Photo alongside gallery.
            ->extraInputAttributes([
                'accept' => 'image/*,application/pdf',
            ])
            ->maxSize(10240)
            ->downloadable()
            ->openable()
            ->previewable()
            ->columnSpanFull();
    }
}
